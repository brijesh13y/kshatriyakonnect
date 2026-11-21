@extends('layouts.app')
@section('title', 'Complete membership payment')
@section('content')
<section class="page-hero compact"><div class="container"><span class="eyebrow eyebrow-light">Sandbox checkout</span><h1>Complete your membership payment</h1><p>This is a test payment gateway. No real money will be charged.</p></div></section>
<section class="section"><div class="container narrow"><div class="form-card payment-card">
    <span class="tag">{{ $payment->community->name }}</span>
    <h2>Membership registration</h2>
    <p>Pay the registration fee below to submit your membership for review by the community administrator.</p>
    <div class="payment-amount"><span>Amount payable</span><strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong></div>
    @if($payment->status === 'paid')
        <p class="notice">Payment completed on {{ $payment->paid_at?->format('d M Y, h:i A') }}. Your membership is awaiting approval.</p>
    @else
        <form method="POST" action="{{ route('member.community-payment.pay', $payment) }}">
            @csrf
            <button class="btn btn-primary" type="submit">Pay test amount securely ↗</button>
        </form>
        <p class="muted">Test order: {{ $payment->gateway_order_id }} · Gateway: Sandbox</p>
    @endif
</div></div></section>
@endsection
