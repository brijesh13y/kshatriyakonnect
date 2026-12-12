<?php

namespace YourVendor\RazorpayRoute\Tests\Feature;

use Orchestra\Testbench\TestCase;
use YourVendor\RazorpayRoute\Services\SignatureService;

class SignatureServiceTest extends TestCase
{
    public function test_checkout_signature_verification(): void
    {
        config(['razorpay-route.key_secret' => 'test_secret']);
        $sig = hash_hmac('sha256', 'order_123|pay_123', 'test_secret');
        $this->assertTrue(app(SignatureService::class)->verifyCheckout('order_123', 'pay_123', $sig));
        $this->assertFalse(app(SignatureService::class)->verifyCheckout('order_123', 'pay_123', 'wrong'));
    }

    public function test_webhook_signature_verification(): void
    {
        config(['razorpay-route.webhook_secret' => 'webhook_secret']);
        $body = '{"event":"payment.captured"}';
        $sig = hash_hmac('sha256', $body, 'webhook_secret');
        $this->assertTrue(app(SignatureService::class)->verifyWebhook($body, $sig));
        $this->assertFalse(app(SignatureService::class)->verifyWebhook($body.' ', $sig));
    }
}