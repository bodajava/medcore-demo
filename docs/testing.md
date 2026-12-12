# Testing (Isolation-Safe)

## Warning: RefreshDatabase is destructive

`RefreshDatabase` migrates and truncates **whichever database Laravel actually
resolved at runtime**. If a stale `bootstrap/cache/config.php` (from
`php artisan config:cache`) or the local `.env` redirects the suite to the
development MariaDB, every table in the development database is wiped.

The suite is protected by a fail-fast guard — but the guard only protects
commands that boot through `tests/TestCase.php`.

## The fail-fast guard

`Tests\Support\TestIsolationGuard` aborts the suite **before any migration or
truncation** unless ALL of the following are true:

- `APP_ENV` is `testing`
- `DB_CONNECTION` is `sqlite`
- `DB_DATABASE` is `:memory:`

The guard runs inside `TestCase::createApplication()` (before `RefreshDatabase`
can act) and re-verifies the **resolved** configuration after boot. It does not
trust `phpunit.xml` alone, because cached application configuration can override
runtime database settings.

## The official test command

Never run `php artisan test` directly against a container that has local
configuration or a development `.env`. Use the isolated runner:

```bash
cd backend
composer test
# or explicitly:
php tests/run-isolated-tests.php
```

The runner:

1. deletes any stale `bootstrap/cache/config.php` so cached configuration
   cannot override the runtime database;
2. spawns PHPUnit in a dedicated child process with
   `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`;
3. forwards extra arguments to PHPUnit, e.g.
   `php tests/run-isolated-tests.php --filter=TestIsolationGuardTest`.

The child process has no dependency on MariaDB credentials and makes no
development-database network use.

## Inside the backend container

```bash
docker compose exec backend composer test
```

The container's MariaDB environment variables are ignored because the isolated
runner replaces them with the in-memory SQLite configuration before PHPUnit
boots.

## Verification

`Tests\Unit\TestIsolationGuardTest` proves the guard rejects non-testing
environments, non-sqlite connections, non-`:memory:` databases, and that the
error message is safe (no migrations or truncations run).

`Tests\Unit\TestIsolationRuntimeTest` boots the real application and proves the
resolved connection is in-memory SQLite and that no cached configuration is
loaded.

## Medication Catalog & Import coverage

`tests/Feature/MedicationImportPipelineTest` (12 tests) covers the full import
wizard over the HTTP API: upload validation + metadata, dry-run summary and
chunk staging, confirm → catalog items + sector assignments, re-import
updates (same file with corrected brand → update, never duplicate), invalid
rows → `completed_with_errors` + CSV error report download, 409 before
dry-run, cancel, pause/resume cycle (paused jobs reject chunk processing),
honest progress totals, tenant 404, 403 without permission, 422 on txt files,
and queue push assertions.

`tests/Feature/MedicationImportEdgeCasesTest` (9 tests) covers the classifier
and pipeline semantics directly: in-file duplicates (skip / reject→error),
identifier conflicts with existing catalog rows, `mode=insert` (existing rows
skipped, never overwritten), XLSX input via OpenSpout writer, Arabic headers
and Arabic-Indic digits normalization, chunk re-entry idempotency, and
`row_start` prefix skipping.

`tests/Feature/MedicationCatalogApiTest` (9 tests) covers the catalog HTTP
surface: search/sector/status/controlled-substance filters, show with
sectors, sector distribution stats, sector replacement (dedup, 422 on
unknown sector), activation as company medications (upsert semantics,
reorder level, strength composition, status update), 422 on unknown catalog
ids, and 403 without permission.

Run them with:

```bash
php tests/run-isolated-tests.php --filter 'MedicationImport|MedicationCatalog'
```
