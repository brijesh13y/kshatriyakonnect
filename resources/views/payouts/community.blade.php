@extends('layouts.app')
@section('title', 'Community payouts')
@section('content')
<section class="section"><div class="container">
    <div class="page-heading"><div><span class="eyebrow">Community finance</span><h1>{{ $community->name }} payouts</h1><p>Registrations continue every day. Captured payments become eligible after the {{ $community->settlement_hold_business_days ?? 2 }}-business-day settlement buffer.</p></div></div>
    <div class="form-card"><h2>Eligible balance</h2><p><strong>{{ $eligiblePayments->count() }}</strong> captured registrations are eligible. Payout frequency: <strong>{{ ucfirst($community->payout_frequency) }}</strong>.</p><p class="payment-amount"><strong>INR {{ number_format($eligibleAmount / 100, 2) }}</strong></p>
        @if($eligibleAmount > 0)
            <form method="POST" action="{{ route('communities.payouts.request', $community) }}">@csrf<button class="btn btn-primary" type="submit">Raise payout request</button></form>
        @else
            <p class="notice">No captured payments have completed the {{ $community->settlement_hold_business_days ?? 2 }}-business-day settlement buffer.</p>
        @endif
    </div>
    <div class="form-card"><h2>Payout history</h2><div class="table-wrap"><table class="admin-table"><thead><tr><th>Invoice</th><th>Amount</th><th>Status</th><th>Method / UTR</th><th>Requested</th></tr></thead><tbody>
    @forelse($requests as $payout)<tr><td>{{ $payout->invoice_number }}</td><td>{{ $payout->currency }} {{ number_format($payout->amount / 100, 2) }}</td><td>{{ ucfirst($payout->status) }}</td><td>{{ $payout->payment_method ?: '—' }} @if($payout->utr_reference)<small class="block">{{ $payout->utr_reference }}</small>@endif</td><td>{{ $payout->created_at?->format('d M Y') }}</td></tr>@empty<tr><td colspan="5" class="muted">No payout requests yet.</td></tr>@endforelse
    </tbody></table></div>{{ $requests->links() }}</div>
</div></section>
@endsection
