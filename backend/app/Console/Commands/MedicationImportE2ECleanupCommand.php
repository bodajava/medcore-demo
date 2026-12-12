<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MedicationCatalogItem;
use App\Models\MedicationImportJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes E2E fixture data left behind by smoke tests (uploaded imports,
 * catalog items, activated company medications and object-storage staging).
 *
 * Only data that follows the E2E fixture conventions is touched:
 *   - import jobs whose original filename starts with the filename marker
 *     (default: "smoke-")
 *   - catalog items whose source code starts with the source prefix
 *     (default: "SRC-TEST-")
 *   - company medications that reference the removed catalog items and
 *     belong to the target company
 *
 * Real data (other jobs, catalog items, medications, users, companies,
 * branches, roles and permissions) is never modified. The command aborts
 * unless --force is given if any prescription items, medication batches or
 * stock movements reference the fixture medications. Use --dry-run to
 * preview everything before executing. It is safe to run repeatedly.
 */
class MedicationImportE2ECleanupCommand extends Command
{
    protected $signature = 'medication-import:e2e-cleanup
        {--filename-marker=smoke- : Only jobs whose original filename starts with this marker are targeted}
        {--source-prefix=SRC-TEST- : Only catalog items whose source code starts with this prefix are targeted}
        {--company-id= : Restrict cleanup to a specific company id}
        {--force : Delete fixture medications even if referenced by other tables}
        {--dry-run : Print the plan without deleting anything}';

    protected $description = 'Remove E2E smoke-test fixtures from the medication import pipeline';

    public function handle(): int
    {
        $filenameMarker = (string) $this->option('filename-marker');
        $sourcePrefix = (string) $this->option('source-prefix');
        $companyId = $this->option('company-id');
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        $this->line('Targets:');
        $this->line("  - import jobs where original_filename LIKE '{$filenameMarker}%'");
        $this->line("  - catalog items where source_code LIKE '{$sourcePrefix}%'");
        if ($companyId !== null) {
            $this->line("  - company id: {$companyId}");
        }
        $this->line($dryRun ? '  - DRY-RUN (no changes)' : '  - changes will be applied');

        $before = $this->counts();
        $this->table(['table', 'count'], array_map(
            fn ($table, $count) => [$table, $count],
            array_keys($before),
            $before
        ));

        $jobs = MedicationImportJob::query()
            ->when($companyId !== null, fn ($q) => $q->where('company_id', (int) $companyId))
            ->where('original_filename', 'like', $filenameMarker.'%')
            ->orderBy('id')
            ->get(['id', 'uuid', 'original_filename', 'storage_disk', 'storage_path', 'company_id', 'status']);

        $items = MedicationCatalogItem::query()
            ->where('source_code', 'like', $sourcePrefix.'%')
            ->orderBy('id')
            ->get(['id', 'uuid', 'source_code', 'generic_name', 'status']);

        $itemIds = $items->pluck('id');

        $medications = DB::table('medications')
            ->when($companyId !== null, fn ($q) => $q->where('company_id', (int) $companyId))
            ->whereIn('catalog_item_id', $itemIds)
            ->orderBy('id')
            ->get(['id', 'company_id', 'catalog_item_id', 'generic_name', 'status']);

        if ($medications->isNotEmpty()) {
            $referenced = DB::table('prescription_items')->whereIn('medication_id', $medications->pluck('id'))->exists()
                || DB::table('medication_batches')->whereIn('medication_id', $medications->pluck('id'))->exists()
                || DB::table('stock_movements')->whereIn('medication_id', $medications->pluck('id'))->exists();

            if ($referenced && ! $force) {
                $this->error('Fixture medications are referenced by prescriptions, batches or stock movements.');
                $this->error('Nothing was deleted. Re-run with --force after reviewing the references.');

                return self::FAILURE;
            }
        }

        $this->line('');
        $this->line('Plan:');
        $this->line("  - import jobs:        {$jobs->count()}");
        $this->line("  - catalog items:      {$items->count()}");
        $this->line("  - company medications: {$medications->count()}");
        $this->line('  - object storage objects + local staging directories');

        if ($dryRun) {
            $this->warn('Dry-run complete — nothing was deleted.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($itemIds, $medications, $jobs): void {
            if ($medications->isNotEmpty()) {
                DB::table('medications')->whereIn('id', $medications->pluck('id'))->delete();
            }

            if ($itemIds->isNotEmpty()) {
                DB::table('medication_catalog_sector_assignments')->whereIn('catalog_item_id', $itemIds)->delete();
                DB::table('medication_catalog_items')->whereIn('id', $itemIds)->delete();
            }

            // Chunks and errors cascade with the job row.
            DB::table('medication_import_jobs')->whereIn('id', $jobs->pluck('id'))->delete();
        });

        foreach ($jobs as $job) {
            try {
                Storage::disk($job->storage_disk)->delete($job->storage_path);
            } catch (\Throwable $e) {
                $this->warn("  - could not delete object {$job->storage_path}: {$e->getMessage()}");
            }

            $staging = 'medication-imports/'.$job->uuid;
            try {
                Storage::disk('local')->deleteDirectory($staging);
            } catch (\Throwable) {
                // Best-effort cleanup.
            }
        }

        $after = $this->counts();
        $this->table(['table', 'count'], array_map(
            fn ($table, $count) => [$table, $count],
            array_keys($after),
            $after
        ));

        $this->info('E2E fixtures removed.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'medication_catalog_items' => MedicationCatalogItem::count(),
            'medication_catalog_sector_assignments' => DB::table('medication_catalog_sector_assignments')->count(),
            'medication_import_jobs' => MedicationImportJob::count(),
            'medication_import_chunks' => DB::table('medication_import_chunks')->count(),
            'medication_import_errors' => DB::table('medication_import_errors')->count(),
            'medications' => DB::table('medications')->count(),
        ];
    }
}
