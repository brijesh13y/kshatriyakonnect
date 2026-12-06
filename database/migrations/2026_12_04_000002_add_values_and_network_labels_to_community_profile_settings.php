<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('community_profile_settings', function (Blueprint $table) {
            $table->string('values_kicker', 180)->nullable()->after('purpose_enabled');
            $table->string('values_heading', 255)->nullable()->after('values_kicker');
            $table->text('values_body')->nullable()->after('values_heading');
            $table->string('network_kicker', 180)->nullable()->after('network_actions');
        });
    }

    public function down(): void
    {
        Schema::table('community_profile_settings', function (Blueprint $table) {
            $table->dropColumn(['values_kicker', 'values_heading', 'values_body', 'network_kicker']);
        });
    }
};
