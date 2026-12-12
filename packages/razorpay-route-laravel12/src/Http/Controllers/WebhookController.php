<?php

namespace YourVendor\RazorpayRoute\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use YourVendor\RazorpayRoute\Jobs\ProcessWebhook;
use YourVendor\RazorpayRoute\Models\PaymentWebhookEvent;
use YourVendor\RazorpayRoute\Services\SignatureService;

class WebhookController extends Controller
{
    public function __invoke(Request $request, SignatureService $signatures)
    {
        $raw = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (!$signatures->verifyWebhook($raw, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload) || empty($payload['event'])) {
            return response()->json(['message' => 'Invalid webhook payload.'], 400);
        }

        // Razorpay supplies X-Razorpay-Event-Id for webhook deduplication.
        // For environments where it is absent, hash raw body as a fallback key.
        $eventId = $request->header('X-Razorpay-Event-Id') ?: hash('sha256', $raw);

        $event = PaymentWebhookEvent::firstOrCreate(
            ['event_id' => $eventId],
            [
                'event_type' => $payload['event'],
                'payload' => $payload,
                'processing_status' => 'pending',
            ]
        );

        if ($event->wasRecentlyCreated) {
            ProcessWebhook::dispatch($event->id);
        }

        return response()->json(['received' => true]);
    }
}