# Database Schema - Medication Catalog & Import Pipeline

Additive migrations `2026_08_02_000001` through `000008`. The catalog is global
master data; import jobs are company-scoped; everything else in the module is
keyed off the import job id.

## MedicationCatalogItem (`medication_catalog_items`)

Global master catalog row, upserted by `row_fingerprint` (unique, 64 chars).

- Identity: `uuid` (unique), `source_code` (unique per `source_name`),
  `registration_number` (indexed), `gtin` (unique), `barcode` (unique),
  `sku`.
- Attributes: `generic_name` (required), `brand_name`, `name_ar`,
  `scientific_name`, `active_ingredient`, `dosage_form`, `strength`
  (pre-formatted), `strength_value decimal(14,6)`, `strength_unit`, `route`,
  `package_size`, `package_unit`, `manufacturer`, `country_of_origin` (2),
  `atc_code` (indexed).
- Flags: `controlled_substance`, `requires_prescription`, `cold_chain`
  (booleans, default false/true/false).
- `status`: `active` | `inactive` (indexed).
- Provenance: `source_name`, `source_version`, `row_fingerprint`,
  `imported_at`, `softDeletes`.
- Indexes: `registration_number`, `generic_name`, `brand_name`, `atc_code`,
  `status`, `source_name`.

## MedicationCatalogSectorAssignment (`medication_catalog_sector_assignments`)

- `catalog_item_id` FK → `medication_catalog_items` (cascade delete).
- `sector_type` varchar(20): `pharmacy` | `clinic` | `hospital`.
- `enabled` boolean (default true), `restrictions` varchar(500) nullable.
- Unique `(catalog_item_id, sector_type)` named `catalog_item_sector_unique`
  (explicit short name — the auto-generated one exceeds MariaDB's 64-char
  identifier limit); index on `sector_type`.

## MedicationImportTemplate (`medication_import_templates`)

Saved column layouts for the wizard: `name`, `source_name`, `column_mapping`
JSON, `required_columns` JSON, `defaults` JSON, `is_active`, `created_by`.

## MedicationImportJob (`medication_import_jobs`)

Company-scoped import record. `company_id` FK (null on delete), `requested_by`
FK → users.

- File: `original_filename`, `storage_disk` (default `s3`), `storage_path`,
  `file_type` (`csv` | `xlsx`), `file_size`, `file_checksum` char(64).
- Run configuration: `import_mode` (`insert`|`update`|`upsert`),
  `duplicate_policy` (`skip`|`update`|`reject`), `mapping_json`,
  `options_json` (headers, sample, detected_columns, defaults, sectors,
  staging path, csv options), `dry_run_json` (summary).
- Status (`status` indexed): `uploaded`, `validating`, `ready`, `queued`,
  `processing`, `paused`, `completed`, `completed_with_errors`, `cancelled`,
  `failed`.
- Counters: `total_rows`, `processed_rows`, `inserted_rows`, `updated_rows`,
  `skipped_rows`, `duplicate_rows`, `failed_rows`, `error_count`,
  `chunk_count`, `current_chunk`, `last_processed_row`.
- Timing/failure: `started_at`, `last_progress_at`, `completed_at`,
  `cancelled_at`, `failure_code`, `sanitized_failure_message` (max 1000).
- Composite indexes: `(company_id, status)`, `(requested_by, status)`.

## MedicationImportChunk (`medication_import_chunks`)

Per-chunk accounting, written during dry-run, consumed during processing.

- `import_job_id` FK (cascade), `chunk_number` — unique `(import_job_id,
  chunk_number)`.
- `start_row`, `end_row` (1-based file row range), `status`
  (`pending`|`processing`|`completed`), counters (`processed_count`,
  `inserted_count`, `updated_count`, `skipped_count`, `failed_count`),
  `started_at`, `completed_at`, `retry_count`, `failure_code`.
- Index `(import_job_id, status)`.

## MedicationImportError (`medication_import_errors`)

Structured row errors, inserted in bulk during prepare and per-chunk during
processing.

- `import_job_id` FK (cascade), `row_number`, `column_name` nullable,
  `error_code`, `error_message` (1000), `row_fingerprint` nullable,
  `raw_value_preview` (200 — truncated, sanitized).
- Indexes: `(import_job_id, row_number)`, `(import_job_id, error_code)`.

## Medications (extended, migration 000007)

`medications` gains nullable `catalog_item_id` FK → `medication_catalog_items`
(null on delete) and a unique `(company_id, catalog_item_id)` key backing the
"activate" upsert. Existing rows are unaffected (nullable).

## Permissions (migration 000008)

Idempotent data migration inserting 9 codes — `medication-catalog.view`,
`medication-catalog.manage`, `medication-imports.view`, `medication-imports
.create`, `medication-imports.execute`, `medication-imports.cancel`,
`medication-imports.download-errors`, `medication-sectors.manage`,
`company-medications.manage` — and attaching them to every system admin role.
