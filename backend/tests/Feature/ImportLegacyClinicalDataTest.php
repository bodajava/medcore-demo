<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Gender;
use App\Models\Company;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportLegacyClinicalDataTest extends TestCase
{
    use RefreshDatabase;

    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixturePath = tempnam(sys_get_temp_dir(), 'legacy_import_').'.db';
        $this->buildFixture();
    }

    protected function tearDown(): void
    {
        @unlink($this->fixturePath);

        parent::tearDown();
    }

    private function buildFixture(): void
    {
        $pdo = new \PDO('sqlite:'.$this->fixturePath);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $pdo->exec('CREATE TABLE Patient (
            id TEXT PRIMARY KEY, name TEXT, nameAr TEXT, email TEXT, phone TEXT,
            gender TEXT, dob TEXT, bloodType TEXT, status TEXT, address TEXT,
            emergencyContact TEXT, notes TEXT, createdAt TEXT, updatedAt TEXT
        )');
        $pdo->exec('CREATE TABLE Doctor (
            id TEXT PRIMARY KEY, name TEXT, nameAr TEXT, email TEXT, phone TEXT,
            specialty TEXT, licenseNo TEXT, education TEXT, status TEXT,
            createdAt TEXT, updatedAt TEXT
        )');

        $pdo->exec("INSERT INTO Patient (id, name, nameAr, email, phone, gender, dob, bloodType, status, createdAt, updatedAt)
            VALUES ('legacy-p-1', 'Legacy Patient One', 'مريض تجريبي', 'legacy.patient@example.test', '+201000000001', 'male', '1985-05-12', 'O+', 'active', '2020-01-01 00:00:00', '2020-01-01 00:00:00')");
        $pdo->exec("INSERT INTO Patient (id, name, phone, createdAt, updatedAt)
            VALUES ('legacy-p-invalid', '', '', '2020-01-01 00:00:00', '2020-01-01 00:00:00')");
        $pdo->exec("INSERT INTO Doctor (id, name, phone, specialty, licenseNo, status, createdAt, updatedAt)
            VALUES ('legacy-d-1', 'Legacy Doctor One', '+201000000002', 'Cardiology', 'LIC-1001', 'available', '2020-01-01 00:00:00', '2020-01-01 00:00:00')");

        config()->set('medcore.legacy_import_checksum', hash_file('sha256', $this->fixturePath));
    }

    public function test_fails_when_source_option_missing(): void
    {
        $this->artisan('medcore:import-legacy-clinical')
            ->expectsOutputToContain('Missing --source')
            ->assertExitCode(1);
    }

    public function test_aborts_on_checksum_mismatch(): void
    {
        config()->set('medcore.legacy_import_checksum', str_repeat('0', 64));

        $this->artisan('medcore:import-legacy-clinical', ['--source' => $this->fixturePath])
            ->expectsOutputToContain('checksum mismatch')
            ->assertExitCode(1);

        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('doctors', 0);
    }

    public function test_fails_when_company_not_found(): void
    {
        $this->artisan('medcore:import-legacy-clinical', [
            '--source' => $this->fixturePath,
            '--company-uuid' => 'does-not-exist',
        ])
            ->expectsOutputToContain('Company not found')
            ->assertExitCode(1);
    }

    public function test_dry_run_writes_nothing_and_prints_counts_only(): void
    {
        $company = Company::factory()->create(['code' => 'CMP-IMP', 'name' => 'Import Co']);

        $this->artisan('medcore:import-legacy-clinical', [
            '--source' => $this->fixturePath,
            '--company-uuid' => $company->uuid,
        ])
            ->expectsOutputToContain('DRY-RUN MODE')
            ->expectsOutputToContain('Import summary:')
            ->expectsOutputToContain('imported: 1, skipped: 0, rejected: 1')
            ->doesntExpectOutputToContain('Legacy Patient One')
            ->assertExitCode(0);

        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('doctors', 0);
    }

    public function test_execute_imports_scoped_to_target_company(): void
    {
        $companyA = Company::factory()->create(['code' => 'CMP-A2', 'name' => 'Company A']);
        $companyB = Company::factory()->create(['code' => 'CMP-B2', 'name' => 'Company B']);

        $this->artisan('medcore:import-legacy-clinical', [
            '--source' => $this->fixturePath,
            '--company-uuid' => $companyA->uuid,
            '--execute' => true,
        ])
            ->expectsOutputToContain('Import summary:')
            ->expectsOutputToContain('imported: 1, skipped: 0, rejected: 1')
            ->doesntExpectOutputToContain('Legacy Patient One')
            ->assertExitCode(0);

        $patient = Patient::query()->where('uuid', 'legacy-p-1')->first();
        $this->assertNotNull($patient);
        $this->assertSame($companyA->id, $patient->company_id);
        $this->assertSame('Legacy Patient One', $patient->name);
        $this->assertSame('مريض تجريبي', $patient->name_ar);
        $this->assertSame(Gender::Male, $patient->gender);

        $doctor = Doctor::query()->where('uuid', 'legacy-d-1')->first();
        $this->assertNotNull($doctor);
        $this->assertSame($companyA->id, $doctor->company_id);
        $this->assertSame('Cardiology', $doctor->specialty);

        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('doctors', 1);
        $this->assertDatabaseMissing('patients', ['uuid' => 'legacy-p-invalid']);
        $this->assertDatabaseCount('patients', 1);

        Patient::query()->where('uuid', 'legacy-p-1')->first()?->forceDelete();
        Doctor::query()->where('uuid', 'legacy-d-1')->first()?->forceDelete();

        $this->artisan('medcore:import-legacy-clinical', [
            '--source' => $this->fixturePath,
            '--company-uuid' => $companyB->uuid,
            '--execute' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('patients', 1);
        $this->assertSame($companyB->id, Patient::query()->where('uuid', 'legacy-p-1')->first()->company_id);
    }

    public function test_duplicate_records_are_skipped_on_re_run(): void
    {
        $company = Company::factory()->create(['code' => 'CMP-RE', 'name' => 'Reimport Co']);

        $this->artisan('medcore:import-legacy-clinical', [
            '--source' => $this->fixturePath,
            '--company-uuid' => $company->uuid,
            '--execute' => true,
        ])->assertExitCode(0);

        $this->artisan('medcore:import-legacy-clinical', [
            '--source' => $this->fixturePath,
            '--company-uuid' => $company->uuid,
            '--execute' => true,
        ])
            ->expectsOutputToContain('imported: 0, skipped: 1, rejected: 1')
            ->assertExitCode(0);

        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('doctors', 1);
    }
}
