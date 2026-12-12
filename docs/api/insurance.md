# Insurance API Overview

## Scope & Conventions

- All endpoints live under `/api/v1/insurance`.
- Authenticated via the Sanctum SPA session (cookie). Scoped to the active
  tenant context (company + branch).
- Permission middleware per route (`permission:<code>`); the admin role has
  all Phase 2-I permissions (`insurance-payers.*`, `insurance-plans.*`,
  `patient-policies.*`, `eligibility-checks.*`, `pre-authorizations.*`,
  `insurance-claims.*`, `insurance-remittances.*`).
- Errors follow the platform shape: `{"success": false, "error": {"code",
  "message"}}`. Domain codes: `INSURANCE_CROSS_TENANT_REFERENCE` (403),
  `INSURANCE_INVALID_CLAIM_TRANSITION` / `INSURANCE_CLAIM_IMMUTABLE` /
  `INSURANCE_DUPLICATE_ACTIVE_CLAIM` / `INSURANCE_ELIGIBILITY_EXPIRED` /
  `INSURANCE_PREAUTH_UNAVAILABLE` / `INSURANCE_REMITTANCE_ALREADY_APPLIED` /
  `INSURANCE_REMITTANCE_OVERAPPLICATION` / `INSURANCE_POLICY_NOT_ACTIVE`
  (409), `INSURANCE_CLAIM_LINE_TOTALS` / `INSURANCE_CLAIM_TOTALS_MISMATCH`
  (422), `INSURANCE_GATEWAY_NOT_CONFIGURED` (503).
- **Sensitive identifiers are masked**: policy resources expose only
  `masked_member_number`, `masked_policy_number`, `masked_group_number`
  (all characters `*` except the last four); pre-authorizations expose
  `masked_authorization_number`. Full values are stored encrypted and are
  never returned by any endpoint.

## Deferred integrations (explicitly NOT implemented)

- EDI/X12 (`SubmissionChannel::edi_x12`) and clearinghouse
  (`SubmissionChannel::clearinghouse`) transport do not exist. All
  submissions use `submission_channel: manual`.
- The gateway is `ManualInsuranceGateway`: submissions are recorded as
  immutable attempts with a payload checksum; acknowledgment and
  adjudication are explicit user actions.
- MinIO payload persistence (`document_path`, `raw_response_path`) has no
  upload/download pipeline yet.

---

## 1. Payers

### List payers
`GET /api/v1/insurance/payers` · permission `insurance-payers.view`
Query params: `search`, `status`, `page`.

### Create payer
`POST /api/v1/insurance/payers` · permission `insurance-payers.manage`

```json
{
  "code": "PAY-E2E",
  "name": "E2E Health Insurance",
  "payer_type": "private",
  "contact_email": "claims@e2e.test",
  "contact_phone": "+966500000001",
  "claims_email": "claims@e2e.test",
  "electronic_payer_code": "EPC-001",
  "status": "active",
  "payment_terms_days": 30
}
```
- `code`, `name`, `payer_type` (`private|government|corporate|self_funded`), `status` (`active|inactive|suspended`) required.
- `code` unique per company (409 on duplicate).

### Show / Update payer
`GET|PUT /api/v1/insurance/payers/{uuid}` · `insurance-payers.view|manage`

---

## 2. Plans

### List plans
`GET /api/v1/insurance/plans` · `insurance-plans.view`
Query params: `payer_uuid`, `status`, `search`, `page`.

### Create plan
`POST /api/v1/insurance/plans` · `insurance-plans.manage`

```json
{
  "payer_uuid": "1281d53b-f031-4ec2-8d2c-aa7e09719a87",
  "code": "PLN-E2E",
  "name": "E2E Gold",
  "plan_type": "hmo",
  "coverage_percentage": 90,
  "deductible_amount": 100,
  "copay_amount": 20,
  "annual_limit": 10000,
  "requires_pre_authorization": false,
  "effective_from": "2026-01-01",
  "status": "active"
}
```
- `payer_uuid` references the payer by its uuid (tenant-validated in the
  action; foreign payers → `INSURANCE_CROSS_TENANT_REFERENCE` 403).
- `plan_type` (`hmo|ppo|epo|pos|government|corporate`), `status`
  (`active|inactive|expired`), `coverage_percentage` 0–100 required.

