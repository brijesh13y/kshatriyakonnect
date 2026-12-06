@extends(auth()->user()->is_admin && !request()->attributes->get('community_tenant') ? 'layouts.backend' : 'layouts.app')
@inject('richTextSanitizer', 'App\Support\RichTextSanitizer')
@section('title', $item->exists ? 'Edit community content' : 'Add community content')
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
@php($isHindi = app()->getLocale() === 'hi')
@php($formValue = fn (string $field) => old($field, $isHindi ? ($item->translations['hi'][$field] ?? '') : $item->{$field}))
<section class="page-hero compact community-content-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ $community->name }}</span>
        <h1>{{ $item->exists ? 'Edit' : 'Add' }} website content</h1>
    </div>
</section>
<section class="section community-content-editor-page">
    <div class="container narrow">
        <form class="form-card community-content-editor-form" method="POST" enctype="multipart/form-data" action="{{ $tenantCommunity ? ($item->exists ? route('tenant.content.update', ['tenant' => $community->tenant_slug, 'item' => $item]) : route('tenant.content.store', ['tenant' => $community->tenant_slug])) : ($item->exists ? route('communities.content.update', [$community, $item]) : route('communities.content.store', $community)) }}">
            @csrf
            @if($item->exists) @method('PUT') @endif
            <div class="editor-form-heading"><div><span class="eyebrow">{{ $item->exists ? 'Update entry' : 'New entry' }}</span><h2>Build community content</h2><p>Complete the essentials first, then add the details members should see.</p></div><span aria-hidden="true">✦</span></div>
            <div class="editor-form-section"><span>01</span><div><b>Content identity</b><small>Choose where this entry belongs and give it a clear title.</small></div></div>
            <label>{{ __('site.community.content_type') }}
                <select name="module" required>
                    @foreach($modules as $module)
                        <option value="{{ $module }}" @selected(old('module', $item->module) === $module)>{{ __('site.directory.modules.'.$module) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('site.community.reports_to') }}
                <select name="parent_id">
                    <option value="">{{ __('site.community.top_level') }}</option>
                    @foreach($organizationParents as $parent)
                        @continue($item->exists && $item->is($parent))
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $item->parent_id) === (string) $parent->id)>
                            {{ $parent->localizedTitle() }}@if($parent->localizedLocation()) — {{ $parent->localizedLocation() }}@endif
                        </option>
                    @endforeach
                </select>
                <small class="block">{{ __('site.community.reports_to_hint') }}</small>
            </label>
            <label>{{ $isHindi ? 'शीर्षक' : 'Title' }}<input name="title" maxlength="180" required value="{{ $formValue('title') }}"></label>
            <label>{{ $isHindi ? 'संक्षिप्त विवरण' : 'Short summary' }}<input name="summary" maxlength="400" value="{{ $formValue('summary') }}"></label>
            <div class="editor-form-section"><span>02</span><div><b>Story and details</b><small>Use the editor to make the information easy to read.</small></div></div>
            <label id="community-content-body-label" for="community-content-body">{{ $isHindi ? 'विवरण' : 'Details' }}</label>
            <div class="community-rich-editor" data-rich-editor>
                <div class="community-rich-editor-toolbar" data-rich-editor-toolbar role="toolbar" aria-label="{{ __('site.community.rich_text.toolbar') }}" hidden>
                    <button type="button" data-rich-command="bold" aria-label="{{ __('site.community.rich_text.bold') }}" title="{{ __('site.community.rich_text.bold') }}"><strong>B</strong></button>
                    <button type="button" data-rich-command="italic" aria-label="{{ __('site.community.rich_text.italic') }}" title="{{ __('site.community.rich_text.italic') }}"><em>I</em></button>
                    <button type="button" data-rich-command="underline" aria-label="{{ __('site.community.rich_text.underline') }}" title="{{ __('site.community.rich_text.underline') }}"><u>U</u></button>
                    <button type="button" data-rich-command="formatBlock" data-rich-value="h3" aria-label="{{ __('site.community.rich_text.heading') }}" title="{{ __('site.community.rich_text.heading') }}">H</button>
                    <button type="button" data-rich-command="formatBlock" data-rich-value="blockquote" aria-label="{{ __('site.community.rich_text.quote') }}" title="{{ __('site.community.rich_text.quote') }}">❝</button>
                    <button type="button" data-rich-command="insertUnorderedList" aria-label="{{ __('site.community.rich_text.bulleted_list') }}" title="{{ __('site.community.rich_text.bulleted_list') }}">• List</button>
                    <button type="button" data-rich-command="insertOrderedList" aria-label="{{ __('site.community.rich_text.numbered_list') }}" title="{{ __('site.community.rich_text.numbered_list') }}">1. List</button>
                    <button type="button" data-rich-command="createLink" aria-label="{{ __('site.community.rich_text.link') }}" title="{{ __('site.community.rich_text.link') }}">↗</button>
                </div>
                <div id="community-content-body-editor" class="community-rich-editor-surface" data-rich-editor-surface contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="community-content-body-label" aria-describedby="community-content-body-help" hidden></div>
                <textarea id="community-content-body" class="community-rich-editor-source" name="body" rows="8" maxlength="20000" required data-rich-editor-source>{{ $richTextSanitizer->sanitize($formValue('body')) }}</textarea>
                <small id="community-content-body-help" class="block">{{ __('site.community.rich_text.help') }}</small>
            </div>
            <div class="editor-form-section"><span>03</span><div><b>Publishing details</b><small>Add supporting media, location and publication controls.</small></div></div>
            @if($item->image_path)
                <p><img class="community-content-image-preview" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->localizedTitle() }}" loading="lazy"></p>
                <label class="checkline"><input type="checkbox" name="remove_image" value="1"> {{ __('site.community.remove_image') }}</label>
            @endif
            <label>{{ __('site.community.image') }}<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small class="block">{{ __('site.community.image_hint') }}</small></label>
            <div class="form-row">
                <label>{{ $isHindi ? 'स्थान' : 'Location' }}<input name="location" maxlength="180" value="{{ $formValue('location') }}"></label>
                <label>Official source URL<input type="url" name="source_url" maxlength="500" value="{{ old('source_url', $item->source_url) }}"></label>
            </div>
            <div class="form-row">
                <label>Last reviewed<input type="date" name="reviewed_at" value="{{ old('reviewed_at', $item->reviewed_at?->format('Y-m-d')) }}"></label>
                <label>Publish date/time<input type="datetime-local" name="published_at" value="{{ old('published_at', $item->published_at?->format('Y-m-d\\TH:i')) }}"></label>
            </div>
            <label>Status
                <select name="status" required>
                    @foreach(['draft' => 'Draft', 'pending' => 'Pending review', 'published' => 'Published', 'rejected' => 'Rejected'] as $status => $label)
                        <option value="{{ $status }}" @selected(old('status', $item->status ?? 'draft') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="checkline"><input type="checkbox" name="featured" value="1" @checked(old('featured', $item->featured))> Feature on community website</label>
            <button class="btn btn-primary" type="submit">Save content</button>
            <a class="btn btn-outline" href="{{ $tenantCommunity ? route('tenant.content.index', ['tenant' => $community->tenant_slug]) : route('communities.content.index', $community) }}">Cancel</a>
        </form>
    </div>
</section>
@endsection
