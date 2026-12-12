<?php

namespace YourVendor\RazorpayRoute\Http\Controllers;

use Illuminate\Routing\Controller;
use YourVendor\RazorpayRoute\Models\CommunityPayment;
use YourVendor\RazorpayRoute\Models\CommunityTransfer;
use YourVendor\RazorpayRoute\Models\PaymentRefund;

class AdminDashboardController extends Controller
{
    public function __invoke()
    {
        $summary = [
            'gross_collected_paise' => (int) CommunityPayment::where('payment_status', 'captured')->sum('amount'),
            'platform_commission_paise' => (int) CommunityPayment::where('payment_status', 'captured')->sum('platform_amount'),
            'community_share_paise' => (int) CommunityPayment::where('payment_status', 'captured')->sum('community_amount'),
            'transfers_pending' => CommunityTransfer::whereIn('status', ['pending', 'created', 'initiating'])->count(),
            'transfers_failed' => CommunityTransfer::where('status', 'failed')->count(),
            'refunds_pending' => PaymentRefund::whereIn('status', ['created', 'pending'])->count(),
        ];

        $payments = CommunityPayment::latest()->paginate(25);

        return view('razorpay-route::admin.dashboard', compact('summary', 'payments'));
    }
}