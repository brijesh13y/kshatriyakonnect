<?php

namespace YourVendor\RazorpayRoute\Services;

class SignatureService
{
    public function verifyCheckout(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('razorpay-route.key_secret');
        if ($secret === '') return false;

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $secret);
        return hash_equals($expected, $signature);
    }

    public function verifyWebhook(string $rawBody, string $signature): bool
    {
        $secret = (string) config('razorpay-route.webhook_secret');
        if ($secret === '') return false;

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }
}