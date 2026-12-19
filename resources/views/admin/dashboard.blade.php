@extends('layouts.backend')
@section('title', 'Dashboard')
@section('content')
<section class="admin-page-heading">
    <div><span class="eyebrow">OVERVIEW</span><h1>Portal dashboard</h1><p>A quick view of platform activity and items that need attention.</p></div>
    <div class="admin-page-actions"><a class="btn btn-outline" href="{{ route('admin.payouts') }}">Payout approvals</a>@if($servicesIntro)<a class="btn btn-outline" href="{{ route('admin.content.edit',$servicesIntro) }}">Edit homepage services</a>@else<a class="btn btn-outline" href="{{ route('admin.content', ['module' => 'pages']) }}">Homepage &amp; Services</a>@endif<a class="btn btn-primary" href="{{ route('admin.content.create') }}">Create content</a></div>
</section>
<section class="admin-dashboard-content admin-dashboard-page">
    <div class="admin-section-intro">
        <div><span class="eyebrow">AT A GLANCE</span><h2>Today on the platform</h2></div>
        <span class="admin-section-note">Live platform totals</span>
    </div>
    <div class="admin-stat-grid">
        <a class="admin-stat-card" href="{{ route('admin.users') }}"><span>Platform members</span><b>{{ number_format($members) }}</b><small>All registered accounts</small></a>
        <a class="admin-stat-card admin-stat-attention" href="{{ route('admin.users', ['status' => 'pending']) }}"><span>Pending member reviews</span><b>{{ number_format($pending) }}</b><small>Accounts awaiting review</small></a>
        <a class="admin-stat-card" href="{{ route('admin.communities') }}"><span>Communities</span><b>{{ number_format($communities) }}</b><small>All submitted organizations</small></a>
        <a class="admin-stat-card admin-stat-attention" href="{{ route('admin.communities', ['status' => 'pending']) }}"><span>Pending communities</span><b>{{ number_format($pendingCommunities) }}</b><small>Applications needing verification</small></a>
        <a class="admin-stat-card" href="{{ route('admin.content') }}"><span>Content entries</span><b>{{ number_format($items) }}</b><small>Platform listings and updates</small></a>
        <a class="admin-stat-card" href="{{ route('admin.grievances') }}"><span>Helpdesk feedback</span><b>View</b><small>Contact messages and feedback</small></a>
    </div>
    <section class="panel admin-featured-content"><div class="admin-panel-heading"><div><span class="eyebrow">HOMEPAGE &amp; SERVICES</span><h2>Everything you need to move forward</h2><p>Edit the English and Hindi heading and description shown on both public pages.</p></div>@if($servicesIntro)<a class="btn btn-primary" href="{{ route('admin.content.edit',$servicesIntro) }}">Edit English / Hindi</a>@else<a class="btn btn-primary" href="{{ route('admin.content', ['module' => 'pages']) }}">Open page content</a>@endif</div></section>
    <div class="admin-dashboard-grid">
        <section class="panel">
            <div class="admin-panel-heading"><div><span class="eyebrow">MEMBER ACTIVITY</span><h2>Recent registrations</h2></div><a class="text-link" href="{{ route('admin.users') }}">View all members ↗</a></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Member</th><th>Status</th><th>Joined</th></tr></thead>
                    <tbody>
                        @forelse($recent as $user)
                            <tr><td><b>{{ $user->name }}</b><small class="block">{{ $user->email }}</small></td><td><span class="status status-{{ $user->status }}">{{ ucfirst($user->status) }}</span></td><td>{{ $user->created_at->format('d M Y') }}</td></tr>
                        @empty
                            <tr><td colspan="3">No registrations yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel">
            <div class="admin-panel-heading"><div><span class="eyebrow">COMMUNITY QUEUE</span><h2>Awaiting verification</h2></div><a class="text-link" href="{{ route('admin.communities', ['status' => 'pending']) }}">Review queue ↗</a></div>
            <div class="admin-queue-list">
                @forelse($recentCommunities as $community)
                    <a class="admin-queue-item" href="{{ route('admin.communities', ['status' => 'pending']) }}">
                        <span class="admin-queue-avatar">{{ mb_substr($community->name, 0, 1) }}</span>
                        <span><b>{{ $community->name }}</b><small>{{ $community->applicant_name ?? 'Applicant details unavailable' }} · {{ $community->created_at->diffForHumans() }}</small></span>
                        <span class="status status-pending">Pending</span>
                    </a>
                @empty
                    <p class="admin-empty">No community applications are waiting for review.</p>
                @endforelse
            </div>
        </section>
    </div>
</section>
@endsection
