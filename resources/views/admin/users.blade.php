@extends('layouts.backend') @section('title','Platform Members') @section('content')
<section class="admin-page-heading"><div><span class="eyebrow">PLATFORM MANAGEMENT</span><h1>Platform members</h1><p>Search accounts, review platform status and manage portal administrator access.</p></div></section>
<section class="admin-dashboard-content">
    <form class="admin-filter-bar" method="GET" action="{{ route('admin.users') }}">
        <label class="admin-search-field"><span class="sr-only">Search members</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email or mobile"></label>
        <label><span class="sr-only">Filter by status</span><select name="status"><option value="">All statuses</option>@foreach(['pending','active','suspended','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
        <button class="btn btn-primary" type="submit">Apply filters</button>
        @if(request()->hasAny(['q','status']))<a class="btn btn-outline" href="{{ route('admin.users') }}">Clear</a>@endif
    </form>
    <div class="panel table-wrap">
        <table><thead><tr><th>Member</th><th>Contact</th><th>Status / access</th><th>Update account</th></tr></thead><tbody>
            @forelse($users as $u)
                <tr><td><b>{{ $u->name }}</b><small class="block">Joined {{ $u->created_at->format('d M Y') }}</small></td><td>{{ $u->email }}<small class="block">{{ $u->mobile ?: 'No mobile provided' }}</small></td><td><span class="status status-{{ $u->status }}">{{ ucfirst($u->status) }}</span><small class="block">{{ $u->is_admin?'Portal super admin':'Platform member' }}</small></td><td><form method="POST" action="{{ route('admin.users.update',$u) }}" class="inline-form">@csrf @method('PATCH')<select name="status" aria-label="Account status">@foreach(['pending','active','suspended','rejected'] as $status)<option value="{{ $status }}" @selected($u->status===$status)>{{ ucfirst($status) }}</option>@endforeach</select><label class="checkline"><input type="checkbox" name="is_admin" value="1" @checked($u->is_admin)> Super admin</label><button class="btn btn-small btn-primary" type="submit">Save</button></form></td></tr>
            @empty
                <tr><td colspan="4" class="admin-empty">No members match these filters.</td></tr>
            @endforelse
        </tbody></table>
    </div>
    <div class="pagination">{{ $users->links() }}</div>
</section>
@endsection
