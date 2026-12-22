<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('rajvansh_clans', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->unique('clan_english');
        });
    }

    public function down(): void
    {
        Schema::table('rajvansh_clans', function (Blueprint $table) {
            $table->dropUnique(['clan_english']);
            $table->dropColumn('is_active');
        });
    }
};
