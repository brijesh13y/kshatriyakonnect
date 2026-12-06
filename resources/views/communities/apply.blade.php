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
<section class="section onboarding-section">
    <div class="container narrow">
        <div class="onboarding-steps" aria-label="Onboarding steps"><span class="is-active">1. Community details</span><span>2. Payment</span><span>3. Admin review</span></div>
        @if($errors->any())
            <div class="onboarding-validation-summary" role="alert" aria-live="assertive">
                <strong>{{ __('site.common.review_errors') }}</strong>
                <p>Please correct the highlighted fields before continuing.</p>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form class="form-card onboarding-form" method="POST" action="{{ route('communities.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <label for="community-name">{{ __('site.application.name') }} <span class="required-mark" aria-hidden="true">*</span>
                <input id="community-name" name="name" value="{{ old('name') }}" maxlength="160" required aria-required="true" @error('name') aria-invalid="true" aria-describedby="community-name-error" @enderror>
                @error('name')<small id="community-name-error" class="field-error">{{ $message }}</small>@enderror
            </label>
            <label for="community-description">{{ __('site.application.description') }} <span class="required-mark" aria-hidden="true">*</span>
                <textarea id="community-description" name="description" rows="8" maxlength="10000" required aria-required="true" @error('description') aria-invalid="true" aria-describedby="community-description-error" @enderror>{{ old('description') }}</textarea>
                @error('description')<small id="community-description-error" class="field-error">{{ $message }}</small>@enderror
            </label>
            <h3>{{ __('site.application.applicant_details') }}</h3>
            <p class="muted">{{ __('site.application.private_details') }}</p>
            <div class="form-row">
                <label for="applicant-name">{{ __('site.application.your_name') }} <span class="required-mark" aria-hidden="true">*</span>
                    <input id="applicant-name" name="applicant_name" value="{{ old('applicant_name', auth()->user()?->name) }}" maxlength="160" autocomplete="name" required aria-required="true" @error('applicant_name') aria-invalid="true" aria-describedby="applicant-name-error" @enderror>
                    @error('applicant_name')<small id="applicant-name-error" class="field-error">{{ $message }}</small>@enderror
                </label>
                <label for="applicant-email">{{ __('site.application.your_email') }} <span class="required-mark" aria-hidden="true">*</span>
                    <input id="applicant-email" type="email" name="applicant_email" value="{{ old('applicant_email', auth()->user()?->email) }}" maxlength="255" autocomplete="email" required aria-required="true" @error('applicant_email') aria-invalid="true" aria-describedby="applicant-email-error" @enderror>
                    @error('applicant_email')<small id="applicant-email-error" class="field-error">{{ $message }}</small>@enderror
                </label>
                <label for="applicant-phone">{{ __('site.application.your_phone') }} <span class="required-mark" aria-hidden="true">*</span>
                    <input id="applicant-phone" type="tel" name="applicant_phone" value="{{ old('applicant_phone', auth()->user()?->mobile) }}" maxlength="20" autocomplete="tel" required aria-required="true" @error('applicant_phone') aria-invalid="true" aria-describedby="applicant-phone-error" @enderror>
                    @error('applicant_phone')<small id="applicant-phone-error" class="field-error">{{ $message }}</small>@enderror
                </label>
            </div>
            <h3>{{ __('site.application.community_details') }}</h3>
            <label for="community-logo">{{ __('site.application.logo') }} <small>{{ __('site.application.logo_hint') }}</small>
                <input id="community-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" @error('logo') aria-invalid="true" aria-describedby="community-logo-error" @enderror>
                @error('logo')<small id="community-logo-error" class="field-error">{{ $message }}</small>@enderror
            </label>
            <div class="form-row">
                <label for="community-email">{{ __('site.application.contact_email') }} <input id="community-email" type="email" name="email" value="{{ old('email') }}" maxlength="255" @error('email') aria-invalid="true" aria-describedby="community-email-error" @enderror>@error('email')<small id="community-email-error" class="field-error">{{ $message }}</small>@enderror</label>
                <label for="community-phone">{{ __('site.application.contact_phone') }} <input id="community-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" @error('phone') aria-invalid="true" aria-describedby="community-phone-error" @enderror>@error('phone')<small id="community-phone-error" class="field-error">{{ $message }}</small>@enderror</label>
                <label for="community-website">{{ __('site.application.website') }} <input id="community-website" type="url" name="website" value="{{ old('website') }}" maxlength="255" placeholder="https://" @error('website') aria-invalid="true" aria-describedby="community-website-error" @enderror>@error('website')<small id="community-website-error" class="field-error">{{ $message }}</small>@enderror</label>
                <label for="community-headquarters">{{ __('site.application.headquarters') }} <input id="community-headquarters" name="headquarters" value="{{ old('headquarters') }}" maxlength="180" @error('headquarters') aria-invalid="true" aria-describedby="community-headquarters-error" @enderror>@error('headquarters')<small id="community-headquarters-error" class="field-error">{{ $message }}</small>@enderror</label>
            </div>
            <p class="notice">{{ __('site.application.approval_notice') }}</p>
            <button class="btn btn-primary" type="submit">{{ __('site.application.continue_to_payment') }} ↗</button>
        </form>
    </div>
</section>
<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const field = document.querySelector('#community-description');
        if (!field || typeof ClassicEditor === 'undefined') return;

        ClassicEditor.create(field, {
            toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'undo', 'redo'],
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                    { model: 'heading2', view: 'h2', title: 'Heading', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Subheading', class: 'ck-heading_heading3' },
                ],
            },
        }).catch(() => {
            // Keep the native textarea available if the editor CDN is unavailable.
        });
    });
</script>
@endsection
