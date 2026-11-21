@extends('layouts.app')
@section('title', 'Onboard a Community')
@section('content')
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ __('site.community.onboard') }}</span>
        <h1>{{ __('site.application.title') }}</h1>
        <p>{{ __('site.application.help') }}</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <form class="form-card" method="POST" action="{{ route('communities.store') }}" enctype="multipart/form-data">
            @csrf
            <label>{{ __('site.application.name') }}
                <input name="name" value="{{ old('name') }}" maxlength="160" required>
            </label>
            <label>{{ __('site.application.description') }}
                <textarea name="description" rows="6" maxlength="5000" required>{{ old('description') }}</textarea>
            </label>
            <h3>{{ __('site.application.applicant_details') }}</h3>
            <p class="muted">{{ __('site.application.private_details') }}</p>
            <div class="form-row">
                <label>{{ __('site.application.your_name') }}
                    <input name="applicant_name" value="{{ old('applicant_name', auth()->user()?->name) }}" maxlength="160" autocomplete="name" required>
                </label>
                <label>{{ __('site.application.your_email') }}
                    <input type="email" name="applicant_email" value="{{ old('applicant_email', auth()->user()?->email) }}" maxlength="255" autocomplete="email" required>
                </label>
                <label>{{ __('site.application.your_phone') }}
                    <input type="tel" name="applicant_phone" value="{{ old('applicant_phone', auth()->user()?->mobile) }}" maxlength="20" autocomplete="tel" required>
                </label>
            </div>
            <h3>{{ __('site.application.community_details') }}</h3>
            <label>{{ __('site.application.logo') }} <small>{{ __('site.application.logo_hint') }}</small>
                <input type="file" name="logo" accept="image/jpeg,image/png,image/webp">
            </label>
            <div class="form-row">
                <label>{{ __('site.application.contact_email') }} <input type="email" name="email" value="{{ old('email') }}" maxlength="255"></label>
                <label>{{ __('site.application.contact_phone') }} <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="20"></label>
                <label>{{ __('site.application.website') }} <input type="url" name="website" value="{{ old('website') }}" maxlength="255" placeholder="https://"></label>
                <label>{{ __('site.application.headquarters') }} <input name="headquarters" value="{{ old('headquarters') }}" maxlength="180"></label>
            </div>
            <p class="notice">{{ __('site.application.approval_notice') }}</p>
            <button class="btn btn-primary" type="submit">{{ __('site.application.submit') }} ↗</button>
        </form>
    </div>
</section>
@endsection
