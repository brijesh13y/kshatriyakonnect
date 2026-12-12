<?php

namespace YourVendor\RazorpayRoute\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityTransfer extends Model
{
    protected $table = 'rr_community_transfers';
    protected $guarded = [];
    protected $casts = [
        'gateway_response' => 'array',
        'reversed_amount' => 'integer',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(CommunityPayment::class, 'community_payment_id');
    }
}