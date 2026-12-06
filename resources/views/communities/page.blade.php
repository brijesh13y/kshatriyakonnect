@extends('layouts.app')
@section('title', $page->localizedTitle().' | '.$community->translated('name'))
@section('content')
<section class="page-hero compact">
    <div class="container community-hero">
        @if($community->logo_path)
            <img class="community-logo community-logo-large" src="{{ $community->logo_url }}" alt="{{ $community->translated('name') }} logo" width="96" height="96" decoding="async">
        @endif
        <span class="eyebrow eyebrow-light">{{ $community->translated('name') }}</span>
        <h1>{{ $page->localizedTitle() }}</h1>
        @if($page->localizedSummary())<p>{{ $page->localizedSummary() }}</p>@endif
    </div>
</section>
<section class="section">
    <article class="container narrow panel community-page-content">
        <div class="community-page-content-body">{!! $page->localizedRenderedBody !!}</div>
        @if($page->source_url)
            <p><a href="{{ $page->source_url }}" rel="noopener noreferrer" target="_blank">{{ __('site.directory.official_source') }} ↗</a></p>
        @endif
        <a class="text-link" href="{{ request()->attributes->get('community_tenant') ? route('tenant.home', ['tenant' => $community->tenant_slug]) : route('communities.show', $community) }}">← {{ $community->translated('name') }}</a>
    </article>
</section>
@endsection
