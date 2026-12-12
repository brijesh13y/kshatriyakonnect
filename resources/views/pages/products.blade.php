@extends('layouts.app')
@section('title', __('site.nav.products'))
@section('content')
<section class="page-hero products-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ __('site.nav.products') }}</span>
        <h1>{{ __('site.pages.products_hero_heading') }}</h1>
        <p>{{ __('site.pages.products_hero_description') }}</p>
    </div>
</section>
<section class="section products-page">
    <div class="container">
        <div class="products-intro">
            <span class="eyebrow">{{ __('site.pages.products_intro_label') }}</span>
            <h2>{{ __('site.pages.products_intro_heading') }} <em>{{ __('site.pages.products_intro_accent') }}</em></h2>
            <p>{{ __('site.pages.products_intro_description') }}</p>
        </div>
        <div class="products-grid">
            <article class="product-card">
                <span class="product-icon" aria-hidden="true">✦</span>
                <span class="product-number">01</span>
                <h3>{{ __('site.pages.products_items.lms.title') }}</h3>
                <p>{{ __('site.pages.products_items.lms.description') }}</p>
                <span class="product-status">{{ __('site.pages.products_items.lms.status') }}</span>
                <a class="card-enquire-button" href="{{ route('contact', ['subject' => __('site.pages.products_items.lms.title')]) }}">{{ __('site.pages.enquire') }} <span aria-hidden="true">&#8594;</span></a>
            </article>
            <article class="product-card">
                <span class="product-icon" aria-hidden="true">▦</span>
                <span class="product-number">02</span>
                <h3>{{ __('site.pages.products_items.inventory.title') }}</h3>
                <p>{{ __('site.pages.products_items.inventory.description') }}</p>
                <span class="product-status">{{ __('site.pages.products_items.inventory.status') }}</span>
                <a class="card-enquire-button" href="{{ route('contact', ['subject' => __('site.pages.products_items.inventory.title')]) }}">{{ __('site.pages.enquire') }} <span aria-hidden="true">&#8594;</span></a>
            </article>
            <article class="product-card">
                <span class="product-icon" aria-hidden="true">◇</span>
                <span class="product-number">03</span>
                <h3>{{ __('site.pages.products_items.boutique.title') }}</h3>
                <p>{{ __('site.pages.products_items.boutique.description') }}</p>
                <span class="product-status">{{ __('site.pages.products_items.boutique.status') }}</span>
                <a class="card-enquire-button" href="{{ route('contact', ['subject' => __('site.pages.products_items.boutique.title')]) }}">{{ __('site.pages.enquire') }} <span aria-hidden="true">&#8594;</span></a>
            </article>
        </div>
    </div>
</section>
@endsection
