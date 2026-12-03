---
paths:
  - 'app/Http/Controllers/{Provider,Api/V1/Provider}/**'
---

# Provider

## Provider web panel and provider API share app/Services/Provider
Provider logic (request queries, accept/assign transitions, technicians, dashboard, earnings, account) lives in app/Services/Provider; web and API controllers only validate (shared FormRequests in app/Http/Requests/Provider) and render. Look up bookings through ProviderRequests (findJobRequest/findServiceRequest/findQuote) so every lookup is scoped to the signed-in provider. Business refusals throw ProviderActionException (JSON 4xx on the API; web controllers catch it and flash the message).
