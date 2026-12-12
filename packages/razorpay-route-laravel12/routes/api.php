<?php

use Illuminate\Support\Facades\Route;
use YourVendor\RazorpayRoute\Http\Controllers\AdminDashboardController;
use YourVendor\RazorpayRoute\Http\Controllers\CheckoutController;
use YourVendor\RazorpayRoute\Http\Controllers\RefundController;
use YourVendor\RazorpayRoute\Http\Controllers\WebhookController;

Route::prefix('api/razorpay-route')->name('razorpay-route.')->group(function () {
    Route::middleware(['auth'])->group(function () {
        Route::post('/orders', [CheckoutController::class, 'createOrder'])->name('orders.create');
        Route::post('/verify', [CheckoutController::class, 'verify'])->name('verify');
    });

    Route::post('/webhook', WebhookController::class)->name('webhook');
});

Route::middleware(config('razorpay-route.admin_middleware', ['web', 'auth']))
    ->prefix('admin/razorpay-route')
    ->name('razorpay-route.admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::post('/payments/{paymentId}/refund', [RefundController::class, 'store'])->name('refund');
    });
