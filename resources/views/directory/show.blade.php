@extends('layouts.app')
@section('title', $item->title)
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ __('site.directory.modules.'.$module) }}</span>
        <h1>{{ $item->title }}</h1>
        <p>{{ $item->summary }}</p>
    </div>
</section>
<section class="section">
    <div class="container narrow article">
        <div class="article-meta">
            @if($item->community)
                <a class="text-link" href="{{ $tenantCommunity ? route('tenant.home', ['tenant' => $tenantCommunity->tenant_slug]) : route('communities.show', $item->community) }}">{{ $item->community->name }}</a> ·
            @endif
            @if($module === 'organization' && $item->parent)
                {{ __('site.community.hierarchy_reports_to', ['name' => $item->parent->title]) }} ·
            @endif
            @if($item->location)
                ⌖ {{ $item->location }} ·
            @endif
            {{ __('site.directory.published') }} {{ optional($item->published_at)->format('d M Y') }}
        </div>
        @if($item->image_path)
            <img class="community-article-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
        @endif
        <div class="article-body">{!! $item->rendered_body !!}</div>
        @if($item->source_url)
            <p>
                <a class="btn btn-outline" href="{{ $item->source_url }}" target="_blank" rel="noopener noreferrer">
                    {{ __('site.directory.official_source') }} ↗
                </a>
            </p>
        @endif
        @if($item->reviewed_at)
            <p class="muted">{{ __('site.directory.last_reviewed') }}: {{ $item->reviewed_at->format('d M Y') }}</p>
        @endif
        <a class="text-link" href="{{ $tenantCommunity ? route('tenant.directory', ['tenant' => $tenantCommunity->tenant_slug, 'module' => $module]) : route('directory', $item->community ? ['module' => $module, 'community' => $item->community->slug] : ['module' => $module]) }}">← {{ __('site.directory.back_to') }} {{ __('site.directory.modules.'.$module) }}</a>
    </div>
</section>
@endsection
