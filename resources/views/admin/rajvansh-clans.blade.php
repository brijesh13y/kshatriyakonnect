@extends('layouts.backend')
@section('title', 'Clan / Surname mappings')
@section('content')
<section class="admin-page-heading">
    <div>
        <span class="eyebrow">MASTER DATA</span>
        <h1>Clan / Surname mappings</h1>
        <p>Manage each surname and its single Rajvansh assignment.</p>
    </div>
</section>

<section class="admin-dashboard-content admin-management-page">
    <div class="admin-stat-grid admin-clan-stats">
        <div class="admin-stat-card"><span>Total surname mappings</span><b>{{ number_format($totalMappings) }}</b><small>Across the existing groups</small></div>
        <div class="admin-stat-card"><span>Active mappings</span><b>{{ number_format($activeMappings) }}</b><small>Available during registration</small></div>
        <div class="admin-stat-card"><span>Inactive mappings</span><b>{{ number_format($inactiveMappings) }}</b><small>Retained for existing profiles</small></div>
        @foreach($lineages as $lineage)
            @php($lineageStats = $mappingStats->get($lineage->rajvansh))
            <div class="admin-stat-card admin-clan-lineage-stat">
                <span>{{ $lineage->rajvansh_name }}</span>
                <b>{{ number_format((int) ($lineageStats?->active ?? 0)) }}</b>
                <small>active · {{ number_format((int) ($lineageStats?->total ?? 0)) }} total</small>
            </div>
        @endforeach
    </div>

    <div class="admin-management-grid">
        <form class="form-card admin-clan-create-form" method="POST" action="{{ route('admin.rajvansh-clans.store') }}">
            @csrf
            <div class="admin-card-heading">
                <span class="admin-card-icon">+</span>
                <div><span class="eyebrow">NEW MAPPING</span><h2>Add a Clan / Surname</h2></div>
            </div>
            <p class="admin-card-copy">Enter the surname first, then assign it to one of the four existing Rajvansh groups.</p>
            <div class="admin-form-grid">
                <label>Clan / Surname (English)
                    <input name="clan_english" value="{{ old('clan_english') }}" maxlength="120" placeholder="e.g. Rathore" required>
                </label>
                <label>Clan / Surname (Hindi)
                    <input name="clan_hindi" value="{{ old('clan_hindi') }}" maxlength="120" placeholder="e.g. राठौड़" required>
                </label>
                <label>Mapped Rajvansh
                    <select name="rajvansh" required>
                        <option value="">Select a group</option>
                        @foreach($lineages as $lineage)
                            <option value="{{ $lineage->rajvansh }}" @selected(old('rajvansh') === $lineage->rajvansh)>{{ $lineage->rajvansh_name }} – {{ $lineage->rajvansh_name_hi }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Display order <small>Optional; defaults to the end of the group.</small>
                    <input type="number" name="sort_order" min="0" max="65535" value="{{ old('sort_order') }}" placeholder="Automatic">
                </label>
                <label class="checkline">
                    <input type="checkbox" name="requires_family_verification" value="1" @checked(old('requires_family_verification'))>
                    Family-level verification required
                </label>
                <div class="admin-form-actions"><button class="btn btn-primary" type="submit">Add mapping</button></div>
            </div>
        </form>

        <aside class="panel admin-guidance-card">
            <span class="eyebrow">MAPPING RULES</span>
            <h2>One surname, one group</h2>
            <p>Each English surname can only be mapped once. Rajvansh groups are fixed and cannot be created or renamed here.</p>
            <div class="admin-guidance-list">
                <span><b>Use inactive</b> to hide a surname from new registrations.</span>
                <span><b>Keep member data</b> by deactivating rather than deleting mappings.</span>
            </div>
        </aside>
    </div>

    <div class="admin-list-heading">
        <div><span class="eyebrow">DIRECTORY</span><h2>Existing mappings</h2></div>
        <span class="admin-section-note">{{ number_format($clans->total()) }} matching records</span>
    </div>

    <form class="admin-filter-bar" method="GET" action="{{ route('admin.rajvansh-clans') }}">
        <label class="admin-search-field"><span class="sr-only">Search surnames</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search English or Hindi surname"></label>
        <label><span class="sr-only">Filter by Rajvansh</span>
            <select name="rajvansh">
                <option value="">All groups</option>
                @foreach($lineages as $lineage)
                    <option value="{{ $lineage->rajvansh }}" @selected(($filters['rajvansh'] ?? '') === $lineage->rajvansh)>{{ $lineage->rajvansh_name }}</option>
                @endforeach
            </select>
        </label>
        <label><span class="sr-only">Filter by status</span>
            <select name="status">
                <option value="">All statuses</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
            </select>
        </label>
        <button class="btn btn-primary" type="submit">Apply filters</button>
        @if(request()->hasAny(['q', 'rajvansh', 'status']))<a class="btn btn-outline" href="{{ route('admin.rajvansh-clans') }}">Clear</a>@endif
    </form>

    <div class="admin-clan-directory">
        <div class="admin-clan-table-head" aria-hidden="true">
            <span>Clan / Surname</span><span>Mapped Rajvansh</span><span>Member records</span><span>Status</span><span></span>
        </div>
        @forelse($clans as $clan)
            <details class="admin-clan-record">
                <summary class="admin-clan-summary">
                    <span class="admin-clan-name"><b>{{ $clan->clan_english }}</b><small>{{ $clan->clan_hindi }}</small></span>
                    <span class="admin-clan-lineage"><b>{{ $clan->rajvansh_name }}</b><small>{{ $clan->rajvansh_name_hi }}</small></span>
                    <span class="admin-clan-members">{{ number_format($clan->member_profiles_count) }}</span>
                    <span><span class="status {{ $clan->is_active ? 'status-active' : 'status-inactive' }}">{{ $clan->is_active ? 'Active' : 'Inactive' }}</span></span>
                    <span class="admin-clan-edit-action">Edit mapping <b aria-hidden="true">⌄</b></span>
                </summary>
                <form method="POST" action="{{ route('admin.rajvansh-clans.update', $clan) }}" class="admin-form-grid admin-clan-edit">
                    @csrf
                    @method('PATCH')
                    <label>Clan / Surname (English)
                        <input name="clan_english" value="{{ $clan->clan_english }}" maxlength="120" required>
                    </label>
                    <label>Clan / Surname (Hindi)
                        <input name="clan_hindi" value="{{ $clan->clan_hindi }}" maxlength="120" required>
                    </label>
                    <label>Mapped Rajvansh
                        <select name="rajvansh" required>
                            @foreach($lineages as $lineage)
                                <option value="{{ $lineage->rajvansh }}" @selected($clan->rajvansh === $lineage->rajvansh)>{{ $lineage->rajvansh_name }} – {{ $lineage->rajvansh_name_hi }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Display order
                        <input type="number" name="sort_order" min="0" max="65535" value="{{ $clan->sort_order }}">
                    </label>
                    <label>Status
                        <select name="is_active" required>
                            <option value="1" @selected($clan->is_active)>Active</option>
                            <option value="0" @selected(!$clan->is_active)>Inactive</option>
                        </select>
                    </label>
                    <label class="checkline">
                        <input type="checkbox" name="requires_family_verification" value="1" @checked($clan->requires_family_verification)>
                        Family-level verification required
                    </label>
                    <div class="admin-clan-edit-footer">
                        <span>{{ number_format($clan->member_profiles_count) }} existing member record(s); these remain linked if this mapping is deactivated.</span>
                        <button class="btn btn-small btn-primary" type="submit">Save changes</button>
                    </div>
                </form>
            </details>
        @empty
            <div class="panel admin-empty">No mappings match these filters.</div>
        @endforelse
    </div>
    @if($clans->hasPages())
        <nav class="admin-pagination" aria-label="Clan mapping pagination">
            @if($clans->onFirstPage())<span class="is-disabled">Previous</span>@else<a href="{{ $clans->previousPageUrl() }}" rel="prev">Previous</a>@endif
            @foreach($clans->getUrlRange(max(1, $clans->currentPage() - 2), min($clans->lastPage(), $clans->currentPage() + 2)) as $page => $url)
                @if($page === $clans->currentPage())<span class="is-current" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
            @if($clans->hasMorePages())<a href="{{ $clans->nextPageUrl() }}" rel="next">Next</a>@else<span class="is-disabled">Next</span>@endif
        </nav>
    @endif
</section>
@endsection
