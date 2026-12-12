@extends('layouts.app')
@section('title', 'Complete membership payment')
@section('content')
<section class="page-hero compact"><div class="container"><span class="eyebrow eyebrow-light">Secure Razorpay checkout</span><h1>Complete your membership payment</h1><p>Your payment is collected into the authorised platform account and recorded for community settlement.</p></div></section>
<section class="section"><div class="container narrow"><div class="form-card payment-card">
    <span class="tag">{{ $payment->community->name }}</span>
    <h2>Membership registration</h2>
    <p>Pay the registration fee below to submit your membership for review by the community administrator.</p>
    <div class="payment-amount"><span>Amount payable</span><strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong></div>
    @if($payment->status === 'paid')
        <p class="notice">Payment completed on {{ $payment->paid_at?->format('d M Y, h:i A') }}. Your membership is awaiting approval.</p>
    @elseif(config('razorpay-route.enabled') && config('razorpay-route.key_id'))
        <button class="btn btn-primary" id="razorpay-pay" type="button">Pay securely with Razorpay</button>
        <p class="muted">Razorpay {{ ucfirst(config('razorpay-route.mode')) }} mode. Your payment will be recorded against this community registration.</p>
        <p class="form-error" id="razorpay-error" hidden></p>
        <form id="razorpay-verify" method="POST" action="{{ route('member.community-payment.razorpay.verify', $payment) }}" hidden>
            @csrf
            <input name="razorpay_order_id"><input name="razorpay_payment_id"><input name="razorpay_signature">
        </form>
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            (() => {
                const button = document.getElementById('razorpay-pay');
                const error = document.getElementById('razorpay-error');
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
                button.addEventListener('click', async () => {
                    button.disabled = true;
                    error.hidden = true;
                    try {
                        const response = await fetch('{{ route('member.community-payment.razorpay.order', $payment) }}', {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}, credentials: 'same-origin'});
                        const order = await response.json();
                        if (!response.ok) throw new Error(order.message || Object.values(order.errors || {}).flat()[0] || 'Unable to create Razorpay order.');
                        const checkout = new Razorpay({key: order.key_id, amount: order.amount, currency: order.currency, name: order.name, description: order.description, order_id: order.order_id,
                            handler: async (result) => {
                                const form = document.getElementById('razorpay-verify');
                                form.razorpay_order_id.value = result.razorpay_order_id;
                                form.razorpay_payment_id.value = result.razorpay_payment_id;
                                form.razorpay_signature.value = result.razorpay_signature;
                                const verify = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
                                if (!verify.ok) throw new Error('Payment verification failed. Please contact support before retrying.');
                                window.location.href = '{{ route('member.dashboard') }}';
                            },
                            modal: {ondismiss: () => { button.disabled = false; }}, theme: {color: '#7c2d26'}
                        });
                        checkout.open();
                    } catch (exception) {
                        error.textContent = exception.message;
                        error.hidden = false;
                        button.disabled = false;
                    }
                });
            })();
        </script>
    @else
        <p class="notice">Razorpay checkout is not configured. Ask the administrator to configure the payment gateway.</p>
        {{-- The old simulated checkout is intentionally disabled. --}}
        @if(false)
        <form method="POST" action="{{ route('member.community-payment.pay', $payment) }}">
            @csrf
            <button class="btn btn-primary" type="submit">Pay test amount securely ↗</button>
        </form>
        <p class="muted">Test order: {{ $payment->gateway_order_id }} · Gateway: Sandbox</p>
        @endif
    @endif
</div></div></section>
@endsection
