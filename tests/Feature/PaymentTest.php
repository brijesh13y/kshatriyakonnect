<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityMembership;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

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

        $this->actingAs($user)->get(route('member.community-payment.show', $payment))
            ->assertOk()
            ->assertSee('No real money will be charged.');

        $this->actingAs($user)->post(route('member.community-payment.pay', $payment))
            ->assertRedirect(route('member.dashboard'));

        $this->assertDatabaseHas('payment_transactions', ['id' => $payment->id, 'status' => 'paid']);
        $this->assertDatabaseHas('community_memberships', ['id' => $membership->id, 'payment_status' => 'paid']);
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
