<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityRole extends Model
{
    protected $fillable = [
        'name',
        'name_hi',
        'slug',
        'description',
        'is_system',
        'is_assignable',
        'is_active',
        'requires_district',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_assignable' => 'boolean',
            'is_active' => 'boolean',
            'requires_district' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CommunityMembership::class, 'role', 'slug');
    }
}
