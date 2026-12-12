# Insurance & Revenue Cycle Database Schema

## Overview

This document specifies the database tables, relationships, indexes, and
constraints for the Phase 2-I insurance & revenue cycle: payers, plans,
patient policies, eligibility checks, pre-authorizations, claims, claim
lines, submissions, remittances, and remittance lines.

All tables are company-scoped. Cross-tenant access is denied at the query
layer and re-checked at the action layer (`CrossTenantInsuranceReferenceException`
→ `INSURANCE_CROSS_TENANT_REFERENCE`, 403/409).

Policies store payer identifiers (`member_number`, `policy_number`,
`group_number`) as ciphertext (`text` columns, encrypted via the `SensitiveData`
pipeline at the model layer) — they never appear as plaintext in DB, logs,
or API responses (resources return masked forms, last 4 digits only).

---

## 1. Table Architecture & Relationships

### `insurance_payers` (migration `000201`)
- `id`, `uuid` (UUID Unique)
- `company_id` (FK -> `companies.id`, Cascade Delete)
- `code` (VarChar 50) — unique per company
- `name` (VarChar 150), `name_ar` (VarChar 150 Nullable)
- `payer_type` (VarChar 30, default `private`) — Enum `InsurancePayerType`: `private`, `government`, `ngo`, `corporate`
- `contact_email`, `contact_phone`, `claims_email` (Nullable)
- `electronic_payer_code` (VarChar 50 Nullable)
- `status` (VarChar 30, default `active`) — Enum `InsurancePayerStatus`: `active`, `inactive`
- `payment_terms_days` (Unsigned Int, default 30)
- `created_by` (FK -> `users.id`, Null On Delete)
- `timestamps`, `deleted_at` (Soft Deletes)

**Indexes & Constraints**
- UNIQUE `(company_id, code)`
- INDEX `(company_id, status)`, `(company_id, payer_type)`

### `insurance_plans` (migration `000202`)
- `id`, `uuid`, `company_id`, `insurance_payer_id` (FK -> `insurance_payers.id`, Cascade Delete)
- `code` (VarChar 50) — unique per company per payer
- `name` (VarChar 150)
- `plan_type` (VarChar 30, default `hmo`) — Enum `InsurancePlanType`: `hmo`, `ppo`, `pos`, `indemnity`, `government`, `corporate`
- `coverage_percentage` (Decimal 5,2, default 100.00) — plan share of approved services
- `deductible_amount` (Decimal 14,2, default 0) — annual deductible per policy
- `copay_amount` (Decimal 14,2, default 0)
- `annual_limit` (Decimal 14,2 Nullable)
- `requires_pre_authorization` (Boolean, default false)
- `effective_from` (Date), `effective_to` (Date Nullable)
- `status` (VarChar 30, default `active`) — Enum `InsurancePlanStatus`: `active`, `inactive`
- `timestamps`, `deleted_at` (Soft Deletes)

**Indexes & Constraints**
- UNIQUE `(company_id, insurance_payer_id, code)`
- INDEX `(company_id, status)`, `(company_id, insurance_payer_id)`, `(company_id, plan_type)`

### `patient_insurance_policies` (migration `000203`)
- `id`, `uuid`, `company_id`
- `patient_id` (FK -> `patients.id`, Cascade Delete)
- `insurance_plan_id` (FK -> `insurance_plans.id`, Cascade Delete)
- `member_number`, `policy_number` (Text — **ciphertext**, encrypted) and `group_number` (Text Nullable — **ciphertext**)
- `holder_name` (VarChar 150)
- `holder_relationship` (VarChar 20, default `self`) — Enum `PolicyHolderRelationship`: `self`, `spouse`, `child`, `parent`, `other`
- `effective_from` (Date), `effective_to` (Date Nullable)
- `is_primary` (Boolean, default false) — exactly one active primary per patient; enforced inside the register/update transaction by demoting any existing active primary with `lockForUpdate` (no exception path, race-safe)
- `status` (VarChar 30, default `active`) — Enum `PatientInsurancePolicyStatus`: `active`, `inactive`, `cancelled`
- `verified_at` (Timestamp Nullable), `verified_by` (FK -> `users.id`, Null On Delete)
- `created_by` (FK -> `users.id`, Null On Delete)
- `timestamps`, `deleted_at` (Soft Deletes)

**Indexes & Constraints**
- INDEX `(company_id, patient_id, status)`, `(company_id, insurance_plan_id)`

