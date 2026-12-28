<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#6e291f">
    <title>@yield('title', __('site.brand.name')) | {{ __('site.brand.meta_tagline') }}</title>
    <meta name="description" content="@yield('description', __('site.brand.meta_description'))">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/traditional.css') }}?v={{ filemtime(public_path('css/traditional.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/community.css') }}?v={{ filemtime(public_path('css/community.css')) }}">
</head>
<body>
    <a class="skip-link" href="#main-content">{{ __('site.common.skip') }}</a>
    @php($tenantCommunity = request()->attributes->get('community_tenant'))
    @php($tenantHomeUrl = $tenantCommunity ? route('tenant.home', ['tenant' => $tenantCommunity->tenant_slug]) : route('home'))
    @php($globalHomeUrl = route('home'))
    @php($tenantPagesUrl = $tenantCommunity ? route('tenant.pages.index', ['tenant' => $tenantCommunity->tenant_slug]) : route('about'))
    @php($pathWithoutLocale = trim(preg_replace('#^(en|hi)(/|$)#', '', request()->path()), '/'))
    @php($languageUrl = fn ($locale) => url('/'.$locale.($pathWithoutLocale ? '/'.$pathWithoutLocale : '')))
    @php($portalUrl = $tenantCommunity ? route('tenant.member.dashboard', ['tenant' => $tenantCommunity->tenant_slug]) : (auth()->user()?->is_admin ? route('admin.dashboard') : route('member.dashboard')))
    @php($profileUrl = $tenantCommunity ? route('tenant.member.profile', ['tenant' => $tenantCommunity->tenant_slug]) : route('member.profile'))
    @php($communitiesUrl = route('communities.index'))
    @php($logoutUrl = $tenantCommunity ? route('tenant.logout', ['tenant' => $tenantCommunity->tenant_slug]) : route('logout'))

    <div class="topline">
        <div class="container topinner">
            <span>{{ __('site.common.heritage_motto') }}</span>
            <div class="site-tools">
                <div class="site-tool-form" aria-label="{{ __('site.language.label') }}">
                    <a href="{{ $languageUrl('en') }}" @if(app()->getLocale() === 'en') aria-current="page" @endif>{{ __('site.language.english') }}</a>
                    <a href="{{ $languageUrl('hi') }}" @if(app()->getLocale() === 'hi') aria-current="page" @endif>{{ __('site.language.hindi') }}</a>
                </div>
                <div class="accessibility-tools" role="group" aria-label="{{ __('site.accessibility.controls') }}">
                    <button type="button" data-text-size="decrease" aria-label="{{ __('site.accessibility.decrease_text') }}">A−</button>
                    <button type="button" data-text-size="increase" aria-label="{{ __('site.accessibility.increase_text') }}">A+</button>
                    <button type="button" data-contrast-toggle aria-label="{{ __('site.accessibility.contrast') }}" aria-pressed="false">◐</button>
                </div>
            </div>
        </div>
    </div>

    <header class="site-header">
        <div class="container navwrap">
            <a class="brand" href="{{ $globalHomeUrl }}" aria-label="{{ __('site.brand.home_label') }}">
                <img class="brandmark{{ $siteLogoIsMain ? ' brandmark-main' : '' }}" src="{{ $siteLogoUrl }}" alt="{{ $siteLogoIsMain ? __('site.brand.logo_alt') : $siteBrandName.' logo' }}" width="{{ $siteLogoIsMain ? 180 : 48 }}" height="{{ $siteLogoIsMain ? 60 : 48 }}" fetchpriority="high" decoding="async">
                @if(!$siteLogoIsMain && !$tenantCommunity)
                    <span>
                        <b>{{ $siteBrandName }}</b>
                        <small>{{ __('site.brand.community_portal') }}</small>
                    </span>
                @endif
            </a>

            <button class="navtoggle" type="button" aria-label="{{ __('site.nav.open') }}" data-open-label="{{ __('site.nav.open') }}" data-close-label="{{ __('site.nav.close') }}" aria-controls="primary-navigation" aria-expanded="false">
                <span aria-hidden="true">☰</span>
            </button>

            <nav class="mainnav" id="primary-navigation" aria-label="{{ __('site.nav.main') }}">
                <a href="{{ $globalHomeUrl }}" @if(request()->routeIs('home')) aria-current="page" @endif>{{ __('site.nav.home') }}</a>
                <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>{{ __('site.nav.about') }}</a>
                <a href="{{ route('services') }}" @if(request()->routeIs('services')) aria-current="page" @endif>{{ __('site.nav.services') }}</a>
                <a href="{{ route('products') }}" @if(request()->routeIs('products')) aria-current="page" @endif>{{ __('site.nav.products') }}</a>
                <a href="{{ route('communities.index') }}" @if(request()->routeIs('communities.*')) aria-current="page" @endif>{{ __('site.nav.communities') }}</a>
                <a href="{{ route('directory', 'events') }}" @if(request()->is('directory/events*')) aria-current="page" @endif>{{ __('site.nav.events') }}</a>
                <a href="{{ route('directory', 'news') }}" @if(request()->is('directory/news*')) aria-current="page" @endif>{{ __('site.nav.news') }}</a>
                <a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>{{ __('site.nav.contact') }}</a>

                <div class="mobile-actions">
                    @auth
                        @include('partials.account-menu')
                    @else
                        <a class="navlogin" href="{{ $tenantCommunity ? route('tenant.login', ['tenant' => $tenantCommunity->tenant_slug]) : route('login') }}">{{ __('site.nav.login') }}</a>
                        <a class="btn btn-small btn-primary" href="{{ $tenantCommunity ? route('tenant.register', ['tenant' => $tenantCommunity->tenant_slug]) : route('register') }}">{{ __('site.nav.join') }}</a>
                    @endauth
                </div>
            </nav>

            <div class="navactions">
                @auth
                    @include('partials.account-menu')
                @else
                    <a class="navlogin" href="{{ $tenantCommunity ? route('tenant.login', ['tenant' => $tenantCommunity->tenant_slug]) : route('login') }}">{{ __('site.nav.login') }}</a>
                    <a class="btn btn-small btn-primary" href="{{ $tenantCommunity ? route('tenant.register', ['tenant' => $tenantCommunity->tenant_slug]) : route('register') }}">{{ __('site.nav.join') }}</a>
                @endauth
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="container flash success" role="status" aria-live="polite">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="container flash error" role="alert">
            <b>{{ __('site.common.review_errors') }}</b>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    @include('partials.social-feedback-rail')

    @include('partials.footer')

    <button class="back-to-top" type="button" data-back-to-top aria-label="Back to top" title="Back to top" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M12 19V5m-6 6 6-6 6 6" />
        </svg>
    </button>

    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
