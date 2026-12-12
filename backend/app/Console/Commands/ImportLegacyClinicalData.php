<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\Tenant\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLegacyClinicalData extends Command
{
    protected $signature = 'medcore:import-legacy-clinical
        {--execute : Actually perform the import (dry-run by default)}
        {--source= : Path to the legacy SQLite database file}
        {--company-uuid= : Target company UUID to import into}';

    protected $description = 'Import legacy Prisma/SQLite clinical data into the current tenant';

    private const EXPECTED_CHECKSUM = '3e535d70f809974d9cd8e58b53310e9220d2179b121b4480e6b48f386dad1655';

    private function expectedChecksum(): string
    {
        return (string) config('medcore.legacy_import_checksum', self::EXPECTED_CHECKSUM);
    }

    public function handle(TenantContext $tenantContext): int
    {
        $path = $this->option('source');
        if ($path === null) {
            $this->error('Missing --source=<path>. Example: --source=/legacy/custom.db');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $companyUuid = $this->option('company-uuid');

        if (! is_readable($path)) {
            $this->error("Legacy database not readable at: {$path}");

            return self::FAILURE;
        }

        $actualChecksum = hash_file('sha256', $path);
        if ($actualChecksum !== $this->expectedChecksum()) {
            $this->error('Legacy database checksum mismatch. Expected: '.self::EXPECTED_CHECKSUM);
            $this->error('Actual: '.$actualChecksum);
            $this->warn('Database may have been modified. Aborting for safety.');

            return self::FAILURE;
        }
        $this->info("Checksum verified: {$actualChecksum}");

        if ($companyUuid === null) {
            $companyUuid = $tenantContext->getCompanyUuid();
            if ($companyUuid === null) {
                $this->error('No tenant context. Use --company-uuid or set tenant context first.');

                return self::FAILURE;
            }
        }

        $company = Company::query()->where('uuid', $companyUuid)->first();
        if ($company === null) {
            $this->error("Company not found for UUID: {$companyUuid}");

            return self::FAILURE;
        }

        $this->info("Target company: {$company->name} ({$company->uuid})");
        if ($dryRun) {
            $this->warn('DRY-RUN MODE: No data will be written. Use --execute to import.');
        }

        try {
            $pdo = new \PDO('sqlite:'.$path);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $stats = [
                'patients' => $this->importTable($pdo, $company, 'Patient', $dryRun),
                'doctors' => $this->importTable($pdo, $company, 'Doctor', $dryRun),
            ];

            $this->newLine();
            $this->info('Import summary:');
            foreach ($stats as $table => $result) {
                $this->line(sprintf(
                    '  %-10s imported: %d, skipped: %d, rejected: %d',
                    $table,
                    $result['imported'],
                    $result['skipped'],
                    $result['rejected'],
                ));
            }

            if ($dryRun) {
                $this->newLine();
                $this->warn('Dry-run complete. Run with --execute to perform the import.');
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Import failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * @return array{imported: int, skipped: int, rejected: int}
     */
    private function importTable(\PDO $pdo, Company $company, string $table, bool $dryRun): array
    {
        $stats = ['imported' => 0, 'skipped' => 0, 'rejected' => 0];
        $legacyRows = $pdo->query("SELECT * FROM \"{$table}\"")->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($legacyRows)) {
            $this->line("  No legacy {$table} records found.");

            return $stats;
        }

        $this->newLine();
        $this->line('Found '.count($legacyRows)." legacy {$table} records.");

        foreach ($legacyRows as $row) {
            $result = match ($table) {
                'Patient' => $this->importPatient($row, $company, $dryRun),
                'Doctor' => $this->importDoctor($row, $company, $dryRun),
                default => throw new \RuntimeException("Unknown table: {$table}"),
            };

            $stats[$result]++;
        }

        return $stats;
    }

    private function importPatient(array $row, Company $company, bool $dryRun): string
    {
        $uuid = (string) $row['id'];
        $name = (string) $row['name'];
        $phone = (string) $row['phone'];

        if (empty($uuid) || empty($name) || empty($phone)) {
            $this->line('    REJECT: Patient row missing required fields.');

            return 'rejected';
        }

        if (Patient::query()->where('uuid', $uuid)->exists()) {
            $this->line('    SKIP: Patient already exists.');

            return 'skipped';
        }

        if ($dryRun) {
            $this->line('    WOULD IMPORT: Patient (id='.substr($uuid, 0, 8).'…)');

            return 'imported';
        }

        $medicalRecordNumber = $this->generateMedicalRecordNumber($company, $uuid);

        DB::transaction(function () use ($row, $company, $uuid, $name, $phone, $medicalRecordNumber) {
            Patient::query()->create([
                'uuid' => $uuid,
                'company_id' => $company->id,
                'medical_record_number' => $medicalRecordNumber,
                'name' => $name,
                'name_ar' => $row['nameAr'] ?? null,
                'national_id' => $row['nationalId'] ?? null,
                'email' => $row['email'] ?? null,
                'phone' => $phone,
                'gender' => strtolower((string) ($row['gender'] ?? 'male')),
                'date_of_birth' => $row['dob'] ?? null,
                'blood_type' => isset($row['bloodType']) ? strtolower((string) $row['bloodType']) : null,
                'status' => $row['status'] ?? 'active',
                'address' => $row['address'] ?? null,
                'emergency_contact' => $row['emergencyContact'] ?? null,
                'insurance_provider' => $row['insuranceProvider'] ?? null,
                'allergies' => $this->decodeJsonField($row['allergies'] ?? null),
                'chronic_diseases' => $this->decodeJsonField($row['chronicDiseases'] ?? null),
                'notes' => $row['notes'] ?? null,
                'created_at' => $row['createdAt'],
                'updated_at' => $row['updatedAt'],
            ]);
        });

        $this->line('    IMPORTED: Patient (id='.substr($uuid, 0, 8).'…)');

        return 'imported';
    }

    private function importDoctor(array $row, Company $company, bool $dryRun): string
    {
        $uuid = (string) $row['id'];
        $name = (string) $row['name'];
        $phone = (string) $row['phone'];
        $specialty = (string) $row['specialty'];

        if (empty($uuid) || empty($name) || empty($phone) || empty($specialty)) {
            $this->line('    REJECT: Doctor row missing required fields.');

            return 'rejected';
        }

        if (Doctor::query()->where('uuid', $uuid)->exists()) {
            $this->line('    SKIP: Doctor already exists.');

            return 'skipped';
        }

        if ($dryRun) {
            $this->line('    WOULD IMPORT: Doctor (id='.substr($uuid, 0, 8).'…)');

            return 'imported';
        }

        DB::transaction(function () use ($row, $company, $uuid, $name, $phone, $specialty) {
            Doctor::query()->create([
                'uuid' => $uuid,
                'company_id' => $company->id,
                'name' => $name,
                'name_ar' => $row['nameAr'] ?? null,
                'email' => $row['email'] ?? null,
                'phone' => $phone,
                'specialty' => $specialty,
                'department' => $row['department'] ?? $specialty,
                'license_number' => $row['licenseNo'] ?? null,
                'education' => $row['education'] ?? null,
                'experience_years' => (int) ($row['experience'] ?? 0),
                'consultation_fee' => (float) ($row['fee'] ?? 0),
                'rating' => (float) ($row['rating'] ?? 0),
                'status' => $row['status'] ?? 'available',
                'created_at' => $row['createdAt'],
                'updated_at' => $row['updatedAt'],
            ]);
        });

        $this->line('    IMPORTED: Doctor (id='.substr($uuid, 0, 8).'…)');

        return 'imported';
    }

    private function generateMedicalRecordNumber(Company $company, string $uuid): string
    {
        $base = 'MRN-'.strtoupper(substr($uuid, 0, 12));
        $candidate = $base;

        for ($i = 2; Patient::query()->where('company_id', $company->id)->where('medical_record_number', $candidate)->exists(); $i++) {
            $candidate = $base.'-'.$i;
        }

        return $candidate;
    }

    private function decodeJsonField(mixed $value): ?array
    {
        if (! is_string($value) || trim($value) === '' || $value === '[]' || $value === '{}') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }
}
