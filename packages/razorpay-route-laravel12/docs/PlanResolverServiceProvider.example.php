<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class PlanResolverServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('razorpay-route.plan-resolver', function () {
            return new class {
                public function amountInPaise(int $planId, int $communityId, $user): int
                {
                    // Replace with your actual model and authorization rules.
                    $plan = \App\Models\SubscriptionPlan::query()
                        ->whereKey($planId)
                        ->where('community_id', $communityId)
                        ->where('is_active', true)
                        ->firstOrFail();

                    // Verify user can join this community and the plan is purchasable.
                    return (int) round(((float) $plan->price_inr) * 100);
                }
            };
        });
    }
}
