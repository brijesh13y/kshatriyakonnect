@extends('layouts.backend')
@section('title', 'Razorpay payments')
@section('content')
<div class="backend-page-header"><div><span class="eyebrow">Super admin only</span><h1>Razorpay payments</h1><p>Collect registration payments and manage the authorised manual community payout workflow.</p></div></div>
<section class="admin-panel">
    <div class="admin-panel-header"><div><h2>Gateway configuration</h2><p class="muted">Secrets are encrypted at rest and are never shown after saving.</p></div><span class="status status-{{ $settings->enabled ? 'active' : 'pending' }}">{{ $settings->enabled ? 'Enabled' : 'Disabled' }}</span></div>
    <form method="POST" action="{{ route('admin.payments.gateway.update') }}" class="admin-form-grid">
        @csrf @method('PUT')
        <label><span>Mode</span><select name="mode"><option value="test" @selected($settings->mode === 'test')>Test</option><option value="live" @selected($settings->mode === 'live')>Live</option></select></label>
        <label><span>Razorpay Key ID</span><input name="key_id" value="{{ old('key_id', $settings->key_id) }}" placeholder="Enter Razorpay public key ID"><small>Public credential; only this value is sent to Checkout.</small></label>
        <label><span>Key secret</span><input type="password" name="key_secret" autocomplete="new-password" placeholder="{{ filled($settings->key_secret) ? 'Saved securely - leave blank to keep it' : 'Enter key secret' }}"><small>{{ filled($settings->key_secret) ? 'Configured and encrypted.' : 'Not configured yet.' }}</small></label>
        <label><span>Webhook secret</span><input type="password" name="webhook_secret" autocomplete="new-password" placeholder="{{ filled($settings->webhook_secret) ? 'Saved securely - leave blank to keep it' : 'Enter webhook secret' }}"><small>{{ filled($settings->webhook_secret) ? 'Configured and encrypted.' : 'Required for webhook verification.' }}</small></label>
        <label class="checkline"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled))> Enable gateway</label>
        <p class="notice">Automatic Route/RazorpayX transfers are disabled. Community payouts use a two-business-day settlement buffer, community request, super-admin approval and manual bank transfer.</p>
        <div class="admin-form-actions"><button class="btn btn-primary" type="submit">Save gateway settings</button></div>
    </form>
</section>
<section class="admin-panel">
    <div class="admin-panel-header"><div><h2>Payment ledger</h2><p class="muted">Searchable, paginated transaction history. Export contains transaction details only; gateway secrets are never exported.</p></div><a class="btn btn-secondary" href="{{ route('admin.payments.gateway.export', request()->query()) }}">Export CSV / Excel</a></div>
    <div class="admin-stats-grid">
        <div class="stat-card"><span>Total records</span><strong>{{ number_format($summary['total']) }}</strong></div>
        <div class="stat-card"><span>Captured</span><strong>{{ number_format($summary['captured']) }}</strong></div>
        <div class="stat-card"><span>Gross collected</span><strong>INR {{ number_format($summary['gross_amount'], 2) }}</strong></div>
        <div class="stat-card"><span>Failed / refunded</span><strong>{{ number_format($summary['failed']) }}</strong></div>
    </div>
    <form method="GET" action="{{ route('admin.payments.gateway') }}" class="admin-form-grid">
        <label><span>Status</span><select name="status"><option value="">All statuses</option>@foreach(['created','captured','failed','refunded','refund_pending'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
        <label><span>Community</span><select name="community_id"><option value="">All communities</option>@foreach($communities as $community)<option value="{{ $community->id }}" @selected((string)($filters['community_id'] ?? '') === (string)$community->id)>{{ $community->name }}</option>@endforeach</select></label>
        <label><span>Search</span><input name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100" placeholder="Order, payment, name or email"></label>
        <label><span>From</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label><span>To</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
        <div class="admin-form-actions"><button class="btn btn-primary" type="submit">Apply filters</button><a class="btn btn-secondary" href="{{ route('admin.payments.gateway') }}">Clear</a></div>
    </form>
    <div class="table-wrap"><table class="admin-table"><thead><tr><th>Transaction</th><th>Member</th><th>Community</th><th>Amount</th><th>Payment</th><th>Payout</th><th>Date</th></tr></thead><tbody>
    @forelse($payments as $payment)<tr><td>{{ $payment->gateway_payment_id ?: $payment->gateway_order_id ?: 'Transaction #'.$payment->id }}<small class="block">Transaction #{{ $payment->id }}</small></td><td>{{ $payment->user?->name ?? '—' }}<small class="block">{{ $payment->user?->email }}</small></td><td>{{ $payment->community?->name ?? '—' }}</td><td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td><td><span class="status status-{{ $payment->status === 'paid' ? 'active' : 'pending' }}">{{ ucfirst($payment->status === 'paid' ? 'captured' : str_replace('_', ' ', $payment->status)) }}</span></td><td>{{ ucfirst(str_replace('_', ' ', $payment->communityPayment?->transfer?->status ?? $payment->communityPayment?->transfer_status ?? 'pending')) }}</td><td>{{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y H:i') }}</td></tr>@empty<tr><td colspan="7" class="muted">No payments match the selected filters.</td></tr>@endforelse
    </tbody></table></div>{{ $payments->links() }}
</section>
@endsection
