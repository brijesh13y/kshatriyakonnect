@extends('layouts.app')
@section('title', 'Contact & Helpdesk')
@section('content')
<div class="traditional-home">
    <section class="heritage-page-banner contact-hero">
        <div class="container">
            <span class="heritage-section-label">{{ __('site.footer.help') }}</span>
            <h1>{{ __('site.contact.title') }}</h1>
            <p>{{ __('site.contact.description') }}</p>
        </div>
    </section>
    <section class="heritage-contact heritage-contact-page">
        <div class="container heritage-contact-grid">
            <div class="heritage-contact-copy">
                <span class="heritage-section-label">{{ __('site.contact.conversation') }}</span>
                <h2>{{ __('site.contact.heading') }}</h2>
                <p>{{ __('site.contact.about') }}</p>
                <div class="heritage-contact-note">
                    <span aria-hidden="true">✦</span>
                    <p>{{ __('site.contact.note') }}</p>
                </div>
            </div>
            <div class="heritage-contact-form-wrap">
                <h3>{{ __('site.contact.send') }}</h3>
                @include('partials.contact-form')
            </div>
        </div>
    </section>
</div>
@endsection
