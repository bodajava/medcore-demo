# API Documentation - Medication Catalog & Import

The medication master catalog and the million-row import pipeline live under
`/api/v1/pharmacy`. All endpoints require a Sanctum session plus the listed
RBAC permission (attached to the active company role).

## Catalog (global master data)

| Method | Path | Permission | Description |
| --- | --- | --- | --- |
| GET | `/api/v1/pharmacy/catalog` | `medication-catalog.view` | Paginated catalog search |
| GET | `/api/v1/pharmacy/catalog/sectors` | `medication-catalog.view` | Sector distribution counts |
| GET | `/api/v1/pharmacy/catalog/{id}` | `medication-catalog.view` | Single item (with sectors) |
| PUT | `/api/v1/pharmacy/catalog/{id}/sectors` | `medication-sectors.manage` | Replace sector assignments |
| POST | `/api/v1/pharmacy/catalog/activate` | `company-medications.manage` | Activate items as company medications |

### Catalog search

`GET /api/v1/pharmacy/catalog?search=Amoxi&sector=pharmacy&status=active&controlled_substance=1&per_page=15`

- `search` matches `generic_name`, `brand_name`, `name_ar`, `gtin`, `barcode` (LIKE).
- `sector` filters via `medication_catalog_sector_assignments`.
- `per_page` is capped at 100. Pagination is returned in `meta.pagination`.

### Activate as company medications

`POST /api/v1/pharmacy/catalog/activate`

```json
{
  "catalog_ids": [12, 34],
  "status": "active",
  "reorder_level": 25,
  "sectors": ["pharmacy", "clinic"]
}
```

- Bounded payload: 1–500 ids, validated distinct integers.
- Upserts `medications` keyed by `(company_id, catalog_item_id)` — re-activating
  updates rather than duplicating.
- Copies strength as `"500 mg"` (decimal normalized), copies prescription /
  controlled flags, and upserts sector assignments.
- Response: `{"activated": n, "updated": n, "total": n}`.
- `422` when a catalog id does not exist or `status`/`sectors` are invalid.

## Medication imports (company-scoped)

| Method | Path | Permission | Description |
| --- | --- | --- | --- |
| GET | `/api/v1/pharmacy/medication-imports` | `medication-imports.view` | Job history |
| POST | `/api/v1/pharmacy/medication-imports` | `medication-imports.create` | Upload CSV/XLSX → create job (`202`) |
| GET | `/api/v1/pharmacy/medication-imports/{uuid}` | `medication-imports.view` | Job detail |
| GET | `/api/v1/pharmacy/medication-imports/{uuid}/progress` | `medication-imports.view` | Live progress snapshot |
| GET | `/api/v1/pharmacy/medication-imports/{uuid}/errors` | `medication-imports.view` | Paginated error report |
| GET | `/api/v1/pharmacy/medication-imports/{uuid}/errors/download` | `medication-imports.download-errors` | CSV error report (streamed) |
| PUT | `/api/v1/pharmacy/medication-imports/{uuid}/mapping` | `medication-imports.create` | Column mapping, mode, policy, defaults |
| POST | `/api/v1/pharmacy/medication-imports/{uuid}/dry-run` | `medication-imports.create` | Validate + stage chunks (`202`) |
| POST | `/api/v1/pharmacy/medication-imports/{uuid}/confirm` | `medication-imports.execute` | Start processing (`202`) |
| POST | `/api/v1/pharmacy/medication-imports/{uuid}/pause` | `medication-imports.cancel` | Pause at next chunk boundary |
| POST | `/api/v1/pharmacy/medication-imports/{uuid}/resume` | `medication-imports.execute` | Resume paused/failed import |
| POST | `/api/v1/pharmacy/medication-imports/{uuid}/cancel` | `medication-imports.cancel` | Cancel + cleanup |

### Upload

`POST /api/v1/pharmacy/medication-imports` with multipart `file`.

