# Workflow - Medication Import Lifecycle

The import pipeline moves a CSV/XLSX file (up to 1M rows, 200 MB) into the
global medication catalog through a user-confirmable wizard.

## State machine

```
uploaded ──mapping──> uploaded ──dry-run──> validating ──> ready
ready ──confirm──> queued ──> processing <──pause/resume──> paused
processing ──all chunks done──> completed | completed_with_errors
any non-terminal ──cancel──> cancelled
any stage failure ──> failed (resume allowed)
```

Transitions are enforced in `MedicationImportService`; illegal transitions
return `409`.

## Steps

### 1. Upload (`POST /medication-imports`)

The file is streamed to object storage (`s3`, key `medication-imports/Y/m/d/
{uuid}.ext`) with a SHA-256 computed on the fly. A validation job parses just
the header + sample rows to detect columns via the alias table (English and
Arabic header names) and records them in `options_json`. Status stays
`uploaded`.

### 2. Mapping (`PUT .../mapping`)

The wizard maps canonical fields to file columns, picks the import mode
(`insert`/`update`/`upsert`), the duplicate policy
(`skip`/`update`/`reject`), optional global sectors and row defaults, and an
optional `row_start` to skip prefix rows.

### 3. Dry-run (`POST .../dry-run`)

A single streaming pass over the file:

1. Normalize each row (Arabic→Latin digits, alias headers, booleans, decimal
   fields, sector lists).
2. Validate: names, identifiers (GTIN 8/12/13/14), enum values, lengths,
   control characters. Invalid rows are written to `medication_import_errors`
   (bulk insert) and excluded from staging.
3. Classify valid rows chunk-locally: `new_rows` / `update_rows` /
   `skipped_rows` (in-file duplicates, identifier conflicts, mode-only skips)
   / `error_rows` (reject policy). Classification never issues per-row
   queries: fingerprints and identifier owners are preloaded in two queries
   per chunk.
4. Write one NDJSON staging file per chunk (default 5,000 rows) under the
   local staging disk and create the chunk records.

The job ends `ready` with `dry_run_json` containing the summary. **Every**
validated row is staged — including skips and rejections — so the processing
pass re-classifies against live data and reports identical counters.

### 4. Confirm (`POST .../confirm`)

`ready → queued`, dispatch chunk 1 on the `medication-imports` Redis queue.
Each `ProcessMedicationImportChunkJob`:

- Re-classifies the staged rows against the **live** catalog (the dry-run may
  be minutes old).
- Upserts `medication_catalog_items` keyed by `row_fingerprint` inside one
  transaction (`inserted`/`updated` derived from before/after counts), then
  applies sector assignments (per-row sectors fall back to the global set).
- Records classification errors to `medication_import_errors` (previous
  errors for the chunk's row range are deleted first — idempotent re-entry).
- Marks the chunk `completed` with counters and syncs job totals, then
  dispatches the next chunk, or the finalize job when done.

Chunk re-entry (queue retry or duplicate dispatch) is a no-op once the chunk
is `completed`.

### 5. Finalize

Recounts totals from chunk rows, sets `completed` (or
`completed_with_errors` when any row failed), stamps `completed_at` and
removes the staging files. The original file stays in object storage for
audit/re-download until the nightly cleanup.

### 6. Pause / resume / cancel

- `pause` sets `paused`; the next chunk job sees the state and stops the
  chain without dispatching further chunks.
- `resume` restarts from the first non-completed chunk (or finalizes when
  everything already completed).
- `cancel` is allowed from any non-terminal state, deletes staging files and
  the stored object, and stamps `cancelled_at`.

### 7. Cleanup

`CleanupMedicationImportFilesJob` runs daily at 03:17 (scheduled in
`routes/console.php`) and deletes staging + objects for terminal jobs older
than the retention window (default 7 days).

## Guarantees

- **No unbounded memory**: file parsing, staging writes, chunk reads and the
  error CSV report are all streaming (chunked buffers, `lazyById`).
- **No per-row queries**: catalog lookups and identifier ownership are
  preloaded per chunk; writes are bulk upserts.
- **Idempotent**: fingerprints are computed from identifiers only, so
  re-importing a corrected file updates the same rows, and chunk re-entry
  never double-applies.
- **Honest progress**: every counter derives from persisted chunk rows, never
  fabricated estimates.
