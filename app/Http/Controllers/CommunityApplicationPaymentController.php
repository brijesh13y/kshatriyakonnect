<?php

namespace App\Http\Controllers;

use App\Models\CommunityApplicationPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommunityApplicationPaymentController extends Controller
{
    public function show(string $token)
    {
        $payment = $this->payment($token);

        return view('payments.community-application', compact('payment'));
    }

    public function pay(Request $request, string $token)
    {
        $payment = $this->payment($token);
        abort_if($payment->status === 'paid', 409, 'This payment has already been completed.');

        DB::transaction(function () use ($payment): void {
            $payment->update([
                'status' => 'paid',
                'gateway_payment_id' => 'TESTPAY-'.Str::upper(Str::random(12)),
                'gateway_payload' => ['environment' => 'sandbox', 'simulated' => true],
                'paid_at' => now(),
            ]);
        });

        return redirect()->route('communities.application-payment.show', ['token' => $payment->payment_token])
            ->with('success', 'Payment completed. Your community application is now awaiting admin review.');
    }

    private function payment(string $token): CommunityApplicationPayment
    {
        return CommunityApplicationPayment::query()
            ->with('community')
            ->where('payment_token', $token)
            ->where('gateway', 'test')
            ->firstOrFail();
    }
}
