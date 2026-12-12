# Laravel 12 Razorpay Route – Community 20/80 Distribution

Standalone Composer package source for one-time community subscription payments:
- Customer pays 100% through Razorpay Checkout.
- Platform allocation: 20%.
- Community owner allocation: 80%.
- Captured payment triggers a Razorpay Route transfer to the owner's approved Linked Account.

## Start here
Read `docs/INSTALLATION.md` and `docs/SECURITY.md`.

## Important
This is a source package and integration starter, not a certified/merchant-approved Razorpay product.
Razorpay Route activation, linked-account KYC and business-model approval are prerequisites.
The package intentionally fails closed until your host application registers its trusted
subscription plan resolver. Host-specific community/user/plan integration is required.

"Immediate transfer" means the transfer request is initiated after capture. Bank settlement
is subject to Razorpay's settlement schedule and account configuration.
