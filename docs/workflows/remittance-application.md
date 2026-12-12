# Remittance Application

## Overview

A remittance is a payer's payment advice. Application turns it into
insurance payments on the underlying invoices, advances claim statuses, and
flows through the existing payment → journal pipeline. Reversal rolls the
whole thing back.

This flow is manual in Phase 2-I. EDI 835 parsing and clearinghouse import
are deferred.

## Steps

### 1. Record the remittance
`POST /api/v1/insurance/remittances`
- `payer_uuid` (company-scoped), `received_at` (open accounting period),
  `total_amount` (positive), optional `reference`.
- Starts as `received` with `unapplied_amount = total_amount`.
- `remittance_number` auto-generated, unique per company.

### 2. Apply payment lines
`POST /api/v1/insurance/remittances/{uuid}/apply`

Request (per line): `claim_uuid`, optional `claim_line_uuid`, `paid_amount`,
`adjustment_amount`, `patient_responsibility`, `adjustment_code`,
`adjustment_reason`.

**Validation happens before any write**, inside one transaction with the
remittance row locked:

1. Remittance status must be `received` or `partially_applied`.
2. Each claim must belong to the remittance's company.
3. Each claim must be adjudicated (`accepted`, `partially_accepted`,
   `partially_paid`, `paid`).
4. `paid + adjustment + responsibility ≤ claim.total_approved`.
5. Cumulative paid across all remittances `≤ total_approved`.
6. Applied total `≤ remittance.unapplied_amount`.
7. Claim not already applied in this remittance (unique
   `(remittance_id, insurance_claim_id)`).
8. `received_at` in an open accounting period.

Violations: `INSURANCE_REMITTANCE_ALREADY_APPLIED`,
`INSURANCE_REMITTANCE_OVERAPPLICATION`,
`INSURANCE_INVALID_REMITTANCE_TRANSITION` (409),
`INSURANCE_CROSS_TENANT_REFERENCE` (403), `ACCOUNTING_PERIOD_CLOSED` (409).

### 3. Effects per line
- `insurance_remittance_lines` row created (paid/adjustment/responsibility
  breakdown, adjustment code/reason).
- Claim `total_paid += paid_amount`; status → `paid` when
  `total_paid ≥ total_approved − 0.009`, else `partially_paid`. Approved
  claim lines flip to `paid` on full payment.
- Remittance `unapplied_amount -= paid_amount`; status → `applied` (zero
  remainder) or `partially_applied`.

> **One claim per remittance (verified E2E)**: the unique key
> `(remittance_id, insurance_claim_id)` means a claim's lines can be applied
> only **once within a single remittance batch**. Applying two lines of the
> same claim in one request is rejected with
> `INSURANCE_REMITTANCE_ALREADY_APPLIED` (409) and the whole batch rolls
> back. To pay multiple lines of one claim, split the application across
> separate remittances.

### 4. Accounting integration
- One payment per touched invoice via `RecordPaymentAction`:
  `payment_method = insurance`, reference `REM:<remittance_number>`.
- The existing `PaymentCompleted` → journal pipeline posts the entry; every
  entry is balanced (zero-sum) by construction.
- **If the company has no chart of accounts** (or the cash/AR codes are
  inactive), the auto-post is skipped and an
  `accounting.auto_post_skipped` audit record is written — payments and
  claim totals are still correct; the journal simply is not posted.
- **Example**: claim INV $500, approved $450, remittance pays $360 →
  invoice receives a $360 insurance payment; the claim's remaining
  responsibility ($90) stays on the invoice; journal balance remains zero.

### 5. Balances
- `remittance.unapplied_amount`: remaining unapplied (check before the next
  apply).
- `claim.total_paid` vs `total_approved`: remaining payer balance.
- Invoice balance = issued total − all payments (insurance or otherwise).

## Reversal

`POST /api/v1/insurance/remittances/{uuid}/reverse`
- Only `received`/`partially_applied` remittances reverse.
- Refunds the recorded insurance payments (refund entries through the same
  pipeline), restores each claim's `total_paid` and status (back to
  `accepted`/`partially_accepted`; `paid` status is recomputed from restored
  totals), and marks the remittance `reversed`.
- Refused for closed claims or closed accounting periods.

## Idempotency & duplicate prevention

- Unique `(remittance_id, insurance_claim_id)` blocks re-application within
  the same remittance (`INSURANCE_REMITTANCE_ALREADY_APPLIED`).
- Row locks (`lockForUpdate`) on remittance + claim serialise concurrent
  applications; the second transaction re-validates cumulative totals and
  fails with `INSURANCE_REMITTANCE_OVERAPPLICATION` rather than overpaying.
