# Insurance Claims API

## State Machine

```
draft ──────────────────► ready ──► submitted ──► acknowledged ──► under_review
  │                        │                                            │
  └──── cancelled          └──── cancelled                    accepted │
                                                       ┌─ accepted ◄──┘
                                                       ├─ partially_accepted ◄──┘
                                                       ├─ denied ◄──┘
                                                       └─ resubmission_required ◄──┘

accepted | partially_accepted ──► paid | partially_paid ──► paid ──► closed
denied | partially_accepted ──► resubmission_required ──► resubmitted (terminal)
```

- Terminal states: `closed`, `cancelled`, `resubmitted`.
- All transitions are validated by `InsuranceClaimStateMachine`; invalid
  transitions → `INSURANCE_INVALID_CLAIM_TRANSITION` (409).
- **Immutability**: once `submitted`, a claim cannot be mutated or
  transitioned backwards; attempts → `INSURANCE_CLAIM_IMMUTABLE` (409).
  The `insurance_claim_submissions` table is append-only.
- Legacy Phase 2-B statuses (`approved`/`rejected`) are not part of this
  machine and remain untouched on legacy claims.

## Claim creation

### Create claim from invoice
`POST /api/v1/insurance/claims/from-invoice/{invoiceUuid}` · `insurance-claims.create`

```json
{
  "encounter_uuid": null,
  "pre_authorization_uuid": "…",
  "claim_type": "professional"
}
```

Rules (`CreateClaimFromInvoiceAction`):
- The invoice must belong to the active company (`INSURANCE_CROSS_TENANT_REFERENCE` 403).
- The invoice must be **issued** and have a balance.
- One **active** claim per invoice: if a non-terminal claim exists for the
  invoice → `INSURANCE_DUPLICATE_ACTIVE_CLAIM` (409).
- If the patient has a primary active policy, it is attached as
  `patient_policy_id` with its `plan_id`/`payer_id`; otherwise `null`.
- Claim lines are copied from the invoice's **unpaid** items
  (`service_code` from the invoice item code or `CONSULT`, `quantity`,
  `unit_price`, `claimed_amount = quantity × unit_price`).
- Totals: `total_claimed` = sum of lines = `submitted_amount`.

Response `201` (abridged):
```json
{
  "uuid": "a3df1543-92d3-437e-9749-790398bdc73b",
  "claim_number": "CLM-000001",
  "status": "draft",
  "claim_type": "professional",
  "patient_name": "E2E Insurance Patient",
  "invoice_number": "INV-000015",
  "total_claimed": "500.00",
  "version": 1,
  "parent_claim_uuid": null,
  "lines": [
    {
      "uuid": "…",
      "service_code": "CONSULT",
      "description": "…",
      "quantity": "1",
      "unit_price": "500.00",
      "claimed_amount": "500.00",
      "status": "pending"
    }
  ]
}
```

## List / Show

- `GET /api/v1/insurance/claims` · `insurance-claims.view`
  Query params: `status`, `patient_uuid`, `payer_uuid`, `search`
  (claim number / patient / payer), `page`.
- `GET /api/v1/insurance/claims/{uuid}` · `insurance-claims.view`
  Includes `lines` and `submissions` when loaded.

## Lifecycle actions (all `POST`, permission `insurance-claims.submit` unless noted)

### Validate — `draft → ready`
`POST /api/v1/insurance/claims/{uuid}/validate`
- Requires a primary active policy and plan (`INSURANCE_POLICY_NOT_ACTIVE` 409).
- Requires a recent eligibility check for the policy; a stale or missing
  check → `INSURANCE_ELIGIBILITY_EXPIRED` (409).
- Requires an approved pre-authorization when the plan
  `requires_pre_authorization` and the service requires one
  (`INSURANCE_PREAUTH_UNAVAILABLE` 422).

### Submit — `ready → submitted`
`POST /api/v1/insurance/claims/{uuid}/submit`
- Builds the claim payload (`ClaimPayloadService`), computes the SHA-256
  `payload_checksum`, and records an immutable submission attempt
  (`attempt_number` incremented per claim, `submission_channel: manual`).
- The manual gateway returns `awaiting_acknowledgment`; no external
  transport exists (EDI/X12 and clearinghouse are deferred).
- From this point the claim is immutable.

