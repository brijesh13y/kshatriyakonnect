<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityApplicationPayment extends Model
{
    protected $fillable = [
        'community_id', 'amount', 'currency', 'gateway', 'status',
        'payment_token', 'gateway_order_id', 'gateway_payment_id',
        'gateway_payload', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'gateway_payload' => 'array', 'paid_at' => 'datetime'];
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }
}
