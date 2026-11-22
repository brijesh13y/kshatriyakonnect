@extends('layouts.app')
@section('title', $community->name)
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
@php($historyItems = $profileItems->get('history', collect()))
@php($organizationItems = $profileItems->get('organization', collect()))
@php($leadershipItems = $profileItems->get('leadership', collect()))
@php($galleryItems = $profileItems->get('gallery', collect()))
@php($communityDescription = app(\App\Support\RichTextSanitizer::class)->sanitize($community->description))
@php($isKshatriyaMahasabha = $community->slug === 'kshatriya-mahasabha-lhmyzx')
@php($isHindi = app()->getLocale() === 'hi')
@php($websiteItemCount = $websiteItems->sum(fn ($items) => $items->count()))
@php($contentUrl = fn ($module, $item) => $tenantCommunity
    ? route('tenant.directory.show', ['tenant' => $community->tenant_slug, 'module' => $module, 'slug' => $item->slug])
    : route('directory.show', ['module' => $module, 'slug' => $item->slug]))

<section class="page-hero compact community-detail-hero @if($isKshatriyaMahasabha) community-detail-reference-page @endif">
    <div class="container community-hero">
        @if($community->logo_path)
            <img class="community-logo community-logo-large" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="96" height="96" fetchpriority="high" decoding="async">
        @endif
        <span class="eyebrow eyebrow-light">{{ __('site.community.profile') }}</span>
        <h1>{{ $community->name }}</h1>
        @if($isKshatriyaMahasabha)
            <p class="community-hero-tagline">A national organisation dedicated to unity, welfare and advancement of the Kshatriya community.</p>
        @endif
        @if($community->headquarters)<p class="community-hero-location"><span aria-hidden="true">⌖</span> {{ $community->headquarters }}</p>@endif
        <div class="community-hero-rule" aria-hidden="true"></div>
    </div>
</section>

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
            @if(!$isHindi)
            <article><span>02</span><h3>Our Vision</h3><p>To build a united, empowered, educated and progressive Kshatriya community that contributes meaningfully to the development of our nation.</p></article>
            <article><span>03</span><h3>Our Mission</h3><ul><li>Protect community interests and welfare.</li><li>Strengthen unity and coordination across India.</li><li>Encourage education, employment, entrepreneurship and youth development.</li><li>Build national, state, district and Panchayat networks.</li><li>Preserve cultural heritage and promote social harmony.</li></ul></article>
            @else
            <article lang="hi"><span>०२</span><h3>हमारा दृष्टिकोण <small>Our Vision</small></h3><p>एक ऐसे संगठित, शिक्षित, सशक्त एवं प्रगतिशील क्षत्रिय समाज का निर्माण करना, जो सामाजिक एकता को मजबूत करते हुए देश और राष्ट्र की उन्नति में महत्वपूर्ण योगदान दे।</p></article>
            <article lang="hi"><span>०३</span><h3>हमारा मिशन <small>Our Mission</small></h3><ul><li>क्षत्रिय समाज के हितों और कल्याण के लिए कार्य करना।</li><li>देशभर में एकता, भाईचारा और आपसी सहयोग को बढ़ावा देना।</li><li>शिक्षा, रोजगार, उद्यमिता एवं युवा सशक्तिकरण को प्रोत्साहित करना।</li><li>राष्ट्रीय, राज्य, जिला एवं पंचायत स्तर तक संगठन को मजबूत बनाना।</li><li>संस्कृति, परंपराओं और सामाजिक मूल्यों का संरक्षण करना।</li></ul></article>
            @endif
        </div>
        <div class="official-profile-leadership">
            @if(!$isHindi)
            <div><span class="eyebrow">Leadership · हमारा नेतृत्व</span><h3>Kunwar Devendra Singh Rana <em>(Advocate)</em></h3><p>Founder &amp; National President · संस्थापक एवं राष्ट्रीय अध्यक्ष</p></div>
            @else
            <div lang="hi"><span class="eyebrow">हमारा नेतृत्व · Leadership</span><h3>कुँवर देवेंद्र सिंह राणा <em>(अधिवक्ता)</em></h3><p>संस्थापक एवं राष्ट्रीय अध्यक्ष · Founder &amp; National President</p></div>
            @endif
            <div class="official-profile-contact"><span>Contact · संपर्क</span><a href="tel:+919806060940">+91 98060 60940</a><a href="tel:+917800656930">+91 78006 56930</a></div>
            <div class="official-profile-join"><strong>{{ $isHindi ? 'इस अभियान से जुड़ें' : 'Join hands with us' }}</strong><small>{{ $isHindi ? 'सशक्त समाज के निर्माण में योगदान दें' : 'Contribute to a stronger, united community' }}</small><a class="btn btn-gold" href="{{ $tenantCommunity ? route('tenant.register', ['tenant' => $community->tenant_slug]) : route('register') }}">{{ $isHindi ? 'सदस्य बनें ↗' : 'Become a member ↗' }}</a></div>
        </div>
    </div>
