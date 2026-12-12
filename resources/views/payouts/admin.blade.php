@extends('layouts.backend')
@section('title', 'Community payouts')
@section('content')
<div class="backend-page-header"><div><span class="eyebrow">Finance approval</span><h1>Community payout requests</h1><p>Review held Razorpay collections and record authorised bank transfers.@if($communityId) Showing community #{{ $communityId }}. <a href="{{ route('admin.payouts') }}">Show all</a>@endif</p></div></div>
<section class="admin-panel"><div class="table-wrap"><table class="admin-table"><thead><tr><th>Community</th><th>Invoice</th><th>Amount</th><th>Status</th><th>Requested by</th><th>Actions</th></tr></thead><tbody>
@forelse($requests as $payout)
<tr><td>{{ $payout->community?->name }}</td><td>{{ $payout->invoice_number }}<small class="block">{{ $payout->items->count() }} payments</small></td><td>{{ $payout->currency }} {{ number_format($payout->amount / 100, 2) }}</td><td>{{ ucfirst($payout->status) }} @if($payout->utr_reference)<small class="block">{{ $payout->utr_reference }}</small>@endif</td><td>{{ $payout->requester?->name }}</td><td>
@if($payout->status === 'pending')<form method="POST" action="{{ route('admin.payouts.approve', $payout) }}" class="inline">@csrf<button class="btn btn-small btn-primary">Approve</button></form><form method="POST" action="{{ route('admin.payouts.reject', $payout) }}" class="inline">@csrf<input type="hidden" name="review_note" value="Rejected after finance review"><button class="btn btn-small btn-outline">Reject</button></form>
@elseif($payout->status === 'approved')<form method="POST" action="{{ route('admin.payouts.paid', $payout) }}" enctype="multipart/form-data"><div class="form-row"><select name="payment_method" required><option value="">Method</option><option>NEFT</option><option>IMPS</option><option>RTGS</option><option value="bank_transfer">Bank transfer</option></select><input name="utr_reference" placeholder="UTR / bank reference" required><input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png"><button class="btn btn-small btn-primary">Record paid</button></div>@csrf</form>
@else <span class="muted">No action</span>@endif
</td></tr>
@empty<tr><td colspan="6" class="muted">No payout requests yet.</td></tr>@endforelse
</tbody></table></div>{{ $requests->links() }}</section>
@endsection
