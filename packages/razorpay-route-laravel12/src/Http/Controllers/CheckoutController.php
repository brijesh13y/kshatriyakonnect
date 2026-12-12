<?php

namespace YourVendor\RazorpayRoute\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use YourVendor\RazorpayRoute\Models\CommunityPayment;
use YourVendor\RazorpayRoute\Models\CommunityPaymentAccount;
use YourVendor\RazorpayRoute\Services\RazorpayClient;
use YourVendor\RazorpayRoute\Services\SignatureService;

class CheckoutController extends Controller
{
    /**
     * Integration contract: the host app must provide a trusted PlanResolver
     * or replace resolvePlanAmount() with its own DB plan lookup.
     */
    public function createOrder(Request $request, RazorpayClient $razorpay)
    {
        $data = $request->validate([
            'community_id' => ['required', 'integer'],
            'plan_id' => ['required', 'integer'],
        ]);

        $amount = $this->resolvePlanAmount($data['plan_id'], $data['community_id'], $request);
        $account = CommunityPaymentAccount::where('community_id', $data['community_id'])->first();

        if (!$account || !$account->route_approved || !$account->kyc_verified || !$account->razorpay_account_id) {
            throw ValidationException::withMessages(['community_id' => 'This community is not enabled to receive Route transfers.']);
        }

        if ($amount < (int) config('razorpay-route.minimum_order_paise', 100)) {
            throw ValidationException::withMessages(['plan_id' => 'Subscription amount is below the configured minimum.']);
        }

        $platformPercent = (int) config('razorpay-route.platform_percent', 20);
        $communityPercent = (int) config('razorpay-route.community_percent', 80);
        if ($platformPercent + $communityPercent !== 100) {
            throw new \LogicException('Platform and community percentages must total 100.');
        }

        $platform = intdiv($amount * $platformPercent, 100);
        $community = $amount - $platform; // rounding remainder assigned to community

        $uuid = (string) Str::uuid();
        $order = $razorpay->createOrder($amount, 'COMM-'.$uuid, [
            'community_id' => (string) $data['community_id'],
            'plan_id' => (string) $data['plan_id'],
            'transaction_uuid' => $uuid,
        ]);

        $row = CommunityPayment::create([
            'transaction_uuid' => $uuid,
            'user_id' => $request->user()->getAuthIdentifier(),
            'community_id' => $data['community_id'],
            'subscription_plan_id' => $data['plan_id'],
            'razorpay_order_id' => $order['id'],
            'amount' => $amount,
            'platform_amount' => $platform,
            'community_amount' => $community,
            'currency' => config('razorpay-route.currency', 'INR'),
            'payment_status' => 'created',
            'transfer_status' => 'pending',
        ]);

        return response()->json([
            'payment_record_id' => $row->id,
            'order_id' => $order['id'],
            'key_id' => config('razorpay-route.key_id'),
            'amount' => $amount,
            'currency' => $row->currency,
            'platform_amount' => $platform,
            'community_amount' => $community,
        ]);
    }

    public function verify(Request $request, SignatureService $signatures, RazorpayClient $razorpay)
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        $row = CommunityPayment::where('razorpay_order_id', $data['razorpay_order_id'])
            ->where('user_id', $request->user()->getAuthIdentifier())->firstOrFail();

        if (!$signatures->verifyCheckout(
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $data['razorpay_signature']
        )) {
            return response()->json(['message' => 'Invalid checkout signature.'], 422);
        }

        // Fetch from Razorpay; browser callback alone never activates a subscription.
        $remote = $razorpay->fetchPayment($data['razorpay_payment_id']);
        if (($remote['order_id'] ?? null) !== $row->razorpay_order_id ||
            (int) ($remote['amount'] ?? -1) !== (int) $row->amount ||
            ($remote['currency'] ?? '') !== $row->currency) {
            return response()->json(['message' => 'Payment details do not match the order.'], 422);
        }

        return response()->json([
            'verified' => true,
            'payment_status' => $remote['status'] ?? 'unknown',
            'message' => 'Verification completed. The captured webhook is authoritative for fulfillment.',
        ]);
    }

    private function resolvePlanAmount(int $planId, int $communityId, Request $request): int
    {
        // IMPORTANT: Replace this with your host application's authoritative
        // subscription plan query and authorization. Return amount in paise.
        // This deliberately fails closed instead of trusting a client-supplied price.
        if (app()->bound('razorpay-route.plan-resolver')) {
            return (int) app('razorpay-route.plan-resolver')->amountInPaise($planId, $communityId, $request->user());
        }

        throw ValidationException::withMessages([
            'plan_id' => 'Configure razorpay-route.plan-resolver in your host application before accepting payments.'
        ]);
    }
}