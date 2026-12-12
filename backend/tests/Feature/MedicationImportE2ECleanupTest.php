<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationCatalogSectorAssignment;
use App\Models\MedicationImportChunk;
use App\Models\MedicationImportError;
use App\Models\MedicationImportJob;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MedicationImportE2ECleanupTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PermissionSeeder::class);

        $this->company = Company::factory()->create(['code' => 'CLN-CO', 'name' => 'Cleanup Test Company']);
        Branch::factory()->create(['company_id' => $this->company->id]);
        $this->user = User::factory()->create();
    }

    public function test_cleanup_removes_only_e2e_fixtures_and_restores_baseline(): void
    {
        $fixtureJob = MedicationImportJob::create([
            'uuid' => fake()->uuid(),
            'company_id' => $this->company->id,
            'requested_by' => $this->user->id,
            'original_filename' => 'smoke-lifecycle.csv',
            'storage_disk' => 'local',
            'storage_path' => 'medication-imports/smoke/upload.csv',
            'file_type' => 'csv',
            'file_size' => 100,
            'file_checksum' => str_repeat('a', 64),
            'status' => 'completed',
            'total_rows' => 2,
            'processed_rows' => 2,
            'inserted_rows' => 2,
        ]);

        MedicationImportChunk::create([
            'import_job_id' => $fixtureJob->id,
            'chunk_number' => 1,
            'start_row' => 2,
            'end_row' => 3,
            'status' => 'completed',
            'processed_count' => 2,
            'inserted_count' => 2,
        ]);

        MedicationImportError::create([
            'import_job_id' => $fixtureJob->id,
            'row_number' => 9,
            'column_name' => 'gtin',
            'error_code' => 'INVALID_FORMAT',
            'error_message' => 'bad gtin',
        ]);

        $fixtureItems = [];
        foreach (['SRC-TEST-001' => 'Amoxicillin', 'SRC-TEST-002' => 'Paracetamol'] as $code => $name) {
            $fixtureItems[] = MedicationCatalogItem::create([
                'uuid' => fake()->uuid(),
                'row_fingerprint' => hash('sha256', $code),
                'source_code' => $code,
                'generic_name' => $name,
                'status' => 'active',
            ]);
        }

        foreach ($fixtureItems as $item) {
            MedicationCatalogSectorAssignment::create([
                'catalog_item_id' => $item->id,
                'sector_type' => 'pharmacy',
                'enabled' => true,
            ]);
        }

        $fixtureMedicationId = DB::table('medications')->insertGetId([
            'company_id' => $this->company->id,
            'catalog_item_id' => $fixtureItems[0]->id,
            'uuid' => fake()->uuid(),
            'sku' => 'SRC-TEST-001',
            'generic_name' => 'Amoxicillin',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Real data that must survive.
        $realJob = MedicationImportJob::create([
            'uuid' => fake()->uuid(),
            'company_id' => $this->company->id,
            'requested_by' => $this->user->id,
            'original_filename' => 'real-q3-2026.csv',
            'storage_disk' => 'local',
            'storage_path' => 'medication-imports/real/upload.csv',
            'file_type' => 'csv',
            'file_size' => 100,
            'file_checksum' => str_repeat('b', 64),
            'status' => 'uploaded',
        ]);

        $realItem = MedicationCatalogItem::create([
            'uuid' => fake()->uuid(),
            'row_fingerprint' => hash('sha256', 'REAL-001'),
            'source_code' => 'REAL-001',
            'generic_name' => 'Real Drug',
            'status' => 'active',
        ]);

        $before = $this->counts();

        try {
            $exit = Artisan::call('medication-import:e2e-cleanup', [
                '--company-id' => $this->company->id,
            ]);
        } finally {
            // Cleanup must run even if the assertions fail, so a failing test
            // never leaks fixtures into the shared test database.
            $exit ??= Artisan::call('medication-import:e2e-cleanup', [
                '--company-id' => $this->company->id,
            ]);
        }

        $this->assertSame(0, $exit);

        $after = $this->counts();

        $this->assertSame(1, $before['fixture_jobs']);
        $this->assertSame(1, $before['fixture_chunks']);
        $this->assertSame(1, $before['fixture_errors']);
        $this->assertSame(2, $before['fixture_items']);
        $this->assertSame(2, $before['fixture_sectors']);
        $this->assertSame(1, $before['fixture_medications']);

        $this->assertSame(0, $after['fixture_jobs']);
        $this->assertSame(0, $after['fixture_chunks']);
        $this->assertSame(0, $after['fixture_errors']);
        $this->assertSame(0, $after['fixture_items']);
        $this->assertSame(0, $after['fixture_sectors']);
        $this->assertSame(0, $after['fixture_medications']);

        // Real data is untouched.
        $this->assertDatabaseHas('medication_import_jobs', ['id' => $realJob->id, 'original_filename' => 'real-q3-2026.csv']);
        $this->assertDatabaseHas('medication_catalog_items', ['id' => $realItem->id, 'source_code' => 'REAL-001']);
        $this->assertDatabaseHas('companies', ['id' => $this->company->id]);
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);

        // Deleting the medication cascade-cleaned nothing else: fixture
        // medication row is gone, real rows remain.
        $this->assertDatabaseMissing('medications', ['id' => $fixtureMedicationId]);
    }

    public function test_cleanup_dry_run_changes_nothing(): void
    {
        $item = MedicationCatalogItem::create([
            'uuid' => fake()->uuid(),
            'row_fingerprint' => hash('sha256', 'SRC-TEST-099'),
            'source_code' => 'SRC-TEST-099',
            'generic_name' => 'Dry Run Drug',
            'status' => 'active',
        ]);

        Artisan::call('medication-import:e2e-cleanup', [
            '--dry-run' => true,
            '--company-id' => $this->company->id,
        ]);

        $this->assertDatabaseHas('medication_catalog_items', ['id' => $item->id]);
    }

    public function test_cleanup_aborts_when_fixture_medication_is_referenced_without_force(): void
    {
        $item = MedicationCatalogItem::create([
            'uuid' => fake()->uuid(),
            'row_fingerprint' => hash('sha256', 'SRC-TEST-100'),
            'source_code' => 'SRC-TEST-100',
            'generic_name' => 'Referenced Drug',
            'status' => 'active',
        ]);

        $medicationId = DB::table('medications')->insertGetId([
            'company_id' => $this->company->id,
            'catalog_item_id' => $item->id,
            'uuid' => fake()->uuid(),
            'sku' => 'SRC-TEST-100',
            'generic_name' => 'Referenced Drug',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $prescriptionId = DB::table('prescriptions')->insertGetId([
            'uuid' => fake()->uuid(),
            'company_id' => $this->company->id,
            'patient_id' => $patient->id,
            'prescription_number' => 'RX-CLEANUP-TEST',
            'status' => 'active',
            'prescribed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('prescription_items')->insert([
            'prescription_id' => $prescriptionId,
            'medication_id' => $medicationId,
            'quantity' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $exit = Artisan::call('medication-import:e2e-cleanup', [
            '--company-id' => $this->company->id,
        ]);

        $this->assertNotSame(0, $exit);
        $this->assertDatabaseHas('medication_catalog_items', ['id' => $item->id]);
        $this->assertDatabaseHas('medications', ['id' => $medicationId]);

        // --force clears the block and performs the cleanup.
        $exit = Artisan::call('medication-import:e2e-cleanup', [
            '--company-id' => $this->company->id,
            '--force' => true,
        ]);

        $this->assertSame(0, $exit);
        $this->assertDatabaseMissing('medication_catalog_items', ['id' => $item->id]);
        $this->assertDatabaseMissing('medications', ['id' => $medicationId]);
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'fixture_jobs' => MedicationImportJob::where('original_filename', 'like', 'smoke-%')->count(),
            'fixture_chunks' => MedicationImportChunk::count(),
            'fixture_errors' => MedicationImportError::count(),
            'fixture_items' => MedicationCatalogItem::where('source_code', 'like', 'SRC-TEST-%')->count(),
            'fixture_sectors' => MedicationCatalogSectorAssignment::count(),
            'fixture_medications' => DB::table('medications')->count(),
        ];
    }
}
