<?php

return [
    'enabled' => (bool) env('RAZORPAY_ROUTE_ENABLED', false),
    'mode' => env('RAZORPAY_ROUTE_MODE', 'test'),
    'key_id' => env('RAZORPAY_ROUTE_KEY_ID'),
    'key_secret' => env('RAZORPAY_ROUTE_KEY_SECRET'),
    'webhook_secret' => env('RAZORPAY_ROUTE_WEBHOOK_SECRET'),
    'base_url' => env('RAZORPAY_ROUTE_BASE_URL', 'https://api.razorpay.com/v1'),
    'currency' => env('RAZORPAY_ROUTE_CURRENCY', 'INR'),
    'platform_percent' => (int) env('RAZORPAY_ROUTE_PLATFORM_PERCENT', 20),
    'community_percent' => (int) env('RAZORPAY_ROUTE_COMMUNITY_PERCENT', 80),
    'auto_transfer' => (bool) env('RAZORPAY_ROUTE_AUTO_TRANSFER', true),
    'webhook_path' => env('RAZORPAY_ROUTE_WEBHOOK_PATH', 'razorpay/route/webhook'),
    'admin_middleware' => array_filter(explode(',', env('RAZORPAY_ROUTE_ADMIN_MIDDLEWARE', 'web,auth,admin'))),
    'queue' => env('RAZORPAY_ROUTE_QUEUE', 'default'),
    'connect_timeout' => 10,
    'timeout' => 30,
    'minimum_order_paise' => 100,
    'transfer_notes_prefix' => 'community_subscription',
];
