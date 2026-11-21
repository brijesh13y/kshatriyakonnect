<details class="account-menu">
    <summary aria-label="{{ __('site.nav.account_menu') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <circle cx="12" cy="8" r="3.5"></circle>
            <path d="M5 20c.5-3.6 3.2-5.5 7-5.5s6.5 1.9 7 5.5"></path>
        </svg>
        <span class="account-menu-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
        <span class="account-menu-name">{{ auth()->user()->name }}</span>
        <span class="account-menu-chevron" aria-hidden="true">
            <svg viewBox="0 0 20 20" focusable="false"><path d="m5.5 7.75 4.5 4.5 4.5-4.5"></path></svg>
        </span>
    </summary>
    <div class="account-menu-dropdown">
        <a class="account-menu-link {{ request()->routeIs('member.dashboard', 'tenant.member.dashboard') ? 'is-active' : '' }}" href="{{ $portalUrl }}">
            <span class="account-menu-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg></span>
            <span class="account-menu-link-copy">{{ __('site.nav.dashboard') }}<small>Overview and activity</small></span>
        </a>
        <a class="account-menu-link {{ request()->routeIs('member.profile', 'tenant.member.profile') ? 'is-active' : '' }}" href="{{ $profileUrl }}">
            <span class="account-menu-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="8" r="3.5"></circle><path d="M5 20c.5-3.6 3.2-5.5 7-5.5s6.5 1.9 7 5.5"></path><path d="m16.5 5.5 2 2"></path></svg></span>
            <span class="account-menu-link-copy">{{ __('site.nav.update_profile') }}<small>Personal details and preferences</small></span>
        </a>
        <a class="account-menu-link {{ request()->routeIs('communities.index') ? 'is-active' : '' }}" href="{{ $communitiesUrl }}">
            <span class="account-menu-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><circle cx="9" cy="8" r="3"></circle><path d="M3.5 19c.4-3.1 2.3-4.8 5.5-4.8s5.1 1.7 5.5 4.8"></path><circle cx="17" cy="9" r="2.4"></circle><path d="M15.2 14.6c2.8-.1 4.5 1.4 5.2 3.7"></path></svg></span>
            <span class="account-menu-link-copy">{{ __('site.nav.communities') }}<small>Explore your communities</small></span>
        </a>
        @if($tenantCommunity && $tenantCommunity->canBeManagedBy(auth()->user()))
            <a href="{{ route('tenant.manage', ['tenant' => $tenantCommunity->tenant_slug]) }}">{{ __('site.community.manage') }} · {{ $tenantCommunity->name }}</a>
        @elseif(!$tenantCommunity)
            @foreach($siteMemberships->where('status', 'active')->where('role', 'community_admin') as $membership)
                @if($membership->community)
                    <a href="{{ route('communities.manage', $membership->community) }}">{{ __('site.nav.manage_community', ['name' => $membership->community->name]) }}</a>
                @endif
            @endforeach
        @endif
        @if(auth()->user()->is_admin)
        <a class="account-menu-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">
            <span class="account-menu-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M4 20V9l8-5 8 5v11"></path><path d="M8 20v-6h8v6M9 9h.01M12 9h.01M15 9h.01"></path></svg></span>
            <span class="account-menu-link-copy">{{ __('site.nav.admin') }}<small>Platform administration</small></span>
        </a>
        @endif
        <form method="POST" action="{{ $logoutUrl }}">
            @csrf
            <button class="account-menu-link account-menu-logout" type="submit">
                <span class="account-menu-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M10 5H5v14h5"></path><path d="m14 8 4 4-4 4M8 12h10"></path></svg></span>
                <span class="account-menu-link-copy">{{ __('site.nav.logout') }}<small>Sign out securely</small></span>
            </button>
        </form>
    </div>
</details>
