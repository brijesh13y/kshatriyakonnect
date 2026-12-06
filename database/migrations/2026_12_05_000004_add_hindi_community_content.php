<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('description');
        });

        Schema::table('community_profile_settings', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('cta_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->dropColumn('translations');
        });

        Schema::table('community_profile_settings', function (Blueprint $table) {
            $table->dropColumn('translations');
        });
    }
};