### Show / Update plan
`GET|PUT /api/v1/insurance/plans/{uuid}` · `insurance-plans.view|manage`

---

## 3. Patient Policies

### List policies of a patient
`GET /api/v1/insurance/patients/{patientUuid}/insurance-policies` · `patient-policies.view`

### Register policy
`POST /api/v1/insurance/patients/{patientUuid}/insurance-policies` · `patient-policies.manage`

```json
{
  "plan_uuid": "dc9055cb-3429-41e3-b690-be64a17cec71",
  "member_number": "MEMBER-9001",
  "policy_number": "POLICY-9001",
  "group_number": "GRP-7",
  "holder_name": "E2E Insurance Patient",
  "holder_relationship": "self",
  "effective_from": "2026-01-01",
  "is_primary": true
}
```
- `plan_uuid` references the plan by its uuid (same tenant-validated
  constraint as plans).
- `member_number` / `policy_number` / `group_number` are stored **encrypted**
  (Laravel `encrypted` cast) and returned only as `masked_*` (last 4 chars).
- Exactly one active primary per patient: registering `is_primary: true`
  demotes the existing primary inside the same transaction (race-safe via
  `lockForUpdate`).
- Response `201`:
```json
{
  "uuid": "05c2a7ed-25ea-4689-8f92-01f3cc9275ab",
  "patient_uuid": "7d7b4dc0-50e5-42c0-b47a-748f3555783e",
  "plan_name": "E2E Gold",
  "masked_member_number": "****9001",
  "masked_policy_number": "****9001",
  "holder_relationship": "self",
  "is_primary": true,
  "status": "active",
  "verified_at": null
}
```

### Show / Update / Verify / Deactivate policy
- `GET /api/v1/insurance/policies/{uuid}` · `patient-policies.view`
- `PUT /api/v1/insurance/policies/{uuid}` · `patient-policies.manage`
- `POST /api/v1/insurance/policies/{uuid}/verify` · `patient-policies.manage` — sets `verified_at`/`verified_by`; only `active` policies (`INSURANCE_POLICY_NOT_ACTIVE` 409).
- `POST /api/v1/insurance/policies/{uuid}/deactivate` · `patient-policies.manage` — status → `cancelled`.

---

## 4. Eligibility Checks

### Run eligibility check
`POST /api/v1/insurance/policies/{uuid}/eligibility-checks` · `eligibility-checks.create`

```json
{ "encounter_uuid": null, "service_type": "consultation" }
```

Response `201`:
```json
{
  "uuid": "…",
  "policy_uuid": "05c2a7ed-…",
  "status": "eligible",
  "coverage_percentage": 90,
  "remaining_limit": 10000,
  "deductible_remaining": 100,
  "response_code": "ELIGIBLE",
  "expires_at": "2026-09-02T00:00:00+00:00"
}
```
- Eligibility = policy `active` and plan `active` on the check date.
- `remaining_limit`/`deductible_remaining` derive from adjudicated claims in
  the current calendar year for the policy.
- `expires_at = checked_at + config('insurance.eligibility_ttl_days')`
  (default 30). Stale checks are rejected by dependent flows with
  `INSURANCE_ELIGIBILITY_EXPIRED` (409).

### Eligibility history
`GET /api/v1/insurance/policies/{uuid}/eligibility-checks` · `patient-policies.view`

---

## 5. Pre-Authorizations

### List
`GET /api/v1/insurance/pre-authorizations` · `pre-authorizations.view`
Query params: `patient_uuid`, `status`, `page`.

### Create
`POST /api/v1/insurance/pre-authorizations` · `pre-authorizations.create`

```json
{
  "patient_uuid": "7d7b4dc0-…",
  "patient_insurance_policy_uuid": "05c2a7ed-…",
  "service_type": "mri",
  "requested_amount": 800,
  "notes": "MRI lower back"
}
```
Status `draft`.

### Update / Submit / Cancel
- `PUT /api/v1/insurance/pre-authorizations/{uuid}` · `pre-authorizations.create` (draft only)
- `POST /api/v1/insurance/pre-authorizations/{uuid}/submit` — `draft → submitted`; the manual gateway assigns `authorization_number` (`PA-EXT-…`, stored encrypted, exposed as `masked_authorization_number`).
- `POST /api/v1/insurance/pre-authorizations/{uuid}/cancel` — non-terminal states only.

