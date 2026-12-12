<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payment_gateway_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('gateway')->default('razorpay_route')->unique();
            $table->boolean('enabled')->default(false);
            $table->string('mode', 12)->default('test');
            $table->string('key_id')->nullable();
            $table->text('key_secret')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->unsignedTinyInteger('platform_percent')->default(20);
            $table->unsignedTinyInteger('community_percent')->default(80);
            $table->boolean('auto_transfer')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_settings');
    }
};
