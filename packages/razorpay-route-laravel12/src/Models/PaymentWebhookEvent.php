<?php

namespace YourVendor\RazorpayRoute\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhookEvent extends Model
{
    protected $table = 'rr_payment_webhook_events';
    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'processed_at' => 'datetime'];
}