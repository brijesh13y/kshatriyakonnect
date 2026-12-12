<?php

namespace YourVendor\RazorpayRoute\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityPaymentAccount extends Model
{
    protected $table = 'rr_community_payment_accounts';
    protected $guarded = [];
    protected $casts = [
        'kyc_verified' => 'boolean',
        'route_approved' => 'boolean',
        'onboarding_response' => 'array',
    ];

    public function community(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Community::class, 'community_id');
    }
}
