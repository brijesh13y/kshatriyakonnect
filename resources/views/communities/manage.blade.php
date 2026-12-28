@extends(auth()->user()->is_admin && !request()->attributes->get('community_tenant') ? 'layouts.backend' : 'layouts.app')
@section('title', 'Manage '.$community->name)
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
<section class="page-hero compact community-admin-hero">
    <div class="container community-hero">
        <span class="sr-only">OUR COMMUNITY · OUR SHARED FUTURE</span>
        @if($community->logo_path)<img class="community-logo community-logo-large" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="96" height="96" fetchpriority="high" decoding="async">@endif
        <span class="eyebrow eyebrow-light">{{ __('site.community.administration') }}</span>
        <h1>{{ $community->name }}</h1>
        <p>{{ __('site.community.manage_description') }}</p>
    </div>
</section>
<section class="section community-admin-page">
    <div class="container community-admin-container">
        <div class="community-admin-toolbar">
            <div><span class="eyebrow">Community workspace</span><h2>Manage your community</h2><p>Update your public identity, organize website content and review members from one place.</p></div>
            <div class="admin-actions">
            <a class="btn btn-outline" href="{{ $tenantCommunity ? route('tenant.settings.edit', ['tenant' => $community->tenant_slug]) : route('communities.settings.edit', $community) }}">{{ __('site.community.website_settings') }}</a>
            <a class="btn btn-primary" href="{{ $tenantCommunity ? route('tenant.content.index', ['tenant' => $community->tenant_slug]) : route('communities.content.index', $community) }}">{{ __('site.community.manage_content') }}</a>
            <a class="btn btn-outline" href="{{ route('communities.payouts', $community) }}">Community payouts</a>
            <a class="btn btn-outline" href="{{ $tenantCommunity ? route('tenant.home', ['tenant' => $community->tenant_slug]) : route('communities.show', $community) }}">{{ __('site.community.view') }}</a>
            </div>
        </div>
        <div class="admin-section-label"><span>01</span><div><b>Website structure</b><small>Keep your community information organized and current.</small></div></div>
        <div class="community-module-grid community-module-grid-organized">
            <article class="community-module-card">
                <span class="tag">{{ __('site.community.about') }}</span>
                <h3>{{ $community->name }}</h3>
                <p>{{ \Illuminate\Support\Str::limit($community->description, 110) }}</p>
                <a class="text-link" href="{{ $tenantCommunity ? route('tenant.settings.edit', ['tenant' => $community->tenant_slug]) : route('communities.settings.edit', $community) }}">{{ __('site.community.website_settings') }} ↗</a>
            </article>
            @foreach(\App\Models\ContentItem::COMMUNITY_PROFILE_MODULES as $module)
                <article class="community-module-card">
                    <span class="tag">{{ __('site.directory.modules.'.$module) }}</span>
                    <h3>{{ __('site.community.module_manage', ['module' => __('site.directory.modules.'.$module)]) }}</h3>
                    <p>{{ number_format($profileModuleCounts[$module] ?? 0) }} {{ __('site.community.module_entries') }}</p>
                    <div class="community-module-actions">
                        <a class="text-link" href="{{ $tenantCommunity ? route('tenant.content.index', ['tenant' => $community->tenant_slug, 'module' => $module]) : route('communities.content.index', ['community' => $community, 'module' => $module]) }}">{{ __('site.community.manage') }}</a>
                        <a class="text-link" href="{{ $tenantCommunity ? route('tenant.content.create', ['tenant' => $community->tenant_slug, 'module' => $module]) : route('communities.content.create', ['community' => $community, 'module' => $module]) }}">{{ __('site.community.add_entry') }} +</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="admin-section-label admin-section-label-members"><span>02</span><div><b>Membership administration</b><small>Review access, roles and district assignments.</small></div></div>
        <div class="admin-stats">
            <div class="stat-card"><span>{{ __('site.community.active_members') }}</span><b>{{ $active }}</b></div>
            <div class="stat-card"><span>{{ __('site.community.pending_requests') }}</span><b>{{ $pending }}</b></div>
            <div class="stat-card"><span>Paid registrations</span><b>{{ number_format($paymentSummary['paid_members']) }}</b></div>
            <div class="stat-card"><span>Total received</span><b>{{ $paymentDetails->first()?->currency ?? 'INR' }} {{ number_format($paymentSummary['total_received'], 2) }}</b></div>
        </div>
        <div class="panel table-wrap">
            <div class="admin-panel-heading"><div><span class="eyebrow">PAYMENT OVERVIEW</span><h2>Registration payments</h2><p class="muted">{{ number_format($paymentSummary['paid_payments']) }} paid transactions received so far. Registrations remain open; payout eligibility is shown separately after the {{ $community->settlement_hold_business_days ?? 2 }}-business-day settlement buffer.</p></div><a class="text-link" href="{{ route('communities.payouts', $community) }}">View payout requests ↗</a></div>
            <form class="admin-search-bar" method="GET" action="{{ url()->current() }}"><label><span class="sr-only">Search registration payments</span><input type="search" name="payment_search" value="{{ request('payment_search') }}" placeholder="Search member, email, payment ID or status"></label><button class="btn btn-small btn-primary" type="submit">Search</button>@if(request()->filled('payment_search'))<a class="btn btn-small btn-outline" href="{{ url()->current() }}">Clear</a>@endif</form>
            <table>
                <thead><tr><th>Member</th><th>Amount</th><th>Payment status</th><th>Received</th><th>Razorpay reference</th></tr></thead>
                <tbody>
                @forelse($paymentDetails as $payment)
                    <tr><td><b>{{ $payment->user?->name ?? 'Member' }}</b><small class="block">{{ $payment->user?->email }}</small></td><td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td><td><span class="status status-{{ $payment->status === 'paid' ? 'active' : 'pending' }}">{{ ucfirst($payment->status) }}</span></td><td>{{ $payment->paid_at?->format('d M Y, h:i A') ?? '—' }}</td><td>{{ $payment->gateway_payment_id ?: $payment->gateway_order_id }}</td></tr>
                @empty
                    <tr><td colspan="5" class="muted">No registration payment records yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="pagination">{{ $paymentDetails->links() }}</div>
        </div>
        <div class="panel table-wrap">
            <div class="admin-panel-heading"><div><span class="eyebrow">MEMBER APPROVALS</span><h2>Community members</h2><p class="muted">Showing 10 members per page. Search by member name, email, or mobile number.</p></div></div>
            <form class="admin-search-bar" method="GET" action="{{ url()->current() }}"><label><span class="sr-only">Search community members</span><input type="search" name="member_search" value="{{ request('member_search') }}" placeholder="Search member name, email or mobile"></label><button class="btn btn-small btn-primary" type="submit">Search</button>@if(request()->filled('member_search'))<a class="btn btn-small btn-outline" href="{{ url()->current() }}">Clear</a>@endif</form>
            <table>
                <thead><tr><th>{{ __('site.community.member') }}</th><th>{{ __('site.community.status') }}</th><th>{{ __('site.community.role_district') }}</th><th>{{ __('site.community.actions') }}</th></tr></thead>
                <tbody>
                    @forelse($memberships as $membership)
                        <tr>
                            @php($managedDistrict = $membership->district ?: $membership->user->profile?->district)
                            <td>{{ $membership->user->name }}<small class="block">{{ $membership->user->email }}</small>@if($membership->user->profile?->government_id_path)<a class="text-link block government-id-link" target="_blank" rel="noopener" href="{{ $tenantCommunity ? route('tenant.members.government-document', ['tenant' => $community->tenant_slug, 'user' => $membership->user]) : route('communities.members.government-document', [$community, $membership->user]) }}">View uploaded {{ $membership->user->profile->government_id_type ?? 'government ID' }} ↗</a>@else<small class="block government-id-missing">Government ID not uploaded</small>@endif</td>
                            <td><span class="status status-{{ $membership->status }}">{{ ucfirst($membership->status) }}</span>@if($membership->payment_status === 'pending')<small class="block">Payment pending</small>@elseif($membership->payment_status === 'paid')<small class="block">Payment received</small>@endif</td>
                            <td>{{ $membership->communityRole?->name ?? __('site.community.unknown_role') }}@if($managedDistrict)<small class="block">{{ $managedDistrict }}</small>@endif</td>
                            <td>
                                @if($membership->user_id !== auth()->id())
                                    <form method="POST" action="{{ $tenantCommunity ? route('tenant.members.update', ['tenant' => $community->tenant_slug, 'user' => $membership->user]) : route('communities.members.update', [$community, $membership->user]) }}" class="inline-form">
                                        @csrf @method('PATCH')
                                        <select name="status" aria-label="{{ __('site.community.status') }}">
                                            <option value="active" @selected($membership->status === 'active')>{{ __('site.community.approve') }}</option>
                                            <option value="rejected" @selected($membership->status === 'rejected')>{{ __('site.community.reject') }}</option>
                                        </select>
                                        <select name="role" aria-label="{{ __('site.community.role_district') }}" data-managed-role data-district-target="district-{{ $membership->id }}">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->slug }}" data-requires-district="{{ $role->requires_district ? '1' : '0' }}" @selected($membership->role === $role->slug)>{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                        <select id="district-{{ $membership->id }}" name="district" aria-label="District" data-managed-district data-state-id="{{ $membership->user->profile?->state_id }}" data-current-district="{{ $managedDistrict }}" data-districts-url-template="{{ url('/api/v1/locations/states/__STATE__/districts') }}">
                                            <option value="{{ $managedDistrict }}" @selected((string) $managedDistrict !== '')>{{ $managedDistrict ?: 'Select district' }}</option>
                                        </select>
                                        <button class="btn btn-small btn-primary" type="submit">{{ __('site.community.save') }}</button>
                                    </form>
                                @else
                                    <small>{{ $membership->communityRole?->name ?? __('site.community.unknown_role') }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('site.community.no_requests') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $memberships->links() }}</div>
    </div>
</section>
@endsection
