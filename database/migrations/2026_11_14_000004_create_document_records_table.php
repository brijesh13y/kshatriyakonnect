<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_records', function (Blueprint $table) {
            $table->uuid('document_id')->primary();
            $table->string('member_id', 40)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('community_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('community_membership_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('appointment_id')->nullable();
            $table->string('document_type', 32);
            $table->string('letter_number', 80)->unique();
            $table->string('document_title_en', 180);
            $table->string('document_title_hi', 180);
            $table->string('member_name', 160);
            $table->string('community_name', 160);
            $table->string('role_slug', 64);
            $table->string('role_title', 100);
            $table->string('district', 100)->nullable();
            $table->text('file_storage_key')->nullable();
            $table->char('file_hash_sha256', 64)->nullable();
            $table->unsignedInteger('document_version')->default(1);
            $table->string('signature_status', 16)->default('Pending');
            $table->string('document_status', 16)->default('Draft');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_latest_version')->default(true);
            $table->timestamps();

            $table->index(['community_membership_id', 'is_latest_version']);
            $table->index(['user_id', 'document_status', 'is_latest_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_records');
    }
};
