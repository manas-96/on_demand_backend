---
paths:
  - 'app/{Services/Provider,Http/Controllers/Api/V1/Technician,Http/Middleware}/**'
---

# Middleware

## Solo providers work jobs through a self technician profile
"I also do jobs" = a TechnicianProfile with user_id = provider_id = the provider (ProviderTechnicians::enableSelf/disableSelf; off = soft delete). Gate technician-API access with User::canWorkJobs() (EnsureUserCanWorkJobs), never isTechnician() and never TechnicianProfile.is_active: the duty toggle flips is_active, so gating on it would lock an off-duty solo provider out of going back on duty. When technician_id === provider_id, skip notifications that tell the provider about their own action.
