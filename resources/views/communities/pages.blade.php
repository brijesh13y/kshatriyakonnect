@extends('layouts.app')
    @section('title', __('site.directory.modules.pages').' | '.$community->translated('name'))
@section('content')
<section class="page-hero compact">
    <div class="container community-hero">
        <span class="eyebrow eyebrow-light">{{ $community->translated('name') }}</span>
        <h1>{{ __('site.directory.modules.pages') }}</h1>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="listing-grid">
            @forelse($pages as $page)
                <article class="listing-card">
                    <h2><a class="listing-title-link" href="{{ request()->attributes->get('community_tenant') ? route('tenant.pages.show', ['tenant' => $community->tenant_slug, 'slug' => $page->slug]) : route('communities.pages.show', [$community, $page->slug]) }}">{{ $page->localizedTitle() }}</a></h2>
                    <p>{{ $page->localizedSummary() }}</p>
                    <a class="text-link" href="{{ request()->attributes->get('community_tenant') ? route('tenant.pages.show', ['tenant' => $community->tenant_slug, 'slug' => $page->slug]) : route('communities.pages.show', [$community, $page->slug]) }}">{{ __('site.directory.view_details') }} ↗</a>
                </article>
            @empty
                <div class="empty-state">{{ __('site.community.website_empty') }}</div>
            @endforelse
        </div>
        <div class="pagination">{{ $pages->links() }}</div>
        <a class="text-link" href="{{ request()->attributes->get('community_tenant') ? route('tenant.home', ['tenant' => $community->tenant_slug]) : route('communities.show', $community) }}">← {{ $community->translated('name') }}</a>
    </div>
</section>
@endsection
