@extends('layouts.app')
@section('title', __('site.member.dashboard'))
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
@php($memberProfileUrl = $tenantCommunity ? route('tenant.member.profile', ['tenant' => $tenantCommunity->tenant_slug]) : route('member.profile'))
@php($activeMemberships = $memberships->where('status', 'active')->count())
@php($pendingMemberships = $memberships->where('status', 'pending')->count())
<section class="page-hero compact member-dashboard-hero"><div class="container member-dashboard-hero-inner"><div><span class="eyebrow eyebrow-light">{{ __('site.member.portal') }}</span><h1>{{ __('site.member.hello') }}, {{ auth()->user()->name }}.</h1><p>{{ __('site.member.dashboard_description') }}</p></div><div class="member-dashboard-seal" aria-hidden="true">✦</div></div></section>
<section class="section member-dashboard-section"><div class="container">
    <div class="member-stat-grid">
        <div class="member-stat-card"><span class="member-stat-icon">✦</span><small>Account status</small><strong>{{ $activeMemberships > 0 ? 'Active' : ucfirst(auth()->user()->status) }}</strong><em>{{ $activeMemberships > 0 ? 'Community membership approved' : 'Keep your profile current' }}</em></div>
        <div class="member-stat-card"><span class="member-stat-icon">♧</span><small>Communities</small><strong>{{ $memberships->count() }}</strong><em>{{ $activeMemberships }} active · {{ $pendingMemberships }} pending</em></div>
        <div class="member-stat-card"><span class="member-stat-icon">▣</span><small>Certificates</small><strong>{{ $documents->count() }}</strong><em>Official community documents</em></div>
    </div>
    @if($pendingPayments->isNotEmpty())
        <div class="panel payment-resume-panel">
            <div class="panel-head"><div><span class="eyebrow">PAYMENT ACTION REQUIRED</span><h2>Complete your pending registration</h2><p class="muted">A previous payment was not completed. You can safely resume it below.</p></div></div>
            @foreach($pendingPayments as $pendingPayment)
                <div class="payment-resume-row"><div><b>{{ $pendingPayment->community?->name ?? 'Community registration' }}</b><small class="block">{{ $pendingPayment->currency }} {{ number_format((float) $pendingPayment->amount, 2) }} · Started {{ $pendingPayment->created_at?->format('d M Y, h:i A') }}</small></div><a class="btn btn-primary" href="{{ route('member.community-payment.show', $pendingPayment) }}">Complete payment</a></div>
            @endforeach
        </div>
    @endif
    <div class="dashboard-grid">
        <div class="dashboard-main">
            <div class="panel">
                <div class="panel-head"><div><span class="eyebrow">{{ __('site.member.account') }}</span><h2>{{ __('site.member.overview') }}</h2></div><span class="status status-{{ auth()->user()->status }}">{{ __('site.common.'.auth()->user()->status) }}</span></div>
                <p>{{ __('site.member.account_status', ['status' => __('site.common.'.auth()->user()->status)]) }}</p>
                <a class="btn btn-primary" href="{{ $memberProfileUrl }}">{{ __('site.member.complete_profile') }} ↗</a>
            </div>
            <div class="panel">
                <div class="panel-head"><div><span class="eyebrow">{{ __('site.member.organizations') }}</span><h3>{{ __('site.member.my_communities') }}</h3></div><a class="text-link" href="{{ $tenantCommunity ? route('tenant.home', ['tenant' => $tenantCommunity->tenant_slug]) : route('communities.index') }}">{{ $tenantCommunity ? $tenantCommunity->name : __('site.member.explore') }} ↗</a></div>
                @if($memberships->isNotEmpty())
                    <div class="community-memberships">
                        @foreach($memberships as $membership)
                            @if($membership->community)
                                <a class="community-membership-card" href="{{ $tenantCommunity ? route('tenant.home', ['tenant' => $tenantCommunity->tenant_slug]) : route('communities.show', $membership->community) }}">
                                    @if($membership->community->logo_path)<img class="community-logo" src="{{ $membership->community->logo_url }}" alt="{{ $membership->community->name }} logo" width="56" height="56" loading="lazy" decoding="async">@endif
                                    <span><b>{{ $membership->community->name }}</b><small>{{ __('site.common.'.$membership->status) }} · {{ $membership->communityRole?->name ?? __('site.community.unknown_role') }}</small></span>
                                </a>
                                @if($membership->status === 'active' && $membership->communityRole?->slug === 'community_admin')
                                    <a class="text-link community-manage-link" href="{{ $tenantCommunity ? route('tenant.manage', ['tenant' => $tenantCommunity->tenant_slug]) : route('communities.manage', $membership->community) }}">Manage {{ $membership->community->name }} ↗</a>
                                @endif
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="muted">{{ __('site.member.not_joined') }}</p>
                @endif
                @unless($tenantCommunity)
                    <a class="btn btn-outline" href="{{ route('communities.index') }}">{{ __('site.member.find') }}</a>
                    <a class="text-link community-apply-link" href="{{ route('communities.apply') }}">{{ __('site.member.onboard') }} ↗</a>
                @endunless
            </div>
            <div class="panel">
                <div class="panel-head"><div><span class="eyebrow">{{ __('site.member.documents') }}</span><h3>{{ __('site.member.certificates') }}</h3></div></div>
                @forelse($documents as $document)
                    <p><b>{{ $document->role_title }}</b> · {{ $document->community_name }}<br><small>{{ $document->letter_number }} · Issued {{ $document->issued_at?->format('d M Y') }}</small></p>
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.member.documents.download', ['tenant' => $tenantCommunity->tenant_slug, 'document' => $document]) : route('member.documents.download', $document) }}">{{ __('site.member.download') }} ↗</a>
                @empty
                    <p class="muted">{{ __('site.member.certificate_help') }}</p>
                @endforelse
            </div>
            <div class="quick-grid">
                <a class="quick-link" href="{{ $memberProfileUrl }}">✦ <b>{{ __('site.member.profile') }}</b><small>{{ __('site.member.profile_privacy') }}</small></a>
                <a class="quick-link" href="{{ $tenantCommunity ? route('tenant.directory', ['tenant' => $tenantCommunity->tenant_slug, 'module' => 'jobs']) : route('directory','jobs') }}">↗ <b>{{ __('site.member.careers') }}</b><small>{{ __('site.member.careers_help') }}</small></a>
                <a class="quick-link" href="{{ $tenantCommunity ? route('tenant.directory', ['tenant' => $tenantCommunity->tenant_slug, 'module' => 'events']) : route('directory','events') }}">▣ <b>{{ __('site.member.events') }}</b><small>{{ __('site.member.events_help') }}</small></a>
            </div>
        </div>
        <aside class="panel"><h3>{{ __('site.member.profile_privacy') }}</h3><p class="muted">{{ __('site.member.profile_help') }}</p><a class="text-link" href="{{ $memberProfileUrl }}">{{ __('site.member.manage_profile') }} ↗</a>@if(auth()->user()->is_admin)<hr><a class="text-link" href="{{ route('admin.dashboard') }}">{{ __('site.nav.admin') }} ↗</a>@endif</aside>
    </div>
</div></section>
@endsection
