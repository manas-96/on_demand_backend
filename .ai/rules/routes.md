---
paths:
  - routes/customer.php
---

# Routes

## Customer portal auth: middleware, $customer composer, booking hand-off
Customer pages that need sign-in go in the EnsureUserIsCustomer group; sign-in pages use RedirectIfCustomer (provider/admin sessions may still open them to sign in as a customer). Never pass `customer` to customer.* views: a View composer in AppServiceProvider supplies it from CustomerAccountSummary (null for guests). Customer web login always ends with an emailed code (CustomerLoginFlow + EmailOtpService, shared with the API); /login signs in customer accounts only (no account picker); a provider's or technician's password gets a pointer to their own sign-in, and admin accounts are never hinted at. Each panel has its own page: the web panels have separate pages, /partners/login (providers only) and /admin/login (admins only; guests hitting /admin/* are sent there via redirectGuestsTo in bootstrap/app.php). booking.create/store need a signed-in customer: HoldBookingUntilSignedIn sends guests to /login?intent=booking and back to the form, and if the session expired before submitting it stashes the form and refills it via old() after login.

## Customer sign-up limit counts accounts, not attempts
Web /signup and POST /api/v1/auth/register share CustomerSignupLimit: 5 customer accounts per IP per hour, counted only when an account is created (validation errors never count). The routes keep only a loose throttle:30,1. Don't go back to a tight route throttle: on shared networks and localhost it locked people out after a few typos (429).