### `insurance_eligibility_checks` (migration `000204`)
- `id`, `uuid`, `company_id`
- `branch_id` (FK -> `branches.id`, Null On Delete), `patient_insurance_policy_id` (FK -> `patient_insurance_policies.id`, Cascade Delete), `encounter_id` (FK -> `encounters.id`, Null On Delete)
- `checked_at` (Timestamp), `checked_by` (FK -> `users.id`, Null On Delete)
- `status` (VarChar 30, default `pending`) — Enum `EligibilityCheckStatus`: `eligible`, `ineligible`
- `coverage_percentage` (Decimal 5,2 Nullable), `remaining_limit` (Decimal 14,2 Nullable), `deductible_remaining` (Decimal 14,2 Nullable)
- `response_code` (VarChar 50 Nullable, e.g. `ELIGIBLE`), `response_summary` (VarChar 255 Nullable)
- `raw_response_path` (VarChar 255 Nullable) — MinIO object path when a gateway response is persisted
- `expires_at` (Timestamp Nullable) — `checked_at + eligibility_ttl_days` from `config/insurance.php`; expired checks are treated as stale (see eligibility expiry rule below)
- `timestamps`

**Indexes & Constraints**
- INDEX `eligibility_company_policy_checked_idx` `(company_id, patient_insurance_policy_id, checked_at)`
- INDEX `(company_id, branch_id)`, `(company_id, status)`

### `insurance_pre_authorizations` (migration `000205`)
- `id`, `uuid`, `company_id`, `branch_id` (Nullable)
- `patient_id` (FK -> `patients.id`, Cascade Delete)
- `patient_insurance_policy_id` (FK -> `patient_insurance_policies.id`, Cascade Delete)
- `encounter_id` (FK -> `encounters.id`, Null On Delete)
- `requested_by` (FK -> `users.id`, Null On Delete)
- `pre_authorization_number` (VarChar 30) — unique per company (`preauth_company_number_unique`)
- `authorization_number` (Text Nullable — **ciphertext**, encrypted) — assigned by the manual gateway on submission as `PA-EXT-<seq>`
- `service_type` (VarChar 50), `requested_amount` (Decimal 14,2), `approved_amount` (Decimal 14,2 Nullable)
- `requested_at` (Timestamp), `responded_at` (Timestamp Nullable)
- `valid_from` (Date Nullable), `valid_to` (Date Nullable) — approval validity window
- `status` (VarChar 30, default `draft`) — Enum `PreAuthorizationStatus`: `draft`, `submitted`, `pending`, `approved`, `partially_approved`, `denied`, `expired`, `cancelled`
- `denial_code` (VarChar 50 Nullable), `denial_reason` (VarChar 255 Nullable), `notes` (VarChar 500 Nullable)
- `timestamps`

**Indexes & Constraints**
- UNIQUE `(company_id, pre_authorization_number)`
- INDEX `(company_id, status)`, `(company_id, patient_id)`, `preauth_company_policy_idx` `(company_id, patient_insurance_policy_id)`

### `insurance_claims` (base migration `000004` + additive extension `000206`)
Base (Phase 2-B billing): `id`, `uuid`, `company_id`, `branch_id` (Nullable), `patient_id`, `invoice_id`, `claim_number` (unique per company), `provider`, `policy_number` (legacy plaintext column, **deprecated** — new claims use `patient_policy_id`), `status` (default `draft`), `submitted_amount` (Decimal 14,2), `approved_amount` (Decimal 14,2 Nullable), `rejected_amount` (Decimal 14,2 Nullable), `submitted_at` (Timestamp Nullable), `processed_at` (Timestamp Nullable), `rejection_reason` (Text Nullable), `timestamps`, `deleted_at`.

Phase 2-I extension (`000206`, additive — legacy columns untouched):
- `payer_id` (FK -> `insurance_payers.id`, Null On Delete)
- `plan_id` (FK -> `insurance_plans.id`, Null On Delete)
- `patient_policy_id` (FK -> `patient_insurance_policies.id`, Null On Delete)
- `encounter_id` (FK -> `encounters.id`, Null On Delete)
- `pre_authorization_id` (FK -> `insurance_pre_authorizations.id`, Null On Delete)
- `external_claim_number` (VarChar 100 Nullable)
- `claim_type` (VarChar 30, default `professional`) — Enum `InsuranceClaimType`: `professional`, `institutional`, `pharmacy`, `dental`, `vision`
- `total_claimed` (Decimal 14,2 Nullable) — sum of line claimed amounts
- `total_approved` (Decimal 14,2 Nullable) — adjudicated approved total
- `total_denied` (Decimal 14,2 Nullable) — adjudicated denied total
- `total_paid` (Decimal 14,2, default 0) — accumulated paid from remittances
- `patient_responsibility` (Decimal 14,2 Nullable) — computed at adjudication (never negative, capped at `total_claimed`)
- `adjudicated_at` (Timestamp Nullable)
- `closed_at` (Timestamp Nullable)
- `version` (Unsigned Int, default 1) — bumped on resubmission
- `parent_claim_id` (FK -> `insurance_claims.id`, Null On Delete) — resubmission chain
- `updated_by` (FK -> `users.id`, Null On Delete)

