<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityPayoutRequest extends Model
{
    protected $fillable = [
        'community_id', 'requested_by', 'reviewed_by', 'amount', 'currency',
        'status', 'eligible_through', 'invoice_number', 'payment_method',
        'utr_reference', 'proof_path', 'review_note', 'reviewed_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'eligible_through' => 'datetime',
            'reviewed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function community(): BelongsTo { return $this->belongsTo(Community::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function items(): HasMany { return $this->hasMany(CommunityPayoutRequestItem::class, 'payout_request_id'); }
}
