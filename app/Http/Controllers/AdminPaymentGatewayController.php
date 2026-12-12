<?php

namespace App\Http\Controllers;

use App\Models\PaymentGatewaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use YourVendor\RazorpayRoute\Models\CommunityPayment;

class AdminPaymentGatewayController extends Controller
{
    public function index()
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
        $payments = CommunityPayment::query()
            ->with(['community:id,name', 'transfer'])
            ->latest()
            ->paginate(20);

        return view('admin.payments.gateway', compact('settings', 'payments'));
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
