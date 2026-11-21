@extends(auth()->user()->is_admin && !request()->attributes->get('community_tenant') ? 'layouts.backend' : 'layouts.app')
@inject('richTextSanitizer', 'App\Support\RichTextSanitizer')
@section('title', __('site.community.website_settings').' | '.$community->name)
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
<section class="page-hero compact community-settings-hero">
    <div class="container community-hero">
        <span class="eyebrow eyebrow-light">{{ $community->name }}</span>
        <h1>{{ __('site.community.website_settings') }}</h1>
        <p>{{ __('site.community.website_description') }}</p>
    </div>
</section>
<section class="section community-settings-page">
    <div class="container community-settings-layout">
        <aside class="community-settings-intro">
            <span class="eyebrow">Community administration</span>
            <h2>Shape your community’s presence.</h2>
            <p>Keep your public profile clear, welcoming and up to date for every member and visitor.</p>
            <div class="settings-tip"><span aria-hidden="true">✦</span><div><b>Administrator note</b><small>Changes are published to the community website after you save.</small></div></div>
            <a class="text-link" href="{{ $tenantCommunity ? route('tenant.manage', ['tenant' => $community->tenant_slug]) : route('communities.manage', $community) }}">← Back to community management</a>
        </aside>
        <form class="form-card community-settings-form" method="POST" action="{{ $tenantCommunity ? route('tenant.settings.update', ['tenant' => $community->tenant_slug]) : route('communities.settings.update', $community) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="settings-form-heading"><div><span class="eyebrow">01 · Public identity</span><h2>Community details</h2></div><span class="settings-heading-mark" aria-hidden="true">✦</span></div>
            <label>{{ __('site.application.name') }}<input name="name" maxlength="160" required value="{{ old('name', $community->name) }}"></label>
            <label id="community-description-label">{{ __('site.application.description') }}</label>
            <div class="community-rich-editor settings-rich-editor" data-rich-editor>
                <div class="community-rich-editor-toolbar" data-rich-editor-toolbar role="toolbar" aria-label="Community description formatting" hidden>
                    <button type="button" data-rich-command="bold" aria-label="Bold" title="Bold"><strong>B</strong></button>
                    <button type="button" data-rich-command="italic" aria-label="Italic" title="Italic"><em>I</em></button>
                    <button type="button" data-rich-command="underline" aria-label="Underline" title="Underline"><u>U</u></button>
                    <button type="button" data-rich-command="formatBlock" data-rich-value="h3" aria-label="Heading" title="Heading">H</button>
                    <button type="button" data-rich-command="insertUnorderedList" aria-label="Bulleted list" title="Bulleted list">• List</button>
                    <button type="button" data-rich-command="insertOrderedList" aria-label="Numbered list" title="Numbered list">1. List</button>
                    <button type="button" data-rich-command="createLink" aria-label="Add link" title="Add link">↗</button>
                </div>
                <div class="community-rich-editor-surface" data-rich-editor-surface contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="community-description-label" hidden></div>
                <textarea class="community-rich-editor-source" name="description" rows="7" maxlength="5000" required data-rich-editor-source>{{ $richTextSanitizer->sanitize(old('description', $community->description)) }}</textarea>
                <small class="block editor-help">Use headings, emphasis, lists and links to present your community clearly.</small>
            </div>
            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">02 · Contact</span><h2>How people can reach you</h2></div></div>
            <div class="form-row">
                <label>{{ __('site.application.contact_email') }}<input type="email" name="email" value="{{ old('email', $community->email) }}"></label>
                <label>{{ __('site.application.contact_phone') }}<input name="phone" maxlength="20" value="{{ old('phone', $community->phone) }}"></label>
            </div>
            <div class="form-row">
                <label>{{ __('site.application.website') }}<input type="url" name="website" value="{{ old('website', $community->website) }}"></label>
                <label>{{ __('site.application.headquarters') }}<input name="headquarters" maxlength="180" value="{{ old('headquarters', $community->headquarters) }}"></label>
            </div>
            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">03 · Visual identity</span><h2>Community logo</h2></div></div>
            <div class="settings-logo-upload">
                @if($community->logo_path)
                    <img class="community-logo" src="{{ $community->logo_url }}" alt="{{ $community->name }} logo" width="80" height="80">
                @else
                    <span class="settings-logo-placeholder" aria-hidden="true">✦</span>
                @endif
                <label>{{ __('site.application.logo') }}<input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small class="block">{{ __('site.application.logo_hint') }}</small></label>
            </div>
            <div class="settings-form-actions"><button class="btn btn-primary" type="submit">{{ __('site.community.save') }} ↗</button><a class="btn btn-outline" href="{{ $tenantCommunity ? route('tenant.manage', ['tenant' => $community->tenant_slug]) : route('communities.manage', $community) }}">{{ __('site.community.manage') }}</a></div>
        </form>
    </div>
</section>
@endsection
