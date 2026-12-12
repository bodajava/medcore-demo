# EMR Encounters & Clinical Data Database Schema

## Overview
This document specifies the database tables, relationships, indexes, constraints, and multi-tenant scoping for the Phase 2-H EMR core: clinical encounters (SOAP), vitals, diagnoses, procedures, patient allergies, chronic conditions, and the medical timeline.

All tables are company-scoped. Cross-tenant access is impossible at the query layer: every read filters by the active `company_id` resolved from the tenant context.

---

## 1. Table Architecture & Relationships

### `encounters`
- `id` (BigInt Primary Key, Auto Increment)
- `uuid` (UUID Unique)
- `company_id` (BigInt Foreign Key -> `companies.id`, Cascade Delete)
- `branch_id` (BigInt Nullable Foreign Key -> `branches.id`, Null On Delete)
- `patient_id` (BigInt Foreign Key -> `patients.id`, Cascade Delete)
- `doctor_id` (BigInt Nullable Foreign Key -> `doctors.id`, Null On Delete)
- `appointment_id` (BigInt Nullable Foreign Key -> `appointments.id`, Null On Delete)
- `admission_id` (BigInt Nullable Foreign Key -> `admissions.id`, Null On Delete)
- `encounter_number` (VarChar, e.g. `ENC-00000001`) — generated per company as `ENC-` + `max(id) + 1` under a `lockForUpdate` on the company row
- `type` (VarChar) — Enum `EncounterType`: `outpatient`, `inpatient`, `emergency`, `follow-up`, `telemedicine`, `procedure`, `home-visit`
- `status` (VarChar, default `'draft'`) — Enum `EncounterStatus`: `draft`, `in_progress`, `signed`, `cancelled`
- `chief_complaint`, `history_of_present_illness`, `examination_summary`, `assessment`, `plan` (Text Nullable) — the SOAP note
- `started_at` (Timestamp) — when the clinical encounter started
- `ended_at` (Timestamp Nullable) — set when signed
- `signed_at` (Timestamp Nullable), `signed_by` (BigInt Nullable Foreign Key -> `users.id`, Null On Delete)
- `version` (Unsigned Integer, default 1) — incremented on each amendment
- `amended_from_id` (BigInt Nullable Self Foreign Key, migration `000107`) — points to the previous version row
- `created_by` (BigInt Foreign Key -> `users.id`, Cascade Delete), `updated_by` (BigInt Nullable Foreign Key -> `users.id`, Null On Delete)
- `timestamps`, `deleted_at` (Soft Deletes)

**Indexes & Constraints**
- UNIQUE `(company_id, encounter_number, version)` (migration `000108` replaces the original company+number unique so amendments may share the number)
- INDEX `(company_id, patient_id, started_at)`, `(company_id, branch_id, status)`, `(patient_id, status)`

**Lifecycle rules** (enforced in `SignEncounterAction`, `AmendEncounterAction`, `CancelEncounterAction`):
- Draft / in-progress rows are editable.
- Only `signed` encounters may be amended. Amending locks the original (status stays `signed`), creates a new row with `version + 1`, the same `encounter_number`, `amended_from_id` = original, and copies vitals/diagnoses/procedures.
- Only non-terminal encounters (draft / in-progress / signed) may be cancelled; cancelled rows can never be signed.

### `encounter_vitals`
- `id`, `encounter_id` (Foreign Key -> `encounters.id`, Cascade Delete)
- `temperature` (Decimal 4,1 Nullable), `pulse` (Unsigned SmallInt Nullable), `respiratory_rate` (Unsigned SmallInt Nullable)
- `systolic_bp`, `diastolic_bp` (Unsigned SmallInt Nullable)
- `spo2` (Unsigned TinyInt Nullable), `weight` (Decimal 5,2 Nullable), `height` (Decimal 5,2 Nullable)
- `bmi` (Decimal 4,1 Nullable) — computed as `weight / (height/100)²` when both are present
- `pain_score` (Unsigned TinyInt Nullable, 0-10), `recorded_at` (Timestamp)
- `recorded_by` (Foreign Key -> `users.id`, Cascade Delete), `source` (VarChar default `'doctor'`) — Enum `EncounterVitalsSource`
- `timestamps`
- INDEX `(encounter_id, recorded_at)`, `(encounter_id, source)`

### `encounter_diagnoses`
- `id`, `encounter_id` (Foreign Key -> `encounters.id`, Cascade Delete)
- `code` (VarChar 32 Nullable), `coding_system` (VarChar 32 Nullable, e.g. `icd-10`)
- `description` (VarChar)
- `type` (VarChar default `'provisional'`) — Enum `DiagnosisType`: `provisional`, `differential`, `final`
- `is_primary` (Boolean default false) — at most one primary per encounter (enforced by `RecordEncounterDiagnosesAction` → 409 `DiagnosisPrimaryConflictException`)
- `diagnosed_at` (Timestamp), `diagnosed_by` (Foreign Key -> `users.id`, Cascade Delete)
- `timestamps`
- INDEX `(encounter_id, type)`, `(encounter_id, is_primary)`, `(code, coding_system)`

