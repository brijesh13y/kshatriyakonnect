@extends('layouts.backend')
@section('title', 'Certificate templates')
@section('content')
<section class="admin-page-heading">
    <div><span class="eyebrow">CERTIFICATE MODULE</span><h1>Community certificate templates</h1><p>Manage the design and visible fields used when each community issues a role certificate.</p></div>
</section>
<section class="section">
    <div class="container">
        <div class="panel admin-template-intro"><div><span class="eyebrow">MOODLE-STYLE CONFIGURATION</span><h2>One template per community</h2><p>Upload a background and logo, set the maroon-gold identity, and choose which existing member details appear on generated certificates.</p></div><span class="admin-template-mark">✦</span></div>
        <div class="admin-template-grid">
            @forelse($communities as $community)
                @php($template = $community->certificateTemplate)
                <article class="panel admin-template-card">
                    <div class="admin-template-card-head">
                        @if($template?->logo_path)<img src="{{ Storage::disk('public')->url($template->logo_path) }}" alt="" class="admin-template-logo">@else<span class="admin-template-logo-placeholder">✦</span>@endif
                        <div><span class="eyebrow">{{ $template?->name ?: 'Default template' }}</span><h2>{{ $community->name }}</h2></div>
                    </div>
                    <p>{{ $template?->background_path ? 'Custom background configured.' : 'Using the built-in maroon-gold background.' }} {{ $template?->show_recipient_photo ?? true ? 'Recipient photo enabled.' : 'Recipient photo hidden.' }}</p>
                    <a class="btn btn-primary" href="{{ route('admin.certificate-templates.edit', $community) }}">Manage template ↗</a>
                </article>
            @empty
                <div class="empty-state">No approved communities are available yet.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
