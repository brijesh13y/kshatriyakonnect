<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\Community;
use App\Models\Country;
use App\Models\District;
use App\Models\RajvanshClan;
use App\Models\State;
use App\Models\User;
use App\Services\LocationInputService;
use App\Services\SiteMailer;
use Database\Seeders\RajvanshClanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TenantPathTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_community_path_serves_only_its_own_website_content(): void
    {
        $owner = $this->user('owner@example.test');
        $community = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha-lhmyzx');
        $otherCommunity = $this->community($owner, 'Karni Sena', 'karni-sena');
        $community->contentItems()->create([
            'module' => 'businesses',
            'title' => 'Kshatriya Tenant Business',
            'slug' => 'kshatriya-tenant-business',
            'body' => 'Tenant-only listing.',
            'status' => 'published',
        ]);
        $otherCommunity->contentItems()->create([
            'module' => 'businesses',
            'title' => 'Other Tenant Business',
            'slug' => 'other-tenant-business',
            'body' => 'Another tenant listing.',
            'status' => 'published',
        ]);

        $this->get('http://localhost:8000/kshatriya-mahasabha')
            ->assertOk()
            ->assertSee('Kshatriya Mahasabha')
            ->assertSee('Kshatriya Tenant Business')
            ->assertDontSee('Other Tenant Business')
            ->assertSee('localhost:8000/kshatriya-mahasabha')
            ->assertSee('action="http://localhost:8000/kshatriya-mahasabha/preferences/language"', false);

        $this->get('http://localhost:8000/kshatriya-mahasabha/directory/businesses')
            ->assertOk()
            ->assertSee('Kshatriya Tenant Business')
            ->assertDontSee('Other Tenant Business');

        $this->get('http://localhost:8000/kshatriya-mahasabha/directory/members')
            ->assertRedirect('http://localhost:8000/kshatriya-mahasabha/login');

        $this->get('http://localhost:8000/unknown-community')
            ->assertNotFound();
    }

    public function test_registration_on_tenant_path_is_bound_to_that_community(): void
    {
        (new RajvanshClanSeeder())->run();
        $clan = RajvanshClan::where('rajvansh', 'suryavanshi')
            ->where('clan_english', 'Gahlot / Gehlot')
            ->firstOrFail();
        $owner = $this->user('registration-owner@example.test');
        $community = $this->community($owner, 'Karni Sena', 'karni-sena');
        $otherCommunity = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha-lhmyzx');

        $this->get('http://localhost:8000/karni-sena/register')
            ->assertOk()
            ->assertSee('Karni Sena')
            ->assertSee('action="http://localhost:8000/karni-sena/register"', false)
            ->assertDontSee('Choose your community');

        $country = Country::create(['code' => 'IN', 'name' => 'India', 'is_active' => true]);
        $state = State::create(['country_id' => $country->id, 'name' => 'Rajasthan', 'is_active' => true]);
        $district = District::create(['state_id' => $state->id, 'name' => 'Jaipur', 'is_active' => true]);

        $this->post('http://localhost:8000/karni-sena/register', [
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
            'community_id' => $otherCommunity->id,
            'terms' => '1',
            'privacy_consent' => '1',
            'password' => 'StrongPass1234',
            'password_confirmation' => 'StrongPass1234',
        ])->assertRedirectContains('/member/community-payment/');

        $member = User::where('email', 'aarav@example.test')->firstOrFail();
        $this->assertDatabaseHas('community_memberships', [
            'user_id' => $member->id,
            'community_id' => $community->id,
            'status' => 'pending',
            'role' => 'member',
            'payment_status' => 'pending',
        ]);
        $this->assertDatabaseMissing('community_memberships', [
            'user_id' => $member->id,
            'community_id' => $otherCommunity->id,
        ]);
    }

    public function test_tenant_registration_forwards_mailer_dependency_to_registration_handler(): void
    {
        $owner = $this->user('registration-owner@example.test');
        $community = $this->community($owner, 'Karni Sena', 'karni-sena');
        $request = Request::create('/karni-sena/register', 'POST');
        $request->attributes->set('community_tenant', $community);

        $this->expectException(ValidationException::class);

        app(AuthController::class)->tenantStoreRegistration(
            $request,
            $community->tenant_slug,
            app(LocationInputService::class),
            app(SiteMailer::class),
        );
    }

    public function test_login_from_a_community_path_returns_to_that_community(): void
    {
        $owner = $this->user('login-owner@example.test');
        $community = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha-lhmyzx');
        $member = $this->user('member@example.test');
        $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'district_president',
        ]);

        $this->withSession(['url.intended' => 'http://localhost:8000/member/dashboard'])
            ->post('http://localhost:8000/kshatriya-mahasabha/login', [
            'email' => $member->email,
            'password' => 'StrongPass1234',
        ])
            ->assertRedirect(route('tenant.member.dashboard', ['tenant' => 'kshatriya-mahasabha']))
            ->assertSessionHas('current_community_id', $community->id);
    }

    public function test_global_login_keeps_a_community_member_on_the_main_dashboard(): void
    {
        $owner = $this->user('global-login-owner@example.test');
        $community = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha-lhmyzx');
        $member = $this->user('global-member@example.test');
        $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'member',
        ]);

        $this->post('/login', [
            'email' => $member->email,
            'password' => 'StrongPass1234',
        ])
            ->assertRedirect(route('member.dashboard'));

        $this->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Kshatriya Mahasabha');
    }

    public function test_member_portal_and_profile_stay_inside_the_community_path(): void
    {
        $owner = $this->user('portal-owner@example.test');
        $community = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha-lhmyzx');
        $member = $this->user('portal-member@example.test');
        $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'district_president',
        ]);
        $tenant = ['tenant' => 'kshatriya-mahasabha'];

        $this->actingAs($member)
            ->get(route('tenant.member.dashboard', $tenant))
            ->assertOk()
            ->assertSee(route('tenant.member.profile', $tenant), false)
            ->assertSee(route('tenant.directory', $tenant + ['module' => 'jobs']), false);

        $this->actingAs($member)
            ->get(route('tenant.member.profile', $tenant))
            ->assertOk()
            ->assertSee('action="'.route('tenant.member.profile.update', $tenant).'"', false);
    }

    public function test_community_admin_management_actions_stay_inside_tenant_path(): void
    {
        $owner = $this->user('manager-owner@example.test');
        $community = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha-lhmyzx');
        $community->memberships()->create([
            'user_id' => $owner->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);
        $tenant = ['tenant' => 'kshatriya-mahasabha'];

        $this->actingAs($owner)
            ->get(route('tenant.manage', $tenant))
            ->assertOk()
            ->assertSee(route('tenant.settings.edit', $tenant), false)
            ->assertSee(route('tenant.content.index', $tenant), false);

        $this->actingAs($owner)
            ->get(route('tenant.content.create', $tenant))
            ->assertOk()
            ->assertSee('action="'.route('tenant.content.store', $tenant).'"', false);
    }

    private function community(User $owner, string $name, string $slug): Community
    {
        return Community::create([
            'submitted_by' => $owner->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'Tenant domain test.',
            'status' => 'approved',
        ]);
    }

    private function user(string $email): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
        ]);
    }
}
