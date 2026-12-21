@extends('layouts.app')
@section('title', app()->getLocale() === 'hi' && filled($community->name_hi) ? $community->name_hi : $community->name)
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
@php($historyItems = $profileItems->get('history', collect()))
@php($organizationItems = $profileItems->get('organization', collect()))
@php($leadershipItems = $profileItems->get('leadership', collect()))
@php($galleryItems = $profileItems->get('gallery', collect()))
@php($isKshatriyaMahasabha = false)
@php($isHindi = app()->getLocale() === 'hi')
@php($landingSettings = array_replace_recursive(\App\Models\CommunityProfileSetting::defaults(), $profileSettings->toArray()))
@php($certificateTemplate = $community->certificateTemplate)
@php($profileHindiTranslations = data_get($profileSettings->translations, 'hi', []))
@php($landingSettings['hero_kicker_hi'] = $profileHindiTranslations['hero_kicker'] ?? null)
@php($landingSettings['hero_heading_hi'] = $profileHindiTranslations['hero_heading'] ?? null)
@php($landingSettings['hero_body_hi'] = $profileHindiTranslations['hero_body'] ?? null)
@php($landingSettings['purpose_kicker_hi'] = $profileHindiTranslations['purpose_kicker'] ?? null)
@php($landingSettings['purpose_heading_hi'] = $profileHindiTranslations['purpose_heading'] ?? null)
@php($landingSettings['purpose_body_hi'] = $profileHindiTranslations['purpose_body'] ?? null)
@php($displayCommunityName = $isHindi && filled($community->name_hi) ? $community->name_hi : $community->name)
@php($communityDescriptionSource = $isHindi && filled($community->description_hi) ? $community->description_hi : $community->description)
@php($communityDescription = app(\App\Support\RichTextSanitizer::class)->sanitize($communityDescriptionSource))
@php($heroKicker = ($isHindi && filled($landingSettings['hero_kicker_hi']) ? $landingSettings['hero_kicker_hi'] : $landingSettings['hero_kicker']) ?: __('site.community.profile'))
@php($heroHeading = ($isHindi && filled($landingSettings['hero_heading_hi']) ? $landingSettings['hero_heading_hi'] : $landingSettings['hero_heading']) ?: $displayCommunityName)
@php($heroBodySource = ($isHindi && filled($landingSettings['hero_body_hi']) ? $landingSettings['hero_body_hi'] : $landingSettings['hero_body']))
@php($heroBody = $heroBodySource ? app(\App\Support\RichTextSanitizer::class)->sanitize($heroBodySource) : $communityDescription)
@php($issuerName = $certificateTemplate ? (($isHindi && filled($certificateTemplate->issuer_name_hi) ? $certificateTemplate->issuer_name_hi : $certificateTemplate->issuer_name) ?: $profileSettings->leadership_name) : null)
@php($issuerTitle = $certificateTemplate ? (($isHindi && filled($certificateTemplate->issuer_title_hi) ? $certificateTemplate->issuer_title_hi : $certificateTemplate->issuer_title) ?: $profileSettings->leadership_designation) : null)
@php($issuerImageUrl = $certificateTemplate?->issuer_image_path ? asset('storage/'.ltrim($certificateTemplate->issuer_image_path, '/')) : null)
@php($newsItems = $websiteItems->get('news', collect()))
@php($otherWebsiteItems = $websiteItems->except('news'))
@php($websiteItemCount = $otherWebsiteItems->sum(fn ($items) => $items->count()))
@php($contentUrl = fn ($module, $item) => $tenantCommunity
    ? route('tenant.directory.show', ['tenant' => $community->tenant_slug, 'module' => $module, 'slug' => $item->slug])
    : route('directory.show', ['module' => $module, 'slug' => $item->slug]))
