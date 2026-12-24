@extends('layouts.backend')
@section('title', 'Platform Members')
@section('content')
<section class="admin-page-heading"><div><span class="eyebrow">PLATFORM MANAGEMENT</span><h1>Platform members</h1><p>Manage account status, platform access, and community-level administrator roles from one controlled workspace.</p></div></section>
<section class="admin-dashboard-content">
    <div class="admin-create-account-card">
        <div class="admin-create-account-copy"><span class="eyebrow">COMMUNITY ACCESS</span><h2>Create a Community Admin account</h2><p>Create an active account here, then select it as the administrator while approving a community. This account does not receive Super Admin access.</p></div>
        <form method="POST" action="{{ route('admin.users.community-admin.store') }}" class="admin-create-account-form">
            @csrf
            <label>Name<input name="name" value="{{ old('name') }}" maxlength="160" autocomplete="name" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></label>
            <label>Phone<input type="tel" name="mobile" value="{{ old('mobile') }}" maxlength="20" autocomplete="tel" required></label>
            <label>Password<input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
            <label>Confirm password<input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required></label>
            <button class="btn btn-primary" type="submit">Create active account</button>
        </form>
    </div>
    <div class="admin-member-metrics">
        <a href="{{ route('admin.users') }}" class="admin-member-metric"><span>All accounts</span><b>{{ $roleMetrics['total'] }}</b><small>Every platform account</small></a>
        <a href="{{ route('admin.users', ['role' => 'super_admin']) }}" class="admin-member-metric admin-member-metric-danger"><span>Super admins</span><b>{{ $roleMetrics['super_admin'] }}</b><small>Full portal administration</small></a>
        <a href="{{ route('admin.users', ['role' => 'community_admin']) }}" class="admin-member-metric admin-member-metric-gold"><span>Community admins</span><b>{{ $roleMetrics['community_admin'] }}</b><small>Organisation administrators</small></a>
        <a href="{{ route('admin.users', ['role' => 'member']) }}" class="admin-member-metric"><span>Members</span><b>{{ $roleMetrics['member'] }}</b><small>Standard platform accounts</small></a>
    </div>
    <form class="admin-filter-bar admin-member-filters" method="GET" action="{{ route('admin.users') }}">
        <label class="admin-search-field"><span class="sr-only">Search members</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email or mobile"></label>
        <label><span class="sr-only">Filter by role</span><select name="role"><option value="">All roles</option><option value="super_admin" @selected(request('role') === 'super_admin')>Super admins</option><option value="community_admin" @selected(request('role') === 'community_admin')>Community admins</option><option value="member" @selected(request('role') === 'member')>Members</option></select></label>
        <label><span class="sr-only">Filter by status</span><select name="status"><option value="">All statuses</option>@foreach(['pending','active','suspended','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
        <button class="btn btn-primary" type="submit">Apply filters</button>
        @if(request()->hasAny(['q','status','role']))<a class="btn btn-outline" href="{{ route('admin.users') }}">Clear</a>@endif
    </form>
    <div class="admin-list-toolbar"><span>{{ $users->total() }} account{{ $users->total() === 1 ? '' : 's' }} found</span><small>Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</small></div>
    <div class="panel table-wrap"><table class="admin-members-table"><thead><tr><th>Member</th><th>Contact</th><th>Role</th><th>Status</th><th>Account controls</th></tr></thead><tbody>
        @forelse($users as $u)
            @php
                $userRole = $u->is_admin ? 'super_admin' : ($u->communityMemberships->contains('role', 'community_admin') ? 'community_admin' : 'member');
                $roleLabel = ['super_admin' => 'Super admin', 'community_admin' => 'Community admin', 'member' => 'Platform member'][$userRole];
                $managedCommunities = $u->communityMemberships->where('role', 'community_admin')->pluck('community.name')->filter()->join(', ');
            @endphp
            <tr><td><div class="admin-member-identity"><span class="admin-member-avatar">{{ strtoupper(substr($u->name, 0, 1)) }}</span><span><b>{{ $u->name }}</b><small>Joined {{ $u->created_at->format('d M Y') }}</small></span></div></td><td>{{ $u->email }}<small class="block">{{ $u->mobile ?: 'No mobile provided' }}</small></td><td><span class="admin-role-badge admin-role-{{ $userRole }}">{{ $roleLabel }}</span>@if($managedCommunities)<small class="block admin-role-community">{{ $managedCommunities }}</small>@endif</td><td><span class="status status-{{ $u->status }}">{{ ucfirst($u->status) }}</span></td><td><a class="text-link" href="{{ route('admin.users.show', $u) }}">View profile ↗</a><form method="POST" action="{{ route('admin.users.update',$u) }}" class="admin-member-update-form">@csrf @method('PATCH')<select name="status" aria-label="Account status">@foreach(['pending','active','suspended','rejected'] as $status)<option value="{{ $status }}" @selected($u->status===$status)>{{ ucfirst($status) }}</option>@endforeach</select><label class="checkline"><input type="checkbox" name="is_admin" value="1" @checked($u->is_admin)> Super admin</label><button class="btn btn-small btn-primary" type="submit">Save</button></form>
                @if(!$u->is_admin && auth()->id() !== $u->id)
                    <form method="POST" action="{{ route('admin.users.delete', $u) }}" class="inline" onsubmit="return confirm('Permanently delete this account? Its profile, memberships, unpaid payment attempts, test payments, profile photo and government ID will be removed. Issued document and audit history will be retained. This cannot be undone.')">
                        @csrf @method('DELETE')
                        <button class="link-danger" type="submit">Delete account</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="5" class="admin-empty">No members match these filters.</td></tr>
        @endforelse
    </tbody></table></div>
    @if($users->hasPages())
        <nav class="admin-member-pagination" aria-label="Members pagination">
            @if($users->onFirstPage())
                <span class="is-disabled">Previous</span>
            @else
                <a href="{{ $users->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            @foreach($users->getUrlRange(max(1, $users->currentPage() - 2), min($users->lastPage(), $users->currentPage() + 2)) as $page => $url)
                @if($page === $users->currentPage())
                    <span class="is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if($users->hasMorePages())
                <a href="{{ $users->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="is-disabled">Next</span>
            @endif
        </nav>
    @endif
</section>
@endsection
