# Nursing Documentation API Specification

## Endpoints

### 1. Record Vitals
- **URL**: `POST /api/v1/admissions/{uuid}/vitals`
- **Body**:
```json
{
  "temperature": 37.5,
  "pulse": 82,
  "respiratory_rate": 18,
  "systolic_bp": 122,
  "diastolic_bp": 80,
  "oxygen_saturation": 98,
  "blood_glucose": 110,
  "pain_score": 2,
  "notes": "Patient resting comfortably."
}
```
- **Responses**:
  - `201 Created`: Vitals record appended to admission.
  - `422 Unprocessable Entity`: Code `ADMISSION_NOT_ACTIVE` if admission status is `discharged` or `cancelled`.

### 2. Create Nursing Note
- **URL**: `POST /api/v1/admissions/{uuid}/nursing-notes`
- **Body**:
```json
{
  "note_type": "shift_summary",
  "content": "Patient completed morning medication without complaints. Dressing changed."
}
```
- **Responses**:
  - `201 Created`: Note recorded with logged-in user as author.
  - `422 Unprocessable Entity`: Code `ADMISSION_NOT_ACTIVE` if admission is inactive.

### 3. Create Care Plan
- **URL**: `POST /api/v1/admissions/{uuid}/care-plans`
- **Body**:
```json
{
  "title": "Post-Op Wound Management",
  "diagnosis_or_problem": "Surgical incision infection risk",
  "goal": "Keep wound clean and dry, zero signs of infection",
  "interventions": "Inspect wound every 4 hours, change dressing daily under sterile technique"
}
```
- **Responses**:
  - `201 Created`: Care plan initialized with `active` status.

### 4. Complete Care Plan
- **URL**: `POST /api/v1/care-plans/{uuid}/complete`
- **Body**:
```json
{
  "evaluation_notes": "Wound healed well. Sutures removed."
}
```
- **Responses**:
  - `200 OK`: Care plan status updated to `completed`.
