<?php

namespace App\Http\Controllers;

use App\Models\CommunityApplicationPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\SiteMailer;

class CommunityApplicationPaymentController extends Controller
{
    public function show(string $token)
    {
        $payment = $this->payment($token);

        return view('payments.community-application', compact('payment'));
    }

    public function pay(Request $request, string $token, SiteMailer $mailer)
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

        $payment->load('community');
        if ($payment->community->applicant_email) {
            $mailer->send(
                $payment->community->applicant_email,
                'Community application payment receipt',
                "Hello,\n\nYour community application payment has been received.\n\nCommunity: {$payment->community->name}\nAmount: {$payment->currency} ".number_format((float) $payment->amount, 2)."\nPayment ID: {$payment->gateway_payment_id}\nPaid at: ".optional($payment->paid_at)->format('d M Y, h:i A')."\n\nYour application is now awaiting admin review."
            );
        }
        if ($mailer->adminAddress()) {
            $mailer->send($mailer->adminAddress(), 'Community application payment received', "Community: {$payment->community->name}\nApplicant email: ".($payment->community->applicant_email ?: 'Not provided')."\nAmount: {$payment->currency} ".number_format((float) $payment->amount, 2)."\nPayment ID: {$payment->gateway_payment_id}");
        }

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
