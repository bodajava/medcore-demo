# Clinical Data & Logging Policy

## Scope
This document covers how the EMR core (encounters, vitals, diagnoses, procedures, allergies, chronic conditions, timeline) handles PHI and audit logging.

## Core Principle
Clinical narrative (SOAP free text) and patient-identifying details are **never** written to log files, audit metadata, or the patient timeline payloads.

## Audit Logging (`audit_logs`)
Clinical write operations emit domain events handled by `EmrAuditListener`:

| Event | Action | Metadata (allowed) |
| --- | --- | --- |
| `EncounterCreated` | `emr.encounter_created` | `encounter_number` |
| `EncounterSigned` | `emr.encounter_signed` | `encounter_number`, `version` |
| `EncounterAmended` | `emr.encounter_amended` | `encounter_number`, `version`, `previous_version` |
| `EncounterCancelled` | `emr.encounter_cancelled` | `encounter_number` |
| `PatientAllergyChanged` | `emr.allergy_created` / `emr.allergy_updated` | allergy id + patient id |
| `PatientConditionChanged` | `emr.condition_created` / `emr.condition_updated` | condition id + patient id |

- Metadata is assembled explicitly by the listener — free-text fields (`chief_complaint`, `history_of_present_illness`, `examination_summary`, `assessment`, `plan`) are excluded by design and verified by test `test_lifecycle_is_audited_without_clinical_narrative`.
- `audit_logs` rows carry `company_id` + `user_id` for tenant-scoped forensics.

## Timeline Payloads
`PatientTimelineService` returns typed, display-only events. `metadata` for encounters contains `encounter_number`, `status`, `doctor_name` — no SOAP text. The timeline is a read-only projection; PHI lives only in the source tables.

## Transport & Storage
- API responses are JSON over the authenticated BFF; no plaintext logging of request bodies.
- Vitals/diagnoses/procedures are stored in their own tables with tight numeric validation (`StoreEncounterVitalRequest` ranges) to reject garbage input early.

## Tenant Isolation
- Every EMR query filters by the tenant-context `company_id`; cross-tenant lookups 404, and domain actions re-validate ownership (403/422) before mutating.
- Audit rows inherit `company_id`, so a tenant can only ever see its own clinical events.

## Testing
The isolated backend suite (`tests/Feature/EMR/*`) asserts the audit-metadata constraints, tenant scoping (both directions), and immutability rules. Frontend vitest covers payload contracts; the real-stack E2E run verifies the full lifecycle against the running services.
