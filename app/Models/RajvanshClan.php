<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RajvanshClan extends Model
{
    protected $fillable = [
        'rajvansh',
        'rajvansh_name',
        'rajvansh_name_hi',
        'clan_english',
        'clan_hindi',
        'requires_family_verification',
        'sort_order',
    ];

    protected function casts(): array
    {
        return ['requires_family_verification' => 'boolean'];
    }

    public function memberProfiles(): HasMany
    {
        return $this->hasMany(MemberProfile::class);
    }
}
