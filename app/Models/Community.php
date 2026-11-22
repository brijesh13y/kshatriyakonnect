<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Community extends Model
{
    private const RESERVED_TENANT_SLUGS = [
        'about', 'admin', 'api', 'communities', 'contact', 'directory',
        'login', 'logout', 'matrimony', 'member', 'register', 'services',
        'up', 'verify',
    ];

    protected $fillable = [
        'submitted_by',
        'applicant_name',
        'applicant_email',
        'applicant_phone',
        'reviewed_by',
        'name',
        'slug',
        'tenant_slug',
        'description',
        'logo_path',
        'email',
        'phone',
        'website',
        'headquarters',
        'status',
        'review_note',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Community $community): void {
            // Keep the public community URL and the tenant URL on one canonical slug.
            // The public slug is already unique and is also used by /communities/{community}.
            if ($community->slug) {
                $community->tenant_slug = $community->slug;
                return;
            }

            $baseSlug = Str::slug($community->name) ?: 'community';
            if (in_array($baseSlug, self::RESERVED_TENANT_SLUGS, true)) {
                $baseSlug .= '-community';
            }
            $tenantSlug = $baseSlug;
            $suffix = 2;

            while (static::where('tenant_slug', $tenantSlug)->exists()) {
                $tenantSlug = $baseSlug.'-'.$suffix++;
            }

            $community->slug = $tenantSlug;
            $community->tenant_slug = $tenantSlug;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function matchesTenantPath(string $identifier): bool
    {
        return in_array($identifier, [
            $this->slug,
            $this->tenant_slug,
            Str::slug($this->name),
        ], true);
    }

    public function getLogoUrlAttribute(): string
    {
        if ($this->logo_path && Storage::disk('public')->exists($this->logo_path)) {
            return asset('storage/'.$this->logo_path);
        }

        if ($this->slug === 'kshatriya-mahasabha-lhmyzx') {
            return asset('images/kshatriya-mahasabha-logo.jpg');
        }

        return asset('images/kshatriya-connect-warrior-emblem.png');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CommunityMembership::class);
    }

    public function managerMembership(): HasOne
    {
        return $this->hasOne(CommunityMembership::class)->where('role', 'community_admin');
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->where('status', 'active');
    }

    public function contentItems(): HasMany
    {
        return $this->hasMany(ContentItem::class);
    }

    public function canBeManagedBy(User $user): bool
    {
        return $user->is_admin || $this->memberships()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('role', 'community_admin')
            ->exists();
    }
}
