@extends('layouts.app')
@section('title', $community->name)
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
@php($historyItems = $profileItems->get('history', collect()))
@php($organizationItems = $profileItems->get('organization', collect()))
@php($leadershipItems = $profileItems->get('leadership', collect()))
@php($galleryItems = $profileItems->get('gallery', collect()))
@php($contentUrl = fn ($module, $item) => $tenantCommunity
    ? route('tenant.directory.show', ['tenant' => $community->tenant_slug, 'module' => $module, 'slug' => $item->slug])
    : route('directory.show', ['module' => $module, 'slug' => $item->slug]))

<section class="page-hero compact community-detail-hero">
    <div class="container community-hero">
        @if($community->logo_path)
            <img class="community-logo community-logo-large" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="96" height="96" fetchpriority="high" decoding="async">
        @endif
        <span class="eyebrow eyebrow-light">{{ __('site.community.profile') }}</span>
        <h1>{{ $community->name }}</h1>
        @if($community->headquarters)<p class="community-hero-location"><span aria-hidden="true">⌖</span> {{ $community->headquarters }}</p>@endif
        <div class="community-hero-rule" aria-hidden="true"></div>
    </div>
</section>

<section class="section community-profile-section">
    <div class="container community-detail-grid">
        <article class="panel community-about-card">
            <span class="eyebrow">{{ __('site.community.about') }}</span>
            <h2>{{ $community->name }}</h2>
            <div class="community-description">
                {!! \Illuminate\Support\Str::markdown($community->description, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
            </div>
            <div class="community-profile-facts">
                <div>
                    <span>{{ __('site.community.approved_members') }}</span>
                    <strong>{{ number_format($community->active_memberships_count) }}</strong>
                </div>
                @if($community->headquarters)
                    <div>
                        <span>{{ __('site.community.headquarters') }}</span>
                        <strong>{{ $community->headquarters }}</strong>
                    </div>
                @endif
            </div>
            <div class="community-metadata">
                @if($community->email)<p><b>{{ __('site.community.contact_email') }}</b><br><a href="mailto:{{ $community->email }}">{{ $community->email }}</a></p>@endif
                @if($community->phone)<p><b>{{ __('site.community.contact_number') }}</b><br><a href="tel:{{ $community->phone }}">{{ $community->phone }}</a></p>@endif
                @if($community->website)<p><b>{{ __('site.community.website') }}</b><br><a href="{{ $community->website }}" rel="noopener noreferrer" target="_blank">{{ $community->website }}</a></p>@endif
            </div>
        </article>
        <aside class="panel community-membership-panel">
            <span class="community-membership-icon" aria-hidden="true">✦</span>
            <h3>{{ __('site.community.membership') }}</h3>
            @auth
                @if($membership)
                    <p>{{ __('site.community.request_status', ['status' => __('site.common.'.$membership->status)]) }}</p>
                    @if($membership->status === 'rejected')
                        <form method="POST" action="{{ $tenantCommunity ? route('tenant.join', ['tenant' => $community->tenant_slug]) : route('communities.join', $community) }}">@csrf<button class="btn btn-primary" type="submit">{{ __('site.community.request_again') }}</button></form>
                    @endif
                @else
                    <p>{{ __('site.community.request_help') }}</p>
                    <form method="POST" action="{{ $tenantCommunity ? route('tenant.join', ['tenant' => $community->tenant_slug]) : route('communities.join', $community) }}">@csrf<button class="btn btn-primary" type="submit">{{ __('site.community.request') }}</button></form>
                @endif
            @else
                <p>{{ __('site.community.sign_in_prompt') }}</p>
                <a class="btn btn-primary" href="{{ $tenantCommunity ? route('tenant.login', ['tenant' => $community->tenant_slug]) : route('login') }}">{{ __('site.community.sign_in_join') }}</a>
            @endauth
            @auth
                @if(auth()->user()->is_admin || $community->memberships()->where('user_id', auth()->id())->where('status', 'active')->where('role', 'community_admin')->exists())
                    <hr>
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.manage', ['tenant' => $community->tenant_slug]) : route('communities.manage', $community) }}">{{ __('site.community.manage') }} ↗</a>
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.settings.edit', ['tenant' => $community->tenant_slug]) : route('communities.settings.edit', $community) }}">{{ __('site.community.website_settings') }} ↗</a>
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.content.index', ['tenant' => $community->tenant_slug]) : route('communities.content.index', $community) }}">{{ __('site.community.manage_content') }} ↗</a>
                @endif
            @endauth
        </aside>
    </div>
</section>

<section class="section community-profile-section community-history-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.history') }}</h2>
            </div>
        </div>
        @if($historyItems->isNotEmpty())
            <div class="community-history-grid">
                @foreach($historyItems as $item)
                    <article class="panel community-history-card">
                        @if($item->image_path)
                            <img class="community-profile-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                        @endif
                        <h3><a href="{{ $contentUrl('history', $item) }}">{{ $item->title }}</a></h3>
                        @if($item->summary)<p class="community-profile-summary">{{ $item->summary }}</p>@endif
                        <div class="community-profile-copy">{!! $item->rendered_body !!}</div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

<section class="section community-profile-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.organization') }}</h2>
            </div>
        </div>
        @if($organizationItems->isNotEmpty())
            <ol class="community-hierarchy-list">
                @foreach($organizationItems as $item)
                    <li class="community-hierarchy-item @if($hasHierarchy && $item->parent) community-hierarchy-child @endif">
                        <article class="panel community-organization-card">
                            <span class="tag">
                                @if($hasHierarchy && $item->parent)
                                    {{ __('site.community.hierarchy_reports_to', ['name' => $item->parent->title]) }}
                                @else
                                    {{ __('site.community.top_level') }}
                                @endif
                            </span>
                            <h3><a href="{{ $contentUrl('organization', $item) }}">{{ $item->title }}</a></h3>
                            @if($item->location)<p class="community-profile-location">{{ $item->location }}</p>@endif
                            <div class="community-profile-copy">{!! $item->rendered_body !!}</div>
                        </article>
                    </li>
                @endforeach
            </ol>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

<section class="section community-profile-section community-leadership-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.leadership') }}</h2>
            </div>
        </div>
        @if($leadershipItems->isNotEmpty())
            <div class="community-leadership-grid">
                @foreach($leadershipItems as $item)
                    <article class="panel community-leader-card">
                        @if($item->image_path)
                            <img class="community-leader-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                        @endif
                        <div>
                            <h3><a href="{{ $contentUrl('leadership', $item) }}">{{ $item->title }}</a></h3>
                            @if($item->location)<p class="community-profile-location">{{ $item->location }}</p>@endif
                            @if($item->summary)<p class="community-profile-summary">{{ $item->summary }}</p>@endif
                            <div class="community-profile-copy">{!! $item->rendered_body !!}</div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

<section class="section community-profile-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.gallery') }}</h2>
            </div>
        </div>
        @if($galleryItems->isNotEmpty())
            <div class="community-gallery-grid">
                @foreach($galleryItems as $item)
                    <figure class="panel community-gallery-card">
                        <a class="community-gallery-image-link" href="{{ $contentUrl('gallery', $item) }}">
                            @if($item->image_path)
                                <img class="community-gallery-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                            @else
                                <span class="community-gallery-placeholder" aria-hidden="true">✦</span>
                            @endif
                        </a>
                        <figcaption>
                            <h3><a href="{{ $contentUrl('gallery', $item) }}">{{ $item->title }}</a></h3>
                            @if($item->summary)<p>{{ $item->summary }}</p>@endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

@if($websiteItems->isNotEmpty())
    <section class="section community-website-section">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">{{ $community->name }}</span>
                    <h2>{{ __('site.community.website_heading') }}</h2>
                    <p>{{ __('site.community.website_description') }}</p>
                </div>
            </div>
            <div class="listing-grid">
                @foreach($websiteItems as $module => $moduleItems)
                    <article class="listing-card">
                        <span class="tag">{{ __('site.directory.modules.'.$module) }}</span>
                        @foreach($moduleItems->take(3) as $item)
                            @if($module === 'pages')
                                <a class="text-link community-content-link" href="{{ $tenantCommunity ? route('tenant.pages.show', ['tenant' => $community->tenant_slug, 'slug' => $item->slug]) : route('communities.pages.show', [$community, $item->slug]) }}">{{ $item->title }} ↗</a>
                            @else
                                @if($item->image_path)
                                    <a class="community-gallery-image-link" href="{{ $contentUrl($module, $item) }}">
                                        <img class="community-gallery-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                                    </a>
                                @endif
                                <a class="text-link community-content-link" href="{{ $contentUrl($module, $item) }}">{{ $item->title }} ↗</a>
                                @if($item->summary)<div class="community-website-summary">{!! \Illuminate\Support\Str::markdown($item->summary, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>@endif
                            @endif
                        @endforeach
                        @if($module === 'pages')
                            <a class="text-link community-content-link" href="{{ $tenantCommunity ? route('tenant.pages.index', ['tenant' => $community->tenant_slug]) : route('communities.pages.index', $community) }}">{{ __('site.community.all_content') }} {{ __('site.directory.modules.'.$module) }} ↗</a>
                        @else
                            <a class="text-link" href="{{ $tenantCommunity ? route('tenant.directory', ['tenant' => $community->tenant_slug, 'module' => $module]) : route('directory', ['module' => $module, 'community' => $community->slug]) }}">{{ __('site.community.all_content') }} {{ __('site.directory.modules.'.$module) }} ↗</a>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
