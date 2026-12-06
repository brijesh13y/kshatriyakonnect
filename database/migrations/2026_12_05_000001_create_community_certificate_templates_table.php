<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('community_certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('name', 180);
            $table->string('background_path')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('title_en', 180);
            $table->string('title_hi', 180)->nullable();
            $table->string('motto', 500)->nullable();
            $table->string('subtitle', 500)->nullable();
            $table->text('footer_text')->nullable();
            $table->string('issuer_name', 180)->nullable();
            $table->string('issuer_title', 180)->nullable();
            $table->json('issuer_contacts')->nullable();
            $table->string('primary_color', 20)->default('#641b19');
            $table->string('secondary_color', 20)->default('#8e211b');
            $table->string('accent_color', 20)->default('#d9a338');
            $table->boolean('show_recipient_photo')->default(true);
            $table->boolean('show_father_name')->default(true);
            $table->boolean('show_member_id')->default(true);
            $table->boolean('show_contact')->default(true);
            $table->boolean('show_address')->default(true);
            $table->boolean('show_qr')->default(true);
            $table->boolean('show_acceptance')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_certificate_templates');
    }
};
