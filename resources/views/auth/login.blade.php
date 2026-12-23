@extends('layouts.app')
@section('title', __('site.nav.login'))
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
<section class="auth-section auth-login-page">
    <div class="container auth-layout">
        <aside class="auth-aside">
            <span class="auth-aside-kicker">KSHATRIYA CONNECT</span>
            <img src="{{ asset('images/kshatriya-connect-warrior-emblem.png') }}" alt="Kshatriya Connect" loading="eager" decoding="async">
            <h2>One community.<br><em>Many possibilities.</em></h2>
            <p>Stay connected with your people, discover opportunities and take the next step together.</p>
            <span class="auth-aside-motto">संस्कार · सेवा · एकता</span>
        </aside>
        <div class="auth-card">
            <span class="eyebrow">{{ __('site.member.portal') }}</span>
            <h1>{{ __('site.auth.login_title') }}</h1>
            <p>{{ __('site.auth.login_help') }}</p>
            <form method="POST" action="{{ $tenantCommunity ? route('tenant.login.store', ['tenant' => $tenantCommunity->tenant_slug]) : route('login.store') }}">
                @csrf
                <label>{{ __('site.social.login_identifier') }}<input type="text" name="login" value="{{ old('login', old('email')) }}" autocomplete="username" required autofocus @error('login') aria-invalid="true" @enderror>@error('login')<small class="field-error" role="alert">{{ $message }}</small>@enderror</label>
                <label>{{ __('site.auth.password') }}<input type="password" name="password" autocomplete="current-password" required @error('password') aria-invalid="true" @enderror>@error('password')<small class="field-error" role="alert">{{ $message }}</small>@enderror</label>
                <label class="checkline"><input type="checkbox" name="remember"> <span>{{ __('site.auth.remember') }}</span></label>
                <button class="btn btn-primary btn-full" type="submit">{{ __('site.auth.sign_in') }} <span aria-hidden="true">↗</span></button>
            </form>
            <p class="auth-foot">{{ __('site.auth.new_member') }} <a href="{{ $tenantCommunity ? route('tenant.register', ['tenant' => $tenantCommunity->tenant_slug]) : route('register') }}">{{ __('site.auth.create_account') }}</a></p>
        </div>
    </div>
</section>
@endsection