**Status** — Enum `InsuranceClaimStatus`: `draft`, `ready`, `submitted`, `acknowledged`, `under_review`, `accepted`, `partially_accepted`, `denied`, `resubmission_required`, `resubmitted`, `paid`, `partially_paid`, `closed`, `cancelled` (plus legacy `approved`/`rejected` retained for Phase 2-B flows).

**Indexes & Constraints**
- UNIQUE `(company_id, claim_number)`
- INDEX `(company_id, status)`, `(company_id, payer_id)`, `(company_id, patient_policy_id)`, `(company_id, invoice_id)`, `(company_id, submitted_at)`, `(company_id, parent_claim_id)`

**Immutability** — claims at `submitted` or later are immutable: `SubmitInsuranceClaimAction` sets `submitted_at` and the state machine permits no backwards transitions; `insurance_claim_submissions` rows are append-only (no update/delete paths). Editing actions reject non-`draft` claims with `INSURANCE_CLAIM_IMMUTABLE` (409).

### `insurance_claim_lines` (migration `000207`)
- `id`, `uuid`, `insurance_claim_id` (FK -> `insurance_claims.id`, Cascade Delete)
- `invoice_item_id` (FK -> `invoice_items.id`, Null On Delete), `encounter_diagnosis_id` (FK Nullable), `encounter_procedure_id` (FK Nullable)
- `service_code` (VarChar 50), `description` (VarChar 255)
- `quantity` (Decimal 10,3, default 1), `unit_price` (Decimal 14,2), `claimed_amount` (Decimal 14,2)
- `approved_amount`, `denied_amount`, `patient_responsibility` (Decimal 14,2 Nullable)
- `status` (VarChar 30, default `pending`) — Enum `InsuranceClaimLineStatus`: `pending`, `accepted`, `partially_accepted`, `denied`, `paid`
- `denial_code` (VarChar 50 Nullable), `denial_reason` (VarChar 255 Nullable)
- `timestamps`

**Indexes & Constraints**
- INDEX `(insurance_claim_id)`, `(insurance_claim_id, status)`

**Totals invariant** (enforced in `AdjudicateInsuranceClaimAction`): per line `approved_amount + denied_amount <= claimed_amount` and per claim `total_approved + total_denied <= total_claimed`, else `ClaimLineTotalsException` → `INSURANCE_CLAIM_LINE_TOTALS` / `INSURANCE_CLAIM_TOTALS_MISMATCH` (422).

### `insurance_claim_submissions` (migration `000208`)
- `id`, `uuid`, `insurance_claim_id` (FK, Cascade Delete)
- `attempt_number` (Unsigned Int) — sequential per claim
- `submitted_at` (Timestamp), `submitted_by` (FK -> `users.id`, Null On Delete)
- `submission_channel` (VarChar 20, default `manual`) — Enum `SubmissionChannel`: `manual`, `edi_x12`, `clearinghouse`, `portal`
- `payload_checksum` (VarChar 64) — SHA-256 of the payload built by `ClaimPayloadService`; the checksum is the identity of an attempt (immutability evidence)
- `document_path` (VarChar 255 Nullable) — MinIO object path for the submitted payload
- `response_status`, `response_code` (Nullable), `response_received_at` (Timestamp Nullable)
- `timestamps`

**Indexes & Constraints**
- UNIQUE `(insurance_claim_id, attempt_number)` (`claim_submissions_claim_attempt_unique`)

**Immutability** — this table is append-only by contract; no controller or action updates or deletes rows.

### `insurance_remittances` (migration `000209`)
- `id`, `uuid`, `company_id`, `branch_id` (Nullable)
- `payer_id` (FK -> `insurance_payers.id`, Cascade Delete)
- `remittance_number` (VarChar 30) — unique per company
- `received_at` (Timestamp) — posting date; must fall in an open accounting period (`AccountingPeriodGuard` → `ACCOUNTING_PERIOD_CLOSED`, 409)
- `total_amount` (Decimal 14,2), `unapplied_amount` (Decimal 14,2) — remaining unapplied balance
- `status` (VarChar 30, default `received`) — Enum `RemittanceStatus`: `received`, `partially_applied`, `applied`, `reversed`
- `reference` (VarChar 100 Nullable), `recorded_by` (FK -> `users.id`, Null On Delete)
- `timestamps`

**Indexes & Constraints**
- UNIQUE `(company_id, remittance_number)`
- INDEX `(company_id, payer_id)`, `(company_id, status)`, `(company_id, received_at)`

### `insurance_remittance_lines` (migration `000210`)
- `id`, `remittance_id` (FK, Cascade Delete), `insurance_claim_id` (FK, Cascade Delete), `insurance_claim_line_id` (FK Nullable)
- `paid_amount` (Decimal 14,2), `adjustment_amount` (Decimal 14,2, default 0), `patient_responsibility` (Decimal 14,2, default 0)
- `adjustment_code` (VarChar 50 Nullable), `adjustment_reason` (VarChar 255 Nullable)
- `timestamps`

