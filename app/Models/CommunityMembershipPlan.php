<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityMembershipPlan extends Model
{
    protected $fillable = ['community_id', 'slug', 'name', 'name_hi', 'amount', 'currency', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }
}
