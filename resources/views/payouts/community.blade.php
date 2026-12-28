@extends('layouts.app')
@section('title', 'Community payouts')
@section('content')
<section class="section"><div class="container">
    <div class="page-heading"><div><span class="eyebrow">Community finance</span><h1>{{ $community->name }} payouts</h1><p>Captured registration payments are split using the current community agreement, held for {{ $community->settlement_hold_business_days ?? 2 }} business days, and paid manually after Super Admin approval.</p></div></div>
    <div class="form-card payout-summary-card"><h2>Eligible balance</h2><p><strong>{{ $eligiblePayments->count() }}</strong> captured registrations are currently eligible. Payout frequency: <strong>{{ ucfirst($community->payout_frequency) }}</strong>.</p>
        <div class="payout-recorded-summary"><strong>{{ $recordedPaymentCount }}</strong> paid registration{{ $recordedPaymentCount === 1 ? '' : 's' }} recorded in the community ledger, totaling <strong>INR {{ number_format($recordedPaymentAmount, 2) }}</strong>. Recorded period: {{ $recordedPaymentFrom?->format('d M Y, h:i A') ?? '—' }} to {{ $recordedPaymentThrough?->format('d M Y, h:i A') ?? '—' }} IST.</div>
        <div class="payout-distribution-grid">
            <div class="stat-card"><span>Total captured</span><b>INR {{ number_format($eligibleTotalAmount / 100, 2) }}</b><small>100% of eligible payments</small></div>
            <div class="stat-card"><span>Portal share</span><b>INR {{ number_format($eligiblePortalAmount / 100, 2) }}</b><small>{{ $community->portal_percent }}% of captured payments</small></div>
            <div class="stat-card payout-community-share"><span>Community payout</span><b>INR {{ number_format($eligibleAmount / 100, 2) }}</b><small>{{ $community->community_percent }}% of captured payments</small></div>
        </div>
        <div class="payout-period"><div><span>Eligible payment period</span><strong>{{ $eligibleFrom?->format('d M Y, h:i A') ?? '—' }} to {{ $eligibleThrough?->format('d M Y, h:i A') ?? '—' }} IST</strong></div><div><span>Settlement cutoff</span><strong>{{ $settlementCutoff->format('d M Y, h:i A') }} IST</strong></div></div>
        <p class="notice">Only Razorpay-captured payments paid on or before the settlement cutoff are included in the payout balance. Sandbox/test payments appear in the recorded total above but are not transferable. A payment already attached to a pending, approved, or paid request is excluded; rejected or cancelled requests release those payments back to the eligible balance.</p>
        <details class="payout-rules"><summary>How this payout amount is decided</summary><ul><li>The portal and community percentages are fixed when the payment is captured; changing settings later does not change an existing payment.</li><li>Payout frequency controls how often a request may be raised. It does not change the payment split or settlement hold.</li><li>This page shows the community share only as the requested payout. The portal share is retained separately and is not added to the community payout.</li><li>Approval does not transfer money automatically. The Super Admin records the bank transfer and UTR after completing it.</li></ul></details>
        @if($eligibleAmount > 0)
            <form method="POST" action="{{ route('communities.payouts.request', $community) }}">@csrf<button class="btn btn-primary" type="submit">Raise payout request</button></form>
        @else
            <p class="notice">No captured payments have completed the {{ $community->settlement_hold_business_days ?? 2 }}-business-day settlement buffer.</p>
        @endif
    </div>
    <div class="form-card"><h2>Payout history</h2><p class="muted">All timestamps below are shown in India Standard Time (IST). The invoice date range identifies which captured payments were included.</p><div class="table-wrap"><table class="admin-table"><thead><tr><th>Invoice</th><th>Amount</th><th>Status</th><th>Method / UTR</th><th>Requested</th></tr></thead><tbody>
    @forelse($requests as $payout)<tr><td>{{ $payout->invoice_number }}</td><td>{{ $payout->currency }} {{ number_format($payout->amount / 100, 2) }}</td><td>{{ ucfirst($payout->status) }}</td><td>{{ $payout->payment_method ?: '—' }} @if($payout->utr_reference)<small class="block">{{ $payout->utr_reference }}</small>@endif</td><td>{{ $payout->created_at?->format('d M Y') }}</td></tr>@empty<tr><td colspan="5" class="muted">No payout requests yet.</td></tr>@endforelse
    </tbody></table></div>{{ $requests->links() }}</div>
</div></section>
@endsection
