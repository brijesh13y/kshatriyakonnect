@extends('layouts.app')
@section('title', __('site.nav.products'))
@section('content')
<section class="page-hero products-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ __('site.nav.products') }}</span>
        <h1>Digital tools for a stronger community.</h1>
        <p>Practical platforms designed to help learning, business and community-led growth move forward.</p>
    </div>
</section>
<section class="section products-page">
    <div class="container">
        <div class="products-intro">
            <span class="eyebrow">Built for progress</span>
            <h2>Simple tools. <em>Meaningful impact.</em></h2>
            <p>Explore the products we are developing for Kshatriya families, students, professionals and entrepreneurs.</p>
        </div>
        <div class="products-grid">
            <article class="product-card">
                <span class="product-icon" aria-hidden="true">✦</span>
                <span class="product-number">01</span>
                <h3>Our LMS</h3>
                <p>Learn, teach and grow with structured courses, educational resources, mentorship and skill-development pathways.</p>
                <span class="product-status">Learning platform</span>
                <a class="card-enquire-button" href="{{ route('contact', ['subject' => 'Our LMS']) }}">Enquire Now <span aria-hidden="true">↗</span></a>
            </article>
            <article class="product-card">
                <span class="product-icon" aria-hidden="true">▦</span>
                <span class="product-number">02</span>
                <h3>Our Inventory Management</h3>
                <p>Organise products, stock, purchases and sales with a clear inventory experience for growing businesses.</p>
                <span class="product-status">Business operations</span>
                <a class="card-enquire-button" href="{{ route('contact', ['subject' => 'Our Inventory Management']) }}">Enquire Now <span aria-hidden="true">↗</span></a>
            </article>
            <article class="product-card">
                <span class="product-icon" aria-hidden="true">◇</span>
                <span class="product-number">03</span>
                <h3>Boutique Management</h3>
                <p>Manage boutique collections, customers, orders and daily operations from one elegant workspace.</p>
                <span class="product-status">Retail management</span>
                <a class="card-enquire-button" href="{{ route('contact', ['subject' => 'Boutique Management']) }}">Enquire Now <span aria-hidden="true">↗</span></a>
            </article>
        </div>
    </div>
</section>
@endsection
