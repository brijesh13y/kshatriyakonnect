<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityMembership;
use App\Models\CommunityRole;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\CommunityRoleCertificateService;
use App\Support\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        return $this->manage($this->resolvedTenant($request, $tenant));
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
        abort_unless($community->status === 'approved', 404);
        $community->loadCount('activeMemberships');
        $hasHierarchy = Schema::hasColumn('content_items', 'parent_id');
        $profileItemsQuery = $community->contentItems()
            ->published()
            ->whereIn('module', ContentItem::COMMUNITY_PROFILE_MODULES);
        if ($hasHierarchy) {
            $profileItemsQuery
                ->with('parent:id,title')
                ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END');
        }
        $profileItems = $profileItemsQuery
            ->orderBy('title')
            ->get()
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

        return view('communities.show', compact('community', 'hasHierarchy', 'membership', 'profileItems', 'websiteItems'));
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

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'description' => 'required|string|max:5000',
            'applicant_name' => 'required|string|max:160',
            'applicant_email' => 'required|email:rfc|max:255',
            'applicant_phone' => 'required|string|max:20',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'email' => 'nullable|email:rfc|max:255',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'headquarters' => 'nullable|string|max:180',
        ]);

        $logoPath = null;
        try {
            DB::transaction(function () use ($request, $data, &$logoPath) {
                if ($request->hasFile('logo')) {
                    $logoPath = $request->file('logo')->storePublicly('community-logos', 'public');
                    if (!$logoPath) {
                        throw ValidationException::withMessages([
                            'logo' => 'The community logo could not be saved. Please try again.',
                        ]);
                    }
                }

                Community::create([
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
            });
        } catch (Throwable $exception) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            throw $exception;
        }

        return redirect()->route('communities.index')
            ->with('success', __('site.feedback.application_received'));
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

    public function manage(Community $community)
    {
        $this->authorizeManager(request(), $community);

        $memberships = $community->memberships()
            ->with(['user.profile', 'communityRole'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(25);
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

        return view('communities.manage', compact('community', 'memberships', 'pending', 'active', 'roles', 'profileModuleCounts'));
    }

    public function editSettings(Request $request, Community $community)
    {
        $this->authorizeManager($request, $community);

        return view('communities.settings', compact('community'));
    }

    public function updateSettings(Request $request, Community $community, RichTextSanitizer $richTextSanitizer)
    {
        $this->authorizeManager($request, $community);
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'description' => 'required|string|max:5000',
            'email' => 'nullable|email:rfc|max:255',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'headquarters' => 'nullable|string|max:180',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
        ]);
        $data['description'] = $richTextSanitizer->sanitize($data['description']);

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
                'logo_path' => $newLogoPath ?? $oldLogoPath,
            ]);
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
            throw ValidationException::withMessages([
                'status' => 'This member must complete the registration payment before approval.',
            ]);
        }
        DB::transaction(function () use ($membership, $data, $request, $certificateService) {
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
            $certificateService->synchronize($membership, $request->user());
        });

        return back()->with('success', __('site.feedback.membership_updated'));
    }

    public function adminIndex()
    {
        $filters = request()->validate([
            'q' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
        ]);
        $communities = Community::query()
            ->with(['submitter', 'reviewer', 'managerMembership.user'])
            ->withCount('memberships')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($search) use ($term) {
                    $search->where('name', 'like', '%'.$term.'%')
                        ->orWhere('applicant_name', 'like', '%'.$term.'%')
                        ->orWhere('applicant_email', 'like', '%'.$term.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20);
        $activeUsers = User::where('status', 'active')->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.communities', compact('communities', 'activeUsers'));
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
