@extends('layouts.app')
@section('title', __('site.nav.home'))
@section('content')
@if($announcements->isNotEmpty())
    <section class="home-announcement-marquee" aria-label="{{ __('site.nav.news') }} and {{ __('site.nav.events') }}">
        <div class="container home-announcement-inner">
            <strong class="home-announcement-label">{{ __('site.nav.news') }} &amp; {{ __('site.nav.events') }}</strong>
            <div class="home-announcement-window">
                <div class="home-announcement-track">
                    @foreach($announcements as $announcement)
                        <a href="{{ route('directory.show', [$announcement->module, $announcement->slug]) }}"><span>{{ __('site.directory.modules.'.$announcement->module) }}</span>{{ $announcement->localizedTitle() }}</a>
                    @endforeach
                    @foreach($announcements as $announcement)
                        <a href="{{ route('directory.show', [$announcement->module, $announcement->slug]) }}" aria-hidden="true" tabindex="-1"><span>{{ __('site.directory.modules.'.$announcement->module) }}</span>{{ $announcement->localizedTitle() }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
<div class="traditional-home">
    <section class="heritage-slider" aria-label="{{ __('site.brand.name') }}">
        <div class="heritage-slides" data-slider aria-roledescription="carousel" aria-label="{{ __('site.home.carousel') }}">
            <article class="heritage-slide heritage-slide-standard heritage-slide-community is-active" data-slide aria-hidden="false">
                <div class="container heritage-slide-inner">
                    <div class="heritage-slide-copy">
                        <span class="heritage-kicker"><span aria-hidden="true">✦</span> {{ __('site.home.slide_1_kicker') }}</span>
                        <h1>{{ __('site.home.slide_1_title') }}<br><em>{{ __('site.home.slide_1_accent') }}</em></h1>
                        <p>{{ __('site.home.slide_1_description') }}</p>
                        <div class="heritage-actions">
                            <a class="heritage-button heritage-button-gold" href="{{ route('register') }}">{{ __('site.home.join') }} <span aria-hidden="true">→</span></a>
                            <a class="heritage-button heritage-button-light" href="{{ route('about') }}">{{ __('site.home.discover') }}</a>
                        </div>
                        <span class="heritage-slide-caption">{{ __('site.home.slide_1_caption') }}</span>
                    </div>
                </div>
            </article>

            <article class="heritage-slide heritage-slide-standard heritage-slide-education" data-slide aria-hidden="true" inert>
                <div class="container heritage-slide-inner">
                    <div class="heritage-slide-copy">
                        <span class="heritage-kicker"><span aria-hidden="true">✦</span> {{ __('site.home.slide_2_kicker') }}</span>
                        <h2>{{ __('site.home.slide_2_title') }}<br><em>{{ __('site.home.slide_2_accent') }}</em></h2>
                        <p>{{ __('site.home.slide_2_description') }}</p>
                        <div class="heritage-actions">
                            <a class="heritage-button heritage-button-gold" href="{{ route('directory', 'scholarships') }}">{{ __('site.home.education') }} <span aria-hidden="true">→</span></a>
                            <a class="heritage-button heritage-button-light" href="{{ route('directory', 'jobs') }}">{{ __('site.home.careers') }}</a>
                        </div>
                        <span class="heritage-slide-caption">{{ __('site.home.slide_2_caption') }}</span>
                    </div>
                </div>
            </article>

            <article class="heritage-slide heritage-slide-standard heritage-slide-together" data-slide aria-hidden="true" inert>
                <div class="container heritage-slide-inner">
                    <div class="heritage-slide-copy">
                        <span class="heritage-kicker"><span aria-hidden="true">✦</span> {{ __('site.home.slide_3_kicker') }}</span>
                        <h2>{{ __('site.home.slide_3_title') }}<br><em>{{ __('site.home.slide_3_accent') }}</em></h2>
                        <p>{{ __('site.home.slide_3_description') }}</p>
                        <div class="heritage-actions">
                            <a class="heritage-button heritage-button-gold" href="{{ route('matrimony') }}">{{ __('site.home.slide_3_cta_primary') }} <span aria-hidden="true">→</span></a>
                            <a class="heritage-button heritage-button-light" href="{{ route('communities.index') }}">{{ __('site.home.slide_3_cta_secondary') }}</a>
                        </div>
                        <span class="heritage-slide-caption">{{ __('site.home.slide_3_caption') }}</span>
                    </div>
                </div>
            </article>

            <div class="heritage-slider-controls container">
                <button class="slider-arrow" type="button" data-slide-prev aria-label="{{ __('site.home.previous_slide') }}">←</button>
                <div class="slider-dots" role="group" aria-label="{{ __('site.home.choose_slide') }}">
                    @foreach(range(1, 3) as $slideNumber)
                        <button class="slider-dot{{ $slideNumber === 1 ? ' is-active' : '' }}" type="button" data-slide-to="{{ $slideNumber - 1 }}" aria-label="{{ __('site.home.show_slide', ['number' => $slideNumber]) }}" aria-current="{{ $slideNumber === 1 ? 'true' : 'false' }}"></button>
                    @endforeach
                </div>
                <button class="slider-arrow" type="button" data-slide-next aria-label="{{ __('site.home.next_slide') }}">→</button>
                <button class="slider-pause" type="button" data-slide-toggle data-pause-label="{{ __('site.home.pause') }}" data-play-label="{{ __('site.home.play') }}" data-pause-aria-label="{{ __('site.home.pause_slideshow') }}" data-play-aria-label="{{ __('site.home.play_slideshow') }}" aria-label="{{ __('site.home.pause_slideshow') }}">{{ __('site.home.pause') }}</button>
            </div>
        </div>
    </section>

    <section class="heritage-welcome">
        <div class="container heritage-welcome-grid">
            <div class="heritage-welcome-gallery">
                <figure class="heritage-welcome-banner">
                    <img
                        src="{{ asset('images/banners/warrior-kings-queens.png') }}"
                        alt="Kshatriya heritage banner featuring six historic warrior figures"
                        loading="lazy"
                    >
                </figure>
            </div>
            <div class="heritage-welcome-content">
                <div class="heritage-welcome-copy">
                    <span class="heritage-section-label">{{ __('site.home.welcome') }}</span>
                    <h2>{{ __('site.home.welcome_heading') }} <em>{{ __('site.home.welcome_accent') }}</em></h2>
                    <p>{{ __('site.home.welcome_description') }}</p>
                    <a class="heritage-text-link" href="{{ route('about') }}">{{ __('site.home.learn') }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="heritage-welcome-stats" aria-label="{{ __('site.home.glance') }}">
                    <div><b>{{ number_format($counts['members']) }}</b><span>{{ __('site.home.active_members') }}</span></div>
                    <div><b>{{ number_format($counts['businesses']) }}</b><span>{{ __('site.home.community_businesses') }}</span></div>
                    <div><b>{{ number_format($counts['events']) }}</b><span>{{ __('site.home.community_events') }}</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="heritage-glance" aria-labelledby="heritage-glance-heading">
        <div class="container">
            <div class="heritage-section-heading heritage-glance-heading">
                <span class="heritage-section-label"><span class="heritage-label-mark" aria-hidden="true">✦</span> {{ __('site.home.glance_label') }}</span>
                <h2 id="heritage-glance-heading">{{ __('site.home.glance_heading') }} <em>{{ __('site.home.glance_accent') }}</em></h2>
                <p>{{ __('site.home.glance_description') }}</p>
            </div>
            <div class="heritage-glance-grid">
                @foreach([
                    ['key' => 'members', 'value' => $counts['members'], 'icon' => '♙'],
                    ['key' => 'communities', 'value' => $counts['communities'], 'icon' => '⌂'],
                    ['key' => 'businesses', 'value' => $counts['businesses'], 'icon' => '▦'],
                    ['key' => 'professionals', 'value' => $counts['professionals'], 'icon' => '✥'],
                    ['key' => 'opportunities', 'value' => $counts['opportunities'], 'icon' => '↗'],
                    ['key' => 'events', 'value' => $counts['events'], 'icon' => '◷'],
                ] as $stat)
                    <article class="heritage-glance-card">
                        <span class="heritage-glance-icon" aria-hidden="true">{{ $stat['icon'] }}</span>
                        <strong>{{ number_format($stat['value']) }}</strong>
                        <span>{{ __('site.home.glance_stats.'.$stat['key']) }}</span>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    @if(false)<section class="heritage-quicklinks" aria-labelledby="quick-access-title">
        <div class="container">
            <div class="quick-access-heading"><span class="quicklinks-label" id="quick-access-title">{{ __('site.home.quick_access_title') }}</span><p>{{ __('site.home.quick_access_description') }}</p></div>
            <div class="quick-access-grid">
                @foreach([
                    ['membership', route('register'), '♧'], ['matrimony', route('matrimony'), '♡'], ['education', route('directory', 'scholarships'), '⌂'],
                    ['jobs', route('directory', 'jobs'), '▣'], ['business', route('directory', 'businesses'), '⌂'], ['legal', route('directory', 'professionals'), '⚖'],
                    ['scholarships', route('directory', 'scholarships'), '♧'], ['events', route('directory', 'events'), '▦'], ['sports', route('services'), '🏆']
                ] as [$key, $url, $icon])
                    <a class="quick-access-card" href="{{ $url }}"><span class="quick-access-icon" aria-hidden="true">{{ $icon }}</span><strong>{{ ucfirst(__('site.home.quick_access_items.'.$key.'.title')) }}</strong><small>{{ __('site.home.quick_access_items.'.$key.'.subtitle') }}</small></a>
                @endforeach
            </div>
        </div>
    </section>@endif

    <section class="heritage-services">
        <div class="container">
            <div class="heritage-section-heading">
                <span class="heritage-section-label">{{ __('site.home.services_label') }}</span>
                <h2>{{ $servicesIntro?->localizedTitle() ?: __('site.home.services_heading') }} <em>{{ $servicesIntro?->localizedSummary() ?: __('site.home.services_accent') }}</em></h2>
                <p>{{ $servicesIntro?->localizedBody() ?: __('site.home.services_description') }}</p>
            </div>
            <div class="heritage-service-grid">
                @php($services = [
                    ['icon' => 'matrimony', 'route' => 'matrimony'],
                    ['icon' => 'members', 'route' => 'members'],
                    ['icon' => 'education', 'route' => 'scholarships'],
                    ['icon' => 'business', 'route' => 'businesses'],
                    ['icon' => 'professionals', 'route' => 'professionals'],
                    ['icon' => 'schemes', 'route' => 'schemes'],
                    ['icon' => 'careers', 'route' => 'jobs'],
                    ['icon' => 'events', 'route' => 'events'],
                    ['icon' => 'news', 'route' => 'news'],
                ])
                @foreach($services as $index => $service)
                    <article class="heritage-service-card heritage-service-{{ $service['icon'] }}">
                        <span class="heritage-service-card-head">
                            <span class="heritage-service-icon" aria-hidden="true">
                                <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                                    @switch($service['icon'])
                                        @case('matrimony')
                                            <path d="M24 37s-14-8.3-14-18a8 8 0 0 1 14-5.3A8 8 0 0 1 38 19c0 9.7-14 18-14 18Z" />
                                            <path class="service-icon-detail" d="M18 22h12M24 16v12" />
                                            @break
                                        @case('members')
                                            <path d="M24 25a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM10 37v-3a8 8 0 0 1 8-8h12a8 8 0 0 1 8 8v3" />
                                            <path class="service-icon-detail" d="M15 17a6 6 0 0 0-5 9m28 0a6 6 0 0 0-5-9M15 37v-2a7 7 0 0 1 3-6m15 8v-2a7 7 0 0 0-3-6" />
                                            @break
                                        @case('education')
                                            <path d="m8 17 16-8 16 8-16 8-16-8Z" />
                                            <path d="M15 21v9c5 5 13 5 18 0v-9M40 18v12" />
                                            <path class="service-icon-detail" d="M37 33h6" />
                                            @break
                                        @case('business')
                                            <path d="M9 21h30l-3-10H12L9 21ZM12 21v16h24V21M18 37V26h12v11" />
                                            <path class="service-icon-detail" d="M9 21a4 4 0 0 0 8 0 4 4 0 0 0 8 0 4 4 0 0 0 8 0 4 4 0 0 0 8 0M18 11V7h12v4" />
                                            @break
                                        @case('professionals')
                                            <path d="M24 7 38 12v11c0 9-6 14-14 18-8-4-14-9-14-18V12l14-5Z" />
                                            <path d="m17 24 5 5 10-11" />
                                            @break
                                        @case('schemes')
                                            <path d="m7 17 17-9 17 9H7ZM10 37h28M8 41h32M13 20v14m8-14v14m7-14v14m8-14v14" />
                                            <path class="service-icon-detail" d="M24 8V5m-3 0h6" />
                                            @break
                                        @case('careers')
                                            <path d="M7 17h34v22H7zM17 17v-6a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v6" />
                                            <path d="M7 26a30 30 0 0 0 34 0M21 27h6v5h-6z" />
                                            @break
                                        @case('events')
                                            <path d="M10 13h28a3 3 0 0 1 3 3v23H7V16a3 3 0 0 1 3-3ZM15 8v9m18-9v9M7 21h34" />
                                            <path class="service-icon-detail" d="M15 27h4m5 0h4m5 0h2m-20 7h4m5 0h4" />
                                            @break
                                        @case('news')
                                            <path d="M9 8h26a3 3 0 0 1 3 3v27H10a3 3 0 0 1-3-3V11a3 3 0 0 1 2-3ZM12 14h8v8h-8z" />
                                            <path d="M24 15h9m-9 5h9m-21 7h21m-21 5h21" />
                                            @break
                                    @endswitch
                                </svg>
                            </span>
                            <span class="heritage-service-index">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        </span>
                        <span class="heritage-service-copy">
                            <span class="heritage-service-title">{{ __('site.home.service_items.'.$service['icon'].'.title') }}</span>
                            <span class="heritage-service-description">{{ __('site.home.service_items.'.$service['icon'].'.description') }}</span>
                        </span>
                        <span class="heritage-service-link">{{ __('site.home.service_link') }} <span aria-hidden="true">→</span></span>
                        <div class="heritage-service-actions">
                            <a class="heritage-service-view" href="{{ $service['icon'] === 'matrimony' ? route('matrimony') : route('directory', $service['route']) }}">View details <span aria-hidden="true">↗</span></a>
                            <a class="heritage-service-enquire" href="{{ route('contact', ['subject' => __('site.home.service_items.'.$service['icon'].'.title')]) }}">Enquire now <span aria-hidden="true">↗</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="heritage-centered-link">
                <a class="heritage-text-link" href="{{ route('services') }}">{{ __('site.home.all_services') }} <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

    <section class="heritage-opportunities">
        <div class="container">
            <div class="heritage-section-heading heritage-heading-row">
                <div>
                    <span class="heritage-section-label"><span class="heritage-label-mark" aria-hidden="true">✦</span> {{ __('site.home.opportunities_label') }}</span>
                    <h2>{{ __('site.home.opportunities_heading') }} <em>{{ __('site.home.opportunities_accent') }}</em></h2>
                    <p>{{ __('site.home.opportunities_description') }}</p>
                </div>
                <a class="heritage-text-link" href="{{ route('directory', 'jobs') }}">{{ __('site.home.all_opportunities') }} <span aria-hidden="true">→</span></a>
            </div>
            <div class="heritage-opportunity-grid">
                <article class="heritage-opportunity-card heritage-opportunity-business">
                    <div class="heritage-opportunity-card-top">
                        <span class="heritage-opportunity-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                                <path d="M9 21h30l-3-10H12L9 21ZM12 21v16h24V21M18 37V26h12v11" />
                                <path class="service-icon-detail" d="M9 21a4 4 0 0 0 8 0 4 4 0 0 0 8 0 4 4 0 0 0 8 0 4 4 0 0 0 8 0M18 11V7h12v4" />
                            </svg>
                        </span>
                        <span class="heritage-opportunity-type">{{ __('site.home.business_network_type') }}</span>
                    </div>
                    <h3>{{ __('site.home.business_network_title') }}</h3>
                    <p>{{ __('site.home.business_network_description') }}</p>
                    <a class="heritage-opportunity-link" href="{{ route('directory', 'businesses') }}"><span>{{ __('site.home.business_network_link') }}</span><span class="heritage-opportunity-arrow" aria-hidden="true">→</span></a>
                </article>
                @forelse($opportunities as $item)
                    @php($opportunityIcon = match($item->module) {
                        'jobs' => 'careers',
                        'scholarships' => 'education',
                        'schemes' => 'schemes',
                        default => 'news',
                    })
                    @php($opportunityTranslationKey = $opportunityIcon === 'careers' ? 'careers' : ($opportunityIcon === 'education' ? 'education' : 'schemes'))
                    @php($opportunityTitle = app()->getLocale() === 'hi' && blank(data_get($item->translations, 'hi.title')) ? __('site.home.service_items.'.$opportunityTranslationKey.'.title') : $item->localizedTitle())
                    @php($opportunitySummary = app()->getLocale() === 'hi' && blank(data_get($item->translations, 'hi.summary')) ? __('site.home.service_items.'.$opportunityTranslationKey.'.description') : $item->localizedSummary())
                    <article class="heritage-opportunity-card heritage-opportunity-{{ $opportunityIcon }}">
                        <div class="heritage-opportunity-card-top">
                            <span class="heritage-opportunity-icon" aria-hidden="true">
                                <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                                    @switch($opportunityIcon)
                                        @case('careers')
                                            <path d="M7 17h34v22H7zM17 17v-6a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v6" />
                                            <path d="M7 26a30 30 0 0 0 34 0M21 27h6v5h-6z" />
                                            @break
                                        @case('education')
                                            <path d="m8 17 16-8 16 8-16 8-16-8Z" />
                                            <path d="M15 21v9c5 5 13 5 18 0v-9M40 18v12" />
                                            @break
                                        @case('schemes')
                                            <path d="m7 17 17-9 17 9H7ZM10 37h28M8 41h32M13 20v14m8-14v14m7-14v14m8-14v14" />
                                            @break
                                        @default
                                            <path d="M9 8h26a3 3 0 0 1 3 3v27H10a3 3 0 0 1-3-3V11a3 3 0 0 1 2-3ZM12 14h8v8h-8z" />
                                            <path d="M24 15h9m-9 5h9m-21 7h21m-21 5h21" />
                                    @endswitch
                                </svg>
                            </span>
                            <span class="heritage-opportunity-type">{{ __('site.directory.modules.'.$item->module) }}</span>
                        </div>
                        <h3>{{ $opportunityTitle }}</h3>
                        <p>{{ $opportunitySummary }}</p>
                        <a class="heritage-opportunity-link" href="{{ route('directory.show', [$item->module, $item->slug]) }}">
                            <span>{{ __('site.home.explore_opportunity') }}</span><span class="heritage-opportunity-arrow" aria-hidden="true">→</span>
                        </a>
                    </article>
                @empty
                    <div class="heritage-empty-state">{{ __('site.home.no_opportunities') }}</div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="heritage-events">
        <div class="container">
            <div class="heritage-section-heading heritage-heading-row">
                <div>
                    <span class="heritage-section-label"><span class="heritage-label-mark" aria-hidden="true">✦</span> {{ __('site.home.events_label') }}</span>
                    <h2>{{ __('site.home.events_heading') }} <em>{{ __('site.home.events_accent') }}</em></h2>
                    <p>{{ __('site.home.events_description') }}</p>
                </div>
                <a class="heritage-text-link" href="{{ route('directory', 'events') }}">{{ __('site.home.all_events') }} <span aria-hidden="true">→</span></a>
            </div>
            <div class="heritage-event-layout">
                <aside class="heritage-event-welcome">
                    <span class="heritage-event-welcome-icon" aria-hidden="true">
                        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                            <path d="M11 25h42v29H11zM8 25l5-13h38l5 13M19 54V38h13v16M11 25a6 6 0 0 0 12 0 6 6 0 0 0 12 0 6 6 0 0 0 12 0 6 6 0 0 0 6 0" />
                            <path d="M28 12V6h8v6m-4-1v6" />
                        </svg>
                    </span>
                    <span class="heritage-event-welcome-kicker">{{ __('site.home.made_for_meeting') }}</span>
                    <h3>{{ __('site.home.events_invite') }}</h3>
                    <p>{{ __('site.home.events_invite_description') }}</p>
                    <a href="{{ route('directory', 'events') }}">{{ __('site.home.explore_events') }} <span aria-hidden="true">→</span></a>
                    <span class="heritage-event-welcome-pattern" aria-hidden="true">✳</span>
                </aside>
                <div class="heritage-event-list">
                    @forelse($events as $event)
                        @php($eventTitle = app()->getLocale() === 'hi' && blank(data_get($event->translations, 'hi.title')) ? __('site.home.event_default_title') : $event->localizedTitle())
                        @php($eventSummary = app()->getLocale() === 'hi' && blank(data_get($event->translations, 'hi.summary')) ? __('site.home.event_default_description') : $event->localizedSummary())
                        <a class="heritage-event-card" href="{{ route('directory.show', ['events', $event->slug]) }}">
                            <span class="heritage-event-date">
                                <small>{{ optional($event->published_at)->format('M') ?: __('site.home.event_join') }}</small>
                                <b>{{ optional($event->published_at)->format('d') ?: 'US' }}</b>
                                <small>{{ optional($event->published_at)->format('Y') ?: __('site.home.event_soon') }}</small>
                            </span>
                            <span class="heritage-event-copy">
                                <span class="heritage-event-type">{{ __('site.home.event_type') }}</span>
                                <b>{{ $eventTitle }}</b>
                                <span>{{ $eventSummary }}</span>
                                <small>
                                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M16 8.3c0 4.2-6 9-6 9s-6-4.8-6-9a6 6 0 1 1 12 0Z" /><circle cx="10" cy="8" r="2" /></svg>
                                    {{ $event->localizedLocation() ?: __('site.home.location_soon') }}
                                </small>
                            </span>
                            <span class="heritage-event-arrow" aria-hidden="true">↗</span>
                        </a>
                    @empty
                        <div class="heritage-empty-state">{{ __('site.home.no_events') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    <section class="heritage-contact" id="contact">
        <div class="container heritage-contact-grid">
            <div class="heritage-contact-copy">
                <span class="heritage-contact-emblem" aria-hidden="true">
                    <svg viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                        <path d="M9 12h38v27H27L16 48v-9H9z" />
                        <path d="M18 22h20m-20 8h14" />
                    </svg>
                </span>
                <span class="heritage-section-label"><span class="heritage-label-mark" aria-hidden="true">✦</span> {{ __('site.home.helpdesk') }}</span>
                <h2>{{ __('site.home.contact_heading') }} <em>{{ __('site.home.contact_accent') }}</em></h2>
                <p>{{ __('site.home.contact_description') }}</p>
                <div class="heritage-contact-options" aria-label="{{ __('site.home.can_help') }}">
                    <span><i aria-hidden="true">✓</i> {{ __('site.home.questions') }}</span>
                    <span><i aria-hidden="true">✓</i> {{ __('site.home.suggestions') }}</span>
                    <span><i aria-hidden="true">✓</i> {{ __('site.home.support') }}</span>
                </div>
                <div class="heritage-contact-note">
                    <span aria-hidden="true">✦</span>
                    <p>{{ __('site.home.secure_message') }}</p>
                </div>
                <a class="heritage-contact-email" href="{{ route('contact') }}">{{ __('site.home.more_contact') }} <span aria-hidden="true">→</span></a>
            </div>
            <div class="heritage-contact-form-wrap">
                <span class="heritage-form-kicker">{{ __('site.home.note') }}</span>
                <h3>{{ __('site.home.how_help') }}</h3>
                @include('partials.contact-form')
            </div>
        </div>
    </section>
</div>
@endsection
