<?php

namespace YourVendor\RazorpayRoute\Models;

use App\Models\Community;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CommunityPayment extends Model
{
    protected $table = 'rr_community_payments';
    protected $guarded = [];
    protected $casts = [
        'paid_at' => 'datetime',
        'subscription_starts_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'gateway_response' => 'array',
    ];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class, 'community_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function communityAccount(): BelongsTo
    {
        return $this->belongsTo(CommunityPaymentAccount::class, 'community_id', 'community_id');
    }

    public function transfer(): HasOne
    {
        return $this->hasOne(CommunityTransfer::class);
    }
}