### `encounter_procedures`
- `id`, `encounter_id` (Foreign Key -> `encounters.id`, Cascade Delete)
- `code` (VarChar 32 Nullable), `coding_system` (VarChar 32 Nullable)
- `name` (VarChar), `description` (Text Nullable)
- `performed_at` (Timestamp Nullable), `performed_by` (BigInt Nullable Foreign Key -> `users.id`, Null On Delete)
- `status` (VarChar default `'planned'`) — Enum `ProcedureStatus`: `planned`, `completed`, `cancelled`
- `timestamps`
- INDEX `(encounter_id, status)`, `(encounter_id, performed_at)`, `(code, coding_system)`

### `patient_allergies`
- `id`, `company_id` (Foreign Key -> `companies.id`, Cascade Delete), `patient_id` (Foreign Key -> `patients.id`, Cascade Delete)
- `substance` (VarChar) — case-insensitive duplicate detection per patient
- `reaction` (VarChar Nullable), `severity` (VarChar default `'mild'`) — Enum `AllergySeverity`: `mild`, `moderate`, `severe`
- `status` (VarChar default `'active'`) — Enum `AllergyStatus`: `active`, `resolved`
- `onset_date` (Date Nullable), `recorded_by` (Foreign Key -> `users.id`, Cascade Delete)
- `timestamps`, `deleted_at` (Soft Deletes)
- UNIQUE `(company_id, patient_id, substance)`; INDEX `(company_id, patient_id, status)`, `(company_id, severity)`

### `patient_chronic_conditions`
- `id`, `company_id` (Foreign Key -> `companies.id`, Cascade Delete), `patient_id` (Foreign Key -> `patients.id`, Cascade Delete)
- `code` (VarChar 32 Nullable), `coding_system` (VarChar 32 Nullable)
- `name` (VarChar) — case-insensitive duplicate detection per patient
- `diagnosed_on` (Date Nullable), `status` (VarChar default `'active'`) — Enum `ChronicConditionStatus`: `active`, `resolved`
- `notes` (Text Nullable), `recorded_by` (Foreign Key -> `users.id`, Cascade Delete)
- `timestamps`, `deleted_at` (Soft Deletes)
- UNIQUE `(company_id, patient_id, name)`; INDEX `(company_id, patient_id, status)`, `(code, coding_system)`

---

## 2. Amendment Chain Example

```
encounters
 id | encounter_number | version | amended_from_id | status  | plan
 1  | ENC-00000001     | 1       | NULL            | signed  | amlodipine 5mg
 2  | ENC-00000001     | 2       | 1               | signed  | amlodipine 10mg
 3  | ENC-00000002     | 1       | NULL            | cancelled| —
```

Rows 1 and 2 share `encounter_number` but differ in `version` (allowed by the composite unique). Vitals/diagnoses/procedures of the signed original are copied to the new version; the new version holds the corrected SOAP. The patient timeline renders the full chain.

---

## 3. Multi-Tenancy & Audit

- Every query filters by the tenant-context `company_id`; `Patient::where('uuid', …)->where('company_id', $companyId)` lookups 404 for cross-tenant resources (codebase convention via `firstOrFail`).
- Domain actions re-validate tenant/patient ownership and throw `EncounterTenantMismatchException` (403) / `EncounterPatientMismatchException` (422) as a defense-in-depth layer.
- Clinical write events (`EncounterCreated`, `EncounterSigned`, `EncounterAmended`, `EncounterCancelled`, `PatientAllergyChanged`, `PatientConditionChanged`) are written to `audit_logs` by `EmrAuditListener` with actions `emr.*`. Metadata contains only non-clinical identifiers (encounter number, version, previous version) — free-text SOAP and other PHI are never logged.

---

## 4. Migrations

| Migration | Purpose |
| --- | --- |
| `2026_08_02_000100_create_encounters_table` | Encounters table + original `unique(company_id, encounter_number)` |
| `2026_08_02_000101_create_encounter_vitals_table` | Vitals |
| `2026_08_02_000102_create_encounter_diagnoses_table` | Diagnoses |
| `2026_08_02_000103_create_encounter_procedures_table` | Procedures |
| `2026_08_02_000104_create_patient_allergies_table` | Allergies |
| `2026_08_02_000105_create_patient_chronic_conditions_table` | Chronic conditions |
| `2026_08_02_000106_seed_emr_permissions` | 12 EMR permission codes attached to system admin roles; rollback-safe via `emr_permission_ids` tracking table |
| `2026_08_02_000107_add_amended_from_to_encounters_table` | `amended_from_id` self-FK |
| `2026_08_02_000108_make_encounter_number_unique_per_version` | Composite unique `(company_id, encounter_number, version)` |
