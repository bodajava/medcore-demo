# Admissions API Specification

## Endpoints

### 1. List Admissions
- **URL**: `GET /api/v1/admissions`
- **Headers**: `Authorization: Bearer <sanctum_token>`, `X-Company-ID: <id>`, `X-Branch-ID: <id>`
- **Query Params**: `status` (admitted|transferred|discharged|cancelled), `patient_id`
- **Response**: `200 OK`
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "uuid": "9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d",
      "admission_number": "ADM-883A92B1",
      "patient_id": 10,
      "patient_name": "Sarah Johnson",
      "status": "admitted",
      "admitted_at": "2026-08-01T08:00:00Z",
      "active_bed_assignment": {
        "bed": {
          "code": "BED-101A",
          "room_name": "Room 101"
        }
      }
    }
  ]
}
```

### 2. Create Admission (Admit Patient)
- **URL**: `POST /api/v1/admissions`
- **Body**:
```json
{
  "patient_id": 10,
  "bed_id": 5,
  "attending_doctor_id": 2,
  "source": "emergency",
  "admission_type": "inpatient",
  "priority": "routine",
  "reason": "Severe acute respiratory distress"
}
```
- **Responses**:
  - `201 Created`: Admission created and bed status updated to `occupied`.
  - `409 Conflict`: Code `PATIENT_ALREADY_ADMITTED` if patient has active admission.
  - `422 Unprocessable Entity`: Code `BED_NOT_AVAILABLE` or `BED_CROSS_TENANT` if bed is occupied or invalid.

### 3. Transfer Patient
- **URL**: `POST /api/v1/admissions/{uuid}/transfer`
- **Body**:
```json
{
  "bed_id": 8,
  "reason": "Transferred to ICU for elevated monitoring"
}
```
- **Responses**:
  - `200 OK`: Old bed released (`status` -> `available`), new bed locked (`status` -> `occupied`).

### 4. Discharge Patient
- **URL**: `POST /api/v1/admissions/{uuid}/discharge`
- **Body**:
```json
{
  "notes": "Patient condition stabilized. Prescribed outpatient medications."
}
```
- **Responses**:
  - `200 OK`: Admission status set to `discharged`, assigned bed status reset to `available`.
