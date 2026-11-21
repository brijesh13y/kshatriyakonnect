@extends('layouts.app')
@section('title', $page->title.' | '.$community->name)
@section('content')
<section class="page-hero compact">
    <div class="container community-hero">
        @if($community->logo_path)
            <img class="community-logo community-logo-large" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="96" height="96" decoding="async">
        @endif
        <span class="eyebrow eyebrow-light">{{ $community->name }}</span>
        <h1>{{ $page->title }}</h1>
        @if($page->summary)<p>{{ $page->summary }}</p>@endif
    </div>
</section>
<section class="section">
    <article class="container narrow panel community-page-content">
        <div class="community-page-content-body">{!! $page->rendered_body !!}</div>
        @if($page->source_url)
            <p><a href="{{ $page->source_url }}" rel="noopener noreferrer" target="_blank">{{ __('site.directory.official_source') }} ↗</a></p>
        @endif
        <a class="text-link" href="{{ request()->attributes->get('community_tenant') ? route('tenant.home', ['tenant' => $community->tenant_slug]) : route('communities.show', $community) }}">← {{ $community->name }}</a>
    </article>
</section>
@endsection
