# API Documentation - Pharmacy

## Endpoints

### 1. Medications Catalog
- **URL**: `GET /api/v1/pharmacy/medications`

### 2. Dispense Prescription
- **URL**: `POST /api/v1/pharmacy/prescriptions/{uuid}/dispense`

### 3. Medication Master Catalog & Import Pipeline
- **Catalog**: `GET/POST /api/v1/pharmacy/catalog*` (search, sectors, activate as company medications)
- **Imports**: `/api/v1/pharmacy/medication-imports*` (upload, mapping, dry-run, confirm, progress, errors, pause/resume/cancel)

Full reference: [medication-catalog-import.md](medication-catalog-import.md)
