# Encounters API Specification

## Endpoints

All endpoints live under `/api/v1`, are authenticated via the Sanctum session (SPA cookie) and are scoped to the active tenant context (company). Permissions are enforced at the route level via the `permission:` middleware.

### 1. List Encounters
- **URL**: `GET /api/v1/encounters`
- **Permission**: `encounters.view`
- **Query Params**: `patient_uuid`, `status` (draft|in_progress|signed|cancelled), `type` (outpatient|inpatient|emergency|follow-up|telemedicine|procedure|home-visit), `page`
- **Response**: `200 OK`
```json
{
  "success": true,
  "data": [
    {
      "uuid": "3db6cf2c-d41a-4290-ac70-f3d5f48431fa",
      "encounter_number": "ENC-00000001",
      "patient_uuid": "87be4799-8f39-475e-91ae-6863446e0a24",
      "patient_name": "E2E Alice Patient",
      "doctor_uuid": "12d40b68-cec1-427c-9700-04ea705c2812",
      "doctor_name": "Dr E2E Physician",
      "appointment_uuid": null,
      "admission_uuid": null,
      "amended_from_uuid": null,
      "type": "outpatient",
      "status": "signed",
      "chief_complaint": "Recurrent headaches and dizziness",
      "history_of_present_illness": null,
      "examination_summary": null,
      "assessment": null,
      "plan": null,
      "started_at": "2026-08-02T18:35:34+00:00",
      "ended_at": "2026-08-02T18:49:00+00:00",
      "signed_at": "2026-08-02T18:49:00+00:00",
      "signed_by": "E2E EMR User",
      "version": 1,
      "created_at": "2026-08-02T18:35:34+00:00",
      "updated_at": "2026-08-02T18:49:00+00:00",
      "vitals": [],
      "diagnoses": [],
      "procedures": []
    }
  ],
  "meta": { "current_page": 1 }
}
```

### 2. Show Encounter
- **URL**: `GET /api/v1/encounters/{uuid}`
- **Permission**: `encounters.view`
- **Response**: `200 OK` with the encounter payload including nested `vitals`, `diagnoses`, `procedures`.

### 3. Create Encounter
- **URL**: `POST /api/v1/encounters`
- **Permission**: `encounters.create`
- **Body**:
```json
{
  "patient_uuid": "87be4799-8f39-475e-91ae-6863446e0a24",
  "doctor_uuid": "12d40b68-cec1-427c-9700-04ea705c2812",
  "appointment_uuid": null,
  "type": "outpatient",
  "status": "draft",
  "chief_complaint": "Recurrent headaches",
  "history_of_present_illness": "Two weeks, worse in the morning",
  "examination_summary": "BP elevated on repeat readings",
  "assessment": "Essential hypertension",
  "plan": "Amlodipine 5mg daily",
  "started_at": "2026-08-02T18:35:00+00:00"
}
```
- **Responses**:
  - `201 Created` — encounter with number `ENC-` + next id.
  - `403 Forbidden` — `ENCOUNTER_TENANT_MISMATCH` if the doctor/appointment/admission belongs to another company.
  - `404 Not Found` — unknown `patient_uuid` / `doctor_uuid` (cross-tenant resources).
  - `422 Unprocessable Entity` — validation failure (`status` must be `draft` or `in_progress`, `type` must be a valid enum, etc.).

### 4. Update Encounter
- **URL**: `PUT /api/v1/encounters/{uuid}`
- **Permission**: `encounters.update`
- **Body**: same fields as create (partial updates allowed for SOAP fields).
- **Responses**:
  - `200 OK`
  - `409 Conflict` — `SIGNED_ENCOUNTER_IMMUTABLE` if the encounter is already signed.
  - `409 Conflict` — `ENCOUNTER_CONCURRENT_MODIFICATION` on a stale `updated_at` (optimistic concurrency).

### 5. Sign Encounter
- **URL**: `POST /api/v1/encounters/{uuid}/sign`
- **Permission**: `encounters.sign`
- **Responses**:
  - `200 OK` — `status` becomes `signed`, `signed_at`/`signed_by`/`ended_at` recorded.
  - `409 Conflict` — `ENCOUNTER_INVALID_TRANSITION` (e.g. signing a cancelled encounter).

### 6. Amend Encounter
- **URL**: `POST /api/v1/encounters/{uuid}/amend`
- **Permission**: `encounters.amend`
- **Body**:
```json
{
  "reason": "Adjust medication dose after follow-up",
  "chief_complaint": "…",
  "history_of_present_illness": "…",
  "examination_summary": "…",
  "assessment": "…",
  "plan": "Amlodipine 10mg daily"
}
```
- **Responses**:
  - `201 Created` — new row with same `encounter_number`, `version + 1`, `amended_from_uuid` set, SOAP replaced, vitals/diagnoses/procedures copied from the signed original.
  - `409 Conflict` — `ENCOUNTER_INVALID_TRANSITION` if the source is not `signed`.

### 7. Cancel Encounter
- **URL**: `POST /api/v1/encounters/{uuid}/cancel`
- **Permission**: `encounters.cancel`
- **Body**: `{ "reason": "Patient cancelled the appointment" }`
- **Responses**:
  - `200 OK` — `status` becomes `cancelled`.
  - `409 Conflict` — `ENCOUNTER_INVALID_TRANSITION` if already cancelled.

### 8. Record Vitals
- **URL**: `POST /api/v1/encounters/{uuid}/vitals`
- **Permission**: `encounter-vitals.create`
- **Body**: `temperature`, `pulse`, `respiratory_rate`, `systolic_bp`, `diastolic_bp`, `spo2`, `weight`, `height`, `pain_score`, `recorded_at`, `source` (default `doctor`). `bmi` is computed server-side when `weight` and `height` are present.
- **Response**: `201 Created`; `422` on out-of-range values (validated ranges in `StoreEncounterVitalRequest`).

### 9. Record Diagnoses
- **URL**: `POST /api/v1/encounters/{uuid}/diagnoses`
- **Permission**: `encounter-diagnoses.create`
- **Body**: `{ "diagnoses": [ { "code", "coding_system", "description", "type", "is_primary" } ] }` (min 1 item)
- **Responses**:
  - `201 Created` — replaces the encounter's diagnosis set.
  - `409 Conflict` — `DIAGNOSIS_PRIMARY_CONFLICT` if more than one item is marked primary.

### 10. Record Procedures
- **URL**: `POST /api/v1/encounters/{uuid}/procedures`
- **Permission**: `encounter-procedures.create`
- **Body**: `{ "procedures": [ { "code", "coding_system", "name", "description", "performed_at", "status" } ] }` (min 1 item)
- **Response**: `201 Created` — replaces the encounter's procedure set.

## Error Envelope
Errors follow the platform convention:
```json
{
  "success": false,
  "data": null,
  "error": { "code": "SIGNED_ENCOUNTER_IMMUTABLE", "message": "…", "details": {} },
  "meta": { "timestamp": "…", "requestId": "…" }
}
```

## Frontend BFF
The Next.js app proxies these through `/api/encounters`, `/api/encounters/[uuid]`, and `/api/encounters/[uuid]/{sign,amend,cancel,vitals,diagnoses,procedures}`; hooks live in `frontend/src/hooks/use-emr-api.ts` with zod-validated contracts in `frontend/src/lib/contracts/emr.ts`.
