<?php

namespace App\Http\Controllers;

use App\Models\PaymentGatewaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use YourVendor\RazorpayRoute\Models\CommunityPayment;

class AdminPaymentGatewayController extends Controller
{
    public function index(Request $request)
    {
        $settings = PaymentGatewaySetting::firstOrCreate(['gateway' => 'razorpay_route']);
        // Import existing local test configuration once so credentials configured
        // in .env are visible in the admin status and managed from this screen.
        $envValues = [
            'enabled' => (bool) config('razorpay-route.enabled'),
            'mode' => config('razorpay-route.mode', 'test'),
            'key_id' => config('razorpay-route.key_id'),
            'key_secret' => config('razorpay-route.key_secret'),
            'webhook_secret' => config('razorpay-route.webhook_secret'),
            'auto_transfer' => (bool) config('razorpay-route.auto_transfer', false),
        ];
        $seeded = false;
        foreach (['key_id', 'key_secret', 'webhook_secret'] as $credential) {
            if (blank($settings->{$credential}) && filled($envValues[$credential])) {
                $settings->{$credential} = $envValues[$credential];
                $seeded = true;
            }
        }
        if ($seeded) {
            $settings->save();
        }
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['created', 'captured', 'failed', 'refunded', 'refund_pending'])],
            'community_id' => ['nullable', 'integer', 'exists:communities,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = $this->paymentQuery($filters);
        $summary = [
            'total' => (clone $query)->count(),
            'captured' => (clone $query)->where('payment_status', 'captured')->count(),
            'gross_paise' => (int) (clone $query)->where('payment_status', 'captured')->sum('amount'),
            'refunded_paise' => (int) (clone $query)->sum('refunded_amount'),
            'failed' => (clone $query)->whereIn('payment_status', ['failed', 'refunded'])->count(),
        ];
        $payments = $query
            ->latest()
            ->paginate(25)
            ->withQueryString();
        $communities = \App\Models\Community::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.payments.gateway', compact('settings', 'payments', 'communities', 'summary', 'filters'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['created', 'captured', 'failed', 'refunded', 'refund_pending'])],
            'community_id' => ['nullable', 'integer', 'exists:communities,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $payments = $this->paymentQuery($filters)->latest()->cursor();

        return response()->streamDownload(function () use ($payments): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['Transaction ID', 'Razorpay Order ID', 'Razorpay Payment ID', 'Member', 'Email', 'Community', 'Amount', 'Currency', 'Payment Status', 'Payout Status', 'Refunded', 'Paid At', 'Created At']);
            foreach ($payments as $payment) {
                fputcsv($output, [
                    $payment->transaction_uuid,
                    $payment->razorpay_order_id,
                    $payment->razorpay_payment_id,
                    $payment->user?->name,
                    $payment->user?->email,
                    $payment->community?->name,
                    number_format($payment->amount / 100, 2, '.', ''),
                    $payment->currency,
                    $payment->payment_status,
                    $payment->transfer?->status ?? $payment->transfer_status,
                    number_format($payment->refunded_amount / 100, 2, '.', ''),
                    optional($payment->paid_at)->toIso8601String(),
                    optional($payment->created_at)->toIso8601String(),
                ]);
            }
            fclose($output);
        }, 'payment-ledger-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function paymentQuery(array $filters)
    {
        return CommunityPayment::query()
            ->with(['community:id,name', 'user:id,name,email', 'transfer'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->when($filters['community_id'] ?? null, fn ($query, $id) => $query->where('community_id', $id))
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('razorpay_order_id', 'like', "%{$search}%")
                        ->orWhere('razorpay_payment_id', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'mode' => ['required', Rule::in(['test', 'live'])],
            'key_id' => ['nullable', 'string', 'max:100'],
            'key_secret' => ['nullable', 'string', 'max:255'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
            // Kept in the form payload for backwards compatibility, but
            // automatic Route/RazorpayX settlements are intentionally disabled.
            'auto_transfer' => ['nullable', 'boolean'],
        ]);

        if ($data['mode'] === 'test' && filled($data['key_id']) && !str_starts_with($data['key_id'], 'rzp_test_')) {
            return back()->withErrors(['key_id' => 'Test mode requires a Razorpay test key beginning with rzp_test_.']);
        }

        $settings = PaymentGatewaySetting::firstOrCreate(['gateway' => 'razorpay_route']);
        $settings->fill([
            'enabled' => $request->boolean('enabled'),
            'mode' => $data['mode'],
            'platform_percent' => 0,
            'community_percent' => 100,
            'auto_transfer' => false,
            'updated_by' => $request->user()->id,
        ]);

        foreach (['key_id', 'key_secret', 'webhook_secret'] as $secretField) {
            if (filled($data[$secretField] ?? null)) {
                $settings->{$secretField} = $data[$secretField];
            }
        }

        $settings->save();

        return back()->with('success', 'Razorpay gateway settings updated securely.');
    }

}
