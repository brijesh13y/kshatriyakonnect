<?php

namespace YourVendor\RazorpayRoute\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use YourVendor\RazorpayRoute\Models\CommunityPayment;
use YourVendor\RazorpayRoute\Models\PaymentRefund;
use YourVendor\RazorpayRoute\Services\RazorpayClient;

class RefundController extends Controller
{
    public function store(Request $request, int $paymentId, RazorpayClient $razorpay)
    {
        // Protect this route with your application's admin/finance authorization policy.
        $data = $request->validate([
            'amount_paise' => ['required', 'integer', 'min:1'],
            'reverse_all' => ['sometimes', 'boolean'],
        ]);

        $payment = CommunityPayment::findOrFail($paymentId);
        if ($payment->payment_status !== 'captured' || !$payment->razorpay_payment_id) {
            throw ValidationException::withMessages(['payment' => 'Only captured payments can be refunded.']);
        }

        $remaining = $payment->amount - $payment->refunded_amount;
        if ($data['amount_paise'] > $remaining) {
            throw ValidationException::withMessages(['amount_paise' => 'Refund exceeds remaining refundable amount.']);
        }

        $refund = PaymentRefund::create([
            'community_payment_id' => $payment->id,
            'amount' => $data['amount_paise'],
            'status' => 'initiating',
        ]);

        try {
            $response = $razorpay->createRefund(
                $payment->razorpay_payment_id,
                $data['amount_paise'],
                (bool) ($data['reverse_all'] ?? true),
                ['local_refund_id' => (string) $refund->id]
            );

            DB::transaction(function () use ($refund, $payment, $response, $data) {
                $refund->update([
                    'razorpay_refund_id' => $response['id'] ?? null,
                    'status' => $response['status'] ?? 'created',
                    'gateway_response' => $response,
                ]);
                $payment->refunded_amount += (int) $data['amount_paise'];
                $payment->payment_status = $payment->refunded_amount >= $payment->amount ? 'refund_pending' : 'partially_refunded';
                $payment->save();
            });
        } catch (\Throwable $e) {
            $refund->update(['status' => 'reconciliation_required']);
            throw $e;
        }

        return response()->json(['refund' => $refund->fresh()], 202);
    }
}