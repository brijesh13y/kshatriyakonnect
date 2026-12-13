@extends(auth()->user()->is_admin && !request()->attributes->get('community_tenant') ? 'layouts.backend' : 'layouts.app')
@inject('richTextSanitizer', 'App\Support\RichTextSanitizer')
@section('title', __('site.community.website_settings').' | '.$community->name)
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
@php($isAdmin = auth()->user()->is_admin)
@php($isHindi = app()->getLocale() === 'hi')
@php($landingSettings = array_replace_recursive(\App\Models\CommunityProfileSetting::defaults(), $profileSettings->toArray()))
@php($landingDefaults = \App\Models\CommunityProfileSetting::defaults())
@php($profileHindiTranslations = data_get($profileSettings->translations, 'hi', []))
@php($landingSettings['hero_kicker_hi'] = $profileHindiTranslations['hero_kicker'] ?? null)
@php($landingSettings['hero_heading_hi'] = $profileHindiTranslations['hero_heading'] ?? null)
@php($landingSettings['hero_body_hi'] = $profileHindiTranslations['hero_body'] ?? null)
@php($landingSettings['purpose_kicker_hi'] = $profileHindiTranslations['purpose_kicker'] ?? null)
@php($landingSettings['purpose_heading_hi'] = $profileHindiTranslations['purpose_heading'] ?? null)
@php($landingSettings['purpose_body_hi'] = $profileHindiTranslations['purpose_body'] ?? null)
@php($profileHindiVisionHeading = $profileHindiTranslations['vision_heading'] ?? '')
@php($profileHindiVisionBody = $profileHindiTranslations['vision_body'] ?? '')
@php($profileHindiMissionHeading = $profileHindiTranslations['mission_heading'] ?? '')
@php($profileHindiMissionBody = $profileHindiTranslations['mission_body'] ?? '')
@php($profileHindiCtaHeading = $profileHindiTranslations['cta_heading'] ?? '')
@php($profileHindiCtaDescription = $profileHindiTranslations['cta_description'] ?? '')
@php($profileHindiCtaButtonText = $profileHindiTranslations['cta_button_text'] ?? '')
@php($landingSettings['purpose_heading'] = $landingSettings['purpose_heading'] ?: $landingDefaults['purpose_heading'])
@php($landingSettings['purpose_body'] = $landingSettings['purpose_body'] ?: $landingDefaults['purpose_body'])
@php($settingsText = $isHindi ? [
    'administration' => 'समुदाय प्रशासन', 'presence' => 'अपने समुदाय की ऑनलाइन उपस्थिति को आकार दें।',
    'intro' => 'अपने सार्वजनिक प्रोफ़ाइल को सभी सदस्यों और आगंतुकों के लिए स्पष्ट, स्वागतयोग्य और अद्यतन रखें।',
    'note' => 'व्यवस्थापक सूचना', 'published' => 'सहेजने के बाद परिवर्तन समुदाय की वेबसाइट पर प्रकाशित होंगे।', 'back' => '← समुदाय प्रबंधन पर वापस जाएँ',
    'identity' => 'सार्वजनिक पहचान', 'details' => 'समुदाय विवरण', 'name' => 'समुदाय का नाम', 'description' => 'समुदाय विवरण',
    'formatting' => 'समुदाय विवरण का प्रारूपण', 'editor_help' => 'अपने समुदाय को स्पष्ट रूप से प्रस्तुत करने के लिए शीर्षक, सूची और लिंक का उपयोग करें।',
    'contact' => 'संपर्क', 'reach' => 'लोग आपसे कैसे संपर्क कर सकते हैं', 'visual' => 'दृश्य पहचान', 'logo' => 'समुदाय लोगो', 'logo_alt' => 'समुदाय लोगो',
    'landing' => 'लैंडिंग पेज', 'hero_purpose' => 'हीरो और उद्देश्य', 'landing_help' => 'ये फ़ील्ड समुदाय पेज के शुरुआती भागों को नियंत्रित करते हैं।',
    'hero_eyebrow' => 'हीरो परिचय', 'hero_heading' => 'हीरो शीर्षक', 'hero_description' => 'हीरो विवरण', 'purpose_show' => 'उद्देश्य अनुभाग दिखाएँ',
    'purpose_eyebrow' => 'उद्देश्य परिचय', 'purpose_heading' => 'उद्देश्य शीर्षक', 'purpose_description' => 'उद्देश्य विवरण',
    'profile' => 'प्रोफ़ाइल सामग्री', 'vision_mission' => 'दृष्टिकोण और मिशन', 'profile_help' => 'ये कार्ड समुदाय प्रोफ़ाइल पर तुरंत प्रकाशित होते हैं।',
    'vision_heading' => 'दृष्टिकोण शीर्षक', 'vision_show' => 'दृष्टिकोण कार्ड दिखाएँ', 'vision_description' => 'दृष्टिकोण विवरण',
    'mission_heading' => 'मिशन शीर्षक', 'mission_show' => 'मिशन कार्ड दिखाएँ', 'mission_description' => 'मिशन विवरण',
    'leadership' => 'नेतृत्व', 'founder' => 'संस्थापक और राष्ट्रीय अध्यक्ष', 'leadership_show' => 'नेतृत्व प्रोफ़ाइल दिखाएँ',
    'leader_name' => 'नेता का नाम', 'designation' => 'पद', 'leadership_title' => 'नेतृत्व शीर्षक', 'contact_number' => 'संपर्क नंबर',
    'membership' => 'सदस्यता आमंत्रण', 'join' => 'हमसे जुड़ें', 'membership_show' => 'सदस्यता आमंत्रण दिखाएँ', 'cta_heading' => 'CTA शीर्षक',
    'cta_description' => 'CTA विवरण', 'button' => 'बटन टेक्स्ट', 'registration' => 'पंजीकरण URL', 'registration_help' => 'खाली छोड़ने पर इस समुदाय का पंजीकरण मार्ग उपयोग होगा।',
    'save' => 'सहेजें', 'manage' => 'प्रबंधन',
] : [
    'administration' => 'Community administration', 'presence' => 'Shape your community’s presence.',
    'intro' => 'Keep your public profile clear, welcoming and up to date for every member and visitor.',
    'note' => 'Administrator note', 'published' => 'Changes are published to the community website after you save.', 'back' => '← Back to community management',
    'identity' => 'Public identity', 'details' => 'Community details', 'name' => 'Community name', 'description' => 'Community description',
    'formatting' => 'Community description formatting', 'editor_help' => 'Use headings, lists and links to present your community clearly.',
    'contact' => 'Contact', 'reach' => 'How people can reach you', 'visual' => 'Visual identity', 'logo' => 'Community logo', 'logo_alt' => 'Community logo',
    'landing' => 'Landing page', 'hero_purpose' => 'Hero and purpose', 'landing_help' => 'These fields control the opening sections of the public community page.',
    'hero_eyebrow' => 'Hero eyebrow', 'hero_heading' => 'Hero heading', 'hero_description' => 'Hero description', 'purpose_show' => 'Show purpose section',
    'purpose_eyebrow' => 'Purpose eyebrow', 'purpose_heading' => 'Purpose heading', 'purpose_description' => 'Purpose description',
    'profile' => 'Profile content', 'vision_mission' => 'Vision and mission', 'profile_help' => 'These cards are published immediately on the community profile.',
    'vision_heading' => 'Vision heading', 'vision_show' => 'Show vision card', 'vision_description' => 'Vision description',
    'mission_heading' => 'Mission heading', 'mission_show' => 'Show mission card', 'mission_description' => 'Mission description',
    'leadership' => 'Leadership', 'founder' => 'Founder and National President', 'leadership_show' => 'Show leadership profile',
    'leader_name' => 'Leader name', 'designation' => 'Designation', 'leadership_title' => 'Leadership title', 'contact_number' => 'Contact number',
    'membership' => 'Membership invitation', 'join' => 'Join hands with us', 'membership_show' => 'Show membership invitation', 'cta_heading' => 'CTA heading',
    'cta_description' => 'CTA description', 'button' => 'Button text', 'registration' => 'Registration URL', 'registration_help' => 'Leave blank to use this community’s registration route.',
    'save' => 'Save', 'manage' => 'Manage',
])
<section class="page-hero compact community-settings-hero">
    <div class="container community-hero">
        <span class="eyebrow eyebrow-light">{{ $isHindi ? ($community->name_hi ?: $community->name) : $community->name }}</span>
        <h1>{{ __('site.community.website_settings') }}</h1>
        <p>{{ __('site.community.website_description') }}</p>
    </div>
