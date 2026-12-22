<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Country;
use App\Models\District;
use App\Models\RajvanshClan;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RajvanshClanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_community_application_requires_super_admin_approval_and_creates_first_admin(): void
    {
        $applicant = $this->user('applicant@example.test');
        $this->get(route('communities.apply'))
            ->assertOk()
            ->assertSee('Community / organization name')
            ->assertSee('Applicant contact details');

        $this->post(route('communities.store'), [
            'name' => 'Karni Sena',
            'description' => 'A community organization.',
            'headquarters' => 'Jaipur, Rajasthan',
            'applicant_name' => 'Test Applicant',
            'applicant_email' => 'applicant@example.test',
            'applicant_phone' => '9876543210',
        ])->assertRedirect(route('communities.index'));

        $community = Community::where('name', 'Karni Sena')->firstOrFail();
        $this->assertSame('pending', $community->status);
        $this->assertNull($community->submitted_by);
        $this->assertSame('applicant@example.test', $community->applicant_email);
        $this->assertDatabaseMissing('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $applicant->id,
        ]);
        $this->get(route('communities.index'))->assertDontSee('Karni Sena');

        $admin = $this->user('admin@example.test', true);
        $this->actingAs($admin)->patch(route('admin.communities.review', $community), [
            'status' => 'approved',
            'manager_user_id' => $applicant->id,
            'verification_confirmed' => '1',
            'review_note' => 'Verified organization.',
        ])->assertRedirect();

        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $applicant->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);
        $this->actingAs($admin)->get(route('admin.communities'))
            ->assertOk()
            ->assertSee('Karni Sena');
        $this->get(route('communities.index'))->assertSee('Karni Sena');
        $this->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Karni Sena')
            ->assertSee('Approved members');
        $this->actingAs($applicant)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Karni Sena');
        $this->get(route('communities.manage', $community))
            ->assertOk()
            ->assertSee('OUR COMMUNITY · OUR SHARED FUTURE');
    }

    public function test_community_directory_links_to_the_shared_domain_community_profile(): void
    {
        $owner = $this->user('directory-owner@example.test');
        $community = Community::create([
            'submitted_by' => $owner->id,
            'name' => 'Kshatriya Mahasabha',
            'slug' => 'kshatriya-mahasabha',
            'description' => 'A community organization.',
            'status' => 'approved',
        ]);

        $this->get(route('communities.index'))
            ->assertOk()
            ->assertSee('href="'.route('communities.show', $community).'"', false)
            ->assertDontSee('href="'.route('tenant.home', ['tenant' => $community->tenant_slug]).'"', false);
    }

    public function test_signed_in_user_menu_links_to_dashboard_profile_communities_and_logout(): void
    {
        $user = $this->user('account-menu@example.test');
        $community = Community::create([
            'submitted_by' => $user->id,
            'name' => 'Account Menu Community',
            'slug' => 'account-menu-community',
            'description' => 'A managed organization.',
            'status' => 'approved',
        ]);
        $community->memberships()->create([
            'user_id' => $user->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('<details class="account-menu">', false)
            ->assertSee(__('site.nav.account_menu'))
            ->assertSee(route('member.dashboard'), false)
            ->assertSee(route('member.profile'), false)
            ->assertSee(route('communities.index'), false)
            ->assertSee(route('communities.manage', $community), false)
            ->assertSee(route('logout'), false);

        $platformAdmin = $this->user('account-menu-admin@example.test', true);
        $this->actingAs($platformAdmin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('admin.dashboard'), false);
    }

    public function test_community_admin_can_approve_and_assign_roles_only_to_that_community(): void
    {
        $admin = $this->user('community-admin@example.test');
        $member = $this->user('member@example.test');
        $community = Community::create([
            'submitted_by' => $admin->id,
            'name' => 'Kshatriya Mahasabha',
            'slug' => 'kshatriya-mahasabha',
            'description' => 'A community organization.',
            'status' => 'approved',
        ]);
        $community->memberships()->create([
            'user_id' => $admin->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);

        $this->actingAs($member)->post(route('communities.join', $community))->assertRedirect();
        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $member->id,
            'status' => 'pending',
        ]);

        $this->actingAs($member)->get(route('communities.manage', $community))->assertForbidden();

        $this->actingAs($admin)->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'district_president',
            'district' => 'Jaipur',
        ])->assertRedirect();

        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'district_president',
            'district' => 'Jaipur',
        ]);

        $otherCommunity = Community::create([
            'submitted_by' => $admin->id,
            'name' => 'Another Organization',
            'slug' => 'another-organization',
            'description' => 'Another community.',
            'status' => 'approved',
        ]);
        $this->actingAs($admin)->patch(route('communities.members.update', [$otherCommunity, $member]), [
            'status' => 'rejected',
            'role' => 'member',
        ])->assertForbidden();
        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'district_president',
        ]);
    }

    public function test_platform_super_admin_can_manage_community_members_and_roles(): void
    {
        $superAdmin = $this->user('platform-admin@example.test', true);
        $member = $this->user('community-member@example.test');
        $owner = $this->user('owner@example.test');
        $community = Community::create([
            'submitted_by' => $owner->id,
            'name' => 'Member Managed Community',
            'slug' => 'member-managed-community',
            'description' => 'Managed by its own community admin.',
            'status' => 'approved',
        ]);
        $community->memberships()->create([
            'user_id' => $owner->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);
        $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'pending',
            'role' => 'member',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('communities.manage', $community))
            ->assertOk()
            ->assertSee('PORTAL ADMIN');

        $this->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'state_president',
        ])->assertRedirect();
        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'state_president',
        ]);

        $this->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Manage community');
    }

    public function test_super_admin_must_confirm_verification_before_approval_but_can_reject(): void
    {
        $admin = $this->user('reviewer@example.test', true);
        $community = Community::create([
            'name' => 'Unverified Organization',
            'slug' => 'unverified-organization',
            'description' => 'Awaiting verification.',
            'applicant_name' => 'Applicant',
            'applicant_email' => 'contact@example.test',
            'applicant_phone' => '9876543210',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.communities'))
            ->patch(route('admin.communities.review', $community), [
                'status' => 'approved',
                'manager_user_id' => $admin->id,
            ])
            ->assertSessionHasErrors('verification_confirmed');
        $this->assertSame('pending', $community->fresh()->status);

        $this->patch(route('admin.communities.review', $community), [
            'status' => 'rejected',
            'review_note' => 'Unable to verify applicant.',
        ])->assertRedirect();
        $this->assertSame('rejected', $community->fresh()->status);
    }

    public function test_registration_can_request_membership_in_one_approved_community(): void
    {
        (new RajvanshClanSeeder())->run();
        $clan = RajvanshClan::where('rajvansh', 'suryavanshi')
            ->where('clan_english', 'Gahlot / Gehlot')
            ->firstOrFail();
        $country = Country::create(['code' => 'IN', 'name' => 'India', 'is_active' => true]);
        $state = State::create(['country_id' => $country->id, 'name' => 'Rajasthan', 'is_active' => true]);
        $district = District::create(['state_id' => $state->id, 'name' => 'Jaipur', 'is_active' => true]);
        $submitter = $this->user('org@example.test');
        $community = Community::create([
            'submitted_by' => $submitter->id,
            'name' => 'Karni Sena',
            'slug' => 'karni-sena',
            'description' => 'A community organization.',
            'status' => 'approved',
        ]);

        $this->post('/en/register', [
            'name' => 'Aarav Singh',
            'clan_english' => $clan->clan_english,
            'rajvansh' => 'suryavanshi',
            'rajvansh_clan_id' => $clan->id,
            'father_name' => 'Vijay Singh',
            'date_of_birth' => '1995-04-12',
            'gender' => 'male',
            'mobile' => '9876543210',
            'email' => 'aarav@example.test',
            'occupation' => 'Business',
            'residential_address' => '12 Community Road',
            'city' => 'Jaipur',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'pin_code' => '302001',
            'membership_type' => 'general',
            'community_id' => $community->id,
            'terms' => '1',
            'privacy_consent' => '1',
            'password' => 'StrongPass1234',
            'password_confirmation' => 'StrongPass1234',
        ])->assertRedirectContains('/member/community-payment/');

        $user = User::where('email', 'aarav@example.test')->firstOrFail();
        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'role' => 'member',
            'payment_status' => 'pending',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'user_id' => $user->id,
            'community_id' => $community->id,
            'status' => 'pending',
            'gateway' => 'test',
            'amount' => 100,
        ]);
    }

    private function user(string $email, bool $isAdmin = false): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'mobile' => $email === 'member@example.test' ? '9876543211' : null,
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
            'is_admin' => $isAdmin,
        ]);
    }
}
