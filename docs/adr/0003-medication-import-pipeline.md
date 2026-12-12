# ADR 0003: Medication Import Pipeline Architecture

## Status

Accepted (2026-08-02)

## Context

Phase 2-G requires importing a global medication catalog from CSV/XLSX files
with up to 1,000,000 rows and 200 MB payloads, with a user-confirmable
wizard (dry-run before apply), progress reporting, pause/resume/cancel and
re-import semantics (corrected files update existing rows instead of
duplicating).

## Decision

### Streaming parsing (OpenSpout 5.x, readers only)
- Files are never loaded into memory: OpenSpout readers yield one row at a
  time; the upload handler streams to object storage while hashing.
- XLSX entries are guarded with a zip-bomb check on the central directory
  before extraction (max sheets/rows/cols, 1 GB decompressed limit).
- Row-level work is buffered in ~5,000-row chunks.

### Identifier-only row fingerprints
- `sha256` over `source_code`, `registration_number`, `gtin`, `barcode`,
  `sku` (empty values excluded).
- Descriptive attributes (brand, strength, pack size) do **not** participate,
  so a re-import of a corrected file maps to the same catalog row and updates
  it; the fingerprint is also the upsert key, making processing idempotent.
- In-file duplicates (same fingerprint) and cross-catalog identifier
  conflicts are classified, never silently applied.

### Chunk-local classification with preloaded maps
- Each chunk loads two maps in two queries: `row_fingerprint → existing row`
  and `identifier → owning fingerprint`.
- The classifier resolves every row (insert/update/skip/error) in memory —
  no per-row queries, no ORM `create()` in loops, no giant transaction.

### Staging NDJSON + re-classification at apply time
- The dry-run writes one NDJSON file per chunk (all validated rows, including
  skips/rejections) and records chunk rows with counters.
- The processing pass re-classifies against the **live** catalog: the dry-run
  can be stale, so decisions are made again at apply time and the two passes
  produce identical counters.
- Errors are bulk-inserted; re-entering a chunk deletes its row range first
  (idempotency on queue retries).

### Queue chain with single-writer job
- One `ProcessMedicationImportChunkJob` runs at a time and dispatches the
  next chunk (or the finalize job), which prevents duplicate workers on the
  same job and makes pause/resume trivial: pause sets a flag the next job
  honors; resume re-dispatches the first non-completed chunk.
- All jobs use an explicit `medication-imports` queue with bounded retries
  and backoff. PHP 8.4 forbids re-declaring the `Queueable::$queue` property,
  so the queue is set in each job's constructor.

### Bulk upserts and sector assignments
- Catalog rows upsert by `row_fingerprint` with before/after counts to derive
  inserted vs updated; sector assignments upsert by
  `(catalog_item_id, sector_type)` with an explicit short unique index name
  (the auto-generated name exceeds MariaDB's 64-char identifier limit).
- Activation into company `medications` upserts by `(company_id,
  catalog_item_id)`.

### Failure semantics
- Sanitized failure messages only (no SQL or stack traces in responses);
- CSV error reports are streamed in pages (`lazyById`), bounded memory;
- nightly cleanup job removes staging and objects for terminal jobs older
  than the retention window.

## Consequences

- Dry-run time ≈ processing time (single classification pass each), which is
  acceptable for a user-confirmable wizard and keeps apply simple and safe.
- Fingerprint collisions are possible only when two rows share every
  identifier; those are classified as in-file duplicates rather than applied.
- Redis queue is required for production; in tests the pipeline runs fully
  synchronously (`QUEUE_CONNECTION=sync`), exercising the same code paths.
- All import tables are append-only artifacts of a job; a failed or cancelled
  job never leaves partial catalog rows.