### Decision
`POST /api/v1/insurance/pre-authorizations/{uuid}/decision` · `pre-authorizations.decide`

```json
{
  "decision": "approved",
  "approved_amount": 800,
  "valid_from": "2026-08-03",
  "valid_to": "2026-11-03",
  "denial_code": null,
  "denial_reason": null
}
```
- `decision`: `approved|partially_approved|denied`.
- State machine: `draft → submitted → pending → approved|partially_approved|denied`,
  approvals can expire (manual expiry action or validity window enforcement).
- `approved_amount` required unless denied.

---

## 6. Dashboard

### Revenue cycle dashboard
`GET /api/v1/insurance/dashboard` · `insurance-claims.view`

```json
{
  "outstanding_claims": 1,
  "submitted_amount": 500,
  "accepted_amount": 0,
  "denied_amount": 0,
  "paid_amount": 0,
  "denial_rate": 0,
  "average_days_to_adjudication": 0,
  "aging": { "days_0_30": 1, "days_31_60": 0, "days_61_90": 0, "days_90_plus": 0 }
}
```
Aggregates cover non-terminal claims (`draft` → `partially_paid`, excluding
`closed`/`cancelled`/`resubmitted` parents remain counted until closed).

---

## Endpoint index (all under `/api/v1/insurance`)

| Method | Path | Permission |
|---|---|---|
| GET/POST | `/payers` | `insurance-payers.view/manage` |
| GET/PUT | `/payers/{uuid}` | `insurance-payers.view/manage` |
| GET/POST | `/plans` | `insurance-plans.view/manage` |
| GET/PUT | `/plans/{uuid}` | `insurance-plans.view/manage` |
| GET | `/policies/{uuid}` | `patient-policies.view` |
| PUT | `/policies/{uuid}` | `patient-policies.manage` |
| POST | `/policies/{uuid}/verify` | `patient-policies.manage` |
| POST | `/policies/{uuid}/deactivate` | `patient-policies.manage` |
| GET/POST | `/policies/{uuid}/eligibility-checks` | `patient-policies.view` / `eligibility-checks.create` |
| GET/POST | `/patients/{patientUuid}/insurance-policies` | `patient-policies.view/manage` |
| GET/POST | `/pre-authorizations` | `pre-authorizations.view/create` |
| GET/PUT | `/pre-authorizations/{uuid}` | `pre-authorizations.view/create` |
| POST | `/pre-authorizations/{uuid}/submit` | `pre-authorizations.create` |
| POST | `/pre-authorizations/{uuid}/decision` | `pre-authorizations.decide` |
| POST | `/pre-authorizations/{uuid}/cancel` | `pre-authorizations.create` |
| GET/POST | `/claims` / `/claims/from-invoice/{invoiceUuid}` | `insurance-claims.view/create` |
| GET | `/claims/{uuid}` | `insurance-claims.view` |
| POST | `/claims/{uuid}/validate` | `insurance-claims.submit` |
| POST | `/claims/{uuid}/submit` | `insurance-claims.submit` |
| POST | `/claims/{uuid}/acknowledge` | `insurance-claims.submit` |
| POST | `/claims/{uuid}/adjudicate` | `insurance-claims.adjudicate` |
| POST | `/claims/{uuid}/resubmit` | `insurance-claims.resubmit` |
| POST | `/claims/{uuid}/close` | `insurance-claims.adjudicate` |
| POST | `/claims/{uuid}/cancel` | `insurance-claims.create` |
| GET/POST | `/remittances` | `insurance-remittances.view/manage` |
| GET | `/remittances/{uuid}` | `insurance-remittances.view` |
| POST | `/remittances/{uuid}/apply` | `insurance-remittances.manage` |
| POST | `/remittances/{uuid}/reverse` | `insurance-remittances.manage` |
| GET | `/dashboard` | `insurance-claims.view` |

Legacy Phase 2-B claim endpoints remain: `POST /api/v1/billing/invoices/{uuid}/insurance-claims` and `GET|PUT /api/v1/billing/insurance-claims/{uuid}/submit|process` (permission `insurance.manage`).
