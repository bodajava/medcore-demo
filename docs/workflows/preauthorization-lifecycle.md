# Pre-Authorization Lifecycle

## Purpose

A pre-authorization (prior approval) confirms a payer's commitment to cover a
service before it is rendered. It is required by plans with
`requires_pre_authorization = true` and by services flagged for preauth
gating. Claims referencing services that need preauth without a valid,
approved authorization fail validation with `INSURANCE_PREAUTH_UNAVAILABLE`.

## State machine

```
draft ──► submitted ──► pending ──► approved
                              ├────► partially_approved
                              └────► denied
draft | submitted | pending ──► cancelled
approved | partially_approved ──► expired
```

- `denied`, `expired`, `cancelled` are terminal.
- All transitions enforced by `PreAuthorizationStateMachine` →
  `INSURANCE_INVALID_PREAUTH_TRANSITION` (409).

## Steps

### 1. Create (draft)
`POST /api/v1/insurance/pre-authorizations` (`pre-authorizations.create`)
with `patient_uuid`, `patient_insurance_policy_uuid`, `service_type`,
`requested_amount`. The policy must be active and belong to the patient's
company.

### 2. Submit (submitted)
`POST /api/v1/insurance/pre-authorizations/{uuid}/submit`
The manual gateway assigns `authorization_number` (`PA-EXT-<seq>`) — stored
**encrypted**, exposed only as `masked_authorization_number`. This simulates
the payer's intake step; EDI/X12 or clearinghouse transport is deferred.

### 3. Acknowledge → pending
The gateway result moves the record to `pending` (awaiting payer decision).

### 4. Decide
`POST /api/v1/insurance/pre-authorizations/{uuid}/decision`
(`pre-authorizations.decide`):

```json
{
  "decision": "approved",
  "approved_amount": 800,
  "valid_from": "2026-08-03",
  "valid_to": "2026-11-03"
}
```

- `approved`: full `approved_amount`.
- `partially_approved`: partial `approved_amount`.
- `denied`: sets `denial_code` / `denial_reason`; `approved_amount` may be 0.
- Sets `responded_at`; approved cases set the validity window
  `valid_from`/`valid_to`.

### 5. Expiry
Approvals are bounded by `valid_from`/`valid_to`. An approval outside its
validity window is treated as expired — claims can no longer reference it
(`INSURANCE_PREAUTH_UNAVAILABLE`).

### 6. Cancel
`POST /api/v1/insurance/pre-authorizations/{uuid}/cancel` — allowed from
`draft`, `submitted`, `pending`.

## Relations

- Belongs to a `patient_insurance_policy` (which is company-scoped).
- A claim can reference a pre-authorization via `pre_authorization_id`; the
  reference is validated for company + state during claim validation.
- Lifecycle events are recorded in `audit_logs` with non-sensitive metadata
  (numbers only, never member/policy identifiers).
