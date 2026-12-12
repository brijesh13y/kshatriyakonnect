<?php

namespace YourVendor\RazorpayRoute\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentRefund extends Model
{
    protected $table = 'rr_payment_refunds';
    protected $guarded = [];
    protected $casts = ['gateway_response' => 'array'];
}