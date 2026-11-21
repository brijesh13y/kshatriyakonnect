<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rajvansh_clans', function (Blueprint $table) {
            $table->id();
            $table->string('rajvansh', 32);
            $table->string('rajvansh_name', 100);
            $table->string('rajvansh_name_hi', 100);
            $table->string('clan_english', 120);
            $table->string('clan_hindi', 120);
            $table->boolean('requires_family_verification')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['rajvansh', 'clan_english']);
            $table->index(['rajvansh', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rajvansh_clans');
    }
};
