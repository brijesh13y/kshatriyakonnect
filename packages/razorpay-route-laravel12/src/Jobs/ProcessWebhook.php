<?php

namespace YourVendor\RazorpayRoute\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use YourVendor\RazorpayRoute\Models\CommunityPayment;
use YourVendor\RazorpayRoute\Models\CommunityTransfer;
use YourVendor\RazorpayRoute\Models\PaymentRefund;
use YourVendor\RazorpayRoute\Models\PaymentWebhookEvent;
use YourVendor\RazorpayRoute\Services\DistributionService;

class ProcessWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [10, 30, 60, 180, 300];
    public int $timeout = 75;

    public function __construct(public int $eventRecordId) {
        $this->onQueue(config('razorpay-route.queue', 'default'));
    }

    public function handle(DistributionService $distribution): void
    {
        $event = PaymentWebhookEvent::find($this->eventRecordId);
        if (!$event || $event->processing_status === 'processed') return;
        try {
            $p = $event->payload;
            $type = $event->event_type;

            if ($type === 'payment.captured') {
                $e = $p['payload']['payment']['entity'] ?? [];
                [$payment, $transaction, $shouldNotify] = DB::transaction(function () use ($e) {
                    $row = CommunityPayment::where('razorpay_order_id', $e['order_id'] ?? '')
                        ->lockForUpdate()->firstOrFail();

                    if ((int) ($e['amount'] ?? -1) !== (int) $row->amount ||
                        ($e['currency'] ?? '') !== $row->currency) {
                        throw new RuntimeException('Captured payment amount/currency mismatch.');
                    }
                    if ($row->razorpay_payment_id && $row->razorpay_payment_id !== ($e['id'] ?? null)) {
                        throw new RuntimeException('Unexpected payment ID for order.');
                    }
                    $row->razorpay_payment_id = $e['id'];
                    $row->payment_status = 'captured';
                    $row->paid_at = now();
                    $row->gateway_response = $e;
                    $row->save();

                    $transaction = null;
                    $shouldNotify = false;
                    if ($row->payment_transaction_id) {
                        $transaction = \App\Models\PaymentTransaction::query()
                            ->lockForUpdate()
                            ->find($row->payment_transaction_id);
                    }
                    if ($transaction) {
                        $shouldNotify = $transaction->status !== 'paid';
                        $transaction->update([
                            'status' => 'paid',
                            'gateway_payment_id' => $e['id'] ?? null,
                            'gateway_payload' => $e,
                            'paid_at' => now(),
                        ]);
                        $transaction->membership()->update(['payment_status' => 'paid']);
                    }

                    return [$row, $transaction, $shouldNotify];
                });

                if ($transaction && $shouldNotify) {
                    app(\App\Services\MembershipPaymentNotifier::class)
                        ->send($transaction->fresh(['user', 'community']));
                }

                if (config('razorpay-route.auto_transfer')) {
                    $distribution->distribute($payment->id);
                }
            } elseif ($type === 'payment.failed') {
                $e = $p['payload']['payment']['entity'] ?? [];
                CommunityPayment::where('razorpay_order_id', $e['order_id'] ?? '')
                    ->whereNotIn('payment_status', ['captured', 'refunded'])
                    ->update(['payment_status' => 'failed']);
            } elseif (str_starts_with($type, 'transfer.')) {
                $e = $p['payload']['transfer']['entity'] ?? [];
                $transfer = CommunityTransfer::where('razorpay_transfer_id', $e['id'] ?? '')->first();
                if ($transfer) {
                    $transfer->status = $e['status'] ?? $transfer->status;
                    $transfer->gateway_response = $e;
                    $transfer->save();
                    $transfer->payment()->update([
                        'transfer_status' => $transfer->status === 'processed' ? 'processed' : $transfer->status
                    ]);
                }
            } elseif (str_starts_with($type, 'refund.')) {
                $e = $p['payload']['refund']['entity'] ?? [];
                $refund = PaymentRefund::where('razorpay_refund_id', $e['id'] ?? '')->first();
                if ($refund) {
                    $refund->status = $e['status'] ?? $refund->status;
                    $refund->gateway_response = $e;
                    $refund->save();
                }
            }

            $event->update(['processing_status' => 'processed', 'processed_at' => now()]);
        } catch (\Throwable $exception) {
            $event->update([
                'processing_status' => 'failed',
                'error_message' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
            throw $exception;
        }
    }

    public function failed(\Throwable $exception): void
    {
        PaymentWebhookEvent::whereKey($this->eventRecordId)->update([
            'processing_status' => 'failed',
            'error_message' => mb_substr($exception->getMessage(), 0, 2000),
        ]);
    }
}
