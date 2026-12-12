# Encounter Lifecycle & State Machine

## Overview
A clinical encounter progresses through a strict state machine. Transitions are executed by dedicated actions in `app/Actions/EMR` and invalid transitions are rejected with `409 Conflict` (`ENCOUNTER_INVALID_TRANSITION`).

## State Machine

```
                ┌────────────────────────────────────────────┐
                ▼                                            │
  ┌─────────┐        ┌─────────────┐     sign     ┌────────┐ │ amend
  │  draft  │ ─────▶ │ in_progress │ ───────────▶ │ signed │─┘────▶ new version (signed)
  └─────────┘        └─────────────┘              └────────┘
      │  │                │  │                       │
      │  │                │  └──────────────┐        │
      │  │                ▼                 ▼        │
      │  └────────────▶ ┌──────────┐   ┌─────────┐   │
      │                 │ cancelled│   │ (ended) │───┘
      └────────────────▶└──────────┘
```

- **draft → in_progress / in_progress → draft**: free editing of the SOAP note.
- **draft/in_progress → signed**: `SignEncounterAction` records `signed_at`, `signed_by`, `ended_at`. The record becomes immutable.
- **signed → signed (v2)**: `AmendEncounterAction` creates a new row: same `encounter_number`, `version + 1`, `amended_from_id` = original, SOAP replaced, vitals/diagnoses/procedures copied from the original. The original remains `signed` and is never mutated.
- **draft/in_progress/signed → cancelled**: `CancelEncounterAction` requires a reason. Cancelled encounters can never be signed or amended.

## Numbering
- Assigned on create: `ENC-` + `max(id) + 1`, computed inside a DB transaction with `lockForUpdate` on the company row to prevent races.
- Amendments reuse the parent's number, so a number identifies an encounter **series**; `version` distinguishes revisions. A new encounter created after an amendment continues the numeric sequence (gaps are expected and harmless).
- Uniqueness: `unique(company_id, encounter_number, version)`.

## Concurrency & Safety
- `UpdateEncounterAction` rejects stale writes (`ENCOUNTER_CONCURRENT_MODIFICATION`, 409) using `updated_at` comparison.
- Cross-tenant references (doctor, appointment, admission) are resolved at the controller with `valueOrFail` (404); action-level checks throw `EncounterTenantMismatchException` (403) / `EncounterPatientMismatchException` (422) as defense in depth.
- All mutations run in DB transactions; child records (vitals/diagnoses/procedures) are scoped to the encounter.

## Audit
Each transition emits a domain event (`EncounterCreated`, `EncounterSigned`, `EncounterAmended`, `EncounterCancelled`) handled by `EmrAuditListener`, which writes `emr.encounter_*` rows to `audit_logs`. Metadata is limited to `encounter_number`, `version`, `previous_version` — never SOAP narrative.

## API Surface
`POST /api/v1/encounters/{uuid}/sign`, `/amend`, `/cancel` (see `docs/api/encounters.md`). Frontend actions: `useSignEncounter`, `useAmendEncounter`, `useCancelEncounter` with confirmation dialogs (`encounters-tab.tsx`) and the amend flow in `encounter-workflow-dialog.tsx`.
