<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            if (!Schema::hasColumn('communities', 'portal_percent')) {
                $table->unsignedTinyInteger('portal_percent')->default(30)->after('status');
            }
            if (!Schema::hasColumn('communities', 'community_percent')) {
                $table->unsignedTinyInteger('community_percent')->default(70)->after('portal_percent');
            }
            if (!Schema::hasColumn('communities', 'payout_frequency')) {
                $table->string('payout_frequency', 12)->default('monthly')->after('community_percent');
            }
        });

        if (!Schema::hasTable('community_membership_plans')) {
            Schema::create('community_membership_plans', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('community_id')->constrained()->cascadeOnDelete();
                $table->string('slug', 40);
                $table->string('name', 120);
                $table->string('name_hi', 160)->nullable();
                $table->unsignedInteger('amount');
                $table->char('currency', 3)->default('INR');
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['community_id', 'slug'], 'community_plan_slug_unique');
                $table->index(['community_id', 'is_active', 'sort_order'], 'community_plan_lookup');
            });
        }

        if (!Schema::hasIndex('community_membership_plans', 'community_plan_lookup')) {
            Schema::table('community_membership_plans', function (Blueprint $table): void {
                $table->index(['community_id', 'is_active', 'sort_order'], 'community_plan_lookup');
            });
        }

        $now = now();
        foreach (\DB::table('communities')->pluck('id') as $communityId) {
            \DB::table('community_membership_plans')->insertOrIgnore([
                ['community_id' => $communityId, 'slug' => 'general', 'name' => 'General Membership', 'name_hi' => 'सामान्य सदस्यता', 'amount' => 100, 'currency' => 'INR', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['community_id' => $communityId, 'slug' => 'lifetime', 'name' => 'Lifetime Membership', 'name_hi' => 'आजीवन सदस्यता', 'amount' => 1000, 'currency' => 'INR', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_membership_plans');
        Schema::table('communities', function (Blueprint $table): void {
            $table->dropColumn(['portal_percent', 'community_percent', 'payout_frequency']);
        });
    }
};
