@extends('layouts.backend')
@section('title', 'Edit certificate template')
@section('content')
@php($defaults = \App\Models\CommunityCertificateTemplate::defaults())
<section class="admin-page-heading">
    <div><span class="eyebrow">CERTIFICATE TEMPLATE</span><h1>{{ $community->name }}</h1><p>Configure the certificate generated for appointments and community roles.</p></div>
    <div class="admin-page-actions"><a class="btn btn-primary" href="{{ route('admin.certificate-templates.preview', $community) }}" target="_blank" rel="noopener noreferrer">Preview certificate ↗</a><a class="btn btn-outline" href="{{ route('admin.certificate-templates') }}">All templates</a></div>
</section>
<section class="section">
    <div class="container admin-template-edit-layout">
        <aside class="panel admin-guidance-card">
            <span class="eyebrow">DATA SOURCES</span><h2>Automatic fields</h2>
            <p>These values are fetched when the certificate is generated:</p>
            <ul class="admin-guidance-list"><li>Recipient name and profile photo</li><li>Father/guardian name, member ID and contact</li><li>Address, district and assigned community role</li><li>Community logo, leadership and issuer contacts</li><li>Certificate number, issue date and verification QR</li></ul>
            <div class="certificate-layer-note"><b>Background image rule</b><p>Upload only decorative artwork: border, ornaments, texture, palace/heritage illustration and empty panels.</p><p>Remove all text, logos, portraits, signatures, seals, dates, certificate numbers and contact details from the image. These are rendered separately from this form and the database.</p></div>
            <a class="text-link" href="{{ route('communities.show', $community) }}" target="_blank" rel="noopener noreferrer">View public community ↗</a>
        </aside>
        <form class="form-card admin-certificate-form" method="POST" action="{{ route('admin.certificate-templates.update', $community) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="settings-form-heading"><div><span class="eyebrow">01 · TEMPLATE IDENTITY</span><h2>Certificate content</h2></div></div>
            <label>Template name<input name="name" maxlength="180" required value="{{ old('name', $template->name ?: $defaults['name']) }}"></label>
            <div class="form-row"><label>English title<input name="title_en" maxlength="180" required value="{{ old('title_en', $template->title_en ?: $defaults['title_en']) }}"></label><label>Hindi title<input name="title_hi" maxlength="180" value="{{ old('title_hi', $template->title_hi ?: $defaults['title_hi']) }}"></label></div>
            <div class="form-row"><label>English motto<input name="motto" maxlength="500" value="{{ old('motto', $template->motto ?: $defaults['motto']) }}"></label><label>Hindi motto<input name="motto_hi" maxlength="500" value="{{ old('motto_hi', $template->motto_hi ?: $defaults['motto_hi']) }}"></label></div>
            <div class="form-row"><label>English header subtitle<textarea name="subtitle" rows="2" maxlength="500">{{ old('subtitle', $template->subtitle ?: $defaults['subtitle']) }}</textarea></label><label>Hindi header subtitle<textarea name="subtitle_hi" rows="2" maxlength="500">{{ old('subtitle_hi', $template->subtitle_hi ?: $defaults['subtitle_hi']) }}</textarea></label></div>
            <div class="form-row"><label>English footer note<textarea name="footer_text" rows="2" maxlength="1000">{{ old('footer_text', $template->footer_text ?: $defaults['footer_text']) }}</textarea></label><label>Hindi footer note<textarea name="footer_text_hi" rows="2" maxlength="1000">{{ old('footer_text_hi', $template->footer_text_hi ?: $defaults['footer_text_hi']) }}</textarea></label></div>

            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">02 · VISUAL STYLE</span><h2>Background and colours</h2></div></div>
            <div class="form-row"><label>Primary colour<input type="color" name="primary_color" value="{{ old('primary_color', $template->primary_color ?: $defaults['primary_color']) }}"></label><label>Secondary colour<input type="color" name="secondary_color" value="{{ old('secondary_color', $template->secondary_color ?: $defaults['secondary_color']) }}"></label><label>Accent colour<input type="color" name="accent_color" value="{{ old('accent_color', $template->accent_color ?: $defaults['accent_color']) }}"></label></div>
            <div class="template-upload-grid"><div><label>Background image<input type="file" name="background" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>@if($template->background_path)<small class="block">Current: {{ basename($template->background_path) }}</small><label class="checkline"><input type="checkbox" name="remove_background" value="1"> Remove background</label>@endif</div><div><label>Certificate logo<input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label><small class="block">Shown in the community logo area.</small>@if($template->logo_path)<small class="block">Current: {{ basename($template->logo_path) }}</small><label class="checkline"><input type="checkbox" name="remove_logo" value="1"> Remove custom logo</label>@endif</div><div><label>Issuer / leader image<input type="file" name="issuer_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label><small class="block">Shown in the upper-right header portrait box.</small>@if($template->issuer_image_path)<small class="block">Current: {{ basename($template->issuer_image_path) }}</small><label class="checkline"><input type="checkbox" name="remove_issuer_image" value="1"> Remove issuer image</label>@endif</div><div><label>Community president signature<input type="file" name="signature" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label><small class="block">Shown in the lower-right issuer panel above the issuer name.</small>@if($template->signature_path)<small class="block">Current: {{ basename($template->signature_path) }}</small><label class="checkline"><input type="checkbox" name="remove_signature" value="1"> Remove signature</label>@endif</div></div>

            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">03 · ISSUER</span><h2>Signature and issuing office</h2></div></div>
            <div class="form-row"><label>Issuer name (English)<input name="issuer_name" maxlength="180" value="{{ old('issuer_name', $template->issuer_name ?: $community->profileSettings?->leadership_name) }}"></label><label>Issuer name (Hindi)<input name="issuer_name_hi" maxlength="180" value="{{ old('issuer_name_hi', $template->issuer_name_hi) }}"></label></div>
            <div class="form-row"><label>Issuer title (English)<input name="issuer_title" maxlength="180" value="{{ old('issuer_title', $template->issuer_title ?: $community->profileSettings?->leadership_designation) }}"></label><label>Issuer title (Hindi)<input name="issuer_title_hi" maxlength="180" value="{{ old('issuer_title_hi', $template->issuer_title_hi) }}"></label></div>
            <div class="form-row"><label>Issuer contact 1<input name="issuer_contacts[0]" maxlength="40" value="{{ old('issuer_contacts.0', $template->issuer_contacts[0] ?? '') }}"></label><label>Issuer contact 2<input name="issuer_contacts[1]" maxlength="40" value="{{ old('issuer_contacts.1', $template->issuer_contacts[1] ?? '') }}"></label></div>

            <div class="settings-form-heading settings-section-heading"><div><span class="eyebrow">04 · RECIPIENT DATA</span><h2>Fields shown on the certificate</h2></div></div>
            <div class="template-toggle-grid">
                @foreach(['show_recipient_photo'=>'Recipient photo','show_father_name'=>'Father / guardian name','show_member_id'=>'Member ID','show_contact'=>'Contact number','show_address'=>'Address','show_qr'=>'Verification QR','show_acceptance'=>'Acceptance section'] as $field => $label)
                    <label class="checkline"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $template->{$field} ?? $defaults[$field]))> {{ $label }}</label>
                @endforeach
            </div>
            <div class="settings-form-actions"><button class="btn btn-primary" type="submit">Save certificate template ↗</button><a class="btn btn-outline" href="{{ route('admin.certificate-templates') }}">Cancel</a></div>
        </form>
    </div>
</section>
@endsection