@php($publicImageUrl = fn (?string $path) => $path ? asset('storage/'.ltrim($path, '/')) : null)
@php($memberProfileUrl = $tenantCommunity ? route('tenant.member.profile', ['tenant' => $community->tenant_slug]) : route('member.profile'))
@php($displayContent = fn ($item) => preg_replace('/<br\s*\/?\s*>/i', ' ', $item->localizedRenderedBody))
@php($displaySummary = fn ($item) => $item->localizedSummary() ?: \Illuminate\Support\Str::limit(trim(strip_tags($item->localizedBody())), 260))
@php($visionHeading = $isHindi ? ($profileHindiTranslations['vision_heading'] ?? $profileSettings->vision_heading) : $profileSettings->vision_heading)
@php($visionBody = $isHindi ? ($profileHindiTranslations['vision_body'] ?? $profileSettings->vision_body) : $profileSettings->vision_body)
@php($missionHeading = $isHindi ? ($profileHindiTranslations['mission_heading'] ?? $profileSettings->mission_heading) : $profileSettings->mission_heading)
@php($missionBody = $isHindi ? ($profileHindiTranslations['mission_body'] ?? $profileSettings->mission_body) : $profileSettings->mission_body)
@php($ctaHeading = $isHindi ? ($profileHindiTranslations['cta_heading'] ?? $profileSettings->cta_heading) : $profileSettings->cta_heading)
@php($ctaDescription = $isHindi ? ($profileHindiTranslations['cta_description'] ?? $profileSettings->cta_description) : $profileSettings->cta_description)
@php($ctaButtonText = $isHindi ? ($profileHindiTranslations['cta_button_text'] ?? $profileSettings->cta_button_text) : $profileSettings->cta_button_text)

<section class="page-hero compact community-detail-hero @if($isKshatriyaMahasabha) community-detail-reference-page @endif">
    <div class="container community-hero">
        <div class="community-hero-main">
        @if($community->logo_path)
            <img class="community-logo community-logo-large" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="96" height="96" fetchpriority="high" decoding="async">
        @endif
        <span class="eyebrow eyebrow-light">{{ $heroKicker }}</span>
        <h1>{{ $heroHeading }}</h1>
        @if($community->email || $community->phone || $community->website || $community->headquarters)
            <div class="community-hero-contact">
                @if($community->headquarters)<span>{{ $community->headquarters }}</span>@endif
                @if($community->email)<a href="mailto:{{ $community->email }}">{{ $community->email }}</a>@endif
                @if($community->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $community->phone) }}">{{ $community->phone }}</a>@endif
            </div>
        @endif
        @if($community->headquarters)<p class="community-hero-location"><span aria-hidden="true">⌖</span> {{ $community->headquarters }}</p>@endif
        </div>
        <div class="community-hero-side">
            @if($issuerName || $issuerTitle || $issuerImageUrl)
                <div class="community-hero-issuer">
                    @if($issuerImageUrl)<img src="{{ $issuerImageUrl }}" alt="{{ $issuerName ?: 'Founder & National President' }}" loading="eager">@endif
                    <div><span class="eyebrow">{{ $isHindi ? 'संस्थापक एवं राष्ट्रीय अध्यक्ष' : 'Founder & National President' }}</span><strong>{{ $issuerName }}</strong>@if($issuerTitle)<small>{{ $issuerTitle }}</small>@endif</div>
                    </div>
                </div>
            @else
                <div class="community-hero-description">{!! $heroBody !!}</div>
            @endif
        </div>
        <div class="community-hero-rule" aria-hidden="true"></div>
    </div>
</section>

<section class="section community-profile-section community-about-section">
    <div class="container">
        <div class="community-about-card">
            <div class="section-head">
                <div>
                    <span class="eyebrow">{{ __('site.community.profile') }}</span>
                    <h2>{{ $isHindi ? 'हमारे समुदाय के बारे में' : 'About our community' }}</h2>
                </div>
            </div>
            <div class="community-profile-copy">{!! $communityDescription !!}</div>
        </div>
    </div>
</section>

