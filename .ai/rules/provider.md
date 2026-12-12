---
paths:
  - 'app/Http/Controllers/{Provider,Api/V1/Provider}/**'
---

# Provider

## Provider web panel and provider API share app/Services/Provider
Provider logic (request queries, accept/assign transitions, technicians, dashboard, earnings, account) lives in app/Services/Provider; web and API controllers only validate (shared FormRequests in app/Http/Requests/Provider) and render. Look up bookings through ProviderRequests (findJobRequest/findServiceRequest/findQuote) so every lookup is scoped to the signed-in provider. Business refusals throw ProviderActionException (JSON 4xx on the API; web controllers catch it and flash the message).

## Provider API ids: service request id or number, never the invitation id
In /api/v1/provider/requests/{id}, {id} is a service request id or request_number, resolved with ProviderRequests::findInvolved(). Never use findServiceRequest() in the API: it reads a ProviderJobRequest id first, kept only for the web panel's legacy URLs, and an id collision would act on the wrong booking. Onboarding/role refusals carry a JSON `code` (not_provider, account_deactivated, provider_email_unverified, provider_pending_approval) that the app routes on.
