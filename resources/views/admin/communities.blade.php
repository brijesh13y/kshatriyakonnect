@extends('layouts.backend')
@section('title', 'Review Communities')
@section('content')
<section class="admin-page-heading"><div><span class="eyebrow">COMMUNITY MANAGEMENT</span><h1>Community applications</h1><p>Verify applicant details, record your decision, assign an administrator, and manage the community lifecycle.</p></div></section>
<section class="admin-dashboard-content">
<div class="admin-community-help" role="note"><div><span class="eyebrow">APPROVAL WORKFLOW</span><h2>How to enable a Community Admin</h2><p>Make sure the intended person has an active platform account in <a href="{{ route('admin.users') }}">Platform members</a>. Then select that account below, choose <b>Approve</b>, confirm the organization details, and save. The selected account will receive the Community Admin role for this community automatically.</p>@if($activeUsers->isEmpty())<strong class="admin-community-help-warning">No active platform accounts are available. Activate or create the administrator account in Platform members first.</strong>@endif</div><span class="admin-community-help-step">1. Active account<br>2. Approve<br>3. Confirm details</span></div>
<div class="admin-community-metrics">
    <div><span>Pending review</span><b>{{ $communityMetrics->get('pending', 0) }}</b></div>
    <div><span>Approved</span><b>{{ $communityMetrics->get('approved', 0) }}</b></div>
    <div><span>Rejected</span><b>{{ $communityMetrics->get('rejected', 0) }}</b></div>
</div>
<form class="admin-filter-bar" method="GET" action="{{ route('admin.communities') }}">
    <label class="admin-search-field"><span class="sr-only">Search applications</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search community or applicant"></label>
    <label><span class="sr-only">Filter by review status</span><select name="status"><option value="">All statuses</option>@foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
    <button class="btn btn-primary" type="submit">Apply filters</button>
    @if(request()->hasAny(['q','status']))<a class="btn btn-outline" href="{{ route('admin.communities') }}">Clear</a>@endif
</form>
<div class="panel table-wrap"><table>
    <thead><tr><th>Community</th><th>Applicant contact</th><th>Status</th><th>Members</th><th>Payments received</th><th>Review and administrator</th></tr></thead>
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
                    <small class="block"><a href="{{ route('admin.communities.finance', $community) }}"><b>Membership &amp; finance settings</b></a></small>
                </td>
                <td>{{ $community->applicant_name ?? $community->submitter?->name ?? 'Not provided' }}<small class="block">{{ $community->applicant_email ?? $community->submitter?->email }}</small><small class="block">{{ $community->applicant_phone ?? $community->submitter?->mobile }}</small></td>
                <td><span class="status status-{{ $community->status }}">{{ ucfirst($community->status) }}</span></td>
                <td>{{ $community->memberships_count }}<small class="block">{{ $community->paid_members_count }} paid</small></td>
                <td>{{ $community->paid_payments_count }} payments<small class="block">INR {{ number_format((float) ($community->total_payment_received ?? 0), 2) }}</small><small class="block"><a href="{{ route('admin.payouts', ['community_id' => $community->id]) }}">View payout queue</a></small></td>
                <td>
                    <form method="POST" action="{{ route('admin.communities.review', $community) }}" class="admin-community-review-form">
                        @csrf @method('PATCH')
                        <select name="status" aria-label="Review status"><option value="approved" @selected($community->status !== 'rejected')>Approve</option><option value="rejected" @selected($community->status === 'rejected')>Reject</option></select>
                        <select name="manager_user_id" aria-label="Community administrator">
                            <option value="">Select an active community admin account</option>
                            @foreach($activeUsers as $activeUser)
                                <option value="{{ $activeUser->id }}" @selected((string) old('manager_user_id', $community->managerMembership?->user_id) === (string) $activeUser->id)>{{ $activeUser->name }} ({{ $activeUser->email }}){{ $activeUser->mobile ? ' · '.$activeUser->mobile : '' }}</option>
                            @endforeach
                        </select>
                        @error('manager_user_id')<small class="field-error">{{ $message }}</small>@enderror
                        <input name="review_note" maxlength="2000" placeholder="Review note (optional)" value="{{ $community->review_note }}">
                        <label class="verification-check"><input type="checkbox" name="verification_confirmed" value="1" @checked($community->verification_confirmed)> <span>I verified the organization and contact details</span></label>
                        <button class="btn btn-small btn-primary" type="submit">Save</button>
                    </form>
                    @if($community->reviewed_at)<small class="block">Reviewed {{ $community->reviewed_at->format('d M Y') }} by {{ $community->reviewer?->name ?? 'Former administrator' }}</small>@endif
                    @if($community->verification_confirmed)<small class="block verification-meta">✓ Verification confirmed {{ $community->verification_confirmed_at?->format('d M Y, h:i A') }} by {{ $community->verificationConfirmer?->name ?? 'Former administrator' }}</small>@endif
                    <form method="POST" action="{{ route('admin.communities.delete', $community) }}" class="inline" onsubmit="return confirm('Permanently delete this community and all related content, memberships, payments, documents and uploaded files? Member user accounts will be retained.')">
                        @csrf @method('DELETE')
                        <button class="link-danger" type="submit">Delete community permanently</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No community submissions yet.</td></tr>
        @endforelse
    </tbody>
</table></div>
@if($communities->hasPages())
    <nav class="admin-pagination" aria-label="Community applications pagination">
        @if($communities->onFirstPage())<span class="is-disabled">Previous</span>@else<a href="{{ $communities->previousPageUrl() }}" rel="prev">Previous</a>@endif
        @foreach($communities->getUrlRange(max(1, $communities->currentPage() - 2), min($communities->lastPage(), $communities->currentPage() + 2)) as $page => $url)
            @if($page === $communities->currentPage())<span class="is-current" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
        @endforeach
        @if($communities->hasMorePages())<a href="{{ $communities->nextPageUrl() }}" rel="next">Next</a>@else<span class="is-disabled">Next</span>@endif
    </nav>
@endif
</section>
@endsection
