@extends('layouts.app')
@section('title', 'Choose a Community')
@section('content')
<section class="page-hero compact registration-choice-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ __('site.auth.registration') }}</span>
        <h1>{{ __('site.auth.choose') }}</h1>
        <p>{{ __('site.auth.choose_help') }}</p>
    </div>
</section>
<section class="section registration-choice-page">
    <div class="container">
        <div class="listing-grid">
            @forelse($communities as $community)
                <article class="listing-card community-card">
                    @if($community->logo_path)
                        <img class="community-logo" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="72" height="72" loading="lazy" decoding="async">
                    @else
                        <span class="community-logo community-logo-placeholder" aria-hidden="true">{{ mb_substr($community->name, 0, 1) }}</span>
                    @endif
                    <h3>{{ $community->name }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($community->description, ['html_input' => 'strip', 'allow_unsafe_links' => false])), 140) }}</p>
                    @if($community->headquarters)<small>⌖ {{ $community->headquarters }}</small>@endif
                    <small>{{ number_format($community->active_memberships_count) }} {{ __('site.community.members') }}</small>
                    <a class="btn btn-primary community-select-button" href="{{ route('tenant.register', ['tenant' => $community->tenant_slug]) }}">{{ __('site.auth.register_with') }}</a>
                </article>
            @empty
                <div class="empty-state">{{ __('site.auth.none_available') }}</div>
            @endforelse
        </div>
        <div class="registration-submit">
            <a class="btn btn-outline" href="{{ route('register', ['community' => 'none']) }}">{{ __('site.auth.continue_without') }}</a>
            <p>{{ __('site.auth.onboard_prompt') }} <a href="{{ route('communities.apply') }}">{{ __('site.auth.submit_application') }}</a>.</p>
        </div>
    </div>
</section>
@endsection
