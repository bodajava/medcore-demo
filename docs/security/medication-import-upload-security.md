# Security - Medication Import Uploads

The import pipeline ingests untrusted files (CSV/XLSX up to 200 MB). Security
is enforced at every boundary.

## File validation

- **Extension + MIME allowlist** (`config/medication_import.php`): only `csv`
  and `xlsx`; anything else is rejected at upload with `422` before any I/O.
- **Size cap**: 200 MB default, checked against the stored size after the
  streaming upload.
- **SHA-256 checksum**: computed during the streaming upload and stored on
  the job; the same file re-uploaded is processed from its own object,
  never re-executed from an attacker-controlled path.

## XLSX zip-bomb protection

`XlsxMedicationFileReader` inspects the ZipArchive central directory **before
extraction**:

- max sheets, max rows, max columns;
- max total decompressed size (1 GB default).

A file exceeding any limit is rejected with `MEDICATION_IMPORT_INVALID` and
the job is marked failed; no rows are ever parsed.

## CSV hardening

- Encoding normalization (UTF-8); BOM stripped;
- delimiter/encoding options are validated and applied per mapping;
- cell values are length-capped during validation (`TOO_LONG`), and control
  characters are rejected in identifiers (`CONTROL_CHARACTER`).

## Row-level validation

Every row passes `MedicationRowValidator` before staging (names, GTIN shape,
enum values, numeric fields). Invalid rows are never written to the catalog;
they are recorded in `medication_import_errors` and surfaced in the wizard.

## Data integrity at apply time

- Rows are re-classified against the live catalog at processing time
  (identifier conflicts → skip/error depending on policy; never overwritten).
- Writes are bulk upserts keyed by fingerprint inside transactions; a chunk
  re-entry is a no-op (idempotent), so queue retries cannot double-apply.

## Error reporting

- Error messages are **sanitized**: no SQL, no stack traces, no file paths.
  `sanitized_failure_message` is truncated to 1000 chars and `raw_value_preview`
  to 200 chars.
- The downloadable report is streamed CSV generated from the database — never
  from the uploaded file contents (no XSS/CSV-injection risk from embedded
  formulas: `=`-prefixed cells are stored as data and escaped by `fputcsv`
  quoting; the report is served as `text/csv` download, not inline HTML).

## Storage & cleanup

- Original files live in object storage (S3-compatible) under
  `medication-imports/...` — not the web root.
- Staging NDJSON files live on the private local disk and are deleted at
  finalize/cancel and by the nightly cleanup job (retention default 7 days).
- `cancel` deletes both the staging files and the stored object immediately.

## RBAC

Every endpoint requires a tenant permission (`medication-catalog.*`,
`medication-imports.*`, `medication-sectors.manage`,
`company-medications.manage`); import jobs are additionally scoped to the
active company (`X-Company-ID` tenant context), so one company can never see
or act on another's imports.
