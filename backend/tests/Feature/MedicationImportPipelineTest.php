<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MedicationImportStatus;
use App\Enums\MembershipStatus;
use App\Jobs\MedicationImport\ValidateMedicationImportJob;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationCatalogSectorAssignment;
use App\Models\MedicationImportChunk;
use App\Models\MedicationImportError;
use App\Models\MedicationImportJob;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\MedicationImport\MedicationImportService;
use App\Services\Tenant\TenantContext;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MedicationImportPipelineTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Branch $branch;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PermissionSeeder::class);

        $this->company = Company::factory()->create(['code' => 'IMP-CO', 'name' => 'Import Test Company']);
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id]);

        $this->user = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $role = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Import Manager']);
        $permissions = [
            'medication-catalog.view',
            'medication-imports.view',
            'medication-imports.create',
            'medication-imports.execute',
            'medication-imports.cancel',
            'medication-imports.download-errors',
        ];
        foreach ($permissions as $code) {
            $permission = Permission::firstOrCreate(['code' => $code], ['name' => $code, 'module' => 'pharmacy', 'description' => $code]);
            $role->permissions()->attach($permission->id);
        }
        (new AssignRoleAction)->execute($this->user, $membership, $role);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($this->branch);
    }

    private function actingUser(): self
    {
        return $this->actingAs($this->user)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ]);
    }

    private function csvFile(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('medications.csv', $content);
    }

    private function baseCsv(): string
    {
        return implode("\n", [
            'source_code,gtin,barcode,generic_name,brand_name,strength_value,strength_unit,dosage_form,manufacturer',
            'SRC-1,6291041500213,1111111111111,Amoxicillin,Amoxil,500,mg,Capsule,Pfizer',
            'SRC-2,6291041500220,2222222222222,Paracetamol,Panadol,500,mg,Tablet,GSK',
            'SRC-3,6291041500237,3333333333333,Ibuprofen,Brufen,400,mg,Tablet,Abbott',
        ]);
    }

    private function createUploadedJob(string $content): MedicationImportJob
    {
        $response = $this->actingUser()->post('/api/v1/pharmacy/medication-imports', [
            'file' => $this->csvFile($content),
        ]);

        $response->assertStatus(202);

        return MedicationImportJob::where('uuid', $response->json('data.uuid'))->firstOrFail();
    }

    private function mapAndDryRun(MedicationImportJob $job): void
    {
        $this->actingUser()->putJson('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/mapping', [
            'mapping' => [
                'source_code' => 'source_code',
                'gtin' => 'gtin',
                'barcode' => 'barcode',
                'generic_name' => 'generic_name',
                'brand_name' => 'brand_name',
                'strength_value' => 'strength_value',
                'strength_unit' => 'strength_unit',
                'dosage_form' => 'dosage_form',
                'manufacturer' => 'manufacturer',
            ],
            'mode' => 'upsert',
            'duplicate_policy' => 'skip',
            'sectors' => ['pharmacy', 'clinic'],
        ])->assertStatus(200);

        $dryRunResponse = $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/dry-run');
        $dryRunResponse->assertStatus(202);

        $job->refresh();
        $this->assertSame(MedicationImportStatus::Ready, $job->status);
    }

    public function test_upload_validates_file_and_stores_metadata(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());

        $this->assertSame(3, $job->total_rows);
        $this->assertSame(MedicationImportStatus::Uploaded, $job->status);
        $this->assertSame(64, strlen($job->file_checksum));
        $this->assertSame('csv', $job->file_type->value);
        $this->assertNotNull($job->options_json['headers']);
        $this->assertCount(3, $job->options_json['sample']);
    }

    public function test_dry_run_produces_correct_summary_and_chunks(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());
        $this->mapAndDryRun($job);

        $dryRun = $job->dry_run_json;

        $this->assertSame(3, $dryRun['valid_rows']);
        $this->assertSame(3, $dryRun['new_rows']);
        $this->assertSame(0, $dryRun['invalid_rows']);
        $this->assertSame(1, $dryRun['chunks']);
        $this->assertNotNull($dryRun['duration_ms']);

        $this->assertSame(1, $job->chunk_count);
    }

    public function test_confirm_processes_chunks_and_creates_catalog_items(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());
        $this->mapAndDryRun($job);

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/confirm')
            ->assertStatus(202);

        $job->refresh();
        $this->assertSame(MedicationImportStatus::Completed, $job->status);
        $this->assertSame(3, $job->inserted_rows);
        $this->assertSame(3, $job->processed_rows);
        $this->assertSame(0, $job->failed_rows);
        $this->assertSame(3, $job->total_rows);

        $this->assertSame(3, MedicationCatalogItem::count());
        $item = MedicationCatalogItem::where('gtin', '6291041500213')->firstOrFail();
        $this->assertSame('Amoxicillin', $item->generic_name);
        $this->assertSame('Amoxil', $item->brand_name);
        $this->assertSame('500.000000', $item->strength_value);
        $this->assertSame('mg', $item->strength_unit);

        $this->assertCount(2, MedicationCatalogSectorAssignment::where('catalog_item_id', $item->id)->get());
        $this->assertTrue(MedicationImportChunk::where('import_job_id', $job->id)->first()->status === 'completed');
    }

    public function test_reimporting_same_file_updates_instead_of_duplicating(): void
    {
        $first = $this->createUploadedJob($this->baseCsv());
        $this->mapAndDryRun($first);
        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$first->uuid.'/confirm')->assertStatus(202);

        $this->assertSame(3, MedicationCatalogItem::count());

        $second = $this->createUploadedJob(str_replace('Amoxil', 'Amoxil X', $this->baseCsv()));
        $this->mapAndDryRun($second);

        $dryRun = $second->dry_run_json;
        $this->assertSame(0, $dryRun['new_rows']);
        $this->assertSame(3, $dryRun['update_rows']);

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$second->uuid.'/confirm')->assertStatus(202);

        $second->refresh();
        $this->assertSame(3, $second->updated_rows);
        $this->assertSame(0, $second->inserted_rows);
        $this->assertSame(3, MedicationCatalogItem::count());
        $this->assertSame('Amoxil X', MedicationCatalogItem::where('gtin', '6291041500213')->value('brand_name'));
    }

    public function test_invalid_rows_are_recorded_and_report_can_be_downloaded(): void
    {
        $csv = implode("\n", [
            'gtin,generic_name,brand_name',
            'not-a-gtin,,Missing Name',
            '6291041500213,Valid Row,Valid Brand',
            '123,Short GTIN,Mixed',
        ]);

        $job = $this->createUploadedJob($csv);
        $this->mapAndDryRun($job);

        $this->assertSame(2, $job->dry_run_json['invalid_rows']);
        $this->assertSame(2, MedicationImportError::count());

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/confirm')->assertStatus(202);

        $job->refresh();
        $this->assertSame(MedicationImportStatus::CompletedWithErrors, $job->status);
        $this->assertSame(1, $job->inserted_rows);
        $this->assertSame(2, $job->error_count);

        $download = $this->actingUser()->get('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/errors/download');
        $download->assertStatus(200);
        $download->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('row_number', $download->streamedContent());
        $this->assertStringContainsString('GTIN_INVALID', $download->streamedContent());
    }

    public function test_confirm_before_dry_run_is_rejected_with_conflict(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/confirm')
            ->assertStatus(409);
    }

    public function test_cancel_stops_job_and_cleans_up(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());
        $this->mapAndDryRun($job);

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/cancel')
            ->assertStatus(200);

        $job->refresh();
        $this->assertSame(MedicationImportStatus::Cancelled, $job->status);
        $this->assertNotNull($job->cancelled_at);
    }

    public function test_pause_and_resume_cycle(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());
        $this->mapAndDryRun($job);
        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/confirm')->assertStatus(202);

        // Processing is synchronous in tests, so the chain finished before we
        // could pause it. Simulate a mid-chain pause instead.
        $job->refresh();
        $job->status = MedicationImportStatus::Paused;
        $job->save();

        // A paused job must not process chunks.
        $service = app(MedicationImportService::class);
        $this->assertFalse($service->processChunk($job, 1));

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/resume')
            ->assertStatus(202);

        $job->refresh();
        $this->assertSame(MedicationImportStatus::Completed, $job->status);
        $this->assertSame(3, $job->inserted_rows);

        // Terminal jobs cannot be cancelled.
        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/cancel')
            ->assertStatus(409);
    }

    public function test_progress_endpoint_reports_honest_totals(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());
        $this->mapAndDryRun($job);

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/confirm')->assertStatus(202);

        $response = $this->actingUser()->getJson('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/progress')
            ->assertStatus(200);

        $progress = $response->json('data');
        $this->assertSame('completed', $progress['status']);
        $this->assertSame(100, $progress['percent']);
        $this->assertSame(3, $progress['processed_rows']);
        $this->assertSame(3, $progress['inserted_rows']);
        $this->assertSame(1, $progress['total_chunks']);
    }

    public function test_import_jobs_are_company_scoped(): void
    {
        $job = $this->createUploadedJob($this->baseCsv());

        $otherCompany = Company::factory()->create(['code' => 'OTHER-CO']);
        $otherUser = User::factory()->create();
        $otherMembership = CompanyMembership::factory()->create([
            'user_id' => $otherUser->id,
            'company_id' => $otherCompany->id,
            'status' => MembershipStatus::Active,
        ]);
        $otherRole = Role::factory()->create(['company_id' => $otherCompany->id, 'name' => 'Other Admin']);
        foreach (['medication-imports.view', 'medication-imports.create'] as $code) {
            $permission = Permission::firstOrCreate(['code' => $code], ['name' => $code, 'module' => 'pharmacy', 'description' => $code]);
            $otherRole->permissions()->attach($permission->id);
        }
        (new AssignRoleAction)->execute($otherUser, $otherMembership, $otherRole);

        $context = app(TenantContext::class);
        $context->setCompany($otherCompany);

        $this->actingAs($otherUser)->withHeaders([
            'X-Company-ID' => $otherCompany->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ])->getJson('/api/v1/pharmacy/medication-imports/'.$job->uuid)
            ->assertStatus(404);
    }

    public function test_without_permission_upload_is_forbidden(): void
    {
        $noAccess = User::factory()->create();
        CompanyMembership::factory()->create([
            'user_id' => $noAccess->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
        ]);

        $this->actingAs($noAccess)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ])->post('/api/v1/pharmacy/medication-imports', [
            'file' => $this->csvFile($this->baseCsv()),
        ])->assertStatus(403);
    }

    public function test_invalid_file_type_is_rejected(): void
    {
        $this->actingUser()->post('/api/v1/pharmacy/medication-imports', [
            'file' => UploadedFile::fake()->createWithContent('medications.txt', 'a,b,c'),
        ])->assertStatus(422);
    }

    public function test_queue_dispatches_validation_job_on_upload(): void
    {
        Queue::fake();

        $response = $this->actingUser()->post('/api/v1/pharmacy/medication-imports', [
            'file' => $this->csvFile($this->baseCsv()),
        ]);
        $response->assertStatus(202);

        Queue::assertPushed(ValidateMedicationImportJob::class);
    }
}
