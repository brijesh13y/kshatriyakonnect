@extends('layouts.app')
@section('title', __('site.directory.modules.'.$module))
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
<section class="page-hero compact directory-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ __('site.directory.discover') }}</span>
        <h1>{{ __('site.directory.modules.'.$module) }}</h1>
        <p>{{ __('site.directory.description') }}</p>
    </div>
</section>
<section class="section directory-content">
    <div class="container">
        <form class="searchbar {{ $tenantCommunity ? '' : 'community-searchbar' }}" method="GET">
            <label class="sr-only" for="directory-search">{{ __('site.directory.keyword') }}</label>
            <input id="directory-search" name="q" placeholder="{{ __('site.directory.keyword') }}" value="{{ request('q') }}">
            <label class="sr-only" for="directory-location">{{ __('site.directory.location') }}</label>
            <input id="directory-location" name="location" placeholder="{{ __('site.directory.location') }}" value="{{ request('location') }}">
            @unless($tenantCommunity)
                <label class="sr-only" for="directory-community">{{ __('site.directory.filter_community') }}</label>
                <select id="directory-community" name="community">
                    <option value="">{{ __('site.directory.filter_community') }}</option>
                    @foreach($communities as $availableCommunity)
                        <option value="{{ $availableCommunity->slug }}" @selected($community?->is($availableCommunity) ?? false)>{{ $availableCommunity->translated('name') }}</option>
                    @endforeach
                </select>
            @endunless
            <button class="btn btn-primary" type="submit">{{ __('site.directory.search') }}</button>
        </form>
        <div class="listing-grid">
            @forelse($items as $item)
                @php($localizedItemTitle = $item->localizedTitle() ?: ($module === 'events' ? __('site.home.event_default_title') : __('site.directory.modules.'.$module)))
                @php($localizedItemSummary = $item->localizedSummary() ?: ($module === 'events' ? __('site.home.event_default_description') : __('site.directory.no_description')))
                <article class="listing-card @if($module === 'leadership') leadership-listing-card @endif">
                    <span class="tag">{{ __('site.directory.modules.'.$module) }}</span>
                    @if($item->image_path)
                        <img class="community-gallery-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $localizedItemTitle }}" loading="lazy">
                    @endif
                    <h3>
                        @if($module === 'leadership')
                            {{ $localizedItemTitle }}
                        @else
                            <a class="listing-title-link" href="{{ $tenantCommunity ? route('tenant.directory.show', ['tenant' => $tenantCommunity->tenant_slug, 'module' => $module, 'slug' => $item->slug]) : route('directory.show', [$module, $item->slug]) }}">{{ $localizedItemTitle }}</a>
                        @endif
                    </h3>
                    @if($item->community)
                        <small><a class="text-link" href="{{ $tenantCommunity ? route('tenant.home', ['tenant' => $tenantCommunity->tenant_slug]) : route('communities.show', $item->community) }}">{{ $item->community->translated('name') }}</a></small>
                    @endif
                    <p>{{ $localizedItemSummary }}</p>
                    @if($item->localizedLocation())
                        <small>⌖ {{ $item->localizedLocation() }}</small>
                    @endif
                    @if($item->reviewed_at)
                        <small>{{ __('site.directory.reviewed') }} {{ $item->reviewed_at->format('d M Y') }}</small>
                    @endif
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.directory.show', ['tenant' => $tenantCommunity->tenant_slug, 'module' => $module, 'slug' => $item->slug]) : route('directory.show', [$module, $item->slug]) }}">{{ __('site.directory.view_details') }} ↗</a>
                </article>
            @empty
                <div class="empty-state">{{ __('site.directory.empty') }}</div>
            @endforelse
        </div>
        <div class="pagination">{{ $items->links() }}</div>
    </div>
</section>
@endsection
