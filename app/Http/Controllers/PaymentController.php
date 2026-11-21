<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function show(Request $request, PaymentTransaction $payment)
    {
        $this->authorizePayment($request, $payment);

        return view('payments.community', compact('payment'));
    }

    public function pay(Request $request, PaymentTransaction $payment)
    {
        $this->authorizePayment($request, $payment);
        abort_if($payment->status === 'paid', 409, 'This payment has already been completed.');

        DB::transaction(function () use ($payment): void {
            $payment->update([
                'status' => 'paid',
                'gateway_payment_id' => 'TESTPAY-'.Str::upper(Str::random(12)),
                'gateway_payload' => ['environment' => 'sandbox', 'simulated' => true],
                'paid_at' => now(),
            ]);
            $payment->membership()->update(['payment_status' => 'paid']);
        });

        return redirect()->route('member.dashboard')
            ->with('success', 'Test payment successful. Your membership is now awaiting admin approval.');
    }

    private function authorizePayment(Request $request, PaymentTransaction $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id, 403);
        abort_unless($payment->gateway === 'test', 404);
    }
}
