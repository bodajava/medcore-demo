# Laboratory Schema & State Machine Documentation

## Schema
- **LabTestCatalog**: Test types, specimen requirements, and pricing (`decimal(14,2)`).
- **LabOrder**: Header linked to `company_id`, `branch_id`, `patient_id`, `doctor_id` (nullable), `appointment_id` (nullable).
- **LabOrderItem**: Line item tracking individual test status.
- **LabResult**: Test parameters, values, reference ranges, flags (normal, abnormal, critical), and amendment tracking.

## State Machine
```
ordered -> collected -> processing -> resulted -> verified -> completed
```
- Results can only be entered after specimen collection (`collected` or `processing`).
- Verification freezes results; amendments create new unverified records while preserving history (`is_amended`, `supersedes_result_id`).
