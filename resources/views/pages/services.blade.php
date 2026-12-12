@extends('layouts.app')
@section('title', __('site.nav.services'))
@section('content')
<section class="page-hero services-hero"><div class="container"><span class="eyebrow eyebrow-light">{{ __('site.nav.services') }}</span><h1>{{ __('site.pages.services') }}</h1><p>{{ __('site.pages.services_description') }}</p><div class="services-hero-rule" aria-hidden="true"></div></div></section>
<section class="section services-page">
    <div class="container">
        <div class="services-intro">
            <span class="eyebrow">{{ __('site.pages.services_intro_label') }}</span>
            <h2>{{ __('site.pages.services_intro_heading') }} <em>{{ __('site.pages.services_intro_accent') }}</em></h2>
            <p>{{ __('site.pages.services_intro_description') }}</p>
        </div>
        <div class="service-grid">
            @foreach([
                ['matrimony', route('matrimony')],
                ['education', route('directory', 'scholarships')],
                ['business', route('directory', 'businesses')],
                ['lawyer', route('directory', 'professionals')],
                ['legal', route('directory', 'legal')],
                ['schemes', route('directory', 'schemes')],
                ['jobs', route('directory', 'jobs')],
                ['events', route('directory', 'events')],
                ['sports', route('directory', 'sports')],
                ['volunteer', route('directory', 'volunteer')],
                ['gallery', route('directory', 'gallery')],
            ] as [$key, $url])
                @php($serviceTitle = __('site.pages.services_items.'.$key.'.title'))
                <article class="service-card">
                    <a class="service-card-main" href="{{ $url }}">
                        <span class="service-icon" aria-hidden="true">✦</span>
                        <h3>{{ $serviceTitle }}</h3>
                        <p>{{ __('site.pages.services_items.'.$key.'.description') }}</p>
                        <span class="service-arrow" aria-hidden="true">↗</span>
                    </a>
                    <a class="card-enquire-button" href="{{ route('contact', ['subject' => $serviceTitle]) }}">{{ __('site.pages.enquire') }} <span aria-hidden="true">↗</span></a>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endsection
