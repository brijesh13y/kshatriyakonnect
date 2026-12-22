<?php

namespace App\Http\Controllers;

use App\Models\RajvanshClan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RajvanshClanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'rajvansh' => ['nullable', 'string', Rule::exists('rajvansh_clans', 'rajvansh')],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $lineages = RajvanshClan::query()
            ->select('rajvansh', 'rajvansh_name', 'rajvansh_name_hi')
            ->groupBy('rajvansh', 'rajvansh_name', 'rajvansh_name_hi')
            ->orderBy('rajvansh_name')
            ->get();

        $mappingStats = RajvanshClan::query()
            ->select('rajvansh')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active')
            ->groupBy('rajvansh')
            ->get()
            ->keyBy('rajvansh');
        $totalMappings = (int) $mappingStats->sum('total');
        $activeMappings = (int) $mappingStats->sum('active');
        $inactiveMappings = $totalMappings - $activeMappings;

        $clans = RajvanshClan::query()
            ->withCount('memberProfiles')
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('clan_english', 'like', "%{$search}%")
                        ->orWhere('clan_hindi', 'like', "%{$search}%");
                });
            })
            ->when($filters['rajvansh'] ?? null, fn ($query, $rajvansh) => $query->where('rajvansh', $rajvansh))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->orderBy('sort_order')
            ->orderBy('clan_english')
            ->paginate(20)
            ->withQueryString();

        return view('admin.rajvansh-clans', compact(
            'clans',
            'lineages',
            'filters',
            'mappingStats',
            'totalMappings',
            'activeMappings',
            'inactiveMappings',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $lineage = $this->lineage($data['rajvansh']);

        if (!isset($data['sort_order'])) {
            $data['sort_order'] = (int) RajvanshClan::where('rajvansh', $data['rajvansh'])->max('sort_order') + 1;
        }

        RajvanshClan::create([
            'rajvansh' => $lineage->rajvansh,
            'rajvansh_name' => $lineage->rajvansh_name,
            'rajvansh_name_hi' => $lineage->rajvansh_name_hi,
            'clan_english' => $data['clan_english'],
            'clan_hindi' => $data['clan_hindi'],
            'requires_family_verification' => $request->boolean('requires_family_verification'),
            'sort_order' => $data['sort_order'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Surname mapping created.');
    }

    public function update(Request $request, RajvanshClan $rajvanshClan): RedirectResponse
    {
        $data = $this->validatedData($request, $rajvanshClan);
        $lineage = $this->lineage($data['rajvansh']);
        $data['sort_order'] ??= $rajvanshClan->sort_order;

        if ($rajvanshClan->rajvansh !== $data['rajvansh']
            && !RajvanshClan::where('rajvansh', $rajvanshClan->rajvansh)
                ->where('id', '!=', $rajvanshClan->id)
                ->exists()) {
            throw ValidationException::withMessages([
                'rajvansh' => 'This is the only surname in that Rajvansh group, so it cannot be moved.',
            ]);
        }

        DB::transaction(function () use ($rajvanshClan, $lineage, $data, $request) {
            $rajvanshClan->update([
                'rajvansh' => $lineage->rajvansh,
                'rajvansh_name' => $lineage->rajvansh_name,
                'rajvansh_name_hi' => $lineage->rajvansh_name_hi,
                'clan_english' => $data['clan_english'],
                'clan_hindi' => $data['clan_hindi'],
                'requires_family_verification' => $request->boolean('requires_family_verification'),
                'sort_order' => $data['sort_order'],
                'is_active' => $data['is_active'],
            ]);
        });

        return back()->with('success', 'Surname mapping updated.');
    }

    private function validatedData(Request $request, ?RajvanshClan $rajvanshClan = null): array
    {
        return $request->validate([
            'rajvansh' => ['required', 'string', Rule::exists('rajvansh_clans', 'rajvansh')],
            'clan_english' => [
                'required',
                'string',
                'max:120',
                Rule::unique('rajvansh_clans', 'clan_english')->ignore($rajvanshClan?->id),
            ],
            'clan_hindi' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'between:0,65535'],
            'is_active' => [$rajvanshClan ? 'required' : 'sometimes', 'boolean'],
            'requires_family_verification' => ['sometimes', 'boolean'],
        ]);
    }

    private function lineage(string $code): RajvanshClan
    {
        return RajvanshClan::where('rajvansh', $code)->orderBy('sort_order')->firstOrFail();
    }
}
