<?php

namespace Tests\Feature;

use App\Models\RajvanshClan;
use App\Models\User;
use Database\Seeders\RajvanshClanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RajvanshClanManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    public function test_super_admin_can_create_update_and_deactivate_a_surname_mapping(): void
    {
        (new RajvanshClanSeeder())->run();
        $admin = $this->user('admin@example.test', true);
        $member = $this->user('member@example.test');

        $indexUrl = '/en/admin/rajvansh-clans';
        $storeUrl = '/en/admin/rajvansh-clans';

        $response = $this->actingAs($admin)->get($indexUrl);
        $response
            ->assertOk()
            ->assertSee('Add a Clan / Surname')
            ->assertSee('Rajvansh groups are fixed')
            ->assertSee('Existing mappings')
            ->assertSee('Member records')
            ->assertSee('Edit mapping');

        $this->actingAs($member)->get($indexUrl)->assertForbidden();

        $this->actingAs($admin)->from($indexUrl)->post($storeUrl, [
            'clan_english' => 'Gahlot / Gehlot',
            'clan_hindi' => 'गहलोत',
            'rajvansh' => 'chandravanshi',
        ])->assertSessionHasErrors('clan_english');

        $this->actingAs($admin)->post($storeUrl, [
            'clan_english' => 'Admin Test Clan',
            'clan_hindi' => 'प्रशासन कुल',
            'rajvansh' => 'suryavanshi',
            'sort_order' => '60',
            'requires_family_verification' => '1',
        ])->assertRedirect();

        $clan = RajvanshClan::where('clan_english', 'Admin Test Clan')->firstOrFail();
        $this->assertSame('Suryavanshi', $clan->rajvansh_name);
        $this->assertTrue($clan->requires_family_verification);
        $this->assertTrue($clan->is_active);

        DB::table('member_profiles')->insert([
            'user_id' => $member->id,
            'full_name' => 'Existing Member',
            'rajvansh_clan_id' => $clan->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->patch('/en/admin/rajvansh-clans/'.$clan->id, [
            'clan_english' => $clan->clan_english,
            'clan_hindi' => $clan->clan_hindi,
            'rajvansh' => $clan->rajvansh,
            'sort_order' => $clan->sort_order,
            'is_active' => '0',
        ])->assertRedirect();

        $this->assertDatabaseHas('rajvansh_clans', ['id' => $clan->id, 'is_active' => false]);
        $this->assertDatabaseHas('member_profiles', [
            'user_id' => $member->id,
            'rajvansh_clan_id' => $clan->id,
        ]);
        $this->actingAs($member)->get('/en/member/profile')
            ->assertOk()
            ->assertSee('Admin Test Clan');
        Auth::logout();
        $this->get('/en/register?community=none')->assertOk()->assertDontSee('Admin Test Clan');
    }

    private function user(string $email, bool $isAdmin = false): User
    {
        return User::create([
            'name' => 'Mapping Test User',
            'email' => $email,
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
            'is_admin' => $isAdmin,
        ]);
    }
}
