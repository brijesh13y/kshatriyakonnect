@extends('layouts.app')
@section('title', 'Certificate verification')
@section('content')
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow eyebrow-light">DOCUMENT VERIFICATION</span>
        <h1>Community certificate</h1>
        <p>Verify this certificate against the issuing community's record.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <div class="panel">
            @if($verified)
                <span class="status status-active">Issued and verified</span>
            @elseif($document->document_status === 'Revoked')
                <span class="status status-rejected">Revoked</span>
            @else
                <span class="status status-rejected">Unable to verify</span>
            @endif
            <h2>{{ $document->document_title_en }}</h2>
            <p><b>Certificate holder:</b> {{ $document->member_name }}</p>
            <p><b>Community:</b> {{ $document->community_name }}</p>
            <p><b>Role:</b> {{ $document->role_title }}@if($document->district) · {{ $document->district }}@endif</p>
            <p><b>Letter number:</b> {{ $document->letter_number }}</p>
            <p><b>Issued:</b> {{ $document->issued_at?->format('d M Y') ?? 'Not issued' }}</p>
            <p><b>PDF integrity:</b> {{ $integrityValid ? 'SHA-256 hash matches' : 'Could not be verified' }}</p>
            <p class="muted">Verification checks the recorded approval, current document status, and PDF integrity. It does not represent a public-key digital signature.</p>
        </div>
    </div>
</section>
@endsection
