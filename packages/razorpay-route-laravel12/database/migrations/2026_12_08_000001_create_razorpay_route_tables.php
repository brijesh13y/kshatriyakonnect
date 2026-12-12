<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rr_community_payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('community_id')->unique();
            $table->string('razorpay_account_id')->nullable()->unique();
            $table->string('account_status')->default('pending');
            $table->boolean('kyc_verified')->default(false);
            $table->boolean('route_approved')->default(false);
            $table->json('onboarding_response')->nullable();
            $table->timestamps();
        });

        Schema::create('rr_community_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('transaction_uuid')->unique();
            $table->unsignedBigInteger('payment_transaction_id')->nullable()->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('community_id');
            $table->unsignedBigInteger('subscription_plan_id')->nullable();
            $table->string('razorpay_order_id')->unique();
            $table->string('razorpay_payment_id')->nullable()->unique();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('platform_amount');
            $table->unsignedBigInteger('community_amount');
            $table->string('currency', 3)->default('INR');
            $table->string('payment_status')->default('created');
            $table->string('transfer_status')->default('pending');
            $table->unsignedBigInteger('refunded_amount')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('subscription_starts_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
            $table->index(['community_id', 'payment_status']);
            $table->index(['user_id', 'payment_status']);
        });

        Schema::create('rr_community_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_payment_id')->unique()
                ->constrained('rr_community_payments')->cascadeOnDelete();
            $table->string('razorpay_transfer_id')->nullable()->unique();
            $table->string('razorpay_account_id');
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('reversed_amount')->default(0);
            $table->string('status')->default('pending');
            $table->json('gateway_response')->nullable();
            $table->timestamps();
        });

        Schema::create('rr_payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event_type');
            $table->json('payload');
            $table->string('processing_status')->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('rr_payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_payment_id')
                ->constrained('rr_community_payments');
            $table->string('razorpay_refund_id')->nullable()->unique();
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('created');
            $table->json('gateway_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rr_payment_refunds');
        Schema::dropIfExists('rr_payment_webhook_events');
        Schema::dropIfExists('rr_community_transfers');
        Schema::dropIfExists('rr_community_payments');
        Schema::dropIfExists('rr_community_payment_accounts');
    }
};