</section>
@endif

<section class="section community-profile-section">
    <div class="container community-detail-grid">
        <article class="panel community-about-card">
            <span class="eyebrow">{{ __('site.community.about') }}</span>
            <h2>{{ $community->name }}</h2>
            <div class="community-description">
                {!! $communityDescription !!}
            </div>
            <div class="community-profile-facts">
                <div>
                    <span>{{ __('site.community.approved_members') }}</span>
                    <strong>{{ number_format($community->active_memberships_count) }}</strong>
                </div>
                @if($community->headquarters)
                    <div>
                        <span>{{ __('site.community.headquarters') }}</span>
                        <strong>{{ $community->headquarters }}</strong>
                    </div>
                @endif
            </div>
            <div class="community-metadata">
                @if($community->email)<p><b>{{ __('site.community.contact_email') }}</b><br><a href="mailto:{{ $community->email }}">{{ $community->email }}</a></p>@endif
                @if($community->phone)<p><b>{{ __('site.community.contact_number') }}</b><br><a href="tel:{{ $community->phone }}">{{ $community->phone }}</a></p>@endif
                @if($community->website)<p><b>{{ __('site.community.website') }}</b><br><a href="{{ $community->website }}" rel="noopener noreferrer" target="_blank">{{ $community->website }}</a></p>@endif
            </div>
        </article>
        <aside class="panel community-membership-panel">
            <span class="community-membership-icon" aria-hidden="true">✦</span>
            <h3>{{ __('site.community.membership') }}</h3>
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
                            <img class="community-profile-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                        @endif
                        <h3><a href="{{ $contentUrl('history', $item) }}">{{ $item->title }}</a></h3>
                        @if($item->summary)<p class="community-profile-summary">{{ $item->summary }}</p>@endif
                        <div class="community-profile-copy">{!! $item->rendered_body !!}</div>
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
                                    {{ __('site.community.hierarchy_reports_to', ['name' => $item->parent->title]) }}
                                @else
                                    {{ __('site.community.top_level') }}
                                @endif
                            </span>
                            <h3><a href="{{ $contentUrl('organization', $item) }}">{{ $item->title }}</a></h3>
                            @if($item->location)<p class="community-profile-location">{{ $item->location }}</p>@endif
                            <div class="community-profile-copy">{!! $item->rendered_body !!}</div>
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
                    <article class="panel community-leader-card">
                        @if($item->image_path)
                            <img class="community-leader-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                        @endif
                        <div>
                            <h3><a href="{{ $contentUrl('leadership', $item) }}">{{ $item->title }}</a></h3>
                            @if($item->location)<p class="community-profile-location">{{ $item->location }}</p>@endif
                            @if($item->summary)<p class="community-profile-summary">{{ $item->summary }}</p>@endif
                            <div class="community-profile-copy">{!! $item->rendered_body !!}</div>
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
                                <img class="community-gallery-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                            @else
                                <span class="community-gallery-placeholder" aria-hidden="true">✦</span>
                            @endif
                        </a>
                        <figcaption>
                            <h3><a href="{{ $contentUrl('gallery', $item) }}">{{ $item->title }}</a></h3>
                            @if($item->summary)<p>{{ $item->summary }}</p>@endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @else
            <div class="empty-state">{{ __('site.community.profile_empty') }}</div>
        @endif
    </div>
</section>

@if($websiteItems->isNotEmpty())
    <section class="section community-website-section">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">{{ $community->name }}</span>
                    <h2>{{ __('site.community.website_heading') }}</h2>
                    <p>{{ __('site.community.website_description') }}</p>
                </div>
            </div>
            <div class="listing-grid community-website-grid @if($websiteItemCount === 1) is-single @endif">
                @foreach($websiteItems as $module => $moduleItems)
                    <article class="listing-card">
                        <span class="tag">{{ __('site.directory.modules.'.$module) }}</span>
                        @foreach($moduleItems->take(3) as $item)
                            @if($module === 'pages')
                                <a class="text-link community-content-link" href="{{ $tenantCommunity ? route('tenant.pages.show', ['tenant' => $community->tenant_slug, 'slug' => $item->slug]) : route('communities.pages.show', [$community, $item->slug]) }}">{{ $item->title }} ↗</a>
                            @else
                                @if($item->image_path)
                                    <a class="community-gallery-image-link" href="{{ $contentUrl($module, $item) }}">
                                        <img class="community-gallery-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                                    </a>
                                @endif
                                <a class="text-link community-content-link" href="{{ $contentUrl($module, $item) }}">{{ $item->title }} ↗</a>
                                @if($item->summary)<div class="community-website-summary">{!! \Illuminate\Support\Str::markdown($item->summary, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>@endif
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
