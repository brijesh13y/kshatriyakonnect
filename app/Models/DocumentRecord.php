<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRecord extends Model
{
    protected $primaryKey = 'document_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'document_id',
        'member_id',
        'user_id',
        'community_id',
        'community_membership_id',
        'appointment_id',
        'document_type',
        'letter_number',
        'document_title_en',
        'document_title_hi',
        'member_name',
        'community_name',
        'role_slug',
        'role_title',
        'district',
        'file_storage_key',
        'file_hash_sha256',
        'document_version',
        'template_version',
        'signature_status',
        'document_status',
        'issued_at',
        'signed_at',
        'created_by',
        'approved_by',
        'is_latest_version',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'signed_at' => 'datetime',
            'is_latest_version' => 'boolean',
            'template_version' => 'integer',
        ];
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(CommunityMembership::class, 'community_membership_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