### Acknowledge — `submitted → acknowledged`
`POST /api/v1/insurance/claims/{uuid}/acknowledge`

### Adjudicate — `under_review → accepted | partially_accepted | denied | resubmission_required`
`POST /api/v1/insurance/claims/{uuid}/adjudicate` · `insurance-claims.adjudicate`

```json
{
  "decision": "partially_accepted",
  "lines": [
    {
      "line_uuid": "…",
      "approved_amount": 450,
      "denied_amount": 50,
      "denial_code": "CO-42",
      "denial_reason": "Service not covered"
    }
  ]
}
```
Rules (`AdjudicateInsuranceClaimAction`, runs in a transaction with
`lockForUpdate`):
- Only claims in `under_review` can be adjudicated (409 otherwise).
- Every `line_uuid` must belong to the claim (409).
- Amounts cannot be negative; per line
  `approved_amount + denied_amount ≤ claimed_amount`; per claim
  `total_approved + total_denied ≤ total_claimed` →
  `INSURANCE_CLAIM_LINE_TOTALS` / `INSURANCE_CLAIM_TOTALS_MISMATCH` (422).
- Claim status from line totals: all approved → `accepted`; all denied →
  `denied`; mixed → `partially_accepted`. `decision: resubmission_required`
  forces `resubmission_required`.
- `patient_responsibility` is computed server-side
  (`InsurancePatientResponsibilityService`): denied amount + co-insurance on
  approved services (100 − coverage%) + copay + remaining annual deductible,
  capped at `total_claimed`, never negative.
- Updates `total_approved`, `total_denied`, `patient_responsibility`,
  `adjudicated_at`, `processed_at` (+ legacy `approved_amount`,
  `rejected_amount` mirrors).

### Resubmit — `denied | partially_accepted | resubmission_required → resubmitted`
`POST /api/v1/insurance/claims/{uuid}/resubmit` · `insurance-claims.resubmit`
- Locks the parent; creates a child claim (`draft`) with:
  - same patient/invoice/payer/plan/policy/encounter/preauth,
  - new `claim_number`, `version = parent.version + 1`,
    `parent_claim_uuid = parent.uuid`,
  - lines carrying forward only the denied / partially-accepted amounts
    (approved lines are not re-claimed),
  - `submitted_amount`/`total_claimed` = sum of carried-forward amounts.
- Parent becomes terminal (`resubmitted`) — the chain is immutable.
- Response includes the new child claim.

### Close — `paid → closed`
`POST /api/v1/insurance/claims/{uuid}/close` · `insurance-claims.adjudicate`
- Only fully `paid` claims close; sets `closed_at`.

### Cancel — `draft | ready → cancelled`
`POST /api/v1/insurance/claims/{uuid}/cancel` · `insurance-claims.create`

## Dashboard

`GET /api/v1/insurance/dashboard` — see `docs/api/insurance.md` §6.

## Submissions

Each `POST …/submit` appends a row to `insurance_claim_submissions`
(append-only). Response of `GET /claims/{uuid}` includes
`submissions[].attempt_number`, `submitted_at`, `submission_channel`,
`payload_checksum`, `response_status`, `response_code`.

## Validation & error summary

| Failure | Code | HTTP |
|---|---|---|
| Invalid transition | `INSURANCE_INVALID_CLAIM_TRANSITION` | 409 |
| Mutation after submit | `INSURANCE_CLAIM_IMMUTABLE` | 409 |
| Duplicate active claim for invoice | `INSURANCE_DUPLICATE_ACTIVE_CLAIM` | 409 |
| Claim totals exceed line/claim claimed | `INSURANCE_CLAIM_LINE_TOTALS` / `INSURANCE_CLAIM_TOTALS_MISMATCH` | 422 |
| Cross-company reference | `INSURANCE_CROSS_TENANT_REFERENCE` | 403 |
| Stale/missing eligibility | `INSURANCE_ELIGIBILITY_EXPIRED` | 409 |
| Missing required pre-auth | `INSURANCE_PREAUTH_UNAVAILABLE` | 422 |
| Policy not active | `INSURANCE_POLICY_NOT_ACTIVE` | 409 |
| Gateway not configured | `INSURANCE_GATEWAY_NOT_CONFIGURED` | 503 |
