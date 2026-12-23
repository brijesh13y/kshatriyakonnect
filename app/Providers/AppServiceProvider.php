<?php
namespace App\Providers;
use App\Models\Community;
use App\Models\PaymentGatewaySetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $identifier = Str::lower(trim((string) $request->input('login', $request->input('email', 'guest'))));
            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });
        RateLimiter::for('registration', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email', 'guest')));
            return Limit::perMinute(3)->by($email.'|'.$request->ip());
        });
        RateLimiter::for('public-form', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
        RateLimiter::for('community-action', fn (Request $request) => Limit::perMinute(30)->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));
        RateLimiter::for('payment-action', fn (Request $request) => Limit::perMinute(15)->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));
        RateLimiter::for('payout-request', fn (Request $request) => Limit::perMinute(5)->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));

        // Super-admin-managed values override .env without exposing encrypted
        // credentials to the browser. Keep the env fallback during migrations.
        if (Schema::hasTable('payment_gateway_settings')) {
            $gateway = PaymentGatewaySetting::where('gateway', 'razorpay_route')->first();
            if ($gateway) {
                config([
                    'razorpay-route.enabled' => $gateway->enabled,
                    'razorpay-route.mode' => $gateway->mode,
                    'razorpay-route.key_id' => $gateway->key_id ?: config('razorpay-route.key_id'),
                    'razorpay-route.key_secret' => $gateway->key_secret ?: config('razorpay-route.key_secret'),
                    'razorpay-route.webhook_secret' => $gateway->webhook_secret ?: config('razorpay-route.webhook_secret'),
                    'razorpay-route.platform_percent' => 0,
                    'razorpay-route.community_percent' => 100,
                    // Community settlements are manual and require an approved
                    // payout workflow. Never let a legacy Route setting trigger
                    // an automatic transfer.
                    'razorpay-route.auto_transfer' => false,
                ]);
            }
        }

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            $tenantCommunity = request()->attributes->get('community_tenant');
            if ($tenantCommunity instanceof Community) {
                $memberships = collect();
                $community = $tenantCommunity;
            } else {
                $memberships = request()->attributes->get('site_community_memberships');
                if ($memberships === null) {
                    $memberships = $user
                        ? $user->communityMemberships()
                            ->with([
                                'community:id,name,slug,logo_path',
                                'communityRole',
                            ])
                            ->whereHas('community', fn ($query) => $query->where('status', 'approved'))
                            ->get()
                        : collect();
                }

                $selectableMemberships = $memberships->whereIn('status', ['active', 'pending']);
                $selectedId = session('current_community_id');
                $currentMembership = $selectableMemberships->firstWhere('community_id', (int) $selectedId);

                if (!$currentMembership && $selectableMemberships->count() === 1) {
                    $currentMembership = $selectableMemberships->first();
                    session(['current_community_id' => $currentMembership->community_id]);
                } elseif (!$currentMembership && $selectedId) {
                    session()->forget('current_community_id');
                }

                $community = $currentMembership?->community;
            }
            $brandingCommunity = $tenantCommunity instanceof Community ? $tenantCommunity : null;
            $logoPath = $brandingCommunity?->logo_path;
            $logoExists = $logoPath && Storage::disk('public')->exists($logoPath);

            $view->with([
                'siteMemberships' => $memberships,
                'siteCommunities' => $memberships->whereIn('status', ['active', 'pending'])->pluck('community')->filter()->values(),
                'currentCommunity' => $community,
                'currentCommunityId' => $community?->id,
                'siteLogoUrl' => $logoExists
                    ? $brandingCommunity->logo_url
                    : asset('images/kshatriya-connect-warrior-emblem.png'),
                'siteLogoIsMain' => !$logoExists,
                'siteLogoAlt' => $logoExists
                    ? $community->name.' logo'
                    : __('site.brand.logo_alt'),
                'siteBrandName' => $brandingCommunity?->name ?? __('site.brand.name'),
            ]);
        });
    }
}
