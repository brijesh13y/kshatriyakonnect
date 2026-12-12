# Package API reference

| Method | URL | Auth | Purpose |
|---|---|---|---|
| POST | `/api/razorpay-route/orders` | Customer auth | Create order for a server-resolved plan |
| POST | `/api/razorpay-route/verify` | Customer auth | Verify checkout signature and fetch payment |
| POST | `/api/razorpay-route/webhook` | Razorpay HMAC | Receive webhook events |
| GET | `/admin/razorpay-route` | Admin auth | Summary dashboard |
| POST | `/admin/razorpay-route/payments/{id}/refund` | Admin auth + add policy | Request refund |

All amounts are integer paise. The package's order endpoint requires the host application to bind
`razorpay-route.plan-resolver`. It intentionally rejects payment creation if that binding is absent.

## Transfer behavior

On `payment.captured`, the queued webhook handler:
1. Matches order ID and checks amount/currency.
2. Marks the local payment captured.
3. Checks community linked-account KYC and Route approval flags.
4. Fetches existing transfers for the payment before creating a transfer.
5. Requests one 80% transfer to the community linked account.
6. Records transfer ID/status for webhook updates and reconciliation.

The remaining 20% is retained in the platform's Razorpay payment balance, subject to the
merchant's Route setup, gateway fees, applicable taxes and settlement rules.

## Not included as a universal API

Linked Account stakeholder creation and product configuration request payloads are intentionally
not guessed. They vary by account type and Razorpay's approved onboarding process. Use the
current Route onboarding API schema supplied for your merchant account and persist the verified
account/product approval state. The package includes client methods for account creation and
retrieval, but the actual onboarding form and approval workflow must be adapted to your entity type.