@php($purposeKicker = ($isHindi && filled($landingSettings['purpose_kicker_hi']) ? $landingSettings['purpose_kicker_hi'] : $landingSettings['purpose_kicker']))
@php($purposeHeading = ($isHindi && filled($landingSettings['purpose_heading_hi']) ? $landingSettings['purpose_heading_hi'] : $landingSettings['purpose_heading']))
@php($purposeBody = ($isHindi && filled($landingSettings['purpose_body_hi']) ? $landingSettings['purpose_body_hi'] : $landingSettings['purpose_body']))
@if($landingSettings['purpose_enabled'])
<section class="section community-profile-section community-purpose-section" aria-labelledby="community-purpose-title">
    <div class="container">
        <div class="community-about-card">
            <div class="section-head">
                <div>
                    <span class="eyebrow">{{ $purposeKicker }}</span>
                    <h2 id="community-purpose-title">{{ $purposeHeading }}</h2>
                </div>
            </div>
            <div class="community-profile-copy">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($purposeBody ?? '') !!}</div>
        </div>
    </div>
</section>
@endif

@if($isKshatriyaMahasabha)
<section class="community-official-profile" aria-labelledby="official-profile-title">
    <div class="container">
        <div class="official-profile-heading">
            <span class="eyebrow">Official community profile · आधिकारिक परिचय</span>
            <h2 id="official-profile-title">Our identity, unity and commitment.</h2>
            <p>एक पहचान, एकता और समाज व राष्ट्र के प्रति हमारा संकल्प।</p>
        </div>
        <div class="official-profile-languages" data-community-language="{{ $isHindi ? 'hi' : 'en' }}">
            @if(!$isHindi)
            <article class="official-profile-language official-profile-english">
                <div class="official-profile-language-heading">
                    <span class="official-profile-number">01</span>
                    <div><span class="eyebrow">English</span><h3>Shri Rashtriya Kshatriya Mahasabha Bharat</h3></div>
                </div>
                <p class="official-profile-lead">Our Identity <span>·</span> Our Unity <span>·</span> Our Commitment to Society and Nation</p>
                <p>Shri Rashtriya Kshatriya Mahasabha Bharat is a national-level social organisation registered in 2018, dedicated to the welfare, protection of interests and overall development of the Kshatriya (Rajput) community across India.</p>
                <p>Founded under the leadership of its Founder and National President, <strong>Kunwar Devendra Singh Rana (Advocate)</strong>, the organisation works to bring the Kshatriya community together through unity, cooperation, social awareness and collective participation.</p>
                <p>With its network extending across states, districts and Panchayat-level structures, the Mahasabha aims to establish a strong and connected community network. It is committed to social harmony, community welfare, education, youth empowerment and the preservation of cultural values and heritage.</p>
                <p>Our endeavour is to create a platform where members connect, support one another, share opportunities and contribute positively to society. With dedication, unity and collective strength, the organisation will continue working to take Bharat Mata to greater heights of pride, prosperity and glory.</p>
                <div class="official-profile-callout"><strong>Jai Maharana! Jai Rajputana! Jai Maa Bhawani!</strong></div>
            </article>
            @else
            <article class="official-profile-language official-profile-hindi" lang="hi">
                <div class="official-profile-language-heading">
                    <span class="official-profile-number">०१</span>
                    <div><span class="eyebrow">हिन्दी</span><h3>श्री राष्ट्रीय क्षत्रिय महासभा भारत</h3></div>
                </div>
                <p class="official-profile-lead">हमारी पहचान <span>·</span> हमारी एकता <span>·</span> समाज और राष्ट्र के प्रति हमारा संकल्प</p>
                <p>श्री राष्ट्रीय क्षत्रिय महासभा भारत वर्ष 2018 में पंजीकृत एक राष्ट्रीय स्तर का सामाजिक संगठन है, जो सम्पूर्ण भारत में क्षत्रिय (राजपूत) समाज के हितों के संरक्षण, कल्याण, एकता एवं सर्वांगीण विकास के लिए समर्पित है।</p>
                <p>संगठन के संस्थापक एवं राष्ट्रीय अध्यक्ष <strong>कुँवर देवेंद्र सिंह राणा एडवोकेट</strong> हैं। उनके नेतृत्व में महासभा समाज को एकजुट करने, सामाजिक सहभागिता बढ़ाने तथा समाज के प्रत्येक वर्ग को संगठित और सशक्त बनाने के लिए निरंतर प्रयासरत है।</p>
                <p>महासभा का उद्देश्य देश के विभिन्न राज्यों में राज्य, जिला एवं पंचायत स्तर तक सशक्त संगठनात्मक नेटवर्क स्थापित करना है, ताकि समाज के लोगों के बीच संपर्क, सहयोग, जागरूकता और एकता को बढ़ावा मिले।</p>
                <p>देश और राष्ट्र को सर्वोपरि मानते हुए संगठन सामाजिक सद्भाव, शिक्षा, युवा सशक्तिकरण, सामाजिक कल्याण तथा अपनी गौरवशाली संस्कृति, परंपराओं और मूल्यों के संरक्षण के लिए निरंतर कार्य करेगा।</p>
                <div class="official-profile-callout"><strong>जय महाराणा! जय राजपूताना! जय माँ भवानी!</strong></div>
            </article>
            @endif
        </div>
        <div class="official-profile-pillars" data-community-language="{{ $isHindi ? 'hi' : 'en' }}">
            @if($profileSettings->vision_enabled)
                    <article><span>02</span><h3>{{ $visionHeading }}</h3><div class="community-profile-copy">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($visionBody) !!}</div></article>
            @endif
            @if($profileSettings->mission_enabled)
                    <article><span>03</span><h3>{{ $missionHeading }}</h3><div class="community-profile-copy">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($missionBody) !!}</div></article>
            @endif
        </div>
        @if($profileSettings->leadership_enabled || $profileSettings->cta_enabled)
            <div class="official-profile-leadership">
                @if($profileSettings->leadership_enabled)
                    <div><span class="eyebrow">Leadership · हमारा नेतृत्व</span><h3>{{ $profileSettings->leadership_name }} <em>({{ $profileSettings->leadership_designation }})</em></h3><p>{{ $isHindi ? $profileSettings->leadership_title_hi : $profileSettings->leadership_title_en }} <span aria-hidden="true">·</span> {{ $isHindi ? $profileSettings->leadership_title_en : $profileSettings->leadership_title_hi }}</p></div>
                    <div class="official-profile-contact"><span>☎ &nbsp; Contact · संपर्क</span>@foreach($profileSettings->leadership_contacts ?? [] as $contact)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact) }}">{{ $contact }}</a>@endforeach</div>
                @endif
                @if($profileSettings->cta_enabled)
                    @php($registrationUrl = $profileSettings->cta_url ?: ($tenantCommunity ? route('tenant.register', ['tenant' => $community->tenant_slug]) : route('register')))
                    <div class="official-profile-join"><strong>{{ $ctaHeading }}</strong><small>{{ $ctaDescription }}</small><a class="btn btn-gold" href="{{ $registrationUrl }}">{{ $ctaButtonText }}</a></div>
                @endif
            </div>
        @endif
    </div>
