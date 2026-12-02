---
paths:
  - routes/customer.php
---

# Routes

## Customer portal auth: middleware, $customer composer, booking hand-off
Customer pages that need sign-in go in the EnsureUserIsCustomer group; sign-in pages use RedirectIfCustomer (provider/admin sessions may still open them to switch). Never pass `customer` to customer.* views: a View composer in AppServiceProvider supplies it from CustomerAccountSummary (null for guests). Customer web login always ends with an emailed code (CustomerLoginFlow + EmailOtpService, shared with the API); /login offers an account picker when one email+password opens several roles, except with intent=booking (customer only). booking.create/store sit behind HoldBookingUntilSignedIn, which stashes a guest's form and refills it via old() after login.
