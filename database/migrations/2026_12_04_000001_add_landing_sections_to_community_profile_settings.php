<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('community_profile_settings', function (Blueprint $table) {
            $table->string('hero_kicker', 180)->nullable()->after('community_id');
            $table->string('hero_heading', 255)->nullable()->after('hero_kicker');
            $table->longText('hero_body')->nullable()->after('hero_heading');
            $table->string('purpose_kicker', 180)->nullable()->after('hero_body');
            $table->string('purpose_heading', 255)->nullable()->after('purpose_kicker');
            $table->longText('purpose_body')->nullable()->after('purpose_heading');
            $table->boolean('purpose_enabled')->default(true)->after('purpose_body');
            $table->json('core_values')->nullable()->after('purpose_enabled');
            $table->string('network_heading', 255)->nullable()->after('core_values');
            $table->longText('network_body')->nullable()->after('network_heading');
            $table->json('network_actions')->nullable()->after('network_body');
        });
    }

    public function down(): void
    {
        Schema::table('community_profile_settings', function (Blueprint $table) {
            $table->dropColumn([
                'hero_kicker', 'hero_heading', 'hero_body',
                'purpose_kicker', 'purpose_heading', 'purpose_body', 'purpose_enabled',
                'core_values', 'network_heading', 'network_body', 'network_actions',
            ]);
        });
    }
};
