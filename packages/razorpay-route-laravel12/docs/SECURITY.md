# Security and operational controls

1. Keep API key secret and webhook secret server-side only.
2. Verify Checkout signature with constant-time `hash_equals`.
3. Verify webhook signature against the exact raw request body.
4. Never trust amount, community owner, percentage or plan price from browser input.
5. Enforce ownership and authorization for community and plan IDs.
6. Restrict refund endpoint to finance/admin permissions and add an approval workflow.
7. Use HTTPS, rate limits, CSRF protection where applicable, and secure session settings.
8. Store money as integer paise. Do not use floating-point for allocation.
9. Enforce unique order, payment, transfer and webhook event identifiers.
10. Use queue workers and monitor failed jobs.
11. Reconcile local state against Razorpay APIs and settlement reports.
12. Log IDs and state transitions, but never log secrets, full card data, CVV, or sensitive KYC payloads.
13. Treat a timeout after a transfer request as an unknown outcome; fetch transfers before retry.
14. Maintain append-only financial journal entries in the host application.
15. Test refund/transfer reversal behavior against the exact Route account configuration.
