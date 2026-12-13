<?php

namespace App\Http\Controllers;

use App\Models\CommunityMembership;
use App\Models\CommunityRole;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommunityRoleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $roles = CommunityRole::query()
            ->withCount('memberships')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($search) use ($term) {
                    $search->where('name', 'like', '%'.$term.'%')
                        ->orWhere('slug', 'like', '%'.$term.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.community-roles', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:community_roles,name',
            'name_hi' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:500',
            'requires_district' => 'nullable|boolean',
        ]);

        $baseSlug = substr(Str::slug($data['name']), 0, 54);
        $slug = ($baseSlug ?: 'role').'-'.Str::lower(Str::random(6));

        CommunityRole::create([
            'name' => $data['name'],
            'name_hi' => $data['name_hi'] ?? null,
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_assignable' => true,
            'is_active' => true,
            'requires_district' => $request->boolean('requires_district'),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Community role created and made available for assignment.');
    }

    public function update(Request $request, CommunityRole $communityRole)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('community_roles', 'name')->ignore($communityRole->id)],
            'name_hi' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_active' => 'required|boolean',
            'requires_district' => 'nullable|boolean',
        ]);

        if ($communityRole->is_system && ($data['name'] !== $communityRole->name || !$data['is_active'])) {
            throw ValidationException::withMessages([
                'name' => 'System roles cannot be renamed or deactivated.',
            ]);
        }

        if (!$data['is_active'] && $communityRole->memberships()->exists()) {
            throw ValidationException::withMessages([
                'is_active' => 'Reassign this role from existing members before deactivating it.',
            ]);
        }

        if ($request->boolean('requires_district') && !$communityRole->requires_district) {
            $membersWithoutDistrict = CommunityMembership::where('role', $communityRole->slug)
                ->whereNull('district')
                ->exists();
            if ($membersWithoutDistrict) {
                throw ValidationException::withMessages([
                    'requires_district' => 'Assign districts to current role holders before requiring a district.',
                ]);
            }
        }

        $communityRole->update([
            'name' => $data['name'],
            'name_hi' => $data['name_hi'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'],
            'requires_district' => $request->boolean('requires_district'),
        ]);

        return back()->with('success', 'Community role updated.');
    }
}