**Indexes & Constraints**
- UNIQUE `(remittance_id, insurance_claim_id)` (`remittance_lines_remittance_claim_unique`) — one application line per claim per remittance; a second application raises `RemittanceAlreadyAppliedException` → `INSURANCE_REMITTANCE_ALREADY_APPLIED` (409)

**Application invariants** (enforced in `ApplyRemittanceAction.resolveLines`):
- Claim must belong to the same company as the remittance → `INSURANCE_CROSS_TENANT_REFERENCE` (403)
- Claim must be adjudicated (`accepted`, `partially_accepted`, `partially_paid`, `paid`) → `INSURANCE_INVALID_REMITTANCE_TRANSITION` (409)
- `paid_amount + adjustment_amount + patient_responsibility <= total_approved` → `INSURANCE_REMITTANCE_OVERAPPLICATION` (409)
- Cumulative `paid_amount` across all remittances `<= total_approved` → `INSURANCE_REMITTANCE_OVERAPPLICATION` (409)
- Sum of applied lines `<= remittance.unapplied_amount` → `INSURANCE_REMITTANCE_OVERAPPLICATION` (409)
- Only `received` / `partially_applied` remittances may receive applications; a claim already present in a remittance is rejected → `INSURANCE_REMITTANCE_ALREADY_APPLIED` (409)

---

## 2. Cross-Table Flows

### Claim → Payment → Accounting
`ApplyRemittanceAction` runs inside `DB::transaction` with `lockForUpdate` on the remittance:
1. Validate guards, resolve claim per line, create remittance line rows.
2. Update each claim: `total_paid += paid_amount`, status → `paid` when `total_paid >= total_approved` (within 0.009), else `partially_paid`; mark approved lines `paid`.
3. Call `RecordPaymentAction` once per touched invoice (`PaymentMethod::insurance`, reference `REM:<remittance_number>`), which triggers the existing `PaymentCompleted` accounting pipeline (journal auto-post).
4. Decrement `unapplied_amount`, move remittance to `applied` / `partially_applied`.

`ReverseRemittanceAction` reverses the same path: refunds the recorded payments, restores claim totals/statuses, and marks the remittance `reversed`. The journal balance remains zero-sum because every debit/credit pair goes through the same pipeline.

### Resubmission chain
`ResubmitInsuranceClaimAction` (from `denied` / `partially_accepted` / `resubmission_required`):
- Locks the parent, asserts transition → `resubmitted`.
- Creates a child claim: same company/branch/patient/invoice/payer/plan/policy/encounter/preauth, new `claim_number`, `version = parent.version + 1`, `parent_claim_id = parent.id`, status `draft`, `submitted_amount`/`total_claimed` = sum of only the denied/partially-accepted line amounts carried forward (lines with residual unpaid claimed amount).
- The parent's terminal state `resubmitted` makes the chain immutable.

### Eligibility expiry
Checks carry `expires_at = checked_at + config('insurance.eligibility_ttl_days')`. Callers must treat checks older than `expires_at` as stale (`EligibilityExpiredException` → `INSURANCE_ELIGIBILITY_EXPIRED` 409); a fresh check must be re-run. Pre-authorization approval is similarly bounded by `valid_from`/`valid_to`.

---

## 3. Permission Seeding (migration `000211`)

Seeds 17 permissions (module `insurance`) idempotently and attaches them to
system admin roles, tracked via the `insurance_permission_ids` helper table
for clean rollback:

`insurance-payers.view|manage`, `insurance-plans.view|manage`,
`patient-policies.view|manage`, `eligibility-checks.create`,
`pre-authorizations.view|create|decide`,
`insurance-claims.view|create|submit|adjudicate|resubmit`,
`insurance-remittances.view|manage`.

---

## 4. Gateways & Storage (deferred integrations)

- The `InsuranceGatewayContract` is bound to `ManualInsuranceGateway`
  (`AppServiceProvider`) — the explicit local provider for the revenue cycle.
  It records immutable submission attempts and exposes explicit
  acknowledge/adjudicate steps. It is **not** a mock fallback.
- EDI/X12 and clearinghouse adapters (`SubmissionChannel::edi_x12`,
  `clearinghouse`, `portal`) are **deferred**: no external transport exists
  yet, and no code path pretends to deliver a claim to a payer. External
  adapters must throw `InsuranceGatewayNotConfiguredException`
  (`INSURANCE_GATEWAY_NOT_CONFIGURED`, 503) instead of faking success.
- MinIO object paths exist (`document_path`, `raw_response_path`) for
  payload persistence, but no upload/download pipeline ships in Phase 2-I.