</section>
@endif

<section class="community-official-profile community-dynamic-profile" aria-labelledby="dynamic-profile-title">
    <div class="container">
        <div class="official-profile-heading">
            <span class="eyebrow">{{ $isHindi ? 'हमारी दिशा' : 'Our direction' }}</span>
            <h2 id="dynamic-profile-title">{{ $isHindi ? 'दृष्टिकोण और मिशन' : 'Vision & mission' }}</h2>
            <p class="community-profile-lead">{{ $isHindi ? 'समुदाय के प्रशासकों द्वारा प्रकाशित और अनुरक्षित स्पष्ट दिशा।' : 'A clear direction for the community, published and maintained by its administrators.' }}</p>
            @if($community->email || $community->phone || $community->website || $community->headquarters)
                <div class="community-dynamic-contact">
                    @if($community->headquarters)<span><b>{{ $isHindi ? 'स्थान' : 'Location' }}</b>{{ $community->headquarters }}</span>@endif
                    @if($community->email)<a href="mailto:{{ $community->email }}"><b>{{ $isHindi ? 'ईमेल' : 'Email' }}</b>{{ $community->email }}</a>@endif
                    @if($community->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $community->phone) }}"><b>{{ $isHindi ? 'फ़ोन' : 'Phone' }}</b>{{ $community->phone }}</a>@endif
                    @if($community->website)<a href="{{ $community->website }}" target="_blank" rel="noopener noreferrer"><b>{{ $isHindi ? 'वेबसाइट' : 'Website' }}</b>{{ $isHindi ? 'वेबसाइट देखें' : 'Visit website' }} ↗</a>@endif
                </div>
            @endif
        </div>
        @if($profileSettings->vision_enabled || $profileSettings->mission_enabled)
            <div class="official-profile-pillars" data-community-language="{{ $isHindi ? 'hi' : 'en' }}">
                @if($profileSettings->vision_enabled)
                    <article><span>01</span><h3>{{ $visionHeading }}</h3><div class="community-profile-copy">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($visionBody) !!}</div></article>
                @endif
                @if($profileSettings->mission_enabled)
                    <article><span>02</span><h3>{{ $missionHeading }}</h3><div class="community-profile-copy">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($missionBody) !!}</div></article>
                @endif
            </div>
        @endif
        @if($profileSettings->leadership_enabled || $profileSettings->cta_enabled)
            <div class="official-profile-leadership">
                @if($profileSettings->leadership_enabled)
                    <div><span class="eyebrow">{{ $isHindi ? 'नेतृत्व' : 'Leadership' }}</span><h3>{{ $profileSettings->leadership_name }} @if($profileSettings->leadership_designation)<em>({{ $profileSettings->leadership_designation }})</em>@endif</h3><p>{{ $isHindi ? ($profileHindiTranslations['leadership_title'] ?? $profileSettings->leadership_title_hi) : $profileSettings->leadership_title_en }}</p></div>
                    <div class="official-profile-contact"><span>☎ &nbsp; {{ $isHindi ? 'संपर्क' : 'Contact' }}</span>@foreach($profileSettings->leadership_contacts ?? [] as $contact)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact) }}">{{ $contact }}</a>@endforeach</div>
                @endif
                @if($profileSettings->cta_enabled)
                    @php($registrationUrl = $profileSettings->cta_url ?: ($tenantCommunity ? route('tenant.register', ['tenant' => $community->tenant_slug]) : route('register')))
                    <div class="official-profile-join"><strong>{{ $ctaHeading }}</strong><small>{{ $ctaDescription }}</small><a class="btn btn-gold" href="{{ $registrationUrl }}">{{ $ctaButtonText }}</a></div>
                @endif
            </div>
        @endif
    </div>
