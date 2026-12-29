---
paths:
  - 'app/Services/Provider/**'
---

# Services Provider

## Partner pros sit under the company's assignment; money moves only via PartnerOffers
A pro hired through a partner offer gets a JobAssignment with provider_id = the company and partner_offer_id set, always as a helper (is_primary false): a company job's primary must be the company's own technician. Role `primary` exists only on older offers. Never give them their own provider row on the booking (it would read as "taken by another provider"). Taking a partner off a job (replace primary, remove helper, cancel) must go through PartnerOffers::release() so the call-out fee is booked; the job fee and lead's tip are booked in PartnerOffers::settleJob() from the ProviderEarning saved hook. Ledger rows are idempotent per (partner_offer_id, payee_id, type).
