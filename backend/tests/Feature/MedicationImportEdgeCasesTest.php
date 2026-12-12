<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MedicationImportStatus;
use App\Enums\MembershipStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationImportJob;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\MedicationImport\MedicationImportService;
use App\Services\Tenant\TenantContext;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class MedicationImportEdgeCasesTest extends TestCase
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

        $this->company = Company::factory()->create(['code' => 'EDGE-CO']);
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id]);

        $this->user = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $role = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Edge Importer']);
        $permissions = [
            'medication-imports.view',
            'medication-imports.create',
            'medication-imports.execute',
            'medication-imports.cancel',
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

    private function runImport(string $content, array $mapping, array $options = []): MedicationImportJob
    {
        $response = $this->actingUser()->post('/api/v1/pharmacy/medication-imports', [
            'file' => UploadedFile::fake()->createWithContent('medications.csv', $content),
        ]);
        $response->assertStatus(202);
        $job = MedicationImportJob::where('uuid', $response->json('data.uuid'))->firstOrFail();

        $this->actingUser()->putJson('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/mapping', array_merge([
            'mapping' => $mapping,
            'mode' => 'upsert',
            'duplicate_policy' => 'skip',
            'sectors' => ['pharmacy'],
        ], $options))->assertStatus(200);

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/dry-run')->assertStatus(202);
        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/confirm')->assertStatus(202);

        $job->refresh();

        return $job;
    }

    public function test_duplicate_rows_within_file_are_skipped(): void
    {
        $csv = implode("\n", [
            'gtin,generic_name,brand_name',
            '6291041500213,Amoxicillin,Amoxil',
            '6291041500213,Amoxicillin,Amoxil',
            '6291041500213,Amoxicillin,Amoxil',
        ]);

        $job = $this->runImport($csv, [
            'gtin' => 'gtin',
            'generic_name' => 'generic_name',
            'brand_name' => 'brand_name',
        ]);

        $this->assertSame(1, $job->inserted_rows);
        $this->assertSame(2, $job->skipped_rows);
        $this->assertSame(0, $job->failed_rows);
        $this->assertSame(1, MedicationCatalogItem::count());
    }

    public function test_duplicate_policy_reject_records_errors(): void
    {
        $csv = implode("\n", [
            'gtin,generic_name,brand_name',
            '6291041500213,Amoxicillin,Amoxil',
            '6291041500213,Amoxicillin,Amoxil',
        ]);

        $job = $this->runImport($csv, [
            'gtin' => 'gtin',
            'generic_name' => 'generic_name',
            'brand_name' => 'brand_name',
        ], ['duplicate_policy' => 'reject']);

        $this->assertSame(1, $job->inserted_rows);
        $this->assertSame(1, $job->failed_rows);
        $this->assertSame(MedicationImportStatus::CompletedWithErrors, $job->status);
    }

    public function test_identifier_conflict_with_existing_catalog_row(): void
    {
        MedicationCatalogItem::factory()->create([
            'gtin' => '6291041500213',
            'generic_name' => 'Existing Row',
            'row_fingerprint' => 'existing-fingerprint',
        ]);

        $csv = implode("\n", [
            'gtin,generic_name,brand_name',
            '6291041500213,New Row,New Brand',
        ]);

        $job = $this->runImport($csv, [
            'gtin' => 'gtin',
            'generic_name' => 'generic_name',
            'brand_name' => 'brand_name',
        ]);

        $this->assertSame(0, $job->inserted_rows);
        $this->assertSame(1, $job->skipped_rows);
    }

    public function test_import_mode_insert_skips_existing(): void
    {
        MedicationCatalogItem::factory()->create([
            'gtin' => '6291041500213',
            'generic_name' => 'Amoxicillin',
            'brand_name' => 'Original Brand',
            'row_fingerprint' => 'existing-fp-1',
        ]);

        $csv = implode("\n", [
            'gtin,generic_name,brand_name',
            '6291041500213,Amoxicillin,Updated Brand',
            '6291041500244,New Drug,New Brand',
        ]);

        $job = $this->runImport($csv, [
            'gtin' => 'gtin',
            'generic_name' => 'generic_name',
            'brand_name' => 'brand_name',
        ], ['mode' => 'insert']);

        $this->assertSame(1, $job->inserted_rows);
        $this->assertSame(1, $job->skipped_rows);
        $this->assertSame('Original Brand', MedicationCatalogItem::where('gtin', '6291041500213')->value('brand_name'));
        $this->assertSame('New Drug', MedicationCatalogItem::where('gtin', '6291041500244')->value('generic_name'));
    }

    public function test_xlsx_file_is_supported(): void
    {
        $rows = [
            ['gtin', 'generic_name', 'brand_name'],
            ['6291041500213', 'Amoxicillin', 'Amoxil'],
            ['6291041500251', 'Ceftriaxone', 'Rocephin'],
        ];

        $path = tempnam(sys_get_temp_dir(), 'imp_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        $file = new UploadedFile($path, 'medications.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingUser()->post('/api/v1/pharmacy/medication-imports', ['file' => $file]);
        $response->assertStatus(202);

        $job = MedicationImportJob::where('uuid', $response->json('data.uuid'))->firstOrFail();
        $this->assertSame('xlsx', $job->file_type->value);
        $this->assertSame(2, $job->total_rows);

        unlink($path);
    }

    public function test_arabic_headers_and_arabic_digits_are_normalized(): void
    {
        $csv = implode("\n", [
            'الباركود العالمي,الاسم العلمي,الاسم التجاري,التركيز,وحدة التركيز',
            '6291041500213,باراسيتامول,بنادول,٥٠٠,مجم',
        ]);

        $job = $this->runImport($csv, [
            'gtin' => 'الباركود العالمي',
            'generic_name' => 'الاسم العلمي',
            'brand_name' => 'الاسم التجاري',
            'strength_value' => 'التركيز',
            'strength_unit' => 'وحدة التركيز',
        ]);

        $this->assertSame(1, $job->inserted_rows);

        $item = MedicationCatalogItem::firstOrFail();
        $this->assertSame('باراسيتامول', $item->generic_name);
        $this->assertSame('500.000000', $item->strength_value);
        $this->assertSame('6291041500213', $item->gtin);
    }

    public function test_chunk_processing_is_idempotent_on_reentry(): void
    {
        $job = $this->createStagedJob();

        $service = app(MedicationImportService::class);
        $service->processChunk($job, 1);
        $before = MedicationCatalogItem::count();

        // Re-enter the same chunk: must be a no-op.
        $service->processChunk($job, 1);

        $this->assertSame($before, MedicationCatalogItem::count());
        $this->assertSame(1, $before);
    }

    private function createStagedJob(): MedicationImportJob
    {
        $csv = implode("\n", [
            'gtin,generic_name,brand_name',
            '6291041500213,Amoxicillin,Amoxil',
        ]);

        $response = $this->actingUser()->post('/api/v1/pharmacy/medication-imports', [
            'file' => UploadedFile::fake()->createWithContent('medications.csv', $csv),
        ]);
        $job = MedicationImportJob::where('uuid', $response->json('data.uuid'))->firstOrFail();

        $this->actingUser()->putJson('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/mapping', [
            'mapping' => ['gtin' => 'gtin', 'generic_name' => 'generic_name', 'brand_name' => 'brand_name'],
            'mode' => 'upsert',
            'duplicate_policy' => 'skip',
            'sectors' => ['pharmacy'],
        ])->assertStatus(200);

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/dry-run')->assertStatus(202);

        $job->refresh();
        $job->status = 'queued';
        $job->save();

        return $job;
    }

    public function test_row_start_skips_prefix_rows(): void
    {
        $csv = implode("\n", [
            'gtin,generic_name,brand_name',
            '6291041500213,Amoxicillin,Amoxil',
            '6291041500220,Paracetamol,Panadol',
        ]);

        $response = $this->actingUser()->post('/api/v1/pharmacy/medication-imports', [
            'file' => UploadedFile::fake()->createWithContent('medications.csv', $csv),
        ]);
        $job = MedicationImportJob::where('uuid', $response->json('data.uuid'))->firstOrFail();

        $this->actingUser()->putJson('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/mapping', [
            'mapping' => ['gtin' => 'gtin', 'generic_name' => 'generic_name', 'brand_name' => 'brand_name'],
            'mode' => 'upsert',
            'duplicate_policy' => 'skip',
            'sectors' => ['pharmacy'],
            'row_start' => 3,
        ])->assertStatus(200);

        $this->actingUser()->post('/api/v1/pharmacy/medication-imports/'.$job->uuid.'/dry-run')->assertStatus(202);

        $job->refresh();
        $this->assertSame(1, $job->dry_run_json['valid_rows']);
        $this->assertSame(2, $job->dry_run_json['total_rows']);
    }
}
