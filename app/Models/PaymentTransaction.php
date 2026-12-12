<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use YourVendor\RazorpayRoute\Models\CommunityPayment;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'user_id', 'community_id', 'community_membership_id', 'amount', 'currency',
        'gateway', 'status', 'gateway_order_id', 'gateway_payment_id',
        'gateway_payload', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'gateway_payload' => 'array', 'paid_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function community(): BelongsTo { return $this->belongsTo(Community::class); }
    public function membership(): BelongsTo { return $this->belongsTo(CommunityMembership::class, 'community_membership_id'); }
    public function communityPayment(): HasOne { return $this->hasOne(CommunityPayment::class, 'payment_transaction_id'); }
}
