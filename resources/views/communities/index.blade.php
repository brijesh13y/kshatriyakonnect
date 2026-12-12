@extends('layouts.app')
@section('title', __('site.nav.communities'))
@section('content')
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ __('site.community.find') }}</span>
        <h1>{{ __('site.community.directory_title') }}</h1>
        <p>{{ __('site.community.directory_description') }}</p>
        <a class="btn btn-gold" href="{{ route('communities.apply') }}">{{ __('site.community.onboard') }} ↗</a>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="listing-grid">
            @forelse($communities as $community)
                <a class="listing-card community-card" href="{{ route('communities.show', $community) }}">
                    @if($community->logo_path)
                        <img class="community-logo" src="{{ $community->logo_url }}" alt="{{ $community->translated('name') }} logo" width="72" height="72" loading="lazy" decoding="async">
                    @else
                        <span class="community-logo community-logo-placeholder" aria-hidden="true">{{ mb_substr($community->translated('name'), 0, 1) }}</span>
                    @endif
                    <h3>{{ $community->translated('name') }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit(trim(strip_tags($community->translated('description'))), 140) }}</p>
                    @if($community->headquarters)<small>⌖ {{ $community->headquarters }}</small>@endif
                    <small>{{ number_format($community->active_memberships_count) }} {{ __('site.community.members') }}</small>
                    <span class="text-link">{{ __('site.community.view') }} ↗</span>
                </a>
            @empty
                <div class="empty-state">{{ __('site.community.empty') }}</div>
            @endforelse
        </div>
        <div class="pagination">{{ $communities->links() }}</div>
    </div>
</section>
@endsection
