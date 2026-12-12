# Installation – Laravel 12

## Package installation

This ZIP is a Composer package source. Extract it outside or inside your Laravel application, then either:

### Option A: Local path repository (recommended for initial integration)

1. Extract this package to `packages/your-vendor/laravel-razorpay-route`.
2. Add to your Laravel application's `composer.json`:

```json
"repositories": [
  {
    "type": "path",
    "url": "packages/your-vendor/laravel-razorpay-route",
    "options": { "symlink": false }
  }
]
```

3. Run:

```bash
composer require your-vendor/laravel-razorpay-route:*
php artisan razorpay-route:install
```

If Laravel does not discover the provider automatically, add
`YourVendor\\RazorpayRoute\\RazorpayRouteServiceProvider::class` to
`bootstrap/providers.php`.

4. Copy `.env.example` values into your application's `.env`, and set your Razorpay TEST credentials first.
5. Run `php artisan config:clear`.

## Required host-application integration

This package deliberately does not assume your application's community, user, or subscription-plan schema.

Register a plan resolver in a service provider:

```php
$this->app->singleton('razorpay-route.plan-resolver', function () {
    return new class {
        public function amountInPaise(int $planId, int $communityId, $user): int
        {
            // Query your own plans table.
            // Verify the plan belongs to this community and is purchasable by this user.
            // Return the canonical price in paise; never accept price from the browser.
            $plan = \\App\\Models\\SubscriptionPlan::query()
                ->whereKey($planId)
                ->where('community_id', $communityId)
                ->where('is_active', true)
                ->firstOrFail();

            return (int) round(((float) $plan->price_inr) * 100);
        }
    };
});
```

Adjust model and field names to your application.

## Community account onboarding

1. Create the Linked Account using the current Route API schema approved for your merchant account.
2. Complete required stakeholder and KYC steps.
3. Request/activate the Route product configuration.
4. Verify the returned account/product status through Razorpay APIs.
5. Only after approval, update `rr_community_payment_accounts` with the account ID,
   `kyc_verified = true`, and `route_approved = true`.

The package exposes `RazorpayClient::createLinkedAccount()` and
`fetchLinkedAccount()`. The onboarding payload is intentionally not hard-coded:
Razorpay's accepted fields depend on entity type and current account onboarding flow.
Do not mark an account approved based solely on an API create response.

## Routes

- `POST /api/razorpay-route/orders` – authenticated checkout order creation
- `POST /api/razorpay-route/verify` – authenticated signature and payment fetch verification
- `POST /api/razorpay-route/webhook` – public webhook with raw-body signature verification
- `GET /admin/razorpay-route` – admin dashboard
- `POST /admin/razorpay-route/payments/{id}/refund` – refund endpoint

Protect admin routes with your application's role/permission middleware or policies.
The default `web,auth` middleware is not a substitute for finance/admin authorization.

## Checkout

The order endpoint returns `key_id`, `order_id`, amount and currency. Use Razorpay Checkout
on your frontend and send the returned `razorpay_order_id`, `razorpay_payment_id`, and
`razorpay_signature` to `/verify`. The `payment.captured` webhook is the fulfillment source
of truth. Build subscription activation in your host app only after verified capture.

## Webhook configuration

Configure the public URL shown above in Razorpay Dashboard. Use the same secret in
`RAZORPAY_ROUTE_WEBHOOK_SECRET`. Subscribe to at least:
- `payment.captured`
- `payment.failed`
- `transfer.processed`
- `transfer.failed`
- applicable transfer reversal and refund events shown for your Route account

Webhook delivery is asynchronous and can be retried. The package deduplicates using
`X-Razorpay-Event-Id` when provided, with a raw-body hash fallback. Ensure your queue worker runs:

```bash
php artisan queue:work --queue=default --tries=5
```

Use Supervisor/systemd in production.

## Test mode

Use `rzp_test_...` credentials. Create a test community Linked Account only through the
Razorpay Route test onboarding supported for your merchant account. Test:
- captured and failed payments
- duplicate webhooks
- transfer created/processed/failed
- API timeout and reconciliation
- full and partial refunds and transfer reversals
- settlement reconciliation

Do not use real customer bank details or live keys in test environments.

## Live mode

Switch to live credentials only after Razorpay approves your Route use case and linked
accounts, all test cases pass, webhook delivery is verified, and finance/legal controls
are reviewed. Never commit `.env` or secrets.

## Important limitations / production sign-off

- Immediate transfer means the Route transfer is requested after capture; it does not mean
  instant bank payout. Linked-account settlement follows Razorpay's settlement schedule.
- API schemas, account eligibility, settlement controls, refund/reversal availability and
  pricing can vary by merchant approval and can change. Confirm with Razorpay before launch.
- The host application must implement subscription plan lookup, authorization, subscription
  activation/expiry, community ownership verification, admin policies, customer notices,
  disputes/chargebacks, accounting ledger and operational alerts.
- Ambiguous transfer API timeouts must be reconciled against Razorpay before retrying.
- Refund code records the refund request and awaits webhook confirmation; finance workflows
  must handle partial reversal allocation and insufficient linked-account balance.
- Have your finance/legal team review the marketplace/commission arrangement, GST invoicing,
  TDS/TCS applicability and applicable Indian payment aggregator requirements.
