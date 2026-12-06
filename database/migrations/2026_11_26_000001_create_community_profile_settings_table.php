<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('community_profile_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('vision_heading', 180)->default('Our Vision');
            $table->longText('vision_body')->nullable();
            $table->boolean('vision_enabled')->default(true);
            $table->string('mission_heading', 180)->default('Our Mission');
            $table->longText('mission_body')->nullable();
            $table->boolean('mission_enabled')->default(true);
            $table->string('leadership_name', 180)->nullable();
            $table->string('leadership_designation', 180)->nullable();
            $table->string('leadership_title_en', 180)->nullable();
            $table->string('leadership_title_hi', 180)->nullable();
            $table->json('leadership_contacts')->nullable();
            $table->boolean('leadership_enabled')->default(true);
            $table->string('cta_heading', 180)->nullable();
            $table->string('cta_description', 500)->nullable();
            $table->string('cta_button_text', 120)->nullable();
            $table->string('cta_url', 500)->nullable();
            $table->boolean('cta_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_profile_settings');
    }
};
