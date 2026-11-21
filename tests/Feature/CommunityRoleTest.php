<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_super_admin_can_create_roles_and_community_admins_can_assign_them(): void
    {
        $superAdmin = $this->user('superadmin@example.test', true);
        $communityAdmin = $this->user('community-admin@example.test');
        $member = $this->user('member@example.test');

        $this->actingAs($superAdmin)->get(route('admin.community-roles'))
            ->assertOk()
            ->assertSee('Create a role')
            ->assertSee('Community Admin')
            ->assertSee('PORTAL ADMIN')
            ->assertDontSee('OUR COMMUNITY · OUR SHARED FUTURE');

        $this->actingAs($superAdmin)->post(route('admin.community-roles.store'), [
            'name' => 'Block Coordinator',
            'description' => 'Coordinates work in a local block.',
            'requires_district' => '1',
        ])->assertRedirect();

        $role = CommunityRole::where('name', 'Block Coordinator')->firstOrFail();
        $this->assertTrue($role->is_active);
        $this->assertTrue($role->is_assignable);
        $this->assertTrue($role->requires_district);

        $community = Community::create([
            'submitted_by' => $communityAdmin->id,
            'name' => 'Role Test Community',
            'slug' => 'role-test-community',
            'description' => 'A role test community.',
            'status' => 'approved',
        ]);
        $community->memberships()->create([
            'user_id' => $communityAdmin->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);
        $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'pending',
            'role' => 'member',
        ]);

        $this->actingAs($member)->get(route('admin.community-roles'))->assertForbidden();

        $this->actingAs($communityAdmin)->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'community_admin',
        ])->assertSessionHasErrors('role');

        $this->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => $role->slug,
        ])->assertSessionHasErrors('district');

        $this->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => $role->slug,
            'district' => 'Jaipur',
        ])->assertRedirect();

        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $member->id,
            'status' => 'active',
            'role' => $role->slug,
            'district' => 'Jaipur',
        ]);

        $this->actingAs($superAdmin)->patch(route('admin.community-roles.update', $role), [
            'name' => $role->name,
            'description' => $role->description,
            'is_active' => '0',
            'requires_district' => '1',
        ])->assertSessionHasErrors('is_active');
    }

    private function user(string $email, bool $isAdmin = false): User
    {
        return User::create([
            'name' => 'Role Test User',
            'email' => $email,
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
            'is_admin' => $isAdmin,
        ]);
    }
}
