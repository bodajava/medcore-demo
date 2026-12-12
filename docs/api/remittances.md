# Remittances API

## Overview

A remittance (ERA/remittance advice) is a payer payment batch. The Phase 2-I
flow supports manual remittances only — EDI 835 / clearinghouse import is
deferred and does not exist.

## State Machine

```
received ──► partially_applied ──► applied
   │               │
   └───────────────┴───────────────► reversed
```

- `received`: recorded, nothing applied (`unapplied_amount == total_amount`).
- `partially_applied`: some lines applied, `unapplied_amount > 0`.
- `applied`: `unapplied_amount == 0`.
- `reversed`: created via `reverse` (terminal).

## Record remittance

`POST /api/v1/insurance/remittances` · `insurance-remittances.manage`

```json
{
  "payer_uuid": "1281d53b-f031-4ec2-8d2c-aa7e09719a87",
  "received_at": "2026-08-03T12:00:00+00:00",
  "total_amount": 360,
  "reference": "CHECK-2049"
}
```

- `payer_uuid` must belong to the active company (`INSURANCE_CROSS_TENANT_REFERENCE` 403).
- `received_at` defaults to now; must fall in an **open** accounting period
  (`ACCOUNTING_PERIOD_CLOSED` 409).
- `remittance_number` auto-generated (unique per company).
- Response `201`:
```json
{
  "uuid": "…",
  "remittance_number": "REM-000001",
  "payer_name": "E2E Health Insurance",
  "received_at": "2026-08-03T12:00:00+00:00",
  "total_amount": "360.00",
  "unapplied_amount": "360.00",
  "status": "received",
  "reference": "CHECK-2049"
}
```

## Apply remittance

`POST /api/v1/insurance/remittances/{uuid}/apply` · `insurance-remittances.manage`

```json
{
  "lines": [
    {
      "claim_uuid": "a3df1543-92d3-437e-9749-790398bdc73b",
      "claim_line_uuid": "…",
      "paid_amount": 360,
      "adjustment_amount": 0,
      "patient_responsibility": 90,
      "adjustment_code": "CO-45",
      "adjustment_reason": "Contractual adjustment"
    }
  ]
}
```

Guards (all inside one `DB::transaction`, remittance locked
`lockForUpdate`; validated in `ApplyRemittanceAction.resolveLines` **before**
any write):

| Failure | Code | HTTP |
|---|---|---|
| Remittance not `received`/`partially_applied` | `INSURANCE_INVALID_REMITTANCE_TRANSITION` | 409 |
| Claim not in same company | `INSURANCE_CROSS_TENANT_REFERENCE` | 403 |
| Claim not adjudicated (`accepted`/`partially_accepted`/`partially_paid`/`paid`) | `INSURANCE_INVALID_REMITTANCE_TRANSITION` | 409 |
| `paid + adjustment + responsibility > total_approved` | `INSURANCE_REMITTANCE_OVERAPPLICATION` | 409 |
| Cumulative paid across remittances `> total_approved` | `INSURANCE_REMITTANCE_OVERAPPLICATION` | 409 |
| Applied total `> unapplied_amount` | `INSURANCE_REMITTANCE_OVERAPPLICATION` | 409 |
| Claim already in this remittance | `INSURANCE_REMITTANCE_ALREADY_APPLIED` | 409 |
| `received_at` in closed accounting period | `ACCOUNTING_PERIOD_CLOSED` | 409 |

Effects per line:
- Remittance line row created (`unique (remittance_id, insurance_claim_id)`
  prevents double-application).
- Claim: `total_paid += paid_amount`; status → `paid` when
  `total_paid >= total_approved` (within 0.009), else `partially_paid`
  (state machine asserted); approved claim lines marked `paid` on full payment.
- Remittance: `unapplied_amount -= paid`; status → `applied` / `partially_applied`.

**Accounting integration**: one payment is recorded per touched invoice via
`RecordPaymentAction` (`PaymentMethod::insurance`, reference
`REM:<remittance_number>`), reusing the existing payment → journal pipeline.
Journal entries are zero-sum by construction.

## Reverse remittance

`POST /api/v1/insurance/remittances/{uuid}/reverse` · `insurance-remittances.manage`

- Only `received` / `partially_applied` remittances can be reversed
  (409 `INSURANCE_INVALID_REMITTANCE_TRANSITION`).
- Refunds the recorded insurance payments (same pipeline, refund entries),
  restores claim `total_paid` and status (moving back through
  `paid`/`partially_paid` to `accepted`/`partially_accepted`), and marks the
  remittance `reversed`.
- Reversal is rejected if a claim is `closed` or the accounting period is
  closed (`ACCOUNTING_PERIOD_CLOSED` 409).

## List / Show

- `GET /api/v1/insurance/remittances` · `insurance-remittances.view`
  Query params: `payer_uuid`, `status`, `page`.
- `GET /api/v1/insurance/remittances/{uuid}` · `insurance-remittances.view`
  Includes `lines` (each with `claim_uuid`, `claim_number`,
  `claim_line_uuid`, `paid_amount`, `adjustment_amount`,
  `patient_responsibility`, `adjustment_code`, `adjustment_reason`).

## Dashboard & balances

- `unapplied_amount` on the remittance and `total_paid` on the claim are the
  source of truth for remaining balances; the dashboard aggregates
  `paid_amount` / outstanding claims (`docs/api/insurance.md` §6).
