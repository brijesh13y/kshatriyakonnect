<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGatewaySetting extends Model
{
    protected $fillable = [
        'gateway', 'enabled', 'mode', 'key_id', 'key_secret', 'webhook_secret',
        'platform_percent', 'community_percent', 'auto_transfer', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'auto_transfer' => 'boolean',
            'key_secret' => 'encrypted',
            'webhook_secret' => 'encrypted',
        ];
    }
}
