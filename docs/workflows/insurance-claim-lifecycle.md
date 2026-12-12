# Insurance Claim Lifecycle

## Overview

The claim lifecycle moves a claim from a billing invoice through submission,
payer acknowledgment, adjudication, and payment to closure. Resubmissions
create a versioned child claim for the denied / partially-accepted portion.

## State machine

```
draft ──► ready ──► submitted ──► acknowledged ──► under_review
  │         │                                          │
  │         └──► cancelled                              ├──► accepted
  └──► cancelled                                        ├──► partially_accepted
                                                        ├──► denied
                                                        └──► resubmission_required

accepted ──► paid ──► closed
partially_accepted ──► partially_paid ──► paid ──► closed
denied | partially_accepted ──► resubmission_required ──► resubmitted (terminal)
```

Terminal: `closed`, `cancelled`, `resubmitted`. Once `submitted`, a claim is
**immutable** — no mutation, no backward transitions (`INSURANCE_CLAIM_IMMUTABLE` 409).

## Steps

### 1. Create claim from invoice
`POST /api/v1/insurance/claims/from-invoice/{invoiceUuid}`
- Invoice must be issued, belong to the company, and have a balance.
- One active claim per invoice (`INSURANCE_DUPLICATE_ACTIVE_CLAIM`).
- Lines mirror the unpaid invoice items; `total_claimed` = `submitted_amount`.

### 2. Validate — draft → ready
`POST /api/v1/insurance/claims/{uuid}/validate`
- Primary active policy + active plan (`INSURANCE_POLICY_NOT_ACTIVE`).
- Fresh eligibility check on the policy (`INSURANCE_ELIGIBILITY_EXPIRED`).
- Valid approved pre-authorization when the plan/service requires it
  (`INSURANCE_PREAUTH_UNAVAILABLE`).

### 3. Submit — ready → submitted
`POST /api/v1/insurance/claims/{uuid}/submit`
- Builds the submission payload (`ClaimPayloadService`), records an
  immutable attempt with SHA-256 `payload_checksum` in
  `insurance_claim_submissions` (attempt numbers are sequential per claim).
- Channel is `manual`; EDI/X12 and clearinghouse are deferred.
- Sets `submitted_at`. Claim becomes immutable.

### 4. Acknowledge — submitted → acknowledged
`POST /api/v1/insurance/claims/{uuid}/acknowledge`
Simulates the payer accepting the claim into processing.

### 5. Under review
`POST /api/v1/insurance/claims/{uuid}/acknowledge` (second acknowledgment) or
the review stage moves the claim to `under_review`, ready for adjudication.

### 6. Adjudicate — under_review → accepted | partially_accepted | denied | resubmission_required
`POST /api/v1/insurance/claims/{uuid}/adjudicate`
- Line-level decisions: `approved_amount` / `denied_amount` per line.
- Invariants: no negatives; approved + denied ≤ claimed (per line and total).
- `patient_responsibility` computed server-side (see below).
- `decision: resubmission_required` short-circuits to that status.

**Patient responsibility formula** (`InsurancePatientResponsibilityService`):
```
denied                       (patient pays denied services)
+ coinsurance                (approved × (100 − plan.coverage_percentage) / 100)
+ copay                      (min(plan.copay_amount, approved remainder))
+ deductible                 (remaining annual deductible for the policy,
                              capped by approved remainder)
capped at total_claimed, floor 0 (never negative)
```
Example — claim $500, plan 90% coverage / $100 deductible / $20 copay:
- Full accept ($500/0): 50 + 20 + 100 = **$170.00**
- Partial accept ($450/50): 50 + 45 + 20 + 100 = **$215.00**

### 7. Resubmit — resubmission_required | denied | partially_accepted → resubmitted
`POST /api/v1/insurance/claims/{uuid}/resubmit`
- Locks the parent (row lock), asserts transition.
- Creates a **child claim**: same invoice/patient/policy/plan/payer,
  new `claim_number`, `version = parent.version + 1`,
  `parent_claim_uuid` = parent's uuid, status `draft`.
- Lines carry forward only the denied / partially-accepted amounts; the
  child's `submitted_amount` = sum of carried amounts.
- Parent becomes terminal `resubmitted`. Chain: `v1 → v2 → …`.

### 8. Payment — accepted/partially_accepted → paid/partially_paid
Achieved through remittance application (`docs/api/remittances.md`). The
claim's `total_paid` accumulates; status becomes `paid` when
`total_paid ≥ total_approved`.

### 9. Close — paid → closed
`POST /api/v1/insurance/claims/{uuid}/close` — sets `closed_at`. A closed
claim can never be paid or modified.

### 10. Cancel — draft/ready → cancelled
`POST /api/v1/insurance/claims/{uuid}/cancel` — only pre-submission states.

## Immutability evidence

- `insurance_claim_submissions` is append-only (no update/delete paths).
- Every attempt stores `payload_checksum` (SHA-256) enabling verification
  that a submitted payload was never altered.
- The state machine allows no backward transitions, and every action locks
  the row (`lockForUpdate`) inside a transaction before changing it.

## Relations

- `patient_id` → patient; `invoice_id` → invoice; `patient_policy_id` →
  policy; `plan_id`/`payer_id` denormalized for reporting; `encounter_id`,
  `pre_authorization_id` optional clinical context.
- Lines (`insurance_claim_lines`) → invoice items; submissions
  (`insurance_claim_submissions`) → attempts; remittance lines →
  payments received.
- Audit events (`claim.validated`, `claim.submitted`, `claim.acknowledged`,
  `claim.adjudicated`, `claim.resubmitted`, `claim.closed`,
  `claim.cancelled`) carry only non-sensitive metadata.
