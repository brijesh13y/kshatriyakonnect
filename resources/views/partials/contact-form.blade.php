<form class="heritage-contact-form" method="POST" action="{{ route('grievance.store') }}" id="contact-form" novalidate>
    @csrf
    <input type="text" name="_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
    <div class="heritage-form-row">
        <label for="contact-name">{{ __('site.contact.name') }}</label>
        <input id="contact-name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="20" pattern="[A-Za-z]+(?:[ '\-][A-Za-z]+)*" title="Use alphabetic characters and spaces only (maximum 20 characters)." @error('name') aria-invalid="true" @enderror>
        @error('name')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="heritage-form-row">
        <label for="contact-email">{{ __('site.contact.email') }}</label>
        <input id="contact-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" @error('email') aria-invalid="true" @enderror>
        @error('email')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="heritage-form-row">
        <label for="contact-phone">{{ __('site.social.phone') }}</label>
        <input id="contact-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required inputmode="numeric" maxlength="10" minlength="10" pattern="[0-9]{10}" title="Enter exactly 10 digits." @error('phone') aria-invalid="true" @enderror>
        @error('phone')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="heritage-form-row">
        <label for="contact-subject">{{ __('site.contact.subject') }}</label>
    <input id="contact-subject" name="subject" type="text" value="{{ old('subject', request('subject')) }}" required maxlength="180" @error('subject') aria-invalid="true" @enderror>
        @error('subject')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="heritage-form-row">
        <label for="contact-message">{{ __('site.contact.message') }}</label>
        <textarea id="contact-message" name="message" rows="4" required maxlength="5000" pattern="[A-Za-z0-9 .,!?&quot;'()\-]+" title="Links, HTML, and special symbols are not allowed." @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
        @error('message')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <button class="heritage-button heritage-button-submit" type="submit">{{ __('site.contact.submit') }} <span aria-hidden="true">→</span></button>
    <p class="heritage-form-hint">{{ __('site.contact.privacy') }}</p>
</form>
