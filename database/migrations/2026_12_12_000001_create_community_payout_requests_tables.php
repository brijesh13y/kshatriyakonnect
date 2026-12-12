<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('community_payout_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('INR');
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('eligible_through')->nullable();
            $table->string('invoice_number', 64)->unique();
            $table->string('payment_method', 24)->nullable();
            $table->string('utr_reference', 120)->nullable();
            $table->string('proof_path')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['community_id', 'status']);
        });

        Schema::create('community_payout_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payout_request_id')->constrained('community_payout_requests')->cascadeOnDelete();
            $table->unsignedBigInteger('community_payment_id');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
            $table->unique(['payout_request_id', 'community_payment_id'], 'payout_request_payment_unique');
            $table->foreign('community_payment_id')->references('id')->on('rr_community_payments')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_payout_request_items');
        Schema::dropIfExists('community_payout_requests');
    }
};
