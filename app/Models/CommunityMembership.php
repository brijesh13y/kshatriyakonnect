<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityMembership extends Model
{
    protected $fillable = [
        'community_id',
        'user_id',
        'status',
        'payment_status',
        'role',
        'district',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function communityRole(): BelongsTo
    {
        return $this->belongsTo(CommunityRole::class, 'role', 'slug');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DocumentRecord::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
