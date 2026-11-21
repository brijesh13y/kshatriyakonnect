<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('community_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 64)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_assignable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_district')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'is_assignable']);
        });

        $roles = [
            ['name' => 'Member', 'slug' => 'member', 'description' => 'Default role assigned when a person joins a community.', 'is_system' => true, 'is_assignable' => true, 'requires_district' => false],
            ['name' => 'Community Admin', 'slug' => 'community_admin', 'description' => 'Manages membership and community operations.', 'is_system' => true, 'is_assignable' => false, 'requires_district' => false],
            ['name' => 'National President', 'slug' => 'national_president', 'description' => null, 'is_system' => false, 'is_assignable' => true, 'requires_district' => false],
            ['name' => 'State President', 'slug' => 'state_president', 'description' => null, 'is_system' => false, 'is_assignable' => true, 'requires_district' => false],
            ['name' => 'District President', 'slug' => 'district_president', 'description' => null, 'is_system' => false, 'is_assignable' => true, 'requires_district' => true],
            ['name' => 'District Secretary', 'slug' => 'district_secretary', 'description' => null, 'is_system' => false, 'is_assignable' => true, 'requires_district' => true],
            ['name' => 'Secretary', 'slug' => 'secretary', 'description' => null, 'is_system' => false, 'is_assignable' => true, 'requires_district' => false],
            ['name' => 'Treasurer', 'slug' => 'treasurer', 'description' => null, 'is_system' => false, 'is_assignable' => true, 'requires_district' => false],
        ];

        $now = now();
        foreach ($roles as &$role) {
            $role['created_at'] = $now;
            $role['updated_at'] = $now;
        }
        unset($role);
        DB::table('community_roles')->insert($roles);

        Schema::table('community_memberships', function (Blueprint $table) {
            $table->string('role', 64)->default('member')->change();
        });
        Schema::table('community_memberships', function (Blueprint $table) {
            $table->foreign('role')->references('slug')->on('community_roles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('community_memberships', function (Blueprint $table) {
            $table->dropForeign(['role']);
        });
        Schema::table('community_memberships', function (Blueprint $table) {
            $table->string('role', 40)->default('member')->change();
        });
        Schema::dropIfExists('community_roles');
    }
};
