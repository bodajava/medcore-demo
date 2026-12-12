# Patient Timeline & Clinical Records API Specification

## Overview
Three resource families hang off the patient: allergies, chronic conditions, and the unified medical timeline. All are scoped to the active tenant and return 404 for cross-tenant patients.

## Allergies

### 1. List Patient Allergies
- **URL**: `GET /api/v1/patients/{patientUuid}/allergies`
- **Permission**: `patient-allergies.manage`
- **Response**: `200 OK` — ordered by `updated_at` desc
```json
{
  "success": true,
  "data": [
    {
      "id": 7,
      "substance": "Penicillin",
      "reaction": "Rash",
      "severity": "severe",
      "status": "active",
      "onset_date": "2019-04-12",
      "recorded_by": "E2E EMR User",
      "created_at": "…",
      "updated_at": "…"
    }
  ]
}
```

### 2. Record Allergy
- **URL**: `POST /api/v1/patients/{patientUuid}/allergies`
- **Permission**: `patient-allergies.manage`
- **Body**: `{ "substance", "reaction", "severity", "status", "onset_date" }`
- **Responses**:
  - `201 Created`
  - `422 Unprocessable Entity` — duplicate substance for the patient (`PATIENT_ALLERGY_DUPLICATE`); a soft-deleted record with the same substance is restored instead of re-created.

### 3. Update Allergy
- **URL**: `PUT /api/v1/patients/{patientUuid}/allergies/{allergyId}`
- **Permission**: `patient-allergies.manage`
- **Response**: `200 OK`; `404` if the allergy does not belong to the patient/company.

## Chronic Conditions

### 4. List Patient Chronic Conditions
- **URL**: `GET /api/v1/patients/{patientUuid}/conditions`
- **Permission**: `patient-conditions.manage`
- **Response**: `200 OK` — ordered by `updated_at` desc, fields: `id`, `code`, `coding_system`, `name`, `diagnosed_on`, `status`, `notes`, `recorded_by`, `created_at`, `updated_at`.

### 5. Record Chronic Condition
- **URL**: `POST /api/v1/patients/{patientUuid}/conditions`
- **Permission**: `patient-conditions.manage`
- **Body**: `{ "code", "coding_system", "name", "diagnosed_on", "status", "notes" }`
- **Responses**: `201 Created`; `422` on duplicate name (`PATIENT_CONDITION_DUPLICATE`, with restore for soft-deleted rows).

### 6. Update Chronic Condition
- **URL**: `PUT /api/v1/patients/{patientUuid}/conditions/{conditionId}`
- **Permission**: `patient-conditions.manage`
- **Response**: `200 OK`; `404` if not owned by the patient/company.

## Timeline

### 7. Patient Medical Timeline
- **URL**: `GET /api/v1/patients/{patientUuid}/timeline`
- **Permission**: `encounters.view`
- **Query Params**: `limit` (default 50, max 200)
- **Response**: `200 OK` — merged, newest-first feed of typed, display-only events
```json
{
  "success": true,
  "data": [
    {
      "id": "enc-3db6cf2c-d41a-4290-ac70-f3d5f48431fa",
      "type": "encounter",
      "title": "Encounter ENC-00000001",
      "subtitle": "outpatient · signed",
      "occurred_at": "2026-08-02T18:49:00+00:00",
      "metadata": { "encounter_number": "ENC-00000001", "status": "signed", "doctor_name": "Dr E2E Physician" }
    },
    { "id": "allergy-…", "type": "allergy", "title": "Allergy added: Penicillin", "occurred_at": "…" }
  ]
}
```
- **Event types**: `encounter`, `admission`, `appointment`, `prescription`, `lab-order`, `allergy`, `chronic-condition`. Each event carries only display-safe metadata (no SOAP narrative — PHI stays out of the timeline payloads).

## Frontend BFF
Proxied via `/api/patients/[uuid]/{allergies,conditions,timeline}`; hooks `usePatientAllergies`, `useRecordAllergy`, `useUpdateAllergy`, `usePatientConditions`, `useRecordCondition`, `useUpdateCondition`, `usePatientTimeline` in `frontend/src/hooks/use-emr-api.ts`.
