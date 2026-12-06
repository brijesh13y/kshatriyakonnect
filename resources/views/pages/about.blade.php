@extends('layouts.app')
@section('title', __('site.nav.about'))
@section('content')

<section class="about-hero">
    <div class="about-hero-pattern" aria-hidden="true"></div>
    <div class="container about-hero-grid">
        <div class="about-hero-copy">
            <span class="about-kicker"><i aria-hidden="true">✦</i> {{ __('site.nav.about') }}</span>
            <h1>{{ __('site.pages.about_hero_title') }} <em>{{ __('site.pages.about_hero_accent') }}</em></h1>
            <p class="about-hero-lead">{{ __('site.pages.about_description') }}</p>
            <div class="about-hero-actions">
                <a class="btn btn-gold" href="{{ route('register') }}">{{ __('site.auth.register') }} <span aria-hidden="true">↗</span></a>
                <a class="about-hero-link" href="{{ route('contact') }}">{{ __('site.nav.contact') }} <span aria-hidden="true">→</span></a>
            </div>
        </div>
        <div class="about-hero-art" aria-label="Kshatriya Connect emblem">
            <span class="about-hero-ring about-hero-ring-one" aria-hidden="true"></span>
            <span class="about-hero-ring about-hero-ring-two" aria-hidden="true"></span>
            <img src="{{ asset('images/kshatriya-connect-warrior-emblem.png') }}" alt="Kshatriya Connect" loading="eager" decoding="async">
            <div class="about-hero-seal"><strong>{{ __('site.pages.about_seal_title') }}</strong><span>{{ __('site.pages.about_motto') }}</span></div>
        </div>
    </div>
    <div class="container about-hero-bottom"><span>{{ __('site.pages.about_rooted') }}</span><span class="about-hero-line"></span><span>{{ __('site.pages.about_growing') }}</span></div>
</section>

<section class="about-story section">
    <div class="container about-story-grid">
        <div class="about-section-intro"><span class="about-kicker">01 <i aria-hidden="true">✦</i> {{ __('site.pages.about_who_we_are') }}</span><h2>{{ __('site.pages.about_heading') }}</h2><span class="about-rule" aria-hidden="true"></span></div>
        <div class="about-story-copy"><p class="about-lead-copy">{{ __('site.pages.about_who_we_are_text') }}</p><p>{{ __('site.pages.mission_1') }}</p><div class="about-year-card"><span class="about-year-icon" aria-hidden="true">✦</span><span><strong>{{ __('site.pages.about_registration_year') }}</strong><small>{{ __('site.pages.about_registration_support') }}</small></span></div></div>
    </div>
</section>

<section class="about-vision section">
    <div class="container about-vision-grid"><div class="about-vision-badge"><span>{{ __('site.pages.about_vision_badge_label') }}</span><strong>{{ __('site.pages.about_vision_badge_title') }}</strong><small>{{ __('site.pages.about_vision_badge_hindi') }}</small></div><div><span class="about-kicker about-kicker-light">02 <i aria-hidden="true">✦</i> {{ __('site.pages.about_vision_title') }}</span><h2>{{ __('site.pages.vision') }}</h2><p>{{ __('site.pages.about_vision_text') }}</p></div></div>
</section>

<section class="about-mission section">
    <div class="container"><div class="about-section-heading"><span class="about-kicker">03 <i aria-hidden="true">✦</i> {{ __('site.pages.about_mission_title') }}</span><h2>{{ __('site.pages.about_mission_heading') }} <span class="about-heading-accent">{{ __('site.pages.about_mission_accent') }}</span></h2><p>{{ __('site.pages.about_mission_description') }}</p></div><div class="about-mission-grid">@foreach(__('site.pages.about_mission_points') as $index => $point)<article class="about-mission-card"><span class="about-card-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span><span class="about-card-icon" aria-hidden="true">{{ ['♢','⌂','✦','◈','✺','♡'][$index] ?? '✦' }}</span><p>{{ $point }}</p></article>@endforeach</div></div>
</section>

<section class="about-structure section">
    <div class="container about-structure-grid"><div><span class="about-kicker">04 <i aria-hidden="true">✦</i> {{ __('site.pages.about_structure_title') }}</span><h2>{{ __('site.pages.about_structure_heading') }}<br><em>{{ __('site.pages.about_structure_accent') }}</em></h2><p>{{ __('site.pages.about_structure_text') }}</p></div><div class="about-levels">@foreach(__('site.pages.about_structure_levels') as $index => $level)<div class="about-level"><span class="about-level-number">0{{ $index + 1 }}</span><span class="about-level-mark" aria-hidden="true">✦</span><strong>{{ $level }}</strong><span class="about-level-arrow" aria-hidden="true">↗</span></div>@endforeach</div></div>
</section>

<section class="about-cta"><div class="container about-cta-inner"><span class="about-cta-mark" aria-hidden="true">✦</span><div><span class="about-kicker about-kicker-light">05 <i aria-hidden="true">✦</i> {{ __('site.pages.about_join_title') }}</span><h2>{{ __('site.pages.about_join_heading') }}<br><em>{{ __('site.pages.about_join_accent') }}</em></h2><p>{{ __('site.pages.about_join_text') }}</p></div><div class="about-actions"><a class="btn btn-gold" href="{{ route('communities.apply') }}">{{ __('site.community.onboard') }} <span aria-hidden="true">↗</span></a><a class="about-cta-contact" href="{{ route('contact') }}">{{ __('site.nav.contact') }} <span aria-hidden="true">→</span></a></div></div></section>
@endsection