</section>

<section class="section community-profile-section community-membership-strip">
    <div class="container community-membership-news-grid">
        <div class="community-news-panel">
            <div class="section-head">
                <div>
                    <span class="eyebrow">{{ __('site.community.profile') }}</span>
                    <h2>{{ __('site.directory.modules.news') }}</h2>
                </div>
            </div>
            @if($newsItems->isNotEmpty())
                @foreach($newsItems->take(1) as $item)
                    <article class="community-news-card">
                        <span class="tag">{{ __('site.directory.modules.news') }}</span>
                        <a class="text-link community-content-link" href="{{ $contentUrl('news', $item) }}">{{ $item->localizedTitle() }} ↗</a>
                        @if($displaySummary($item))<div class="community-website-summary">{!! \Illuminate\Support\Str::markdown($displaySummary($item), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>@endif
                        <a class="text-link" href="{{ $tenantCommunity ? route('tenant.directory', ['tenant' => $community->tenant_slug, 'module' => 'news']) : route('directory', ['module' => 'news', 'community' => $community->slug]) }}">{{ __('site.community.all_content') }} {{ __('site.directory.modules.news') }} ↗</a>
                    </article>
                @endforeach
            @else
                <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
            @endif
        </div>
        <aside class="panel community-membership-panel">
            <span class="community-membership-icon" aria-hidden="true">✦</span>
            <div class="membership-panel-heading">
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h3>{{ __('site.community.membership') }}</h3>
            </div>
            <p>{{ __('site.community.approved_members') }}: <strong>{{ number_format($community->active_memberships_count) }}</strong></p>
            @auth
                @if($membership)
                    <p>{{ __('site.community.request_status', ['status' => __('site.common.'.$membership->status)]) }}</p>
                    @if($membership->status === 'rejected')
                        <form method="POST" action="{{ $tenantCommunity ? route('tenant.join', ['tenant' => $community->tenant_slug]) : route('communities.join', $community) }}">@csrf<button class="btn btn-primary" type="submit">{{ __('site.community.request_again') }}</button></form>
                    @endif
                @else
                    <p>{{ __('site.community.request_help') }}</p>
                    <form method="POST" action="{{ $tenantCommunity ? route('tenant.join', ['tenant' => $community->tenant_slug]) : route('communities.join', $community) }}">@csrf<button class="btn btn-primary" type="submit">{{ __('site.community.request') }}</button></form>
                @endif
            @else
                <p>{{ __('site.community.sign_in_prompt') }}</p>
                <a class="btn btn-primary" href="{{ $tenantCommunity ? route('tenant.login', ['tenant' => $community->tenant_slug]) : route('login') }}">{{ __('site.community.sign_in_join') }}</a>
            @endauth
            @auth
                @if(auth()->user()->is_admin || $community->memberships()->where('user_id', auth()->id())->where('status', 'active')->where('role', 'community_admin')->exists())
                    <hr>
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.manage', ['tenant' => $community->tenant_slug]) : route('communities.manage', $community) }}">{{ __('site.community.manage') }} ↗</a>
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.settings.edit', ['tenant' => $community->tenant_slug]) : route('communities.settings.edit', $community) }}">{{ __('site.community.website_settings') }} ↗</a>
                    <a class="text-link" href="{{ $tenantCommunity ? route('tenant.content.index', ['tenant' => $community->tenant_slug]) : route('communities.content.index', $community) }}">{{ __('site.community.manage_content') }} ↗</a>
                @endif
                @auth
                    <a class="text-link" href="{{ $memberProfileUrl }}">{{ $isHindi ? 'मेरी प्रोफ़ाइल संपादित करें' : 'Edit my profile' }} ↗</a>
                @endauth
            @endauth
        </aside>
    </div>
</section>

<section class="section community-profile-section community-history-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.history') }}</h2>
            </div>
        </div>
        @if($historyItems->isNotEmpty())
            <div class="community-history-grid">
                @foreach($historyItems as $item)
                    <article class="panel community-history-card">
                        @if($item->image_path)
                            <img class="community-profile-image" src="{{ $publicImageUrl($item->image_path) }}" alt="{{ $item->localizedTitle() }}" loading="lazy">
                        @endif
                            <h3><a href="{{ $contentUrl('history', $item) }}">{{ $item->localizedTitle() }}</a></h3>
                        @if($item->localizedSummary())<p class="community-profile-summary">{{ $item->localizedSummary() }}</p>@endif
                        <div class="community-profile-copy">{!! $displayContent($item) !!}</div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

<section class="section community-profile-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.organization') }}</h2>
            </div>
        </div>
        @if($organizationItems->isNotEmpty())
            <ol class="community-hierarchy-list">
                @foreach($organizationItems as $item)
                    <li class="community-hierarchy-item @if($hasHierarchy && $item->parent) community-hierarchy-child @endif">
                        <article class="panel community-organization-card">
                            <span class="tag">
                                @if($hasHierarchy && $item->parent)
                                    {{ __('site.community.hierarchy_reports_to', ['name' => $item->parent->localizedTitle()]) }}
                                @else
                                    {{ __('site.community.top_level') }}
                                @endif
                            </span>
                            <h3><a href="{{ $contentUrl('organization', $item) }}">{{ $item->localizedTitle() }}</a></h3>
                            @if($item->localizedLocation())<p class="community-profile-location">{{ $item->localizedLocation() }}</p>@endif
                            <div class="community-profile-copy">{!! $displayContent($item) !!}</div>
                        </article>
                    </li>
                @endforeach
            </ol>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

<section class="section community-profile-section community-leadership-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.leadership') }}</h2>
            </div>
        </div>
        @if($leadershipItems->isNotEmpty())
            <div class="community-leadership-grid">
                @foreach($leadershipItems as $item)
                    <article class="panel community-leader-card @if($item->image_path) has-image @endif">
                        @if($item->image_path)
                            <img class="community-leader-image" src="{{ $publicImageUrl($item->image_path) }}" alt="{{ $item->localizedTitle() }}" loading="lazy">
                        @endif
                        <div>
                            <h3>{{ $item->localizedTitle() }}</h3>
                            @if($item->localizedLocation())<p class="community-profile-location">{{ $item->localizedLocation() }}</p>@endif
                            @if($item->localizedSummary())<p class="community-profile-summary">{{ $item->localizedSummary() }}</p>@endif
                            <div class="community-profile-copy">{!! $displayContent($item) !!}</div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

<section class="section community-profile-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">{{ __('site.community.profile') }}</span>
                <h2>{{ __('site.directory.modules.gallery') }}</h2>
            </div>
        </div>
        @if($galleryItems->isNotEmpty())
            <div class="community-gallery-grid">
                @foreach($galleryItems as $item)
                    <figure class="panel community-gallery-card">
                        <a class="community-gallery-image-link" href="{{ $contentUrl('gallery', $item) }}">
                            @if($item->image_path)
                                    <img class="community-gallery-image" src="{{ $publicImageUrl($item->image_path) }}" alt="{{ $item->localizedTitle() }}" loading="lazy">
                            @else
                                <span class="community-gallery-placeholder" aria-hidden="true">✦</span>
                            @endif
                        </a>
                        <figcaption>
                            <h3><a href="{{ $contentUrl('gallery', $item) }}">{{ $item->localizedTitle() }}</a></h3>
                            @if($item->localizedSummary())<p>{{ $item->localizedSummary() }}</p>@endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

@if($otherWebsiteItems->isNotEmpty())
    <section class="section community-website-section">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">{{ $displayCommunityName }}</span>
                    <h2>{{ __('site.community.website_heading') }}</h2>
                    <p>{{ __('site.community.website_description') }}</p>
                </div>
            </div>
            <div class="listing-grid community-website-grid @if($websiteItemCount === 1) is-single @endif">
                @foreach($otherWebsiteItems as $module => $moduleItems)
                    <article class="listing-card">
                        <span class="tag">{{ __('site.directory.modules.'.$module) }}</span>
                        @foreach($moduleItems->take(3) as $item)
                            @if($module === 'pages')
                                <a class="text-link community-content-link" href="{{ $tenantCommunity ? route('tenant.pages.show', ['tenant' => $community->tenant_slug, 'slug' => $item->slug]) : route('communities.pages.show', [$community, $item->slug]) }}">{{ $item->localizedTitle() }} ↗</a>
                            @else
                                @if($item->image_path)
                                    <a class="community-gallery-image-link" href="{{ $contentUrl($module, $item) }}">
                                        <img class="community-gallery-image" src="{{ $publicImageUrl($item->image_path) }}" alt="{{ $item->localizedTitle() }}" loading="lazy">
                                    </a>
                                @endif
                                <a class="text-link community-content-link" href="{{ $contentUrl($module, $item) }}">{{ $item->localizedTitle() }} ↗</a>
                                @if($displaySummary($item))<div class="community-website-summary">{!! \Illuminate\Support\Str::markdown($displaySummary($item), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>@endif
                            @endif
                        @endforeach
                        @if($module === 'pages')
                            <a class="text-link community-content-link" href="{{ $tenantCommunity ? route('tenant.pages.index', ['tenant' => $community->tenant_slug]) : route('communities.pages.index', $community) }}">{{ __('site.community.all_content') }} {{ __('site.directory.modules.'.$module) }} ↗</a>
                        @else
                            <a class="text-link" href="{{ $tenantCommunity ? route('tenant.directory', ['tenant' => $community->tenant_slug, 'module' => $module]) : route('directory', ['module' => $module, 'community' => $community->slug]) }}">{{ __('site.community.all_content') }} {{ __('site.directory.modules.'.$module) }} ↗</a>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
