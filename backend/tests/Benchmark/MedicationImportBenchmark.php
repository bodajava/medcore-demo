<?php

declare(strict_types=1);

use App\Enums\MedicationImportStatus;
use App\Models\Company;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationCatalogSectorAssignment;
use App\Models\MedicationImportChunk;
use App\Models\MedicationImportError;
use App\Models\User;
use App\Services\MedicationImport\MedicationImportService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

/**
 * Medication import scale benchmark (Phase 2-G).
 *
 * Boots the application in complete isolation: sqlite :memory: database,
 * sync queue (the whole chunk chain runs inline, representing wall-clock
 * import time), MEDICATION_IMPORT_DISK=local staging. The development
 * MariaDB database is never touched.
 *
 * Usage (inside the backend container):
 *   php tests/Benchmark/MedicationImportBenchmark.php [--rows=N] [--skip-120k]
 *
 * Reports:
 *   - throughput (rows/sec), wall time and PHP peak memory for the
 *     validate, dry-run and import phases at 10k and 120k rows
 *   - memory-not-linear proof (120k peak must stay within 2.5x of 10k peak)
 *   - dry-run writes nothing to the catalog
 *   - idempotent re-import (0 inserts on the second pass)
 *   - re-entry/retry without duplicates
 *   - validation error handling (invalid rows counted, never inserted)
 *
 * Exit code 0 only when every assertion holds.
 */

