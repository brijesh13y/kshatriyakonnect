<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityApplicationPayment;
use App\Models\CommunityMembership;
use App\Models\CommunityRole;
use App\Models\CommunityProfileSetting;
use App\Models\ContentItem;
use App\Models\DocumentRecord;
use App\Models\PaymentTransaction;
use App\Models\CommunityMembershipPlan;
use App\Models\User;
use App\Services\CommunityRoleCertificateService;
use App\Support\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CommunityController extends Controller
{
    public function tenantHome(Request $request, string $tenant)
    {
        return $this->show($request, $this->resolvedTenant($request, $tenant));
    }

    public function tenantPages(Request $request, string $tenant)
    {
        return $this->pages($this->resolvedTenant($request, $tenant));
    }

    public function tenantPage(Request $request, string $tenant, string $slug)
    {
        return $this->page($this->resolvedTenant($request, $tenant), $slug);
    }

    public function tenantJoin(Request $request, string $tenant)
    {
        return $this->join($request, $this->resolvedTenant($request, $tenant));
    }

    public function tenantManage(Request $request, string $tenant)
    {
        return $this->manage($request, $this->resolvedTenant($request, $tenant));
    }

    public function tenantGovernmentDocument(Request $request, string $tenant, User $user)
    {
        return $this->governmentDocument($request, $this->resolvedTenant($request, $tenant), $user);
    }

    public function governmentDocument(Request $request, Community $community, User $user)
    {
        $this->authorizeManager($request, $community);
        $membership = $community->memberships()->where('user_id', $user->id)->firstOrFail();
        $path = $membership->user->profile?->government_id_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Disposition' => 'inline; filename="'.$user->id.'-government-id"',
        ]);
    }

    public function tenantEditSettings(Request $request, string $tenant)
    {
        return $this->editSettings($request, $this->resolvedTenant($request, $tenant));
    }

    public function tenantUpdateSettings(Request $request, string $tenant, RichTextSanitizer $richTextSanitizer)
    {
        return $this->updateSettings($request, $this->resolvedTenant($request, $tenant), $richTextSanitizer);
    }

    public function tenantUpdateMembership(
        Request $request,
        string $tenant,
        User $user,
        CommunityRoleCertificateService $certificateService,
    )
    {
        return $this->updateMembership(
            $request,
            $this->resolvedTenant($request, $tenant),
            $user,
            $certificateService,
        );
    }

    public function index()
    {
        $communities = Community::query()
            ->where('status', 'approved')
            ->withCount('activeMemberships')
            ->orderBy('name')
            ->paginate(12);

        return view('communities.index', compact('communities'));
    }

    public function show(Request $request, Community $community)
    {
        // Always render the latest administrator changes, including the related
        // landing/profile settings, instead of relying on the route-bound model's
        // already-loaded relationship state.
        $community = $community->fresh(['profileSettings', 'certificateTemplate']);
        abort_unless($community, 404);
        abort_unless($community->status === 'approved', 404);
        $community->loadCount('activeMemberships');
        $hasHierarchy = Schema::hasColumn('content_items', 'parent_id');
        $profileItemsQuery = $community->contentItems()
            ->published()
            ->whereIn('module', ContentItem::COMMUNITY_PROFILE_MODULES);
        if ($hasHierarchy) {
            $profileItemsQuery
                ->with('parent:id,title,translations')
                ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END');
        }
        $profileItems = $profileItemsQuery
            ->get()
            ->sortBy(fn (ContentItem $item) => $item->localizedTitle())
            ->groupBy('module');
        $websiteItemsByModule = $community->contentItems()
            ->published()
            ->whereNotIn('module', ContentItem::COMMUNITY_PROFILE_MODULES)
            ->latest('published_at')
            ->limit(30)
            ->get()
            ->groupBy('module');
        $websiteItems = collect(ContentItem::COMMUNITY_RESOURCE_MODULES)
            ->filter(fn ($module) => $websiteItemsByModule->has($module))
            ->mapWithKeys(fn ($module) => [$module => $websiteItemsByModule->get($module)]);
        $membership = $request->user()
            ? $community->memberships()->where('user_id', $request->user()->id)->first()
            : null;

        $profileSettings = $community->profileSettings;
        if (!$profileSettings) {
            $profileSettings = new CommunityProfileSetting(CommunityProfileSetting::defaults());
        }

        return view('communities.show', compact('community', 'hasHierarchy', 'membership', 'profileItems', 'websiteItems', 'profileSettings'));
    }

    public function page(Community $community, string $slug)
    {
        abort_unless($community->status === 'approved', 404);
        $page = $community->contentItems()
            ->published()
            ->where('module', 'pages')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('communities.page', compact('community', 'page'));
    }

    public function pages(Community $community)
    {
        abort_unless($community->status === 'approved', 404);
        $pages = $community->contentItems()
            ->published()
            ->where('module', 'pages')
            ->latest('published_at')
            ->paginate(12);

        return view('communities.pages', compact('community', 'pages'));
    }

    public function apply()
    {
        return view('communities.apply');
    }

    public function store(Request $request, RichTextSanitizer $richTextSanitizer)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'description' => 'required|string|max:10000',
            'applicant_name' => 'required|string|max:160',
            'applicant_email' => 'required|email:rfc|max:255',
            'applicant_phone' => 'required|string|max:20',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'email' => 'nullable|email:rfc|max:255',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'headquarters' => 'nullable|string|max:180',
        ]);

        $data['description'] = $richTextSanitizer->sanitize($data['description']);
        $logoPath = null;
        $community = null;
        try {
            DB::transaction(function () use ($request, $data, &$logoPath, &$community) {
                if ($request->hasFile('logo')) {
                    $logoPath = $request->file('logo')->storePublicly('community-logos', 'public');
                    if (!$logoPath) {
                        throw ValidationException::withMessages([
                            'logo' => 'The community logo could not be saved. Please try again.',
                        ]);
                    }
                }

                $community = Community::create([
                    'submitted_by' => $request->user()?->id,
                    'applicant_name' => $data['applicant_name'],
                    'applicant_email' => $data['applicant_email'],
                    'applicant_phone' => $data['applicant_phone'],
                    'name' => $data['name'],
                    'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)),
                    'description' => $data['description'],
                    'logo_path' => $logoPath,
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'website' => $data['website'] ?? null,
                    'headquarters' => $data['headquarters'] ?? null,
                    'status' => 'pending',
                ]);

                CommunityApplicationPayment::create([
                    'community_id' => $community->id,
                    'amount' => (float) config('community.onboarding_fee', 1000),
                    'currency' => 'INR',
                    'gateway' => 'test',
                    'status' => 'pending',
                    'payment_token' => Str::random(64),
                    'gateway_order_id' => 'COMM-'.Str::upper(Str::random(16)),
                ]);
            });
        } catch (Throwable $exception) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            throw $exception;
        }

        $payment = $community->applicationPayments()->latest()->firstOrFail();

        return redirect()->route('communities.application-payment.show', ['token' => $payment->payment_token]);
    }

    public function join(Request $request, Community $community)
    {
        abort_unless($community->status === 'approved', 404);
        $user = $request->user();
        $membership = $community->memberships()->where('user_id', $user->id)->first();

        if ($membership && $membership->status !== 'rejected') {
            return back()->with('success', __('site.feedback.already_member', [
                'status' => __('site.common.'.$membership->status),
            ]));
        }

        $community->memberships()->updateOrCreate(
            ['user_id' => $user->id],
            ['status' => 'pending', 'role' => 'member', 'district' => null, 'approved_by' => null, 'approved_at' => null],
        );

        return back()->with('success', __('site.feedback.join_sent'));
    }

    public function manage(Request $request, Community $community)
    {
        $this->authorizeManager($request, $community);

        $memberships = $community->memberships()
            ->with(['user.profile', 'communityRole'])
            ->when($request->filled('member_search'), function ($query) use ($request): void {
                $term = trim((string) $request->input('member_search'));
                $query->whereHas('user', function ($userQuery) use ($term): void {
                    $userQuery->where(function ($search) use ($term): void {
                        $search->where('name', 'like', '%'.$term.'%')
                            ->orWhere('email', 'like', '%'.$term.'%')
                            ->orWhere('mobile', 'like', '%'.$term.'%');
                    });
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(10, ['*'], 'members_page')
            ->withQueryString();
        $pending = $community->memberships()->where('status', 'pending')->count();
        $active = $community->memberships()->where('status', 'active')->count();
        $roles = CommunityRole::where('is_active', true)
            ->where('is_assignable', true)
            ->orderBy('name')
            ->get();
        $profileModuleCounts = $community->contentItems()
            ->whereIn('module', ContentItem::COMMUNITY_PROFILE_MODULES)
            ->selectRaw('module, count(*) as total')
            ->groupBy('module')
            ->pluck('total', 'module');

        $paymentSummary = [
            'total_members' => $community->memberships()->count(),
            'paid_members' => $community->memberships()->where('payment_status', 'paid')->count(),
            'pending_members' => $community->memberships()->where('payment_status', 'pending')->count(),
            'paid_payments' => $community->paymentTransactions()->where('status', 'paid')->count(),
            'total_received' => (float) $community->paymentTransactions()->where('status', 'paid')->sum('amount'),
        ];
        $paymentDetails = $community->paymentTransactions()
            ->with('user:id,name,email')
            ->when($request->filled('payment_search'), function ($query) use ($request): void {
                $term = trim((string) $request->input('payment_search'));
                $query->where(function ($search) use ($term): void {
                    $search->where('gateway_payment_id', 'like', '%'.$term.'%')
                        ->orWhere('gateway_order_id', 'like', '%'.$term.'%')
                        ->orWhere('status', 'like', '%'.$term.'%')
                        ->orWhereHas('user', function ($userQuery) use ($term): void {
                            $userQuery->where('name', 'like', '%'.$term.'%')
                                ->orWhere('email', 'like', '%'.$term.'%');
                        });
                });
            })
            ->latest('paid_at')
            ->paginate(10, ['*'], 'payments_page')
            ->withQueryString();

        return view('communities.manage', compact('community', 'memberships', 'pending', 'active', 'roles', 'profileModuleCounts', 'paymentSummary', 'paymentDetails'));
    }

    public function editSettings(Request $request, Community $community)
    {
        $this->authorizeManager($request, $community);

        $profileSettings = $community->profileSettings;
        if (!$profileSettings) {
            $profileSettings = new CommunityProfileSetting(CommunityProfileSetting::defaults());
        }

        $membershipPlans = $community->membershipPlans()->get();
        return view('communities.settings', compact('community', 'profileSettings', 'membershipPlans'));
    }

    public function updateSettings(Request $request, Community $community, RichTextSanitizer $richTextSanitizer)
    {
        $this->authorizeManager($request, $community);
        $isHindi = app()->getLocale() === 'hi';
        $englishText = fn (string $type, int $max) => $isHindi ? "sometimes|nullable|{$type}|max:{$max}" : "sometimes|required|{$type}|max:{$max}";
        // Hindi translations are optional per section; an empty Hindi value
        // falls back to the English content until it is translated.
        $hindiText = fn (string $type, int $max) => "sometimes|nullable|{$type}|max:{$max}";
        $data = $request->validate([
            'name' => $isHindi ? 'nullable|string|max:160' : 'required|string|max:160',
            'description' => $isHindi ? 'nullable|string|max:5000' : 'required|string|max:5000',
            'name_hi' => $isHindi ? 'required|string|max:160' : 'nullable|string|max:160',
            'description_hi' => $isHindi ? 'required|string|max:5000' : 'nullable|string|max:5000',
            'email' => 'nullable|email:rfc|max:255',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'headquarters' => 'nullable|string|max:180',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'hero_kicker' => $englishText('string', 180),
            'hero_kicker_hi' => $hindiText('string', 180),
            'hero_heading' => $englishText('string', 255),
            'hero_heading_hi' => $hindiText('string', 255),
            'hero_body' => 'sometimes|nullable|string|max:10000',
            'hero_body_hi' => 'sometimes|nullable|string|max:10000',
            'purpose_kicker' => $englishText('string', 180),
            'purpose_kicker_hi' => $hindiText('string', 180),
            'purpose_heading' => $englishText('string', 255),
            'purpose_heading_hi' => $hindiText('string', 255),
            'purpose_body' => 'sometimes|nullable|string|max:10000',
            'purpose_body_hi' => 'sometimes|nullable|string|max:10000',
            'purpose_enabled' => 'nullable|boolean',
            'vision_heading' => $englishText('string', 180),
            'vision_heading_hi' => $hindiText('string', 180),
            'vision_body' => $englishText('string', 20000),
            'vision_body_hi' => $hindiText('string', 20000),
            'vision_enabled' => 'nullable|boolean',
            'mission_heading' => $englishText('string', 180),
            'mission_heading_hi' => $hindiText('string', 180),
            'mission_body' => $englishText('string', 20000),
            'mission_body_hi' => $hindiText('string', 20000),
            'mission_enabled' => 'nullable|boolean',
            'leadership_name' => 'sometimes|required|string|max:180',
            'leadership_designation' => 'sometimes|required|string|max:180',
            'leadership_title_en' => $englishText('string', 180),
            'leadership_title_hi' => $hindiText('string', 180),
            'leadership_contacts' => 'sometimes|required|array|min:1|max:5',
            'leadership_contacts.*' => 'sometimes|required|string|max:30',
            'leadership_enabled' => 'nullable|boolean',
            'cta_heading' => $englishText('string', 180),
            'cta_heading_hi' => $hindiText('string', 180),
            'cta_description' => $englishText('string', 500),
            'cta_description_hi' => $hindiText('string', 500),
            'cta_button_text' => $englishText('string', 120),
            'cta_button_text_hi' => $hindiText('string', 120),
            'cta_url' => 'sometimes|nullable|url|max:500',
            'cta_enabled' => 'nullable|boolean',
            'portal_percent' => 'nullable|integer|min:0|max:100',
            'community_percent' => 'nullable|integer|min:0|max:100',
            'payout_frequency' => 'nullable|in:daily,weekly,monthly',
            'plans' => 'nullable|array',
            'plans.general.amount' => 'required_with:plans|integer|min:1|max:10000000',
            'plans.annual.amount' => 'required_with:plans|integer|min:1|max:10000000',
            'plans.lifetime.amount' => 'required_with:plans|integer|min:1|max:10000000',
        ]);
        if (!$request->user()->is_admin) {
            unset($data['portal_percent'], $data['community_percent']);
        }
        if ($request->has('portal_percent') || $request->has('community_percent')) {
            abort_unless($request->integer('portal_percent') + $request->integer('community_percent') === 100, 422, 'Portal and community percentages must total 100.');
        }
        if (array_key_exists('description', $data)) {
            $data['description'] = $richTextSanitizer->sanitize($data['description']);
        }
        if (array_key_exists('description_hi', $data)) {
            $data['description_hi'] = $richTextSanitizer->sanitize($data['description_hi'] ?? '');
        }
        $communityTranslations = $community->translations ?? [];
        $existingCommunityHindi = $communityTranslations['hi'] ?? [];
        $communityTranslations['hi'] = array_filter([
            'name' => $data['name_hi'] ?? ($existingCommunityHindi['name'] ?? null),
            'description' => $data['description_hi'] ?? ($existingCommunityHindi['description'] ?? null),
        ], fn ($value) => filled($value));
        $data['translations'] = $communityTranslations;
        unset($data['name_hi'], $data['description_hi']);

        $currentProfile = array_merge(
            CommunityProfileSetting::defaults(),
            $community->profileSettings?->toArray() ?? [],
        );
        $profileFormSubmitted = $request->hasAny(['hero_kicker', 'hero_kicker_hi', 'purpose_heading', 'purpose_heading_hi', 'vision_heading', 'vision_heading_hi', 'mission_heading', 'mission_heading_hi', 'leadership_name', 'leadership_title_en', 'leadership_title_hi', 'cta_heading', 'cta_heading_hi']);
        $profileData = [
            'hero_kicker' => $data['hero_kicker'] ?? $currentProfile['hero_kicker'],
            'hero_kicker_hi' => $data['hero_kicker_hi'] ?? ($currentProfile['hero_kicker_hi'] ?? null),
            'hero_heading' => $data['hero_heading'] ?? $currentProfile['hero_heading'],
            'hero_heading_hi' => $data['hero_heading_hi'] ?? ($currentProfile['hero_heading_hi'] ?? null),
            'hero_body' => array_key_exists('hero_body', $data) ? $richTextSanitizer->sanitize($data['hero_body'] ?? '') : $currentProfile['hero_body'],
            'hero_body_hi' => array_key_exists('hero_body_hi', $data) ? $richTextSanitizer->sanitize($data['hero_body_hi'] ?? '') : ($currentProfile['hero_body_hi'] ?? null),
            'purpose_kicker' => $data['purpose_kicker'] ?? $currentProfile['purpose_kicker'],
            'purpose_kicker_hi' => $data['purpose_kicker_hi'] ?? ($currentProfile['purpose_kicker_hi'] ?? null),
            'purpose_heading' => $data['purpose_heading'] ?? $currentProfile['purpose_heading'],
            'purpose_heading_hi' => $data['purpose_heading_hi'] ?? ($currentProfile['purpose_heading_hi'] ?? null),
            'purpose_body' => array_key_exists('purpose_body', $data) ? $richTextSanitizer->sanitize($data['purpose_body'] ?? '') : $currentProfile['purpose_body'],
            'purpose_body_hi' => array_key_exists('purpose_body_hi', $data) ? $richTextSanitizer->sanitize($data['purpose_body_hi'] ?? '') : ($currentProfile['purpose_body_hi'] ?? null),
            'purpose_enabled' => $profileFormSubmitted ? $request->boolean('purpose_enabled') : $currentProfile['purpose_enabled'],
            'vision_heading' => $data['vision_heading'] ?? $currentProfile['vision_heading'],
            'vision_heading_hi' => $data['vision_heading_hi'] ?? ($currentProfile['vision_heading_hi'] ?? null),
            'vision_body' => $richTextSanitizer->sanitize($data['vision_body'] ?? $currentProfile['vision_body']),
            'vision_body_hi' => array_key_exists('vision_body_hi', $data) ? $richTextSanitizer->sanitize($data['vision_body_hi'] ?? '') : ($currentProfile['vision_body_hi'] ?? null),
            'vision_enabled' => $profileFormSubmitted ? $request->boolean('vision_enabled') : $currentProfile['vision_enabled'],
            'mission_heading' => $data['mission_heading'] ?? $currentProfile['mission_heading'],
            'mission_heading_hi' => $data['mission_heading_hi'] ?? ($currentProfile['mission_heading_hi'] ?? null),
            'mission_body' => $richTextSanitizer->sanitize($data['mission_body'] ?? $currentProfile['mission_body']),
            'mission_body_hi' => array_key_exists('mission_body_hi', $data) ? $richTextSanitizer->sanitize($data['mission_body_hi'] ?? '') : ($currentProfile['mission_body_hi'] ?? null),
            'mission_enabled' => $profileFormSubmitted ? $request->boolean('mission_enabled') : $currentProfile['mission_enabled'],
            'leadership_name' => $data['leadership_name'] ?? $currentProfile['leadership_name'],
            'leadership_designation' => $data['leadership_designation'] ?? $currentProfile['leadership_designation'],
            'leadership_title_en' => $data['leadership_title_en'] ?? $currentProfile['leadership_title_en'],
            'leadership_title_hi' => $data['leadership_title_hi'] ?? $currentProfile['leadership_title_hi'],
            'leadership_contacts' => array_values(array_filter(array_map('trim', $data['leadership_contacts'] ?? $currentProfile['leadership_contacts']))),
            'leadership_enabled' => $profileFormSubmitted ? $request->boolean('leadership_enabled') : $currentProfile['leadership_enabled'],
            'cta_heading' => $data['cta_heading'] ?? $currentProfile['cta_heading'],
            'cta_heading_hi' => $data['cta_heading_hi'] ?? ($currentProfile['cta_heading_hi'] ?? null),
            'cta_description' => $data['cta_description'] ?? $currentProfile['cta_description'],
            'cta_description_hi' => $data['cta_description_hi'] ?? ($currentProfile['cta_description_hi'] ?? null),
            'cta_button_text' => $data['cta_button_text'] ?? $currentProfile['cta_button_text'],
            'cta_button_text_hi' => $data['cta_button_text_hi'] ?? ($currentProfile['cta_button_text_hi'] ?? null),
            'cta_url' => array_key_exists('cta_url', $data) ? $data['cta_url'] : $currentProfile['cta_url'],
            'cta_enabled' => $profileFormSubmitted ? $request->boolean('cta_enabled') : $currentProfile['cta_enabled'],
        ];
        $profileTranslations = $currentProfile['translations'] ?? [];
        $existingProfileHindi = $profileTranslations['hi'] ?? [];
        $profileTranslations['hi'] = array_filter([
            'hero_kicker' => $data['hero_kicker_hi'] ?? ($existingProfileHindi['hero_kicker'] ?? null),
            'hero_heading' => $data['hero_heading_hi'] ?? ($existingProfileHindi['hero_heading'] ?? null),
            'hero_body' => array_key_exists('hero_body_hi', $data) ? $richTextSanitizer->sanitize($data['hero_body_hi'] ?? '') : ($existingProfileHindi['hero_body'] ?? null),
            'purpose_kicker' => $data['purpose_kicker_hi'] ?? ($existingProfileHindi['purpose_kicker'] ?? null),
            'purpose_heading' => $data['purpose_heading_hi'] ?? ($existingProfileHindi['purpose_heading'] ?? null),
            'purpose_body' => array_key_exists('purpose_body_hi', $data) ? $richTextSanitizer->sanitize($data['purpose_body_hi'] ?? '') : ($existingProfileHindi['purpose_body'] ?? null),
            'vision_heading' => $data['vision_heading_hi'] ?? ($existingProfileHindi['vision_heading'] ?? null),
            'vision_body' => array_key_exists('vision_body_hi', $data) ? $richTextSanitizer->sanitize($data['vision_body_hi'] ?? '') : ($existingProfileHindi['vision_body'] ?? null),
            'mission_heading' => $data['mission_heading_hi'] ?? ($existingProfileHindi['mission_heading'] ?? null),
            'mission_body' => array_key_exists('mission_body_hi', $data) ? $richTextSanitizer->sanitize($data['mission_body_hi'] ?? '') : ($existingProfileHindi['mission_body'] ?? null),
            'cta_heading' => $data['cta_heading_hi'] ?? ($existingProfileHindi['cta_heading'] ?? null),
            'cta_description' => $data['cta_description_hi'] ?? ($existingProfileHindi['cta_description'] ?? null),
            'cta_button_text' => $data['cta_button_text_hi'] ?? ($existingProfileHindi['cta_button_text'] ?? null),
        ], fn ($value) => filled($value));
        $profileData['translations'] = $profileTranslations;
        foreach (['hero_kicker_hi', 'hero_heading_hi', 'hero_body_hi', 'purpose_kicker_hi', 'purpose_heading_hi', 'purpose_body_hi', 'vision_heading_hi', 'vision_body_hi', 'mission_heading_hi', 'mission_body_hi', 'cta_heading_hi', 'cta_description_hi', 'cta_button_text_hi'] as $translationField) {
            unset($profileData[$translationField]);
        }

        $newLogoPath = null;
        if ($request->hasFile('logo')) {
            $newLogoPath = $request->file('logo')->storePublicly('community-logos', 'public');
            if (!$newLogoPath) {
                throw ValidationException::withMessages([
                    'logo' => 'The community logo could not be saved. Please try again.',
                ]);
            }
        }

        $oldLogoPath = $community->logo_path;
        unset($data['logo']);
        try {
            $community->update([
                ...$data,
                'portal_percent' => $request->has('portal_percent') ? $request->integer('portal_percent') : $community->portal_percent,
                'community_percent' => $request->has('community_percent') ? $request->integer('community_percent') : $community->community_percent,
                'payout_frequency' => $data['payout_frequency'] ?? $community->payout_frequency,
                'logo_path' => $newLogoPath ?? $oldLogoPath,
            ]);
            $community->profileSettings()->updateOrCreate([], $profileData);
            if ($request->has('plans')) {
                foreach (['general', 'annual', 'lifetime'] as $slug) {
                    $community->membershipPlans()->updateOrCreate(
                        ['slug' => $slug],
                        ['name' => ['general' => 'General Membership', 'annual' => 'Annual Membership', 'lifetime' => 'Lifetime Membership'][$slug], 'name_hi' => ['general' => 'सामान्य सदस्यता', 'annual' => 'वार्षिक सदस्यता', 'lifetime' => 'आजीवन सदस्यता'][$slug], 'amount' => (int) $data['plans'][$slug]['amount'], 'currency' => 'INR', 'is_active' => true, 'sort_order' => ['general' => 1, 'annual' => 2, 'lifetime' => 3][$slug]],
                    );
                }
            }
        } catch (Throwable $exception) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }
            throw $exception;
        }

        if ($newLogoPath && $oldLogoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        $tenant = $request->attributes->get('community_tenant');
        $settingsUrl = $tenant instanceof Community
            ? route('tenant.settings.edit', ['tenant' => $tenant->tenant_slug])
            : route('communities.settings.edit', $community);

        return redirect($settingsUrl)->with('success', 'Community website details updated.');
    }

    public function updateMembership(
        Request $request,
        Community $community,
        User $user,
        CommunityRoleCertificateService $certificateService,
    )
    {
        $this->authorizeManager($request, $community);

        abort_if($user->is($request->user()), 403, 'Administrators cannot change their own community membership here.');

        $data = $request->validate([
            'status' => 'required|in:active,rejected',
            'role' => [
                'required',
                Rule::exists('community_roles', 'slug')->where(
                    fn ($query) => $query->where('is_active', true)->where('is_assignable', true),
                ),
            ],
            'district' => 'nullable|string|max:100',
        ]);

        $role = CommunityRole::where('slug', $data['role'])->firstOrFail();
        if ($role->requires_district && empty($data['district'])) {
            throw ValidationException::withMessages(['district' => 'A district is required for this role.']);
        }

        $membership = $community->memberships()->where('user_id', $user->id)->firstOrFail();
        if ($data['status'] === 'active' && $membership->payment_status === 'pending') {
            // Recover the membership state if Razorpay verification completed
            // but the asynchronous webhook has not updated this row yet.
            $paymentCaptured = PaymentTransaction::query()
                ->where('user_id', $user->id)
                ->where('community_id', $community->id)
                ->where('community_membership_id', $membership->id)
                ->where('status', 'paid')
                ->exists();

            if ($paymentCaptured) {
                $membership->update(['payment_status' => 'paid']);
            }
        }
        if ($data['status'] === 'active' && $membership->payment_status === 'pending') {
            throw ValidationException::withMessages([
                'status' => 'This member must complete the registration payment before approval.',
            ]);
        }
        DB::transaction(function () use ($membership, $data, $request) {
            $membership->update([
                'status' => $data['status'],
                'role' => $data['role'],
                'district' => $data['district'] ?? null,
                'approved_by' => $data['status'] === 'active' ? $request->user()->id : null,
                'approved_at' => $data['status'] === 'active' ? now() : null,
            ]);
            if ($data['status'] === 'active') {
                $membership->user()->update(['status' => 'active']);
            }
        });

        $certificateFailed = false;
        try {
            $certificateService->synchronize($membership->fresh(), $request->user());
        } catch (Throwable $exception) {
            $certificateFailed = true;
            Log::error('Community membership updated but role certificate generation failed.', [
                'community_id' => $community->id,
                'membership_id' => $membership->id,
                'user_id' => $user->id,
                'role' => $data['role'],
                'exception' => $exception,
            ]);
        }

        return back()->with('success', $certificateFailed
            ? 'Member approved and role assigned. The appointment certificate could not be generated; please ask the administrator to check the certificate settings or server storage.'
            : __('site.feedback.membership_updated'));
    }

    public function adminIndex()
    {
        $filters = request()->validate([
            'q' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
        ]);
        $communities = Community::query()
            ->with(['submitter', 'reviewer', 'verificationConfirmer', 'managerMembership.user'])
            ->withCount('memberships')
            ->withCount(['memberships as paid_members_count' => fn ($query) => $query->where('payment_status', 'paid')])
            ->withCount(['paymentTransactions as paid_payments_count' => fn ($query) => $query->where('status', 'paid')])
            ->withSum(['paymentTransactions as total_payment_received' => fn ($query) => $query->where('status', 'paid')], 'amount')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($search) use ($term) {
                    $search->where('name', 'like', '%'.$term.'%')
                        ->orWhere('applicant_name', 'like', '%'.$term.'%')
                        ->orWhere('applicant_email', 'like', '%'.$term.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $activeUsers = User::where('status', 'active')->orderBy('name')->get(['id', 'name', 'email']);
        $communityMetrics = Community::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.communities', compact('communities', 'activeUsers', 'communityMetrics'));
    }

    public function adminFinanceSettings(Community $community)
    {
        return view('admin.community-finance', [
            'community' => $community,
            'membershipPlans' => $community->membershipPlans()->get(),
        ]);
    }

    public function updateAdminFinanceSettings(Request $request, Community $community)
    {
        $data = $request->validate([
            'portal_percent' => 'required|integer|min:0|max:100',
            'community_percent' => 'required|integer|min:0|max:100',
            'payout_frequency' => 'required|in:daily,weekly,monthly',
            'settlement_hold_business_days' => 'required|integer|min:0|max:30',
            'plans.general.amount' => 'required|integer|min:1|max:10000000',
            'plans.annual.amount' => 'required|integer|min:1|max:10000000',
            'plans.lifetime.amount' => 'required|integer|min:1|max:10000000',
        ]);

        if ((int) $data['portal_percent'] + (int) $data['community_percent'] !== 100) {
            return back()->withInput()->withErrors(['community_percent' => 'Portal and community percentages must total 100.']);
        }

        DB::transaction(function () use ($community, $data): void {
            $community->update([
                'portal_percent' => $data['portal_percent'],
                'community_percent' => $data['community_percent'],
                'payout_frequency' => $data['payout_frequency'],
                'settlement_hold_business_days' => $data['settlement_hold_business_days'],
            ]);

            foreach (['general', 'annual', 'lifetime'] as $slug) {
                $community->membershipPlans()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => ['general' => 'General Membership', 'annual' => 'Annual Membership', 'lifetime' => 'Lifetime Membership'][$slug],
                        'name_hi' => ['general' => 'सामान्य सदस्यता', 'annual' => 'वार्षिक सदस्यता', 'lifetime' => 'आजीवन सदस्यता'][$slug],
                        'amount' => $data['plans'][$slug]['amount'],
                        'currency' => 'INR',
                        'is_active' => true,
                        'sort_order' => ['general' => 1, 'annual' => 2, 'lifetime' => 3][$slug],
                    ],
                );
            }
        });

        return redirect()->route('admin.communities.finance', $community)
            ->with('success', 'Membership plans, distribution and payout settings updated.');
    }

    public function review(
        Request $request,
        Community $community,
        CommunityRoleCertificateService $certificateService,
    )
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
            'manager_user_id' => [
                Rule::requiredIf($request->input('status') === 'approved'),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'verification_confirmed' => $request->input('status') === 'approved'
                ? ['required', 'accepted']
                : ['nullable', 'boolean'],
            'review_note' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($request, $community, $data) {
            $community->update([
                'status' => $data['status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
                'verification_confirmed' => $data['status'] === 'approved',
                'verification_confirmed_at' => $data['status'] === 'approved' ? now() : null,
                'verification_confirmed_by' => $data['status'] === 'approved' ? $request->user()->id : null,
            ]);

            $community->memberships()->where('role', 'community_admin')->update(['role' => 'member']);

            if ($data['status'] === 'approved') {
                $community->memberships()->updateOrCreate(
                    ['user_id' => $data['manager_user_id']],
                    [
                        'status' => 'active',
                        'role' => 'community_admin',
                        'approved_by' => $request->user()->id,
                        'approved_at' => now(),
                    ],
                );
            }
        });

        foreach ($community->memberships()->get() as $membership) {
            $certificateService->synchronize($membership, $request->user());
        }

        return back()->with('success', 'Community review saved.');
    }

    public function destroy(Request $request, Community $community)
    {
        $communityLogo = $community->logo_path;
        $assetPaths = [];

        DB::transaction(function () use ($community, &$assetPaths): void {
            $membershipIds = $community->memberships()->pluck('id');

            $assetPaths = array_merge(
                DocumentRecord::query()
                    ->where(function ($query) use ($community, $membershipIds) {
                        $query->where('community_id', $community->id)
                            ->when($membershipIds->isNotEmpty(), fn ($documentQuery) => $documentQuery->orWhereIn('community_membership_id', $membershipIds));
                    })
                    ->whereNotNull('file_storage_key')
                    ->pluck('file_storage_key')
                    ->all(),
                ContentItem::query()
                    ->where('community_id', $community->id)
                    ->whereNotNull('image_path')
                    ->pluck('image_path')
                    ->all(),
            );

            DocumentRecord::query()
                ->where(function ($query) use ($community, $membershipIds) {
                    $query->where('community_id', $community->id)
                        ->when($membershipIds->isNotEmpty(), fn ($documentQuery) => $documentQuery->orWhereIn('community_membership_id', $membershipIds));
                })
                ->delete();

            ContentItem::query()
                ->where('community_id', $community->id)
                ->get()
                ->each
                ->delete();

            $community->delete();
        });

        if ($communityLogo) {
            $assetPaths[] = $communityLogo;
        }

        foreach (array_unique(array_filter($assetPaths)) as $assetPath) {
            Storage::disk('public')->delete($assetPath);
            Storage::disk('local')->delete($assetPath);
        }

        return redirect()->route('admin.communities')
            ->with('success', 'Community and all related data were permanently deleted. Member user accounts were retained.');
    }

    private function authorizeManager(Request $request, Community $community): void
    {
        abort_unless($community->status === 'approved', 404);
        abort_unless($community->canBeManagedBy($request->user()), 403);
    }

    private function resolvedTenant(Request $request, string $tenant): Community
    {
        $community = $request->attributes->get('community_tenant');
        abort_unless($community instanceof Community && $community->matchesTenantPath($tenant), 404);

        return $community;
    }
}
