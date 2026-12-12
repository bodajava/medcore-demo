# Pharmacy & FEFO Inventory Schema Documentation

## Schema
- **Medication**: Catalog of drugs, SKUs, forms, strengths, and controlled substance flags.
- **MedicationBatch**: Batches with `quantity_received`, `quantity_available`, and `expiry_date`.
- **Prescription & Items**: Patient prescriptions linked to active tenant context.
- **Dispensing & Items**: Dispense records fulfilling prescription lines.
- **StockMovement**: Immutable inventory audit log tracking receipts, dispenses, adjustments, and transfers.
- **MedicationCatalogItem**: Global master catalog (upserted by row fingerprint), with sector assignments to pharmacy/clinic/hospital.
- **MedicationImportJob / Chunk / Error / Template**: Million-row import pipeline — company-scoped jobs, chunk accounting, structured row errors, saved column templates.
- **Medication.catalog_item_id**: Nullable FK to the master catalog with a unique `(company_id, catalog_item_id)` key for company activation.

## FEFO Allocation Rules
- Batches selected in ascending order of `expiry_date`.
- Expired batches (`expiry_date < TODAY`) strictly excluded.
- Row-locking (`FOR UPDATE`) used during dispensing to prevent negative stock and race conditions.

## Master Catalog & Import
See [medication-catalog-schema.md](medication-catalog-schema.md) for tables, indexes and migration details.
