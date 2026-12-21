<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentController;
use App\Models\Community;
use App\Models\CommunityMembership;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\MembershipPaymentNotifier;
use App\Services\SiteMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;
use YourVendor\RazorpayRoute\Jobs\ProcessWebhook;
use YourVendor\RazorpayRoute\Models\CommunityPayment;
use YourVendor\RazorpayRoute\Models\PaymentWebhookEvent;
use YourVendor\RazorpayRoute\Services\DistributionService;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_complete_the_sandbox_payment_and_membership_becomes_paid(): void
    {
        $user = User::create([
            'name' => 'Payment Member',
            'email' => 'payment@example.test',
            'password' => Hash::make('StrongPass1234'),
            'status' => 'pending',
        ]);
        $community = Community::create([
            'submitted_by' => $user->id,
            'name' => 'Payment Community',
            'slug' => 'payment-community',
            'description' => 'Payment test community.',
            'status' => 'approved',
        ]);
        $membership = CommunityMembership::create([
            'community_id' => $community->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'role' => 'member',
            'payment_status' => 'pending',
        ]);
        $payment = PaymentTransaction::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'community_membership_id' => $membership->id,
            'amount' => 100,
            'currency' => 'INR',
            'gateway' => 'test',
            'status' => 'pending',
            'gateway_order_id' => 'TEST-'.Str::upper(Str::random(8)),
        ]);
        $mailer = Mockery::mock(SiteMailer::class);
        $mailer->shouldReceive('adminAddress')->once()->andReturn('kshatriyakonnect@gmail.com');
        $mailer->shouldReceive('send')->once()
            ->with($user->email, 'Payment received - Kshatriya Connect', Mockery::type('string'));
        $mailer->shouldReceive('send')->once()
            ->with('kshatriyakonnect@gmail.com', 'Membership payment received', Mockery::type('string'));
        $this->app->instance(SiteMailer::class, $mailer);

        $request = Request::create('/member/community-payment/'.$payment->id.'/pay', 'POST');
        $request->setUserResolver(fn () => $user);
        $response = app(PaymentController::class)->pay(
            $request,
            $payment,
            app(MembershipPaymentNotifier::class)
        );
        $this->assertSame(302, $response->getStatusCode());

        $this->assertDatabaseHas('payment_transactions', ['id' => $payment->id, 'status' => 'paid']);
        $this->assertDatabaseHas('community_memberships', ['id' => $membership->id, 'payment_status' => 'paid']);
    }

    public function test_captured_payment_webhook_sends_notifications_only_once(): void
    {
        config(['razorpay-route.auto_transfer' => false]);

        $user = User::create([
            'name' => 'Webhook Member',
            'email' => 'webhook@example.test',
            'password' => Hash::make('StrongPass1234'),
            'status' => 'pending',
        ]);
        $community = Community::create([
            'submitted_by' => $user->id,
            'name' => 'Webhook Community',
            'slug' => 'webhook-community',
            'description' => 'Webhook test community.',
            'status' => 'approved',
        ]);
        $membership = CommunityMembership::create([
            'community_id' => $community->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'role' => 'member',
            'payment_status' => 'pending',
        ]);
        $payment = PaymentTransaction::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'community_membership_id' => $membership->id,
            'amount' => 100,
            'currency' => 'INR',
            'gateway' => 'razorpay',
            'status' => 'pending',
            'gateway_order_id' => 'order_webhook_test',
        ]);
        $communityPayment = CommunityPayment::create([
            'transaction_uuid' => (string) Str::uuid(),
            'payment_transaction_id' => $payment->id,
            'user_id' => $user->id,
            'community_id' => $community->id,
            'razorpay_order_id' => 'order_webhook_test',
            'amount' => 10000,
            'platform_amount' => 0,
            'community_amount' => 10000,
            'currency' => 'INR',
            'payment_status' => 'created',
        ]);
        $event = PaymentWebhookEvent::create([
            'event_id' => 'evt_webhook_payment',
            'event_type' => 'payment.captured',
            'payload' => ['payload' => ['payment' => ['entity' => [
                'id' => 'pay_webhook_test',
                'order_id' => 'order_webhook_test',
                'amount' => 10000,
                'currency' => 'INR',
            ]]]],
            'processing_status' => 'pending',
        ]);
        $mailer = Mockery::mock(SiteMailer::class);
        $mailer->shouldReceive('adminAddress')->once()->andReturn('kshatriyakonnect@gmail.com');
        $mailer->shouldReceive('send')->once()
            ->with($user->email, 'Payment received - Kshatriya Connect', Mockery::type('string'));
        $mailer->shouldReceive('send')->once()
            ->with('kshatriyakonnect@gmail.com', 'Membership payment received', Mockery::type('string'));
        $this->app->instance(SiteMailer::class, $mailer);

        $job = new ProcessWebhook($event->id);
        $distribution = Mockery::mock(DistributionService::class);
        $job->handle($distribution);
        $job->handle($distribution);

        $this->assertDatabaseHas('payment_transactions', ['id' => $payment->id, 'status' => 'paid']);
        $this->assertDatabaseHas('community_memberships', ['id' => $membership->id, 'payment_status' => 'paid']);
        $this->assertDatabaseHas('rr_community_payments', ['id' => $communityPayment->id, 'payment_status' => 'captured']);
        $this->assertDatabaseHas('rr_payment_webhook_events', ['id' => $event->id, 'processing_status' => 'processed']);
    }

    public function test_a_different_member_cannot_use_a_payment_order(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => Hash::make('StrongPass1234'), 'status' => 'active']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => Hash::make('StrongPass1234'), 'status' => 'active']);
        $community = Community::create(['submitted_by' => $owner->id, 'name' => 'Private Payment Community', 'slug' => 'private-payment-community', 'description' => 'Private.', 'status' => 'approved']);
        $membership = CommunityMembership::create(['community_id' => $community->id, 'user_id' => $owner->id, 'status' => 'pending', 'role' => 'member', 'payment_status' => 'pending']);
        $payment = PaymentTransaction::create(['user_id' => $owner->id, 'community_id' => $community->id, 'community_membership_id' => $membership->id, 'amount' => 100, 'gateway' => 'test', 'gateway_order_id' => 'TEST-'.Str::upper(Str::random(8))]);

        $this->actingAs($other)->get(route('member.community-payment.show', $payment))->assertForbidden();
        $this->assertDatabaseHas('payment_transactions', ['id' => $payment->id, 'status' => 'pending']);
    }
}
