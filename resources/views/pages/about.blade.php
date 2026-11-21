@extends('layouts.app')
@section('title', __('site.nav.about'))
@section('content')

<section class="about-hero">
    <div class="about-hero-pattern" aria-hidden="true"></div>
    <div class="container about-hero-grid">
        <div class="about-hero-copy">
            <span class="about-kicker"><i aria-hidden="true">✦</i> {{ __('site.nav.about') }}</span>
            <h1>एक समाज, <em>एक पहचान।</em></h1>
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
            <div class="about-hero-seal"><strong>CONNECT</strong><span>संस्कार · सेवा · एकता</span></div>
        </div>
    </div>
    <div class="container about-hero-bottom"><span>ROOTED IN TRADITION</span><span class="about-hero-line"></span><span>GROWING TOGETHER</span></div>
</section>

<section class="about-story section">
    <div class="container about-story-grid">
        <div class="about-section-intro"><span class="about-kicker">01 <i aria-hidden="true">✦</i> {{ __('site.pages.about_who_we_are') }}</span><h2>{{ __('site.pages.about_heading') }}</h2><span class="about-rule" aria-hidden="true"></span></div>
        <div class="about-story-copy"><p class="about-lead-copy">{{ __('site.pages.about_who_we_are_text') }}</p><p>{{ __('site.pages.mission_1') }}</p><div class="about-year-card"><span class="about-year-icon" aria-hidden="true">✦</span><span><strong>{{ __('site.pages.about_registration_year') }}</strong><small>Building a shared future, together.</small></span></div></div>
    </div>
</section>

<section class="about-vision section">
    <div class="container about-vision-grid"><div class="about-vision-badge"><span>OUR</span><strong>VISION</strong><small>हमारा दृष्टिकोण</small></div><div><span class="about-kicker about-kicker-light">02 <i aria-hidden="true">✦</i> {{ __('site.pages.about_vision_title') }}</span><h2>{{ __('site.pages.vision') }}</h2><p>{{ __('site.pages.about_vision_text') }}</p></div></div>
</section>

<section class="about-mission section">
    <div class="container"><div class="about-section-heading"><span class="about-kicker">03 <i aria-hidden="true">✦</i> {{ __('site.pages.about_mission_title') }}</span><h2>What we <span class="about-heading-accent">stand for.</span></h2><p>Practical support, trusted connections and meaningful participation for every generation.</p></div><div class="about-mission-grid">@foreach(__('site.pages.about_mission_points') as $index => $point)<article class="about-mission-card"><span class="about-card-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span><span class="about-card-icon" aria-hidden="true">{{ ['♢','⌂','✦','◈','✺','♡'][$index] ?? '✦' }}</span><p>{{ $point }}</p></article>@endforeach</div></div>
</section>

<section class="about-structure section">
    <div class="container about-structure-grid"><div><span class="about-kicker">04 <i aria-hidden="true">✦</i> {{ __('site.pages.about_structure_title') }}</span><h2>One network.<br><em>Many hands.</em></h2><p>{{ __('site.pages.about_structure_text') }}</p></div><div class="about-levels">@foreach(__('site.pages.about_structure_levels') as $index => $level)<div class="about-level"><span class="about-level-number">0{{ $index + 1 }}</span><span class="about-level-mark" aria-hidden="true">✦</span><strong>{{ $level }}</strong><span class="about-level-arrow" aria-hidden="true">↗</span></div>@endforeach</div></div>
</section>

<section class="about-leadership section"><div class="container about-leadership-grid"><div class="about-leadership-portrait"><span class="about-portrait-mark" aria-hidden="true">✦</span><span>PROFILE<br>COMING SOON</span></div><div><span class="about-kicker">05 <i aria-hidden="true">✦</i> {{ __('site.pages.about_leadership_title') }}</span><h2>Leadership with <span class="about-heading-accent">purpose.</span></h2><p>{{ __('site.pages.about_leadership_pending') }}</p><div class="about-notice"><span aria-hidden="true">✓</span><span>Profiles will appear only after formal acceptance of the role.</span></div></div></div></section>

<section class="about-cta"><div class="container about-cta-inner"><span class="about-cta-mark" aria-hidden="true">✦</span><div><span class="about-kicker about-kicker-light">06 <i aria-hidden="true">✦</i> {{ __('site.pages.about_join_title') }}</span><h2>Your community.<br><em>Your next step.</em></h2><p>{{ __('site.pages.about_join_text') }}</p></div><div class="about-actions"><a class="btn btn-gold" href="{{ route('register') }}">{{ __('site.auth.register') }} <span aria-hidden="true">↗</span></a><a class="about-cta-contact" href="{{ route('contact') }}">{{ __('site.nav.contact') }} <span aria-hidden="true">→</span></a></div></div></section>
@endsection
