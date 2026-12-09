---
paths:
  - 'routes/external.php,app/Http/Controllers/Api/V1/ExperianController.php,app/Http/Requests/Api/V1/StoreExperianCheckRequest.php'
---

# Api V1

## The external API is CIBIL-only; the external Experian API stays rolled back
/api/v1/external/* serves CIBIL (score, reports, reports/{id}, reports/{id}/pdf, requests/{id}/status) and the read-only debt-consolidation case endpoint. There is NO /api/v1/external/experian/*. An external Experian API (bureau chosen by URL, mirroring the CIBIL endpoints) was built and rolled back on 2026-10-17; its code survives only in an old git stash ("Rolled back: external Experian API (2026-10-17)"). Its orphaned test and request class (ExternalExperianApiTest, StoreExternalExperianCheckRequest) were committed by accident on 2026-11-25 and removed on 2026-12-08, when the owner confirmed it is outside the approved scope. Don't add Experian external routes, requests or tests without a new owner decision. Experian stays available to staff through the internal API (ExperianController + StoreExperianCheckRequest). The external CIBIL controller records channel 'external' via its channel(): never hardcode 'api' in show/pdf.
