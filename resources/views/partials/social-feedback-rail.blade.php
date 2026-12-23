<aside class="social-feedback-rail" aria-label="{{ __('site.social.rail_label') }}">
    <div class="social-feedback-links">
        @foreach([
            'facebook' => ['label' => 'Facebook', 'path' => 'M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.3 1.6-1.3h1.7V3.8c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.2V10H7.5v3h2.7v8h3.3z'],
            'instagram' => ['label' => 'Instagram', 'path' => 'M7 2.8h10A4.2 4.2 0 0 1 21.2 7v10a4.2 4.2 0 0 1-4.2 4.2H7A4.2 4.2 0 0 1 2.8 17V7A4.2 4.2 0 0 1 7 2.8zm0 2A2.2 2.2 0 0 0 4.8 7v10A2.2 2.2 0 0 0 7 19.2h10a2.2 2.2 0 0 0 2.2-2.2V7A2.2 2.2 0 0 0 17 4.8H7zm5 2.5a4.7 4.7 0 1 1 0 9.4 4.7 4.7 0 0 1 0-9.4zm0 2a2.7 2.7 0 1 0 0 5.4 2.7 2.7 0 0 0 0-5.4zm5.1-3.1a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2z'],
            'youtube' => ['label' => 'YouTube', 'path' => 'M23 7.1a3 3 0 0 0-2.1-2.1C19 4.5 12 4.5 12 4.5s-7 0-8.9.5A3 3 0 0 0 1 7.1 31 31 0 0 0 .5 12a31 31 0 0 0 .5 4.9A3 3 0 0 0 3.1 19c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.9 31 31 0 0 0-.5-4.9zM9.8 15.3V8.7l5.8 3.3-5.8 3.3z'],
            'linkedin' => ['label' => 'LinkedIn', 'path' => 'M5.2 7.4a1.9 1.9 0 1 0 0-3.8 1.9 1.9 0 0 0 0 3.8zM3.5 9h3.4v11H3.5zm5.5 0h3.2v1.5h.1a3.5 3.5 0 0 1 3.2-1.8c3.4 0 4 2.2 4 5V20h-3.4v-5.6c0-1.3 0-2.9-1.8-2.9s-2 1.8-2 2.8V20H9z'],
        ] as $platform => $social)
            @if(config("site.social.{$platform}"))
                <a href="{{ config("site.social.{$platform}") }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $social['path'] }}" /></svg>
                </a>
            @else
                <span class="social-feedback-unavailable" title="{{ $social['label'] }} {{ __('site.social.coming_soon') }}" aria-label="{{ $social['label'] }} {{ __('site.social.coming_soon') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $social['path'] }}" /></svg>
                </span>
            @endif
        @endforeach
    </div>
    <button class="social-feedback-trigger" type="button" data-feedback-open aria-haspopup="dialog">
        <span aria-hidden="true">✎</span><span>{{ __('site.social.feedback') }}</span>
    </button>
</aside>

<div class="feedback-modal" data-feedback-modal hidden>
    <div class="feedback-modal-backdrop" data-feedback-close></div>
    <section class="feedback-modal-card" role="dialog" aria-modal="true" aria-labelledby="feedback-modal-title">
        <button class="feedback-modal-close" type="button" data-feedback-close aria-label="{{ __('site.nav.close') }}">×</button>
        <span class="eyebrow">{{ __('site.social.feedback') }}</span>
        <h2 id="feedback-modal-title">{{ __('site.social.feedback_title') }}</h2>
        <p>{{ __('site.social.feedback_help') }}</p>
        <form method="POST" action="{{ route('feedback.store') }}" novalidate>
            @csrf
            <input type="text" name="_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
            <label>{{ __('site.contact.name') }}<input name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="20" pattern="[A-Za-z]+(?:[ '\-][A-Za-z]+)*" title="Use alphabetic characters and spaces only (maximum 20 characters)." @error('name') aria-invalid="true" @enderror>@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label>{{ __('site.contact.email') }}<input name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" @error('email') aria-invalid="true" @enderror>@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label>{{ __('site.social.phone') }}<input name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required inputmode="numeric" maxlength="10" minlength="10" pattern="[0-9]{10}" title="Enter exactly 10 digits." @error('phone') aria-invalid="true" @enderror>@error('phone')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label>{{ __('site.contact.message') }}<textarea name="message" rows="4" required maxlength="5000" pattern="[A-Za-z0-9 .,!?&quot;'()\-]+" title="Links, HTML, and special symbols are not allowed." @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>@error('message')<small class="field-error">{{ $message }}</small>@enderror</label>
            <button class="btn btn-primary" type="submit">{{ __('site.social.send_feedback') }} ↗</button>
        </form>
    </section>
</div>
