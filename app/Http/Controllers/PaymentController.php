<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use YourVendor\RazorpayRoute\Models\CommunityPayment;
use YourVendor\RazorpayRoute\Services\RazorpayClient;
use YourVendor\RazorpayRoute\Services\SignatureService;
use App\Services\SiteMailer;

class PaymentController extends Controller
{
    public function show(Request $request, PaymentTransaction $payment)
    {
        // Razorpay membership payments use the normal membership authorization
        // path. The old test-only gateway check would incorrectly return 404
        // after a Razorpay order was created with gateway=razorpay.
        $this->authorizeMembershipPayment($request, $payment);

        return view('payments.community', compact('payment'));
    }

    public function pay(Request $request, PaymentTransaction $payment, SiteMailer $mailer)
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

        $this->sendPaymentEmails($payment->fresh(['user', 'community']), $mailer);

        return redirect()->route('member.dashboard')
            ->with('success', 'Test payment successful. Your membership is now awaiting admin approval.');
    }

    public function createRazorpayOrder(Request $request, PaymentTransaction $payment, RazorpayClient $razorpay)
    {
        $this->authorizeMembershipPayment($request, $payment);

        if (!config('razorpay-route.enabled')) {
            throw ValidationException::withMessages(['payment' => 'Razorpay checkout is not enabled.']);
        }

        $keyId = (string) config('razorpay-route.key_id');
        $keyPrefix = config('razorpay-route.mode') === 'live' ? 'rzp_live_' : 'rzp_test_';
        if ($keyId === '' || !str_starts_with($keyId, $keyPrefix)) {
            throw ValidationException::withMessages(['payment' => 'Razorpay credentials do not match the configured gateway mode.']);
        }

        abort_if($payment->status === 'paid', 409, 'This payment has already been completed.');

        $amountPaise = (int) round(((float) $payment->amount) * 100);
        $community = $payment->community()->firstOrFail();
        $portalPercent = (int) $community->portal_percent;
        $communityPercent = (int) $community->community_percent;
        abort_unless($portalPercent >= 0 && $communityPercent >= 0 && $portalPercent + $communityPercent === 100, 422, 'Community payment distribution is not configured correctly.');
        $platformAmount = intdiv($amountPaise * $portalPercent, 100);
        $communityAmount = $amountPaise - $platformAmount;
        $uuid = (string) Str::uuid();
        $order = $razorpay->createOrder($amountPaise, 'MEM-'.$uuid, [
            'community_id' => (string) $payment->community_id,
            'payment_transaction_id' => (string) $payment->id,
        ]);

        DB::transaction(function () use ($payment, $order, $amountPaise, $platformAmount, $communityAmount, $uuid): void {
            CommunityPayment::updateOrCreate(
                ['payment_transaction_id' => $payment->id],
                [
                    'transaction_uuid' => $uuid,
                    'user_id' => $payment->user_id,
                    'community_id' => $payment->community_id,
                    'amount' => $amountPaise,
                    // The full captured membership amount is payable to the
                    // community ledger. Any platform fee must come from an
                    // approved agreement, never from a hidden split.
                    'platform_amount' => $platformAmount,
                    'community_amount' => $communityAmount,
                    'currency' => $payment->currency,
                    'razorpay_order_id' => $order['id'],
                    'payment_status' => 'created',
                    'transfer_status' => 'pending',
                ]
            );

            $payment->update([
                'gateway' => 'razorpay',
                'gateway_order_id' => $order['id'],
                'gateway_payload' => ['mode' => config('razorpay-route.mode'), 'order_created' => true],
            ]);
        });

        return response()->json([
            'key_id' => $keyId,
            'order_id' => $order['id'],
            'amount' => $amountPaise,
            'currency' => $payment->currency,
            'name' => config('app.name'),
            'description' => 'Community membership payment',
        ]);
    }

    public function verifyRazorpayPayment(Request $request, PaymentTransaction $payment, SignatureService $signatures, RazorpayClient $razorpay, SiteMailer $mailer)
    {
        $this->authorizeMembershipPayment($request, $payment);
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:80'],
            'razorpay_payment_id' => ['required', 'string', 'max:80'],
            'razorpay_signature' => ['required', 'string', 'size:64'],
        ]);

        abort_unless(hash_equals((string) $payment->gateway_order_id, $data['razorpay_order_id']), 422);
        abort_unless($signatures->verifyCheckout($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']), 422);

        $remote = $razorpay->fetchPayment($data['razorpay_payment_id']);
        abort_unless(($remote['order_id'] ?? null) === $payment->gateway_order_id, 422);
        abort_unless((int) ($remote['amount'] ?? -1) === (int) round(((float) $payment->amount) * 100), 422);
        abort_unless(($remote['currency'] ?? null) === $payment->currency, 422);

        // Checkout verification is already protected by the Razorpay signature
        // and the server-side payment lookup. Mark a captured payment locally
        // now so the member is not stuck on the checkout page while waiting for
        // the asynchronous webhook/queue. The webhook remains idempotent
        // reconciliation for retries and later status changes.
        if (($remote['status'] ?? null) === 'captured') {
            DB::transaction(function () use ($payment, $data, $remote): void {
                $payment->update([
                    'status' => 'paid',
                    'gateway_payment_id' => $data['razorpay_payment_id'],
                    'gateway_payload' => $remote,
                    'paid_at' => now(),
                ]);
                $payment->membership()->update(['payment_status' => 'paid']);

                CommunityPayment::where('payment_transaction_id', $payment->id)->update([
                    'razorpay_payment_id' => $data['razorpay_payment_id'],
                    'payment_status' => 'captured',
                    'paid_at' => now(),
                    'gateway_response' => $remote,
                ]);
            });
            $this->sendPaymentEmails($payment->fresh(['user', 'community']), $mailer);
        }

        return response()->json([
            'verified' => true,
            'captured' => ($remote['status'] ?? null) === 'captured',
            'message' => ($remote['status'] ?? null) === 'captured'
                ? 'Payment verified and recorded successfully.'
                : 'Payment verified and is awaiting Razorpay capture confirmation.',
        ]);
    }

    private function authorizePayment(Request $request, PaymentTransaction $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id, 403);
        abort_unless($payment->gateway === 'test', 404);
    }

    private function authorizeMembershipPayment(Request $request, PaymentTransaction $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id, 403);
        abort_unless(in_array($payment->status, ['pending', 'paid'], true), 404);
    }

    private function sendPaymentEmails(PaymentTransaction $payment, SiteMailer $mailer): void
    {
        $amount = $payment->currency.' '.number_format((float) $payment->amount, 2);
        $mailer->send($payment->user->email, 'Payment received - Kshatriya Connect', "Hello {$payment->user->name},\n\nYour membership payment of {$amount} has been received for {$payment->community->name}. Your membership is awaiting admin approval.");
        if ($mailer->adminAddress()) {
            $mailer->send($mailer->adminAddress(), 'Membership payment received', "Member: {$payment->user->name}\nEmail: {$payment->user->email}\nCommunity: {$payment->community->name}\nAmount: {$amount}\nPayment ID: ".($payment->gateway_payment_id ?: 'test payment'));
        }
    }
}
