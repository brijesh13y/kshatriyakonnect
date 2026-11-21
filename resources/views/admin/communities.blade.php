@extends('layouts.backend')
@section('title', 'Review Communities')
@section('content')
<section class="admin-page-heading"><div><span class="eyebrow">COMMUNITY MANAGEMENT</span><h1>Community applications</h1><p>Verify applicant details, approve communities, and assign their initial administrator.</p></div></section>
<section class="admin-dashboard-content">
<form class="admin-filter-bar" method="GET" action="{{ route('admin.communities') }}">
    <label class="admin-search-field"><span class="sr-only">Search applications</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search community or applicant"></label>
    <label><span class="sr-only">Filter by review status</span><select name="status"><option value="">All statuses</option>@foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
    <button class="btn btn-primary" type="submit">Apply filters</button>
    @if(request()->hasAny(['q','status']))<a class="btn btn-outline" href="{{ route('admin.communities') }}">Clear</a>@endif
</form>
<div class="panel table-wrap"><table>
    <thead><tr><th>Community</th><th>Applicant contact</th><th>Status</th><th>Members</th><th>Review and administrator</th></tr></thead>
    <tbody>
        @forelse($communities as $community)
            <tr>
                <td>
                    <b>{{ $community->name }}</b><small class="block">{{ $community->headquarters }}</small>
                    <small class="block">{{ \Illuminate\Support\Str::limit($community->description, 120) }}</small>
                    @if($community->website)<a href="{{ $community->website }}" target="_blank" rel="noopener noreferrer">Website ↗</a>@endif
                    @if($community->status === 'approved')
                        <small class="block"><a href="{{ route('communities.settings.edit', $community) }}">Edit community website</a> · <a href="{{ route('communities.content.index', $community) }}">Manage content</a></small>
                    @endif
                </td>
                <td>{{ $community->applicant_name ?? $community->submitter?->name ?? 'Not provided' }}<small class="block">{{ $community->applicant_email ?? $community->submitter?->email }}</small><small class="block">{{ $community->applicant_phone ?? $community->submitter?->mobile }}</small></td>
                <td><span class="status status-{{ $community->status }}">{{ ucfirst($community->status) }}</span></td>
                <td>{{ $community->memberships_count }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.communities.review', $community) }}" class="inline-form">
                        @csrf @method('PATCH')
                        <select name="status" aria-label="Review status"><option value="approved" @selected($community->status !== 'rejected')>Approve</option><option value="rejected" @selected($community->status === 'rejected')>Reject</option></select>
                        <select name="manager_user_id" aria-label="Community administrator">
                            <option value="">Select an active community admin account</option>
                            @foreach($activeUsers as $activeUser)
                                <option value="{{ $activeUser->id }}" @selected((string) old('manager_user_id', $community->managerMembership?->user_id) === (string) $activeUser->id)>{{ $activeUser->name }} ({{ $activeUser->email }})</option>
                            @endforeach
                        </select>
                        <input name="review_note" maxlength="2000" placeholder="Review note (optional)" value="{{ $community->review_note }}">
                        <label class="checkline"><input type="checkbox" name="verification_confirmed" value="1"> I verified the organization and contact details</label>
                        <button class="btn btn-small btn-primary" type="submit">Save</button>
                    </form>
                    @if($community->reviewed_at)<small class="block">Reviewed {{ $community->reviewed_at->format('d M Y') }} by {{ $community->reviewer?->name ?? 'Former administrator' }}</small>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No community submissions yet.</td></tr>
        @endforelse
    </tbody>
</table></div>{{ $communities->links() }}</section>
@endsection