</section>
<section class="section community-settings-page">
    <div class="container community-settings-layout">
        <aside class="community-settings-intro">
            <span class="eyebrow">{{ $settingsText['administration'] }}</span>
            <h2>{{ $settingsText['presence'] }}</h2>
            <p>{{ $settingsText['intro'] }}</p>
            <div class="settings-tip"><span aria-hidden="true">✦</span><div><b>{{ $settingsText['note'] }}</b><small>{{ $settingsText['published'] }}</small></div></div>
            <a class="text-link" href="{{ $tenantCommunity ? route('tenant.manage', ['tenant' => $community->tenant_slug]) : route('communities.manage', $community) }}">{{ $settingsText['back'] }}</a>
        </aside>
        <form class="form-card community-settings-form" method="POST" action="{{ $tenantCommunity ? route('tenant.settings.update', ['tenant' => $community->tenant_slug]) : route('communities.settings.update', $community) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="settings-form-heading"><div><span class="eyebrow">01 · {{ $settingsText['identity'] }}</span><h2>{{ $settingsText['details'] }}</h2></div><span class="settings-heading-mark" aria-hidden="true">✦</span></div>
            <label>{{ $settingsText['name'] }}<input name="{{ $isHindi ? 'name_hi' : 'name' }}" maxlength="160" required value="{{ old($isHindi ? 'name_hi' : 'name', $isHindi ? $community->name_hi : $community->name) }}"></label>
            <label id="community-description-label">{{ $settingsText['description'] }}</label>
            <div class="community-rich-editor settings-rich-editor" data-rich-editor>
                <div class="community-rich-editor-toolbar" data-rich-editor-toolbar role="toolbar" aria-label="{{ $settingsText['formatting'] }}" hidden>
                    <button type="button" data-rich-command="bold" aria-label="Bold" title="Bold"><strong>B</strong></button>
                    <button type="button" data-rich-command="italic" aria-label="Italic" title="Italic"><em>I</em></button>
                    <button type="button" data-rich-command="underline" aria-label="Underline" title="Underline"><u>U</u></button>
                    <button type="button" data-rich-command="formatBlock" data-rich-value="h3" aria-label="Heading" title="Heading">H</button>
                    <button type="button" data-rich-command="insertUnorderedList" aria-label="Bulleted list" title="Bulleted list">• List</button>
                    <button type="button" data-rich-command="insertOrderedList" aria-label="Numbered list" title="Numbered list">1. List</button>
                    <button type="button" data-rich-command="createLink" aria-label="Add link" title="Add link">↗</button>
                </div>
                <div class="community-rich-editor-surface" data-rich-editor-surface contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="community-description-label" hidden></div>
                <textarea class="community-rich-editor-source" name="{{ $isHindi ? 'description_hi' : 'description' }}" rows="7" maxlength="5000" required data-rich-editor-source>{{ $richTextSanitizer->sanitize(old($isHindi ? 'description_hi' : 'description', $isHindi ? $community->description_hi : $community->description)) }}</textarea>
                <small class="block editor-help">{{ $settingsText['editor_help'] }}</small>
            </div>
            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">02 · {{ $settingsText['contact'] }}</span><h2>{{ $settingsText['reach'] }}</h2></div></div>
            <div class="form-row">
                <label>{{ __('site.application.contact_email') }}<input type="email" name="email" value="{{ old('email', $community->email) }}"></label>
                <label>{{ __('site.application.contact_phone') }}<input name="phone" maxlength="20" value="{{ old('phone', $community->phone) }}"></label>
            </div>
            <div class="form-row">
                <label>{{ __('site.application.website') }}<input type="url" name="website" value="{{ old('website', $community->website) }}"></label>
                <label>{{ __('site.application.headquarters') }}<input name="headquarters" maxlength="180" value="{{ old('headquarters', $community->headquarters) }}"></label>
            </div>
            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">03 · {{ $settingsText['visual'] }}</span><h2>{{ $settingsText['logo'] }}</h2></div></div>
            <div class="settings-logo-upload">
                @if($community->logo_path)
                    <img class="community-logo" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="80" height="80">
                @else
                    <span class="settings-logo-placeholder" aria-hidden="true">✦</span>
                @endif
                <label>{{ __('site.application.logo') }}<input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small class="block">{{ __('site.application.logo_hint') }}</small></label>
            </div>
            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">04 · {{ $settingsText['landing'] }}</span><h2>{{ $settingsText['hero_purpose'] }}</h2><small>{{ $settingsText['landing_help'] }}</small></div></div>
            <label>{{ $settingsText['hero_eyebrow'] }}<input name="{{ $isHindi ? 'hero_kicker_hi' : 'hero_kicker' }}" maxlength="180" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'hero_kicker_hi' : 'hero_kicker', $isHindi ? ($landingSettings['hero_kicker_hi'] ?? '') : $landingSettings['hero_kicker']) }}"></label>
            <label>{{ $settingsText['hero_heading'] }}<input name="{{ $isHindi ? 'hero_heading_hi' : 'hero_heading' }}" maxlength="255" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'hero_heading_hi' : 'hero_heading', $isHindi ? ($landingSettings['hero_heading_hi'] ?? $community->name_hi) : ($landingSettings['hero_heading'] ?? $community->name)) }}"></label>
            <label>{{ $settingsText['hero_description'] }}<textarea name="{{ $isHindi ? 'hero_body_hi' : 'hero_body' }}" rows="5" maxlength="10000">{{ old($isHindi ? 'hero_body_hi' : 'hero_body', $isHindi ? ($landingSettings['hero_body_hi'] ?? '') : $landingSettings['hero_body']) }}</textarea><small class="block">{{ $isHindi ? 'खाली छोड़ने पर ऊपर दिया गया समुदाय विवरण उपयोग होगा।' : 'Leave blank to use the community description above.' }}</small></label>
            <label class="checkline"><input type="checkbox" name="purpose_enabled" value="1" @checked(old('purpose_enabled', $landingSettings['purpose_enabled']))> {{ $settingsText['purpose_show'] }}</label>
            <label>{{ $settingsText['purpose_eyebrow'] }}<input name="{{ $isHindi ? 'purpose_kicker_hi' : 'purpose_kicker' }}" maxlength="180" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'purpose_kicker_hi' : 'purpose_kicker', $isHindi ? ($landingSettings['purpose_kicker_hi'] ?? '') : $landingSettings['purpose_kicker']) }}"></label>
            <label>{{ $settingsText['purpose_heading'] }}<input name="{{ $isHindi ? 'purpose_heading_hi' : 'purpose_heading' }}" maxlength="255" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'purpose_heading_hi' : 'purpose_heading', $isHindi ? ($landingSettings['purpose_heading_hi'] ?? '') : ($landingSettings['purpose_heading'] ?? $community->name)) }}"></label>
            <label>{{ $settingsText['purpose_description'] }}<textarea name="{{ $isHindi ? 'purpose_body_hi' : 'purpose_body' }}" rows="5" maxlength="10000">{{ old($isHindi ? 'purpose_body_hi' : 'purpose_body', $isHindi ? ($landingSettings['purpose_body_hi'] ?? '') : $landingSettings['purpose_body']) }}</textarea></label>
            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">05 · {{ $settingsText['profile'] }}</span><h2>{{ $settingsText['vision_mission'] }}</h2><small>{{ $settingsText['profile_help'] }}</small></div></div>
            <label>{{ $settingsText['vision_heading'] }}<input name="{{ $isHindi ? 'vision_heading_hi' : 'vision_heading' }}" maxlength="180" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'vision_heading_hi' : 'vision_heading', $isHindi ? $profileHindiVisionHeading : $profileSettings->vision_heading) }}"></label>
            <label class="checkline"><input type="checkbox" name="vision_enabled" value="1" @checked(old('vision_enabled', $profileSettings->vision_enabled))> {{ $settingsText['vision_show'] }}</label>
            <label>{{ $settingsText['vision_description'] }}<textarea name="{{ $isHindi ? 'vision_body_hi' : 'vision_body' }}" rows="5" maxlength="20000" @if(!$isHindi) required @endif>{{ old($isHindi ? 'vision_body_hi' : 'vision_body', $isHindi ? $profileHindiVisionBody : $profileSettings->vision_body) }}</textarea><small class="block">{{ $isHindi ? 'अनुच्छेद और सरल HTML सूचियाँ समर्थित हैं।' : 'Paragraphs and simple HTML lists are supported.' }}</small></label>
            <label>{{ $settingsText['mission_heading'] }}<input name="{{ $isHindi ? 'mission_heading_hi' : 'mission_heading' }}" maxlength="180" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'mission_heading_hi' : 'mission_heading', $isHindi ? $profileHindiMissionHeading : $profileSettings->mission_heading) }}"></label>
            <label class="checkline"><input type="checkbox" name="mission_enabled" value="1" @checked(old('mission_enabled', $profileSettings->mission_enabled))> {{ $settingsText['mission_show'] }}</label>
            <label>{{ $settingsText['mission_description'] }}<textarea name="{{ $isHindi ? 'mission_body_hi' : 'mission_body' }}" rows="7" maxlength="20000" @if(!$isHindi) required @endif>{{ old($isHindi ? 'mission_body_hi' : 'mission_body', $isHindi ? $profileHindiMissionBody : $profileSettings->mission_body) }}</textarea><small class="block">{{ $isHindi ? 'मिशन के लिए अनुच्छेद या बुलेट सूची का उपयोग करें।' : 'Use paragraphs or a bulleted list for the mission.' }}</small></label>

            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">06 · {{ $settingsText['leadership'] }}</span><h2>{{ $settingsText['founder'] }}</h2></div></div>
            <label class="checkline"><input type="checkbox" name="leadership_enabled" value="1" @checked(old('leadership_enabled', $profileSettings->leadership_enabled))> {{ $settingsText['leadership_show'] }}</label>
            <div class="form-row">
                <label>{{ $settingsText['leader_name'] }}<input name="leadership_name" maxlength="180" required value="{{ old('leadership_name', $profileSettings->leadership_name) }}"></label>
                <label>{{ $settingsText['designation'] }}<input name="leadership_designation" maxlength="180" required value="{{ old('leadership_designation', $profileSettings->leadership_designation) }}"></label>
            </div>
            <div class="form-row">
                <label>{{ $settingsText['leadership_title'] }}<input name="{{ $isHindi ? 'leadership_title_hi' : 'leadership_title_en' }}" maxlength="180" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'leadership_title_hi' : 'leadership_title_en', $isHindi ? $profileSettings->leadership_title_hi : $profileSettings->leadership_title_en) }}"></label>
            </div>
            <div class="form-row">
                @foreach([0, 1] as $contactIndex)
                    <label>{{ $settingsText['contact_number'] }} {{ $contactIndex + 1 }}<input name="leadership_contacts[{{ $contactIndex }}]" maxlength="30" required value="{{ old('leadership_contacts.'.$contactIndex, $profileSettings->leadership_contacts[$contactIndex] ?? '') }}"></label>
                @endforeach
            </div>

            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">07 · {{ $settingsText['membership'] }}</span><h2>{{ $settingsText['join'] }}</h2></div></div>
            <label class="checkline"><input type="checkbox" name="cta_enabled" value="1" @checked(old('cta_enabled', $profileSettings->cta_enabled))> {{ $settingsText['membership_show'] }}</label>
            <label>{{ $settingsText['cta_heading'] }}<input name="{{ $isHindi ? 'cta_heading_hi' : 'cta_heading' }}" maxlength="180" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'cta_heading_hi' : 'cta_heading', $isHindi ? $profileHindiCtaHeading : $profileSettings->cta_heading) }}"></label>
            <label>{{ $settingsText['cta_description'] }}<input name="{{ $isHindi ? 'cta_description_hi' : 'cta_description' }}" maxlength="500" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'cta_description_hi' : 'cta_description', $isHindi ? $profileHindiCtaDescription : $profileSettings->cta_description) }}"></label>
            <div class="form-row">
                <label>{{ $settingsText['button'] }}<input name="{{ $isHindi ? 'cta_button_text_hi' : 'cta_button_text' }}" maxlength="120" @if(!$isHindi) required @endif value="{{ old($isHindi ? 'cta_button_text_hi' : 'cta_button_text', $isHindi ? $profileHindiCtaButtonText : $profileSettings->cta_button_text) }}"></label>
                <label>{{ $settingsText['registration'] }}<input type="url" name="cta_url" maxlength="500" value="{{ old('cta_url', $profileSettings->cta_url) }}"><small class="block">{{ $settingsText['registration_help'] }}</small></label>
            </div>
            <div class="settings-form-actions"><button class="btn btn-primary" type="submit">{{ __('site.community.save') }} ↗</button><a class="btn btn-outline" href="{{ $tenantCommunity ? route('tenant.manage', ['tenant' => $community->tenant_slug]) : route('communities.manage', $community) }}">{{ __('site.community.manage') }}</a></div>
            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">08 · Finance</span><h2>Membership plans and payouts</h2><small>These prices appear on the community registration page. Existing payments keep their original price and distribution.</small></div></div>
            <div class="form-row">
                @foreach($membershipPlans->whereIn('slug', ['general', 'annual', 'lifetime'])->sortBy('sort_order') as $plan)
                    <label>{{ $plan->name }} / {{ $plan->name_hi }} (INR)<input type="number" min="1" step="1" name="plans[{{ $plan->slug }}][amount]" value="{{ old('plans.'.$plan->slug.'.amount', $plan->amount) }}" required></label>
                @endforeach
            </div>
            <label>Payout request frequency<select name="payout_frequency"><option value="daily" @selected(old('payout_frequency', $community->payout_frequency) === 'daily')>Daily</option><option value="weekly" @selected(old('payout_frequency', $community->payout_frequency) === 'weekly')>Weekly</option><option value="monthly" @selected(old('payout_frequency', $community->payout_frequency) === 'monthly')>Monthly</option></select></label>
            @if($isAdmin)
                <div class="form-row"><label>Portal share (%)<input type="number" min="0" max="100" name="portal_percent" value="{{ old('portal_percent', $community->portal_percent) }}" required></label><label>Community share (%)<input type="number" min="0" max="100" name="community_percent" value="{{ old('community_percent', $community->community_percent) }}" required></label></div>
                <p class="muted">The two percentages must total 100. Example: ₹100 with 30% portal / 70% community produces ₹30 and ₹70.</p>
            @else
                <p class="muted">Current distribution: Portal {{ $community->portal_percent }}% · Community {{ $community->community_percent }}%. Contact the portal administrator to change the distribution.</p>
            @endif
        </form>
    </div>
</section>
@endsection
