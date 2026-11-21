<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->string('member_id')->nullable()->unique();
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('spouse_name')->nullable();
            $table->string('alternate_mobile', 20)->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('referred_by')->nullable();
            $table->text('residential_address')->nullable();
            $table->string('village_locality', 120)->nullable();
            $table->string('district', 100)->nullable()->index();
            $table->string('country', 100)->nullable();
            $table->string('pin_code', 12)->nullable();
            $table->string('business_name')->nullable();
            $table->string('business_category', 120)->nullable();
            $table->string('designation', 120)->nullable();
            $table->string('organisation_name')->nullable();
            $table->string('industry', 120)->nullable();
            $table->unsignedTinyInteger('work_experience')->nullable();
            $table->json('professional_skills')->nullable();
            $table->string('website')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('membership_type', 24)->nullable();
            $table->boolean('declaration_accepted')->default(false);
            $table->boolean('privacy_consent')->default(false);
            $table->string('registration_place')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->dropUnique(['member_id']);
            $table->dropIndex(['district']);
            $table->dropColumn([
                'member_id',
                'father_name',
                'mother_name',
                'spouse_name',
                'alternate_mobile',
                'profile_photo_path',
                'referred_by',
                'residential_address',
                'village_locality',
                'district',
                'country',
                'pin_code',
                'business_name',
                'business_category',
                'designation',
                'organisation_name',
                'industry',
                'work_experience',
                'professional_skills',
                'website',
                'linkedin',
                'membership_type',
                'declaration_accepted',
                'privacy_consent',
                'registration_place',
            ]);
        });
    }
};
