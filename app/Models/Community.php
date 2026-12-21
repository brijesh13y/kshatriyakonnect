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
        'translations',
        'logo_path',
        'email',
        'phone',
        'website',
        'headquarters',
        'status',
        'review_note',
        'reviewed_at',
        'verification_confirmed',
        'verification_confirmed_at',
        'verification_confirmed_by',
        'portal_percent',
        'community_percent',
        'payout_frequency',
        'settlement_hold_business_days',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'verification_confirmed' => 'boolean',
            'verification_confirmed_at' => 'datetime',
            'translations' => 'array',
            'portal_percent' => 'integer',
            'community_percent' => 'integer',
            'settlement_hold_business_days' => 'integer',
        ];
    }

    public function translated(string $field, string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        return data_get($this->translations, $locale.'.'.$field) ?: $this->{$field};
    }

    public function acronym(): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $acronym = collect($words)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');

        return $acronym !== '' ? $acronym : 'KC';
    }

    public function memberIdFor(int $userId): string
    {
        return $this->acronym().'-'.now()->format('Y').'-'.str_pad((string) $userId, 6, '0', STR_PAD_LEFT);
    }

    public function getNameHiAttribute(): ?string
    {
        return data_get($this->translations, 'hi.name');
    }

    public function getDescriptionHiAttribute(): ?string
    {
        return data_get($this->translations, 'hi.description');
    }

    protected static function booted(): void
    {
        static::created(function (Community $community): void {
            $community->membershipPlans()->createMany([
                ['slug' => 'general', 'name' => 'General Membership', 'name_hi' => 'सामान्य सदस्यता', 'amount' => 100, 'currency' => 'INR', 'sort_order' => 1],
                ['slug' => 'lifetime', 'name' => 'Lifetime Membership', 'name_hi' => 'आजीवन सदस्यता', 'amount' => 1000, 'currency' => 'INR', 'sort_order' => 2],
            ]);
        });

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

    public function verificationConfirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verification_confirmed_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CommunityMembership::class);
    }

    public function applicationPayments(): HasMany
    {
        return $this->hasMany(CommunityApplicationPayment::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function membershipPlans(): HasMany
    {
        return $this->hasMany(CommunityMembershipPlan::class)->orderBy('sort_order');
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

    public function profileSettings(): HasOne
    {
        return $this->hasOne(CommunityProfileSetting::class);
    }

    public function certificateTemplate(): HasOne
    {
        return $this->hasOne(CommunityCertificateTemplate::class);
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
