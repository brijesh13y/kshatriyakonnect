<?php
namespace App\Http\Controllers;
use App\Models\ContentItem;
use App\Models\Community;
use App\Models\MemberProfile;
use Illuminate\Http\Request;
class DirectoryController extends Controller {
    public function tenantIndex(Request $request, string $tenant, string $module) {
        $this->assertTenant($request, $tenant);
        return $this->index($request, $module);
    }

    public function tenantShow(Request $request, string $tenant, string $module, string $slug) {
        $this->assertTenant($request, $tenant);
        return $this->show($module, $slug);
    }

    public function index(Request $request, string $module) {
        $tenant = $request->attributes->get('community_tenant');
        if ($module === 'members') {
            if (!$request->user()) {
                $loginUrl = $tenant
                    ? route('tenant.login', ['tenant' => $tenant->tenant_slug])
                    : route('login');

                return redirect()->guest($loginUrl);
            }
            $members = MemberProfile::with('user')->where('directory_visible', true)
                ->when($tenant, fn($query) => $query->whereHas('user.communityMemberships', fn($memberships) => $memberships->where('community_id', $tenant->id)->where('status', 'active')))
                ->when($request->filled('q'), fn($q) => $q->where('full_name', 'like', '%'.$request->q.'%'))
                ->when($request->filled('location'), fn($q) => $q->where(fn($w) => $w->where('city', 'like', '%'.$request->location.'%')->orWhere('state', 'like', '%'.$request->location.'%')))
                ->latest()->paginate(12)->withQueryString();
            return view('directory.members', compact('members', 'module'));
        }
        abort_unless(in_array($module, ContentItem::DIRECTORY_MODULES, true), 404);
        if ($tenant) {
            abort_if($request->filled('community') && $request->query('community') !== $tenant->tenant_slug, 404);
            $community = $tenant;
        } else {
            $community = $request->filled('community')
                ? Community::where('slug', $request->query('community'))->where('status', 'approved')->firstOrFail()
                : null;
        }
        $locale = app()->getLocale();
        $items = ContentItem::published()
            ->with('community:id,name,slug,tenant_slug')
            ->where('module', $module)
            ->when($community, fn ($query) => $query->where('community_id', $community->id))
            ->when($request->filled('q'), fn($q) => $q->where(fn($w) => $w
                ->where('title','like','%'.$request->q.'%')
                ->orWhere('summary','like','%'.$request->q.'%')
                ->orWhere('translations->'.$locale.'->title','like','%'.$request->q.'%')
                ->orWhere('translations->'.$locale.'->summary','like','%'.$request->q.'%')))
            ->when($request->filled('location'), fn($q) => $q->where(fn($w) => $w
                ->where('location','like','%'.$request->location.'%')
                ->orWhere('translations->'.$locale.'->location','like','%'.$request->location.'%')))
            ->latest('published_at')->paginate(9)->withQueryString();
        $communities = Community::where('status', 'approved')->orderBy('name')->get(['name', 'slug']);
        return view('directory.index', compact('items','module','community','communities'));
    }
    public function show(string $module, string $slug) {
        abort_unless(in_array($module, ContentItem::DIRECTORY_MODULES, true), 404);
        $item = ContentItem::published()
            ->with('community:id,name,slug,tenant_slug')
            ->where('module',$module)
            ->where('slug',$slug)
            ->when(request()->attributes->get('community_tenant'), fn($query,$tenant) => $query->where('community_id', $tenant->id))
            ->firstOrFail();
        if ($module === 'leadership') {
            $tenant = request()->attributes->get('community_tenant');

            return redirect()->to($tenant
                ? route('tenant.directory', ['tenant' => $tenant->tenant_slug, 'module' => $module])
                : route('directory', array_filter(['module' => $module, 'community' => $item->community?->slug])));
        }
        return view('directory.show', compact('item','module'));
    }

    private function assertTenant(Request $request, string $tenant): void
    {
        $community = $request->attributes->get('community_tenant');
        abort_unless($community instanceof Community && $community->matchesTenantPath($tenant), 404);
    }
}
