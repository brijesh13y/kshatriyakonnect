<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('member_profiles', function (Blueprint $table): void {
            $table->string('government_id_type', 40)->nullable()->after('profile_photo_path');
            $table->string('government_id_path')->nullable()->after('government_id_type');
        });
    }

    public function down(): void
    {
        Schema::table('member_profiles', function (Blueprint $table): void {
            $table->dropColumn(['government_id_type', 'government_id_path']);
        });
    }
};
