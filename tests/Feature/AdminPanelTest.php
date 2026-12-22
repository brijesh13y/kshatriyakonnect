<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\Community;
use App\Models\PaymentTransaction;
use App\Models\ContentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_test_member_account_and_its_test_membership_data(): void
    {
        $admin = $this->user('admin@example.test', true);
        $member = $this->user('test-member@example.test');
        $community = Community::create([
            'submitted_by' => $admin->id,
            'name' => 'Test Community',
            'slug' => 'test-community',
            'description' => 'Used for test account deletion.',
            'status' => 'approved',
        ]);
        $membership = $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'pending',
            'role' => 'member',
            'payment_status' => 'pending',
        ]);
        $payment = PaymentTransaction::create([
            'user_id' => $member->id,
            'community_id' => $community->id,
            'community_membership_id' => $membership->id,
            'amount' => 100,
            'currency' => 'INR',
            'gateway' => 'test',
            'status' => 'pending',
            'gateway_order_id' => 'TEST-DELETE-ACCOUNT-1',
        ]);

        $request = request();
        $request->setUserResolver(fn () => $admin);
        $response = app(AdminController::class)->deleteUser($request, $member);
        $this->assertSame(302, $response->getStatusCode());

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('community_memberships', ['id' => $membership->id]);
        $this->assertDatabaseMissing('payment_transactions', ['id' => $payment->id]);
    }

    public function test_admin_cannot_delete_self_or_accounts_with_live_payment_history(): void
    {
        $admin = $this->user('admin@example.test', true);
        $member = $this->user('paid-member@example.test');
        $community = Community::create([
            'submitted_by' => $admin->id,
            'name' => 'Payment Community',
            'slug' => 'payment-community',
            'description' => 'Used for payment retention test.',
            'status' => 'approved',
        ]);
        $membership = $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'member',
            'payment_status' => 'paid',
        ]);
        PaymentTransaction::create([
            'user_id' => $member->id,
            'community_id' => $community->id,
            'community_membership_id' => $membership->id,
            'amount' => 100,
            'currency' => 'INR',
            'gateway' => 'razorpay',
            'status' => 'paid',
            'gateway_order_id' => 'RAZORPAY-DELETE-ACCOUNT-1',
        ]);

        $request = request();
        $request->setUserResolver(fn () => $admin);
        $response = app(AdminController::class)->deleteUser($request, $admin);
        $this->assertSame(302, $response->getStatusCode());

        $request = request();
        $request->setUserResolver(fn () => $admin);
        $response = app(AdminController::class)->deleteUser($request, $member);
        $this->assertSame(302, $response->getStatusCode());

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $member->id]);
        $this->assertDatabaseHas('payment_transactions', ['user_id' => $member->id]);
    }

    public function test_admin_can_delete_rejected_member_with_unpaid_live_payment_attempt(): void
    {
        $admin = $this->user('admin@example.test', true);
        $member = $this->user('rejected-member@example.test', false, 'Rejected Member', 'rejected');
        $community = Community::create([
            'submitted_by' => $admin->id,
            'name' => 'Unpaid Payment Community',
            'slug' => 'unpaid-payment-community',
            'description' => 'Used for unpaid payment deletion test.',
            'status' => 'approved',
        ]);
        $membership = $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'rejected',
            'role' => 'member',
            'payment_status' => 'pending',
        ]);
        $payment = PaymentTransaction::create([
            'user_id' => $member->id,
            'community_id' => $community->id,
            'community_membership_id' => $membership->id,
            'amount' => 100,
            'currency' => 'INR',
            'gateway' => 'razorpay',
            'status' => 'pending',
            'gateway_order_id' => 'RAZORPAY-DELETE-UNPAID-1',
        ]);

        $request = request();
        $request->setUserResolver(fn () => $admin);
        $response = app(AdminController::class)->deleteUser($request, $member);
        $this->assertSame(302, $response->getStatusCode());

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('community_memberships', ['id' => $membership->id]);
        $this->assertDatabaseMissing('payment_transactions', ['id' => $payment->id]);
    }

    public function test_admin_lists_filter_members_communities_and_content(): void
    {
        $admin = $this->user('admin@example.test', true);
        $this->user('pending@example.test', false, 'Pending Member', 'pending');
        $this->user('active@example.test', false, 'Active Member', 'active');

        $this->actingAs($admin)
            ->get(route('admin.users', ['q' => 'Pending Member', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending Member')
            ->assertDontSee('Active Member')
            ->assertSee('PORTAL ADMIN')
            ->assertDontSee('OUR COMMUNITY · OUR SHARED FUTURE');

        Community::create([
            'name' => 'Pending Kshatriya Organization',
            'slug' => 'pending-kshatriya-organization',
            'description' => 'Awaiting platform verification.',
            'applicant_name' => 'Pending Applicant',
            'applicant_email' => 'pending-applicant@example.test',
            'applicant_phone' => '9876543210',
            'status' => 'pending',
        ]);
        Community::create([
            'name' => 'Approved Kshatriya Organization',
            'slug' => 'approved-kshatriya-organization',
            'description' => 'Approved organization.',
            'applicant_name' => 'Approved Applicant',
            'applicant_email' => 'approved-applicant@example.test',
            'applicant_phone' => '9876543211',
            'status' => 'approved',
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Portal dashboard')
            ->assertSee('Pending Kshatriya Organization')
            ->assertSee('Pending communities');

        $this->get(route('admin.communities', ['q' => 'Pending Applicant', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending Kshatriya Organization')
            ->assertDontSee('Approved Kshatriya Organization');

        ContentItem::create([
            'module' => 'jobs',
            'title' => 'Community Operations Manager',
            'slug' => 'community-operations-manager',
            'summary' => 'A pending job listing.',
            'body' => 'Job details.',
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);
        ContentItem::create([
            'module' => 'events',
            'title' => 'Community Annual Event',
            'summary' => 'A published event.',
            'body' => 'Event details.',
            'slug' => 'community-annual-event',
            'status' => 'published',
            'created_by' => $admin->id,
        ]);

        $this->get(route('admin.content', ['q' => 'Operations Manager', 'module' => 'jobs', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Community Operations Manager')
            ->assertDontSee('Community Annual Event');
    }

    private function user(string $email, bool $isAdmin = false, string $name = 'Test User', string $status = 'active'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('StrongPass1234'),
            'status' => $status,
            'is_admin' => $isAdmin,
        ]);
    }
}
