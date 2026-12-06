<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\ContentItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CommunityContentController extends Controller
{
    public function tenantIndex(Request $request, string $tenant)
    {
        return $this->index($request, $this->resolvedTenant($request, $tenant));
    }

    public function tenantCreate(Request $request, string $tenant)
    {
        return $this->create($request, $this->resolvedTenant($request, $tenant));
    }

    public function tenantStore(Request $request, string $tenant)
    {
        return $this->store($request, $this->resolvedTenant($request, $tenant));
    }

    public function tenantEdit(Request $request, string $tenant, ContentItem $item)
    {
        return $this->edit($request, $this->resolvedTenant($request, $tenant), $item);
    }

    public function tenantUpdate(Request $request, string $tenant, ContentItem $item)
    {
        return $this->update($request, $this->resolvedTenant($request, $tenant), $item);
    }

    public function tenantDestroy(Request $request, string $tenant, ContentItem $item)
    {
        return $this->destroy($request, $this->resolvedTenant($request, $tenant), $item);
    }

    public function index(Request $request, Community $community)
    {
        $this->authorizeManager($request, $community);
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'module' => ['nullable', Rule::in(ContentItem::COMMUNITY_MANAGEABLE_MODULES)],
            'status' => ['nullable', Rule::in(['draft', 'pending', 'published', 'rejected'])],
        ]);
        $items = $community->contentItems()
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($search) use ($term) {
                    $search->where('title', 'like', '%'.$term.'%')
                        ->orWhere('summary', 'like', '%'.$term.'%');
                });
            })
            ->when($filters['module'] ?? null, fn ($query, $module) => $query->where('module', $module))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();
        return view('communities.content.index', compact('community', 'items'));
    }

    public function create(Request $request, Community $community)
    {
        $this->authorizeManager($request, $community);
        $modules = ContentItem::COMMUNITY_MANAGEABLE_MODULES;

        return view('communities.content.form', [
            'community' => $community,
            'item' => new ContentItem([
                'module' => in_array($request->query('module'), $modules, true)
                    ? $request->query('module')
                    : null,
            ]),
            'modules' => $modules,
            'organizationParents' => $community->contentItems()
                ->where('module', 'organization')
                ->get(['id', 'title', 'location', 'translations'])
                ->sortBy(fn (ContentItem $parent) => $parent->localizedTitle()),
        ]);
    }

    public function store(Request $request, Community $community)
    {
        $this->authorizeManager($request, $community);
        $data = $this->validateContent($request, $community);
        $data['community_id'] = $community->id;
        $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        $data['created_by'] = $request->user()->id;
        unset($data['image'], $data['remove_image']);
        $imagePath = null;
        try {
            if ($request->hasFile('image')) {
                $imagePath = $this->storeImage($request);
                $data['image_path'] = $imagePath;
            }
            $community->contentItems()->create($data);
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            throw $exception;
        }

        return redirect($this->indexUrl($request, $community))->with('success', 'Community content created.');
    }

    public function edit(Request $request, Community $community, ContentItem $item)
    {
        $this->authorizeManager($request, $community);
        $this->ensureItemBelongsToCommunity($community, $item);

        $organizationParents = $community->contentItems()
            ->where('module', 'organization')
            ->where('id', '!=', $item->id)
            ->get(['id', 'title', 'location', 'translations'])
            ->sortBy(fn (ContentItem $parent) => $parent->localizedTitle());
        $modules = ContentItem::COMMUNITY_MANAGEABLE_MODULES;
        if (!in_array($item->module, $modules, true)) {
            $modules[] = $item->module;
        }

        return view('communities.content.form', compact('community', 'item', 'modules', 'organizationParents'));
    }

    public function update(Request $request, Community $community, ContentItem $item)
    {
        $this->authorizeManager($request, $community);
        $this->ensureItemBelongsToCommunity($community, $item);
        $data = $this->validateContent($request, $community, $item);
        $removeImage = $request->boolean('remove_image');
        unset($data['image'], $data['remove_image']);
        $oldImagePath = $item->image_path;
        $newImagePath = null;
        try {
            if ($request->hasFile('image')) {
                $newImagePath = $this->storeImage($request);
                $data['image_path'] = $newImagePath;
            } elseif ($removeImage) {
                $data['image_path'] = null;
            }
            $item->update($data);
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }
            throw $exception;
        }
        if ($oldImagePath && ($newImagePath || $removeImage)) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect($this->indexUrl($request, $community))->with('success', 'Community content updated.');
    }

    public function destroy(Request $request, Community $community, ContentItem $item)
    {
        $this->authorizeManager($request, $community);
        $this->ensureItemBelongsToCommunity($community, $item);
        $item->delete();
        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        return redirect($this->indexUrl($request, $community))->with('success', 'Community content deleted.');
    }

    private function resolvedTenant(Request $request, string $tenant): Community
    {
        $community = $request->attributes->get('community_tenant');
        abort_unless($community instanceof Community && $community->matchesTenantPath($tenant), 404);

        return $community;
    }

    private function indexUrl(Request $request, Community $community): string
    {
        $tenant = $request->attributes->get('community_tenant');

        return $tenant instanceof Community
            ? route('tenant.content.index', ['tenant' => $tenant->tenant_slug])
            : route('communities.content.index', $community);
    }

    private function authorizeManager(Request $request, Community $community): void
    {
        abort_unless($community->status === 'approved', 404);
        abort_unless($community->canBeManagedBy($request->user()), 403);
    }

    private function ensureItemBelongsToCommunity(Community $community, ContentItem $item): void
    {
        abort_unless($item->community_id === $community->id, 404);
    }

    private function validateContent(Request $request, Community $community, ?ContentItem $item = null): array
    {
        $allowedModules = ContentItem::COMMUNITY_MANAGEABLE_MODULES;
        if ($item && !in_array($item->module, $allowedModules, true)) {
            $allowedModules[] = $item->module;
        }
        $parentRule = Rule::exists('content_items', 'id')->where(
            fn ($query) => $query->where('community_id', $community->id)->where('module', 'organization'),
        );
        if ($item) {
            $parentRule->where('id', '!=', $item->id);
        }

        $data = $request->validate([
            'module' => ['required', Rule::in($allowedModules)],
            'parent_id' => ['nullable', 'integer', $parentRule],
            'title' => 'required|string|max:180',
            'summary' => 'nullable|string|max:400',
            'body' => 'required|string|max:20000',
            'location' => 'nullable|string|max:180',
            'source_url' => 'nullable|url|max:500',
            'reviewed_at' => 'nullable|date',
            'status' => 'required|in:draft,pending,published,rejected',
            'featured' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'remove_image' => 'nullable|boolean',
        ]);

        if ($data['module'] !== 'organization') {
            $data['parent_id'] = null;
        } elseif (!empty($data['parent_id']) && $item && $this->isDescendantOf($data['parent_id'], $item)) {
            throw ValidationException::withMessages([
                'parent_id' => 'An organization entry cannot be assigned beneath one of its own descendants.',
            ]);
        }

        if (app()->getLocale() === 'hi') {
            $translations = $item?->translations ?? [];
            $translations['hi'] = array_merge($translations['hi'] ?? [], array_filter([
                'title' => $data['title'],
                'summary' => $data['summary'] ?? null,
                'body' => $data['body'],
                'location' => $data['location'] ?? null,
            ], static fn ($value) => $value !== null && $value !== ''));
            $data['translations'] = $translations;

            // Keep the English/base fields intact when editing Hindi content.
            if ($item) {
                unset($data['title'], $data['summary'], $data['body'], $data['location']);
            }
        }

        return $data;
    }

    private function isDescendantOf(int $candidateId, ContentItem $item): bool
    {
        $visited = [];
        $candidate = ContentItem::query()->find($candidateId);
        while ($candidate && $candidate->parent_id && !isset($visited[$candidate->id])) {
            if ((int) $candidate->parent_id === (int) $item->id) {
                return true;
            }
            $visited[$candidate->id] = true;
            $candidate = ContentItem::query()->find($candidate->parent_id);
        }

        return false;
    }

    private function storeImage(Request $request): string
    {
        $path = $request->file('image')->storePublicly('community-content', 'public');
        if (!$path) {
            throw ValidationException::withMessages([
                'image' => 'The community image could not be saved. Please try again.',
            ]);
        }

        return $path;
    }
}