- Accepts `.csv` (UTF-8, delimiter/encoding configurable per mapping) and `.xlsx`.
- Limits: 200 MB max; XLSX zip-bomb guard (max sheets/rows/cols, 1 GB
  decompressed); MIME allowlist enforced server-side.
- Responds `202` with `data.uuid` and `data.status: "uploaded"`; the file is
  streamed to object storage and checksummed (SHA-256) in the same request.

### Mapping

`PUT /api/v1/pharmacy/medication-imports/{uuid}/mapping`

```json
{
  "mapping": { "gtin": "الباركود العالمي", "generic_name": "الاسم العلمي" },
  "mode": "upsert",
  "duplicate_policy": "skip",
  "sectors": ["pharmacy"],
  "row_start": 2,
  "delimiter": ",",
  "encoding": "utf-8",
  "defaults": { "status": "active" }
}
```

- `mapping`: canonical field → file column. Arabic header names are accepted
  (e.g. `الباركود العالمي` → gtin, `الاسم العلمي` → generic_name).
- `mode`: `insert` | `update` | `upsert`.
- `duplicate_policy`: `skip` | `update` | `reject`.
- `sectors`: global sectors applied to every row lacking a sector column.

### Dry-run

`POST /api/v1/pharmacy/medication-imports/{uuid}/dry-run` → `202`. The validation
job streams the file once, records row errors, classifies every row against the
catalog and writes NDJSON staging chunks. Poll the job; when `status` becomes
`ready`, `dry_run` contains the summary:

```json
{
  "total_rows": 1000000,
  "valid_rows": 999950,
  "invalid_rows": 50,
  "new_rows": 800000,
  "update_rows": 199950,
  "skipped_rows": 0,
  "duplicate_rows": 0,
  "conflict_rows": 0,
  "error_rows": 0,
  "chunks": 200,
  "duration_ms": 4210
}
```

`409` if the job is not in `uploaded` state.

### Confirm / progress / pause / resume / cancel

- `confirm` transitions `ready → queued` and dispatches chunk 1. Chunks run on
  the `medication-imports` queue (Redis); each chunk re-classifies against the
  live catalog inside one transaction and upserts by row fingerprint.
- `progress` reports persisted counters only — `percent`, `processed_rows`,
  `inserted_rows`, `updated_rows`, `skipped_rows`, `error_rows`,
  `current_chunk`, `total_chunks`, `rows_per_second`.
- `pause` stops the chain at the next chunk boundary; `resume` restarts from
  the first non-completed chunk. `cancel` is allowed for any non-terminal job
  and removes staging files plus the stored object.
- Terminal states: `completed`, `completed_with_errors`, `cancelled`, `failed`.

### Error report

`GET .../errors` returns paginated `medication_import_errors` rows
(`row_number`, `column_name`, `error_code`, `error_message`).
`GET .../errors/download` streams a CSV (bounded memory, chunked reads) with a
`Content-Type: text/csv; charset=UTF-8` header. Error codes:

| Code | Meaning |
| --- | --- |
| `NAME_REQUIRED` | Row has no generic/brand/Arabic name |
| `IDENTIFIER_REQUIRED` | Row has no GTIN/barcode/registration/source code/SKU |
| `GTIN_INVALID` | GTIN must be 8/12/13/14 digits |
| `STRENGTH_INVALID`, `PACKAGE_SIZE_INVALID` | Numeric field malformed |
| `ATC_INVALID`, `SECTOR_INVALID`, `STATUS_INVALID` | Enum mismatch |
| `TOO_LONG` | Field exceeds column width (100/255) |
| `CONTROL_CHARACTER` | Identifier contains control characters |
| `DUPLICATE_SKIPPED` / `DUPLICATE_UPDATED` / `DUPLICATE_REJECTED` | Duplicate within file |
| `IDENTIFIER_CONFLICT` | Identifier already claimed by another catalog row |
| `MODE_INSERT_ONLY` / `MODE_UPDATE_ONLY` | Row skipped because of the chosen mode |
