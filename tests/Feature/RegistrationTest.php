<?php

namespace Tests\Feature;

use App\Models\MemberProfile;
use App\Models\Community;
use App\Models\Country;
use App\Models\District;
use App\Models\RajvanshClan;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Database\Seeders\LocationMasterSeeder;
use Database\Seeders\RajvanshClanSeeder;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    public function test_rajvansh_clan_master_data_is_complete_and_rerunnable(): void
    {
        $seeder = new RajvanshClanSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(48, RajvanshClan::count());
        $this->assertSame(12, RajvanshClan::where('rajvansh', 'suryavanshi')->count());
        $this->assertSame(14, RajvanshClan::where('rajvansh', 'chandravanshi')->count());
        $this->assertSame(12, RajvanshClan::where('rajvansh', 'agnivanshi')->count());
        $this->assertSame(10, RajvanshClan::where('rajvansh', 'other')->count());
        $this->assertDatabaseHas('rajvansh_clans', [
            'rajvansh' => 'suryavanshi',
            'clan_english' => 'Rajawat',
            'requires_family_verification' => true,
        ]);
        $this->assertDatabaseHas('rajvansh_clans', [
            'rajvansh' => 'other',
            'clan_english' => 'Jhala',
            'requires_family_verification' => true,
        ]);
    }

    public function test_rajvansh_seeder_preserves_admin_managed_surname_edits(): void
    {
        $seeder = new RajvanshClanSeeder();
        $seeder->run();
        $clan = RajvanshClan::where('clan_english', 'Gahlot / Gehlot')->firstOrFail();
        $clan->update(['clan_english' => 'Gahlot Updated', 'clan_hindi' => 'गहलोत संशोधित']);

        $seeder->run();

        $this->assertDatabaseHas('rajvansh_clans', [
            'id' => $clan->id,
            'clan_english' => 'Gahlot Updated',
            'clan_hindi' => 'गहलोत संशोधित',
        ]);
        $this->assertDatabaseMissing('rajvansh_clans', ['clan_english' => 'Gahlot / Gehlot']);
        $this->assertSame(48, RajvanshClan::count());
    }

    public function test_registration_page_uses_a_compact_heading_and_keeps_the_membership_form(): void
    {
        $this->get('/en/register')
            ->assertOk()
            ->assertSee('Choose your')
            ->assertSee('Continue without a community')
            ->assertSee('Submit a community application');

        (new RajvanshClanSeeder())->run();

        $this->get('/en/register?community=none')
            ->assertOk()
            ->assertSee('Member registration')
            ->assertDontSee('BECOME A MEMBER · सदस्य बनें')
            ->assertDontSee('Kshatriya Community')
            ->assertDontSee('क्षत्रिय समाज – सदस्यता पंजीकरण फॉर्म')
            ->assertSee('व्यक्तिगत जानकारी')
            ->assertSee('Professional &amp; Social Details', false)
             ->assertSee('images/kshatriya-connect-warrior-emblem.png')
            ->assertSee('name="rajvansh"', false)
            ->assertSee('name="rajvansh_clan_id"', false)
            ->assertSeeInOrder(['name="clan_english"', 'name="rajvansh"', 'name="rajvansh_clan_id"', 'Full Name'], false)
            ->assertSee('Suryavanshi – सूर्यवंशी')
            ->assertSee('Gahlot / Gehlot – गहलोत')
            ->assertDontSee('name="alternate_mobile"', false)
            ->assertDontSee('name="occupation"', false)
            ->assertSee('data-file-preview', false)
            ->assertSee('RanaVeer2026')
            ->assertSee('name="membership_type"', false)
            ->assertSee('name="privacy_consent"', false);
    }

    public function test_registration_community_selector_shows_approved_communities_only(): void
    {
        $creator = User::create([
            'name' => 'Community Owner',
            'email' => 'owner@example.test',
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
        ]);
        Community::create([
            'submitted_by' => $creator->id,
            'name' => 'Approved Community',
            'slug' => 'approved-community',
            'description' => 'Approved for membership.',
            'status' => 'approved',
        ]);
        Community::create([
            'submitted_by' => $creator->id,
            'name' => 'Pending Community',
            'slug' => 'pending-community',
            'description' => 'Not approved.',
            'status' => 'pending',
        ]);

        $this->get('/en/register')
            ->assertOk()
            ->assertSee('Approved Community')
            ->assertDontSee('Pending Community')
            ->assertSee('http://localhost:8000/approved-community/register', false);

        $this->get('/en/register?community=approved-community')
            ->assertOk()
            ->assertSee('You are registering with')
            ->assertSee('Approved Community')
            ->assertSee('name="community_id"', false);
    }

    public function test_portal_super_admin_login_opens_the_separate_backend_dashboard(): void
    {
        User::create([
            'name' => 'Portal Administrator',
            'email' => 'portal-admin@example.test',
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
            'is_admin' => true,
        ]);

        $this->post('/en/login', [
            'email' => 'portal-admin@example.test',
            'password' => 'StrongPass1234',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_registration_saves_member_details_and_generates_a_membership_id(): void
    {
        (new RajvanshClanSeeder())->run();
        Storage::fake('public');
        Storage::fake('local');
        $locationIds = $this->createIndiaLocations();
        $clan = RajvanshClan::where('rajvansh', 'suryavanshi')
            ->where('clan_english', 'Gahlot / Gehlot')
            ->firstOrFail();
        $response = $this->post('/en/register', [
            'name' => 'Aarav Singh',
            'clan_english' => $clan->clan_english,
            'rajvansh' => 'suryavanshi',
            'rajvansh_clan_id' => $clan->id,
            'father_name' => 'Vijay Singh',
            'date_of_birth' => '1995-04-12',
            'gender' => 'male',
            'mobile' => '9876543210',
            'email' => 'aarav@example.test',
            'profile_photo' => UploadedFile::fake()->image('aarav.jpg'),
            'government_id_type' => 'Aadhaar Card',
            'government_id_document' => UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'),
            'residential_address' => '12 Community Road',
            'permanent_address' => '12 Community Road',
            'city' => 'Jaipur',
            'country_id' => $locationIds['country'],
            'state_id' => $locationIds['state'],
            'district_id' => $locationIds['district'],
            'pin_code' => '302001',
            'business_name' => 'Singh Enterprises',
            'website' => 'example.com/about',
            'linkedin' => 'http://linkedin.com/in/aarav',
            'professional_skills' => ['Business', 'Finance'],
            'membership_type' => 'lifetime',
            'terms' => '1',
            'privacy_consent' => '1',
            'password' => 'StrongPass1234',
            'password_confirmation' => 'StrongPass1234',
        ]);

        $response->assertRedirect(route('member.dashboard'));
        $user = User::where('email', 'aarav@example.test')->firstOrFail();
        $profile = MemberProfile::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('pending', $user->status);
        $this->assertSame('KC-'.now()->year.'-'.str_pad((string)$user->id, 6, '0', STR_PAD_LEFT), $profile->member_id);
        $this->assertSame('Vijay Singh', $profile->father_name);
        $this->assertSame($clan->id, $profile->rajvansh_clan_id);
        $this->assertSame('lifetime', $profile->membership_type);
        $this->assertSame($locationIds['country'], $profile->country_id);
        $this->assertSame($locationIds['state'], $profile->state_id);
        $this->assertSame($locationIds['district'], $profile->district_id);
        $this->assertSame('India', $profile->country);
        $this->assertSame('Rajasthan', $profile->state);
        $this->assertSame('Jaipur', $profile->district);
        $this->assertSame(['Business', 'Finance'], $profile->professional_skills);
        $this->assertNull($profile->occupation);
        $this->assertSame('https://example.com/about', $profile->website);
        $this->assertSame('http://linkedin.com/in/aarav', $profile->linkedin);
        Storage::disk('public')->assertExists($profile->profile_photo_path);
        Storage::disk('local')->assertExists($profile->government_id_path);
        $this->assertTrue($profile->declaration_accepted);
        $this->assertTrue($profile->privacy_consent);
    }

    public function test_community_member_id_uses_the_community_name_initials(): void
    {
        $community = new Community(['name' => 'Shri Rashtriya Kshatriya Mahasabha Bharat']);

        $this->assertSame('SRKMB-'.now()->format('Y').'-000001', $community->memberIdFor(1));
    }

    public function test_registration_rejects_a_clan_from_a_different_rajvansh(): void
    {
        (new RajvanshClanSeeder())->run();
        $clan = RajvanshClan::where('rajvansh', 'chandravanshi')
            ->where('clan_english', 'Jadeja')
            ->firstOrFail();

        $this->post('/en/register', [
            'name' => 'Applicant Name To Keep',
            'email' => 'applicant@example.test',
            'clan_english' => $clan->clan_english,
            'rajvansh' => 'suryavanshi',
            'rajvansh_clan_id' => $clan->id,
        ])->assertSessionHasErrors(['rajvansh_clan_id', 'profile_photo', 'government_id_document'])
            ->assertSessionHas('_old_input.name', 'Applicant Name To Keep')
            ->assertSessionHas('_old_input.email', 'applicant@example.test')
            ->assertSessionHas('_old_input.clan_english', $clan->clan_english);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_member_can_view_and_update_their_registration_profile_details(): void
    {
        $locationIds = $this->createIndiaLocations();
        $user = User::create([
            'name' => 'Aarav Singh',
            'email' => 'aarav@example.test',
            'mobile' => '9876543210',
            'password' => Hash::make('StrongPass1234'),
            'status' => 'pending',
        ]);
        $profile = MemberProfile::create([
            'user_id' => $user->id,
            'member_id' => 'KC-2026-000001',
            'full_name' => 'Aarav Singh',
            'father_name' => 'Vijay Singh',
            'date_of_birth' => '1995-04-12',
            'gender' => 'male',
            'occupation' => 'Business',
            'residential_address' => '12 Community Road',
            'city' => 'Jaipur',
            'district' => 'Jaipur',
            'state' => 'Rajasthan',
            'country' => 'India',
            'country_id' => $locationIds['country'],
            'state_id' => $locationIds['state'],
            'district_id' => $locationIds['district'],
            'pin_code' => '302001',
            'membership_type' => 'general',
        ]);

        $this->actingAs($user)
            ->get(route('member.profile'))
            ->assertOk()
            ->assertSee("Father's Name", false)
            ->assertSee('Membership ID')
            ->assertSee('KC-2026-000001');

        $this->actingAs($user)
            ->put(route('member.profile.update'), [
                'full_name' => 'Aarav Singh Updated',
                'father_name' => 'Vijay Singh',
                'date_of_birth' => '1995-04-12',
                'gender' => 'male',
                'mobile' => '9876543210',
                'email' => 'aarav@example.test',
                'occupation' => 'Professional',
                'residential_address' => 'New Community Road',
                'city' => 'Jodhpur',
                'country_id' => $locationIds['country'],
                'state_id' => $locationIds['state'],
                'district_id' => $locationIds['jodhpur_district'],
                'pin_code' => '342001',
                'membership_type' => 'lifetime',
                'directory_visible' => '1',
                'phone_visible' => '1',
            ])
            ->assertRedirect(route('member.profile'));

        $user->refresh();
        $profile->refresh();
        $this->assertSame('Aarav Singh Updated', $user->name);
        $this->assertSame('Professional', $profile->occupation);
        $this->assertSame('Jodhpur', $profile->city);
        $this->assertSame('Jodhpur', $profile->district);
        $this->assertSame('lifetime', $profile->membership_type);
        $this->assertTrue($profile->directory_visible);
        $this->assertTrue($profile->phone_visible);
    }

    public function test_location_api_returns_country_regions_and_their_districts(): void
    {
        $locationIds = $this->createIndiaLocations();

        $this->getJson(route('locations.countries'))
            ->assertOk()
            ->assertJsonFragment(['id' => $locationIds['country'], 'name' => 'India']);
        $this->getJson(route('locations.states', ['country' => $locationIds['country']]))
            ->assertOk()
            ->assertJsonFragment(['id' => $locationIds['state'], 'name' => 'Rajasthan']);
        $this->getJson(route('locations.districts', ['state' => $locationIds['state']]))
            ->assertOk()
            ->assertJsonFragment(['id' => $locationIds['district'], 'name' => 'Jaipur']);
    }

    public function test_location_master_seeder_can_be_rerun_without_duplicate_rows(): void
    {
        $seeder = new LocationMasterSeeder();
        $seeder->run();
        $countryCount = Country::count();
        $stateCount = State::count();
        $districtCount = District::count();

        $seeder->run();

        $this->assertGreaterThan(0, $countryCount);
        $this->assertSame($countryCount, Country::count());
        $this->assertSame($stateCount, State::count());
        $this->assertSame($districtCount, District::count());
        $this->assertDatabaseHas('states', ['name' => 'Rajasthan', 'is_active' => true]);
        $this->assertDatabaseHas('districts', ['name' => 'Jaipur', 'is_active' => true]);
    }

    public function test_registration_rejects_a_state_that_does_not_belong_to_the_selected_country(): void
    {
        $locationIds = $this->createIndiaLocations();
        $otherCountry = Country::create(['code' => 'FR', 'name' => 'France', 'is_active' => true]);

        $this->post('/en/register', [
            'country_id' => $otherCountry->id,
            'state_id' => $locationIds['state'],
            'district_id' => $locationIds['district'],
        ])->assertSessionHasErrors('state_id');

        $this->assertDatabaseCount('users', 0);
    }

    private function createIndiaLocations(): array
    {
        $country = Country::create(['code' => 'IN', 'name' => 'India', 'is_active' => true]);
        $state = State::create(['country_id' => $country->id, 'name' => 'Rajasthan', 'is_active' => true]);
        $district = District::create(['state_id' => $state->id, 'name' => 'Jaipur', 'is_active' => true]);
        $jodhpurDistrict = District::create(['state_id' => $state->id, 'name' => 'Jodhpur', 'is_active' => true]);

        return [
            'country' => $country->id,
            'state' => $state->id,
            'district' => $district->id,
            'jodhpur_district' => $jodhpurDistrict->id,
        ];
    }
}
