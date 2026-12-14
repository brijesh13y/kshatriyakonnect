<footer class="footer">
    <div class="footer-ornament" aria-hidden="true"><span>✦</span></div>
    <div class="container footer-main">
        <section class="footer-brand" aria-label="{{ __('site.footer.about') }}">
            <a class="footer-brand-link" href="{{ $tenantHomeUrl }}" aria-label="{{ __('site.brand.home_label') }}">
                <img class="brandmark{{ $siteLogoIsMain ? ' brandmark-main' : '' }}" src="{{ $siteLogoUrl }}" alt="{{ $siteLogoIsMain ? __('site.brand.logo_alt') : $siteBrandName.' logo' }}" width="{{ $siteLogoIsMain ? 240 : 48 }}" height="{{ $siteLogoIsMain ? 80 : 48 }}" loading="lazy" decoding="async">
                @if(!$siteLogoIsMain)
                    <span class="footer-brand-copy">
                        <b>{{ $siteBrandName }}</b>
                        <small>{{ __('site.brand.community_portal') }}</small>
                    </span>
                @endif
            </a>
            <p>{{ __('site.footer.description') }}</p>

            <div class="footer-social">
                <h2>{{ __('site.footer.connect') }}</h2>
                <div class="footer-social-list" aria-label="Social media">
                    @foreach([
                        'facebook' => ['label' => 'Facebook', 'path' => 'M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.6 1.6-1.6h1.7V3.8c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.2V10H7.5v3h2.7v8h3.3z'],
                        'instagram' => ['label' => 'Instagram', 'path' => 'M7 2.8h10A4.2 4.2 0 0 1 21.2 7v10a4.2 4.2 0 0 1-4.2 4.2H7A4.2 4.2 0 0 1 2.8 17V7A4.2 4.2 0 0 1 7 2.8zm0 2A2.2 2.2 0 0 0 4.8 7v10A2.2 2.2 0 0 0 7 19.2h10a2.2 2.2 0 0 0 2.2-2.2V7A2.2 2.2 0 0 0 17 4.8H7zm5 2.5a4.7 4.7 0 1 1 0 9.4 4.7 4.7 0 0 1 0-9.4zm0 2a2.7 2.7 0 1 0 0 5.4 2.7 2.7 0 0 0 0-5.4zm5.1-3.1a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2z'],
                        'youtube' => ['label' => 'YouTube', 'path' => 'M23 7.1a3 3 0 0 0-2.1-2.1C19 4.5 12 4.5 12 4.5s-7 0-8.9.5A3 3 0 0 0 1 7.1 31 31 0 0 0 .5 12a31 31 0 0 0 .5 4.9A3 3 0 0 0 3.1 19c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.9 31 31 0 0 0-.5-4.9zM9.8 15.3V8.7l5.8 3.3-5.8 3.3z'],
                        'linkedin' => ['label' => 'LinkedIn', 'path' => 'M5.2 7.4a1.9 1.9 0 1 0 0-3.8 1.9 1.9 0 0 0 0 3.8zM3.5 9h3.4v11H3.5zm5.5 0h3.2v1.5h.1a3.5 3.5 0 0 1 3.2-1.8c3.4 0 4 2.2 4 5V20h-3.4v-5.6c0-1.3 0-2.9-1.8-2.9s-2 1.4-2 2.8V20H9z'],
                    ] as $platform => $social)
                        @php($url = config("site.social.{$platform}"))
                        @if($url)
                            <a class="footer-social-link" href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="Visit our {{ $social['label'] }} page">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="{{ $social['path'] }}" /></svg>
                            </a>
                        @else
                            <span class="footer-social-link is-unavailable" role="img" aria-label="{{ $social['label'] }} profile coming soon" title="{{ $social['label'] }} profile coming soon">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="{{ $social['path'] }}" /></svg>
                            </span>
                        @endif
                    @endforeach
                </div>
                @unless(collect(config('site.social', []))->filter()->isNotEmpty())
                    <p class="footer-social-note">{{ __('site.social.coming_soon') }}</p>
                @endunless
            </div>
        </section>

        <nav class="footer-column" aria-label="{{ __('site.footer.explore') }}">
            <h2>{{ __('site.footer.explore') }}</h2>
            <a href="{{ route('directory', 'businesses') }}">{{ __('site.footer.businesses') }}</a>
            <a href="{{ route('directory', 'jobs') }}">{{ __('site.footer.jobs') }}</a>
            <a href="{{ route('directory', 'scholarships') }}">{{ __('site.footer.education') }}</a>
            <a href="{{ route('directory', 'schemes') }}">{{ __('site.footer.schemes') }}</a>
            <a href="{{ route('directory', 'professionals') }}">{{ __('site.footer.professionals') }}</a>
        </nav>

        <nav class="footer-column" aria-label="{{ __('site.footer.community') }}">
            <h2>{{ __('site.footer.community') }}</h2>
            <a href="{{ route('about') }}">{{ __('site.footer.story') }}</a>
            <a href="{{ route('matrimony') }}">{{ __('site.footer.matrimony') }}</a>
            <a href="{{ route('directory', 'members') }}">{{ __('site.footer.members') }}</a>
            <a href="{{ route('directory', 'events') }}">{{ __('site.footer.events') }}</a>
            <a href="{{ route('directory', 'news') }}">{{ __('site.footer.news') }}</a>
        </nav>

        <section class="footer-contact">
            <h2>{{ __('site.footer.help') }}</h2>
            <p>{{ __('site.footer.help_description') }}</p>
            <a class="footer-contact-link" href="{{ route('contact') }}">{{ __('site.footer.contact') }} <span aria-hidden="true">→</span></a>
            <a class="footer-contact-cta" href="{{ $tenantCommunity ? route('tenant.register', ['tenant' => $tenantCommunity->tenant_slug]) : route('register') }}">{{ __('site.footer.become_member') }} <span aria-hidden="true">↗</span></a>
        </section>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>© {{ date('Y') }} {{ __('site.footer.copyright') }}</span>
            <span class="footer-bottom-motto">{{ __('site.common.heritage_motto') }}</span>
            <a href="{{ route('contact') }}">{{ __('site.footer.privacy') }}</a>
        </div>
    </div>
</footer>
