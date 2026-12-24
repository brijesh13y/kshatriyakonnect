<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Kshatriya Connect Admin</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/community.css') }}">
    <link rel="stylesheet" href="{{ asset('css/backend.css') }}?v={{ filemtime(public_path('css/backend.css')) }}">
</head>
<body class="backend-body">
    <a class="skip-link" href="#backend-main">Skip to administration content</a>
    <div class="backend-layout">
        <aside class="backend-sidebar">
            <a class="backend-brand" href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('images/kshatriya-connect-warrior-emblem.png') }}" alt="Kshatriya Connect logo" width="44" height="44" decoding="async">
                <span><b>KSHATRIYA CONNECT</b><small>PORTAL ADMIN</small></span>
            </a>
            <nav class="backend-nav" aria-label="Backend administration">
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Overview</a>
                <a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users*')) aria-current="page" @endif>Platform members</a>
                <a href="{{ route('admin.communities') }}" @if(request()->routeIs('admin.communities*')) aria-current="page" @endif>Community onboarding</a>
                <a href="{{ route('admin.community-roles') }}" @if(request()->routeIs('admin.community-roles*')) aria-current="page" @endif>Community roles</a>
                <a href="{{ route('admin.rajvansh-clans') }}" @if(request()->routeIs('admin.rajvansh-clans*')) aria-current="page" @endif>Clan / Surname mappings</a>
                <a href="{{ route('admin.certificate-templates') }}" @if(request()->routeIs('admin.certificate-templates*')) aria-current="page" @endif>Certificate templates</a>
                <a href="{{ route('admin.payments.gateway') }}" @if(request()->routeIs('admin.payments.gateway*')) aria-current="page" @endif>Razorpay payments</a>
                <a href="{{ route('admin.grievances') }}" @if(request()->routeIs('admin.grievances*')) aria-current="page" @endif>Helpdesk feedback</a>
                <a href="{{ route('admin.content') }}" @if(request()->routeIs('admin.content*')) aria-current="page" @endif>Platform content</a>
            </nav>
            <div class="backend-sidebar-footer">
                <span>Signed in as</span>
                <b>{{ auth()->user()->name }}</b>
                <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">Open public website ↗</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-small btn-outline" type="submit">Sign out</button>
                </form>
            </div>
        </aside>
        <div class="backend-main">
            <header class="backend-topbar">
                <span>Portal Administration</span>
                <span>{{ auth()->user()->email }}</span>
            </header>
            @if(session('success'))
                <div class="flash success backend-flash" role="status" aria-live="polite">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="flash error backend-flash" role="alert">
                    <b>Please review the following:</b>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <main id="backend-main" class="backend-content">
                @yield('content')
            </main>
            <footer class="backend-footer">Restricted portal administration · Kshatriya Connect</footer>
        </div>
    </div>
</body>
</html>