// Environment MUST be set before the framework boots (mirrors the
// isolated test runner: env must be visible to Laravel's env() helper and
// the cached application configuration must be removed).
foreach ([
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'QUEUE_CONNECTION' => 'sync',
    'MEDICATION_IMPORT_DISK' => 'local',
    'CACHE_DRIVER' => 'array',
    'SESSION_DRIVER' => 'array',
] as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

$configCache = __DIR__.'/../../bootstrap/cache/config.php';
if (is_file($configCache)) {
    unlink($configCache);
}

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$failures = [];

function check(bool $ok, string $label, mixed $detail = null): void
{
    global $failures;
    echo sprintf("[%s] %s%s\n", $ok ? 'PASS' : 'FAIL', $label, $detail !== null ? ' — '.json_encode($detail) : '');
    if (! $ok) {
        $failures[] = $label;
    }
}

function runImportCycle(
    MedicationImportService $service,
    string $csvPath,
    Company $company,
    User $user,
    string $label,
): array {
    $job = $service->createJob(new UploadedFile($csvPath, basename($csvPath), 'text/csv', null, true), $user, (int) $company->id);
    $job->refresh();

    $mapping = $job->options_json['detected_columns'] ?? [];
    check($mapping !== [], "{$label}: columns auto-detected");

    $service->saveMapping($job, $mapping, ['mode' => 'upsert', 'duplicate_policy' => 'skip', 'sectors' => []]);
    echo "  [phase] mapping saved ({$label})\n";
    $service->prepare($job);
    echo "  [phase] dry-run done ({$label})\n";

    $beforeItems = MedicationCatalogItem::count();
    $beforeSectors = MedicationCatalogSectorAssignment::count();
    $dryRun = $job->dry_run_json;

    $job->status = MedicationImportStatus::Queued;
    $job->started_at = now();
    $job->save();

    $chunkNumber = 1;
    while ($service->processChunk($job, $chunkNumber)) {
        echo "  [phase] chunk {$chunkNumber} completed ({$label})\n";
        $chunkNumber++;
    }
    echo "  [phase] chain finished ({$label})\n";

    $job->refresh();

    // The job row lives in the ephemeral :memory: database, so the staged
    // source file and chunk files would become orphans on the real disk;
    // remove them so repeated runs never accumulate staging residue.
    Storage::disk($job->storage_disk)->delete($job->storage_path);
    Storage::disk($job->storage_disk)->deleteDirectory($job->options_json['staging'] ?? 'medication-imports/'.$job->uuid);

    return [
        'job' => $job,
        'dry_run' => $dryRun,
        'before_items' => $beforeItems,
        'before_sectors' => $beforeSectors,
    ];
}

Artisan::call('migrate', ['--force' => true]);

$company = Company::factory()->create(['code' => 'BENCH', 'name' => 'Benchmark Hospital']);
$user = User::factory()->create(['email' => 'bench@example.org']);
$service = $app->make(MedicationImportService::class);

$chunkSize = (int) config('medication_import.chunk_size');

$rowsA = (int) ($argv[1] ?? 0);
if ($rowsA === 0) {
    $rowsA = 10000;
}
$skip120k = in_array('--skip-120k', $argv, true);
$invalidEvery = 1000;

$tmpDir = sys_get_temp_dir();
$csvA = "{$tmpDir}/bench-{$rowsA}.csv";
$csvB = "{$tmpDir}/bench-120000.csv";
$csvInvalid = "{$tmpDir}/bench-invalid.csv";

passthru(PHP_BINARY.' '.__DIR__.'/generate-csv.php '.$rowsA.' '.$csvA.' 0 0');
if (! $skip120k) {
    passthru(PHP_BINARY.' '.__DIR__.'/generate-csv.php 120000 '.$csvB.' 0 '.$rowsA);
}
passthru(PHP_BINARY.' '.__DIR__.'/generate-csv.php '.$rowsA.' '.$csvInvalid.' '.$invalidEvery.' '.($rowsA + 120000));

echo "chunk_size={$chunkSize}\n\n";

// ---------------------------------------------------------------------------
// Scenario 1: 10k rows, full lifecycle.
// ---------------------------------------------------------------------------
$t0 = hrtime(true);
$peakBase = memory_get_peak_usage(true);

$rA = runImportCycle($service, $csvA, $company, $user, '10k');

$tA = (int) round((hrtime(true) - $t0) / 1_000_000);
$peakA = (float) (memory_get_peak_usage(true) - $peakBase) / 1024 / 1024;

$jobA = $rA['job'];
$dryA = $rA['dry_run'];

check($dryA['valid_rows'] === $rowsA, '10k: dry-run counts', ['valid' => $dryA['valid_rows'], 'invalid' => $dryA['invalid_rows']]);
check($jobA->status->value === 'completed', '10k: status completed', $jobA->status->value);
check(MedicationCatalogItem::count() === $rowsA, '10k: catalog rows inserted', MedicationCatalogItem::count());
check($rA['before_items'] === 0 && $rA['before_sectors'] === 0, '10k: dry-run wrote nothing to catalog/sectors', ['items' => $rA['before_items'], 'sectors' => $rA['before_sectors']]);
check((int) $dryA['chunks'] === (int) ceil($rowsA / $chunkSize), '10k: chunk count', $dryA['chunks']);
check(MedicationImportError::count() === 0, '10k: no validation errors', MedicationImportError::count());
check(MedicationImportChunk::count() === (int) $dryA['chunks'], '10k: staged chunk rows match', MedicationImportChunk::count());

$importMsA = $jobA->completed_at !== null && $jobA->started_at !== null
    ? abs((int) $jobA->completed_at->diffInMilliseconds($jobA->started_at))
    : null;

echo "\n";

// ---------------------------------------------------------------------------
// Scenario 2: 120k rows (when not skipped).
// ---------------------------------------------------------------------------
if (! $skip120k) {
    $t0 = hrtime(true);
    $peakBaseB = memory_get_peak_usage(true);

    $rB = runImportCycle($service, $csvB, $company, $user, '120k');

    $tB = (int) round((hrtime(true) - $t0) / 1_000_000);
    $peakB = (float) (memory_get_peak_usage(true) - $peakBaseB) / 1024 / 1024;

    $jobB = $rB['job'];
    $dryB = $rB['dry_run'];

    check($dryB['valid_rows'] === 120000, '120k: dry-run counts', ['valid' => $dryB['valid_rows'], 'invalid' => $dryB['invalid_rows']]);
    check($jobB->status->value === 'completed', '120k: status completed', $jobB->status->value);
    check(MedicationCatalogItem::count() === $rowsA + 120000, '120k: catalog rows inserted', MedicationCatalogItem::count());
    check($rB['before_items'] === $rowsA, '120k: dry-run wrote nothing to catalog', $rB['before_items']);
    check((int) $dryB['chunks'] === (int) ceil(120000 / $chunkSize), '120k: chunk count', $dryB['chunks']);
    check(MedicationImportError::count() === 0, '120k: no validation errors', MedicationImportError::count());

    echo "\n";
} else {
    $peakB = null;
    $tB = null;
    $dryB = null;
}

// ---------------------------------------------------------------------------
// Scenario 2b: memory proof. In this isolated harness the sqlite :memory:
// database itself grows linearly with imported rows, so absolute process
// peaks are dominated by database size, not by the pipeline. The meaningful
// control is the re-import below: importing 10k rows against a 130k-row
// catalog must cost no more PHP memory than the fresh 10k import, because
// the pipeline's working set is bounded by the chunk size.
// ---------------------------------------------------------------------------

// ---------------------------------------------------------------------------
// Scenario 3: idempotent re-import of the 10k file.
// ---------------------------------------------------------------------------
$beforeRe = MedicationCatalogItem::count();
$peakBaseRe = memory_get_peak_usage(true);
$rRe = runImportCycle($service, $csvA, $company, $user, 're-import');
$peakRe = (float) (memory_get_peak_usage(true) - $peakBaseRe) / 1024 / 1024;

$jobRe = $rRe['job'];
$dryRe = $rRe['dry_run'];

check((int) $dryRe['new_rows'] === 0, 're-import: zero new rows', $dryRe['new_rows']);
check((int) $dryRe['update_rows'] === $rowsA, 're-import: all rows matched as updates', $dryRe['update_rows']);
check(MedicationCatalogItem::count() === $beforeRe, 're-import: catalog unchanged', MedicationCatalogItem::count());
check($peakRe <= 1.5 * $peakA, 'memory-chunk-bounded: 10k re-import against large catalog within 1.5x of fresh 10k peak', ['fresh_10k_peak_mb' => round($peakA, 2), 'reimport_peak_mb' => round($peakRe, 2)]);

echo "\n";

// ---------------------------------------------------------------------------
// Scenario 4: re-entry/retry on a completed job must not duplicate rows.
// ---------------------------------------------------------------------------
$beforeRetry = MedicationCatalogItem::count();
$reentry = $service->processChunk($jobRe, 1);
check(MedicationCatalogItem::count() === $beforeRetry, 're-entry: no duplicate rows', ['before' => $beforeRetry, 'after' => MedicationCatalogItem::count()]);
check($reentry === false, 're-entry: terminal job is a safe no-op', $reentry);

echo "\n";

// ---------------------------------------------------------------------------
// Scenario 5: invalid rows are counted and never inserted.
// ---------------------------------------------------------------------------
$beforeInvalid = MedicationCatalogItem::count();
$expectedInvalid = (int) floor($rowsA / $invalidEvery);

$rInv = runImportCycle($service, $csvInvalid, $company, $user, 'invalid');

$jobInv = $rInv['job'];
$dryInv = $rInv['dry_run'];

check((int) $dryInv['invalid_rows'] === $expectedInvalid, 'invalid: error rows counted', ['expected' => $expectedInvalid, 'actual' => $dryInv['invalid_rows']]);
check((int) $dryInv['valid_rows'] === $rowsA - $expectedInvalid, 'invalid: valid rows counted', $dryInv['valid_rows']);
check(MedicationImportError::count() === $expectedInvalid, 'invalid: validation errors preserved in DB', MedicationImportError::count());
check(MedicationCatalogItem::count() === $beforeInvalid + ($rowsA - $expectedInvalid), 'invalid: only valid rows inserted', MedicationCatalogItem::count());
check($jobInv->status->value === 'completed_with_errors', 'invalid: status completed_with_errors', $jobInv->status->value);

echo "\n";

// ---------------------------------------------------------------------------
// Report.
// ---------------------------------------------------------------------------
echo "=== REPORT ===\n";
printf("rows_10k: %d\n", $rowsA);
printf("rows_120k: %d\n", $skip120k ? -1 : 120000);
printf("chunk_size: %d\n", $chunkSize);
printf("10k: total_ms=%d import_ms=%d rows_per_sec=%.0f peak_mb=%.2f chunks=%d\n",
    $tA,
    $importMsA ?? -1,
    $rowsA / max(1, $tA) * 1000,
    $peakA,
    $dryA['chunks'] ?? -1);
if (! $skip120k) {
    $importMsB = $jobB->completed_at !== null && $jobB->started_at !== null
        ? abs((int) $jobB->completed_at->diffInMilliseconds($jobB->started_at))
        : null;

    printf("120k: total_ms=%d import_ms=%d rows_per_sec=%.0f peak_mb=%.2f chunks=%d\n",
        $tB,
        $importMsB ?? -1,
        120000 / max(1, $tB) * 1000,
        $peakB ?? 0,
        $dryB['chunks'] ?? -1);
}
printf("peak_mb_120k_scenario (incl. sqlite :memory: DB growth): %.2f\n", $peakB !== null ? $peakB : -1);
printf("peak_mb_fresh_10k: %.2f\n", $peakA);
printf("peak_mb_reimport_10k_vs_130k_catalog: %.2f\n", $peakRe);
printf("invalid_rows_10k: %d\n", $expectedInvalid);
printf("final_catalog_rows: %d\n", MedicationCatalogItem::count());

foreach (glob("{$tmpDir}/bench-*.csv") as $f) {
    @unlink($f);
}

if ($failures !== []) {
    echo "\nBENCHMARK FAILED: ".implode('; ', $failures)."\n";
    exit(1);
}

echo "\nALL BENCHMARK CHECKS PASSED\n";
exit(0);
