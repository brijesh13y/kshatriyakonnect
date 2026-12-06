@extends('layouts.app')
@section('title', 'Complete community onboarding payment')
@section('content')
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow eyebrow-light">Community onboarding</span>
        <h1>Complete your onboarding</h1>
        <p>Review the application fee and complete the secure sandbox payment to submit your organisation for admin review.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <div class="form-card payment-card">
            <span class="tag">{{ $payment->community->name }}</span>
            <h2>Onboard your community</h2>
            <p>Your application has been saved. Complete the payment below so the platform team can begin the review process.</p>
            <div class="payment-amount"><span>Onboarding fee</span><strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong></div>
            @if($payment->status === 'paid')
                <p class="notice">Payment completed on {{ $payment->paid_at?->format('d M Y, h:i A') }}. Your application is awaiting admin review.</p>
                <a class="btn btn-primary" href="{{ route('communities.index') }}">Browse communities ↗</a>
            @else
                <form method="POST" action="{{ route('communities.application-payment.pay', ['token' => $payment->payment_token]) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Pay securely and submit ↗</button>
                </form>
                <p class="muted">Sandbox checkout: no real money will be charged.</p>
            @endif
        </div>
    </div>
</section>
@endsection
