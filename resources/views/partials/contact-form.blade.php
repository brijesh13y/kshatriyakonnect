<form class="heritage-contact-form" method="POST" action="{{ route('grievance.store') }}" id="contact-form">
    @csrf
    <input type="text" name="_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
    <div class="heritage-form-row">
        <label for="contact-name">{{ __('site.contact.name') }}</label>
        <input id="contact-name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="120">
    </div>
    <div class="heritage-form-row">
        <label for="contact-email">{{ __('site.contact.email') }}</label>
        <input id="contact-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255">
    </div>
    <div class="heritage-form-row">
        <label for="contact-phone">{{ __('site.social.phone') }}</label>
        <input id="contact-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="20">
    </div>
    <div class="heritage-form-row">
        <label for="contact-subject">{{ __('site.contact.subject') }}</label>
    <input id="contact-subject" name="subject" type="text" value="{{ old('subject', request('subject')) }}" required maxlength="180">
    </div>
    <div class="heritage-form-row">
        <label for="contact-message">{{ __('site.contact.message') }}</label>
        <textarea id="contact-message" name="message" rows="4" required maxlength="5000">{{ old('message') }}</textarea>
    </div>
    <button class="heritage-button heritage-button-submit" type="submit">{{ __('site.contact.submit') }} <span aria-hidden="true">→</span></button>
    <p class="heritage-form-hint">{{ __('site.contact.privacy') }}</p>
</form>
