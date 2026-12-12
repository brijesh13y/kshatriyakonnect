<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Razorpay Route Dashboard</title>
    <style>
        body{font-family:system-ui,-apple-system,sans-serif;background:#f5f7fb;color:#182230;margin:0;padding:28px}
        .wrap{max-width:1200px;margin:auto}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}
        .card{background:white;border:1px solid #e4e8ef;border-radius:12px;padding:18px}
        .muted{color:#667085;font-size:13px}.value{font-size:24px;font-weight:700;margin-top:8px}
        table{width:100%;border-collapse:collapse;background:white;margin-top:20px;border-radius:12px;overflow:hidden}
        th,td{text-align:left;padding:12px;border-bottom:1px solid #edf0f4;font-size:13px}
        th{background:#f9fafb}.scroll{overflow:auto}.status{text-transform:capitalize}
    </style>
</head>
<body>
<div class="wrap">
    <h1>Payment distribution dashboard</h1>
    <p class="muted">Amounts shown in INR. This dashboard reports application records; reconcile against Razorpay settlement reports.</p>
    <div class="grid">
        <div class="card"><div class="muted">Gross captured</div><div class="value">₹{{ number_format($summary['gross_collected_paise']/100, 2) }}</div></div>
        <div class="card"><div class="muted">Platform allocation (20%)</div><div class="value">₹{{ number_format($summary['platform_commission_paise']/100, 2) }}</div></div>
        <div class="card"><div class="muted">Community allocation (80%)</div><div class="value">₹{{ number_format($summary['community_share_paise']/100, 2) }}</div></div>
        <div class="card"><div class="muted">Transfers pending</div><div class="value">{{ $summary['transfers_pending'] }}</div></div>
        <div class="card"><div class="muted">Transfers failed</div><div class="value">{{ $summary['transfers_failed'] }}</div></div>
        <div class="card"><div class="muted">Refunds pending</div><div class="value">{{ $summary['refunds_pending'] }}</div></div>
    </div>
    <h2>Recent payments</h2>
    <div class="scroll">
    <table>
        <thead><tr><th>ID</th><th>Order</th><th>Community</th><th>Gross</th><th>Platform</th><th>Community</th><th>Payment</th><th>Transfer</th><th>Date</th></tr></thead>
        <tbody>
        @forelse($payments as $payment)
            <tr>
                <td>{{ $payment->id }}</td><td>{{ $payment->razorpay_order_id }}</td>
                <td>{{ $payment->community_id }}</td>
                <td>₹{{ number_format($payment->amount/100,2) }}</td>
                <td>₹{{ number_format($payment->platform_amount/100,2) }}</td>
                <td>₹{{ number_format($payment->community_amount/100,2) }}</td>
                <td class="status">{{ $payment->payment_status }}</td>
                <td class="status">{{ $payment->transfer_status }}</td>
                <td>{{ $payment->created_at }}</td>
            </tr>
        @empty
            <tr><td colspan="9">No payment records yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $payments->links() }}
</div>
</body>
</html>