<?php

// Backwards-compatible configuration for the existing Razorpay payment package.
// Community settlements are manual; Route transfers are intentionally disabled.
return [
    'enabled' => (bool) env('RAZORPAY_ENABLED', true),
    'mode' => env('RAZORPAY_MODE', 'test'),
    'key_id' => env('RAZORPAY_KEY_ID', env('RAZORPAY_ROUTE_KEY_ID')),
    'key_secret' => env('RAZORPAY_KEY_SECRET', env('RAZORPAY_ROUTE_KEY_SECRET')),
    'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', env('RAZORPAY_ROUTE_WEBHOOK_SECRET')),
    'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
    'currency' => env('RAZORPAY_CURRENCY', 'INR'),
    'platform_percent' => 0,
    'community_percent' => 100,
    'auto_transfer' => false,
    'webhook_path' => env('RAZORPAY_WEBHOOK_PATH', 'razorpay/route/webhook'),
    'admin_middleware' => ['web', 'auth', 'admin'],
    'queue' => env('QUEUE_CONNECTION', 'database'),
    'connect_timeout' => 10,
    'timeout' => 30,
    'minimum_order_paise' => 100,
    'transfer_notes_prefix' => 'manual_community_payout',
];
