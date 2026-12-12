<?php

namespace YourVendor\RazorpayRoute\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use YourVendor\RazorpayRoute\Models\CommunityPayment;
use YourVendor\RazorpayRoute\Models\CommunityTransfer;

class DistributionService
{
    public function __construct(private RazorpayClient $razorpay) {}

    /**
     * Dispatches one community transfer for a captured payment.
     * A cache lock prevents concurrent workers. Ambiguous API timeouts are
     * reconciled by checking existing payment transfers before a new request.
     */
    public function distribute(int $paymentRecordId): void
    {
        $lock = Cache::lock('razorpay-route-transfer:'.$paymentRecordId, 120);
        $lock->block(10);

        try {
            $payment = CommunityPayment::with('communityAccount')->findOrFail($paymentRecordId);

            if ($payment->payment_status !== 'captured') {
                throw new RuntimeException('Only captured payments can be transferred.');
            }
            if ($payment->transfer_status === 'processed') return;

            $account = $payment->communityAccount;
            if (!$account || !$account->route_approved || !$account->kyc_verified || !$account->razorpay_account_id) {
                throw new RuntimeException('Community Linked Account is not KYC verified and Route approved.');
            }

            $transfer = CommunityTransfer::firstOrCreate(
                ['community_payment_id' => $payment->id],
                [
                    'razorpay_account_id' => $account->razorpay_account_id,
                    'amount' => $payment->community_amount,
                    'status' => 'initiating',
                ]
            );

            if ($transfer->razorpay_transfer_id) return;

            // Always reconcile first: this protects against retries after a timeout.
            $existing = $this->razorpay->fetchPaymentTransfers($payment->razorpay_payment_id);
            $items = $existing['items'] ?? [];
            foreach ($items as $item) {
                if (($item['account'] ?? null) === $account->razorpay_account_id
                    && (int) ($item['amount'] ?? 0) === (int) $payment->community_amount) {
                    $this->persistTransfer($payment, $transfer, $item);
                    return;
                }
            }

            $transfer->update(['status' => 'initiating']);
            $result = $this->razorpay->createPaymentTransfer(
                $payment->razorpay_payment_id,
                $account->razorpay_account_id,
                (int) $payment->community_amount,
                [
                    'payment_record_id' => (string) $payment->id,
                    'community_id' => (string) $payment->community_id,
                    'allocation' => '80_percent',
                ]
            );

            $created = $result['items'] ?? [];
            if (count($created) !== 1) {
                throw new RuntimeException('Unexpected transfer response; reconciliation required.');
            }
            $this->persistTransfer($payment, $transfer, $created[0]);
        } finally {
            optional($lock)->release();
        }
    }

    private function persistTransfer(CommunityPayment $payment, CommunityTransfer $transfer, array $entity): void
    {
        DB::transaction(function () use ($payment, $transfer, $entity) {
            $row = CommunityTransfer::lockForUpdate()->findOrFail($transfer->id);
            $row->razorpay_transfer_id = $entity['id'] ?? $row->razorpay_transfer_id;
            $row->status = $entity['status'] ?? 'created';
            $row->gateway_response = $entity;
            $row->save();

            $payment->transfer_status = in_array($row->status, ['processed'], true) ? 'processed' : 'created';
            $payment->save();
        });
    }
}