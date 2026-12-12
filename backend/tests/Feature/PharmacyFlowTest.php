<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Enums\PrescriptionStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\Medication;
use App\Models\MedicationBatch;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyFlowTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Branch $branch;

    private User $pharmacist;

    private Patient $patient;

    private Doctor $doctor;

    private Medication $amoxicillin;

    private MedicationBatch $batch1;

    private MedicationBatch $batch2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->company = Company::factory()->create(['code' => 'PHARM-CO', 'name' => 'Pharmacy Test Company']);
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id, 'name' => 'Main Pharmacy Branch']);

        $this->pharmacist = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $this->pharmacist->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $role = Role::factory()->create([
            'company_id' => $this->company->id,
            'name' => 'Pharmacist',
        ]);

        $permissions = [
            'pharmacy.view',
            'pharmacy.medications.manage',
            'pharmacy.inventory.manage',
            'pharmacy.prescriptions.create',
            'pharmacy.dispense',
            'pharmacy.controlled.dispense',
        ];

        foreach ($permissions as $code) {
            $permission = Permission::firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'module' => 'pharmacy', 'description' => $code]
            );
            $role->permissions()->attach($permission->id);
        }

        (new AssignRoleAction)->execute($this->pharmacist, $membership, $role);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($this->branch);

        $this->patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $this->doctor = Doctor::factory()->create(['company_id' => $this->company->id]);

        $this->amoxicillin = Medication::create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'sku' => 'SKU-AMX-500',
            'brand_name' => 'Amoxil 500mg',
            'generic_name' => 'Amoxicillin',
            'dosage_form' => 'Capsule',
            'strength' => '500mg',
            'unit' => 'capsule',
            'controlled_substance' => false,
            'status' => 'active',
        ]);

        // FEFO Batch 1 (earlier expiry)
        $this->batch1 = MedicationBatch::create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'medication_id' => $this->amoxicillin->id,
            'batch_number' => 'BATCH-AMX-EARLY',
            'quantity_received' => '10.000',
            'quantity_available' => '10.000',
            'expiry_date' => now()->addMonths(2)->toDateString(),
            'received_at' => now(),
        ]);

        // FEFO Batch 2 (later expiry)
        $this->batch2 = MedicationBatch::create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'medication_id' => $this->amoxicillin->id,
            'batch_number' => 'BATCH-AMX-LATE',
            'quantity_received' => '50.000',
            'quantity_available' => '50.000',
            'expiry_date' => now()->addYear()->toDateString(),
            'received_at' => now(),
        ]);
    }

    private function withTenantContext(User $user): self
    {
        return $this->actingAs($user)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ]);
    }

    public function test_medication_creation_and_unique_sku_per_company(): void
    {
        $response = $this->withTenantContext($this->pharmacist)
            ->postJson('/api/v1/pharmacy/medications', [
                'sku' => 'SKU-PAN-500',
                'generic_name' => 'Paracetamol',
                'brand_name' => 'Panadol',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'tablet',
                'controlled_substance' => false,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'SKU-PAN-500');

        // Duplicate SKU in same company rejected
        $this->withTenantContext($this->pharmacist)
            ->postJson('/api/v1/pharmacy/medications', [
                'sku' => 'SKU-PAN-500',
                'generic_name' => 'Paracetamol',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'tablet',
            ])
            ->assertStatus(422);
    }

    public function test_fefo_allocation_order(): void
    {
        $prescriptionData = [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'items' => [
                [
                    'medication_uuid' => $this->amoxicillin->uuid,
                    'quantity' => 15,
                ],
            ],
        ];

        $response = $this->withTenantContext($this->pharmacist)
            ->postJson('/api/v1/pharmacy/prescriptions', $prescriptionData);

        $prescriptionUuid = $response->json('data.uuid');
        $prescription = Prescription::query()->where('uuid', $prescriptionUuid)->firstOrFail();

        $dispenseResponse = $this->withTenantContext($this->pharmacist)
            ->postJson("/api/v1/pharmacy/prescriptions/{$prescriptionUuid}/dispense", [
                'branch_uuid' => $this->branch->uuid,
                'items' => [
                    [
                        'prescription_item_id' => $prescription->items[0]->id,
                        'quantity_dispensed' => 15,
                    ],
                ],
            ]);

        $dispenseResponse->assertCreated()
            ->assertJsonPath('data.status', 'completed');

        // Batch 1 (earlier expiry) should be completely emptied (10 -> 0)
        $this->batch1->refresh();
        $this->assertEquals('0.000', $this->batch1->quantity_available);

        // Batch 2 (later expiry) should cover the remaining 5 (50 -> 45)
        $this->batch2->refresh();
        $this->assertEquals('45.000', $this->batch2->quantity_available);
    }

    public function test_expired_batch_is_excluded(): void
    {
        // Create an expired batch
        MedicationBatch::create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'medication_id' => $this->amoxicillin->id,
            'batch_number' => 'BATCH-EXPIRED',
            'quantity_received' => '100.000',
            'quantity_available' => '100.000',
            'expiry_date' => now()->subDay()->toDateString(),
            'received_at' => now()->subYear(),
        ]);

        // Zero out non-expired batches
        $this->batch1->update(['quantity_available' => '0.000']);
        $this->batch2->update(['quantity_available' => '0.000']);

        $prescription = Prescription::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'prescription_number' => 'RX-EXP-TEST',
            'status' => PrescriptionStatus::Active,
            'prescribed_at' => now(),
            'created_by' => $this->pharmacist->id,
        ]);

        $item = $prescription->items()->create([
            'medication_id' => $this->amoxicillin->id,
            'quantity' => 10,
        ]);

        // Attempting to dispense should fail because only expired stock is present
        $this->withTenantContext($this->pharmacist)
            ->postJson("/api/v1/pharmacy/prescriptions/{$prescription->uuid}/dispense", [
                'branch_uuid' => $this->branch->uuid,
                'items' => [
                    ['prescription_item_id' => $item->id, 'quantity_dispensed' => 10],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'PHARMACY_INSUFFICIENT_STOCK');
    }

    public function test_insufficient_stock_rejection(): void
    {
        $prescriptionData = [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'items' => [
                [
                    'medication_uuid' => $this->amoxicillin->uuid,
                    'quantity' => 150,
                ],
            ],
        ];

        $response = $this->withTenantContext($this->pharmacist)
            ->postJson('/api/v1/pharmacy/prescriptions', $prescriptionData);
        $prescriptionUuid = $response->json('data.uuid');
        $prescription = Prescription::query()->where('uuid', $prescriptionUuid)->firstOrFail();

        $dispenseData = [
            'branch_uuid' => $this->branch->uuid,
            'items' => [
                [
                    'prescription_item_id' => $prescription->items[0]->id,
                    'quantity_dispensed' => 150,
                ],
            ],
        ];

        $this->withTenantContext($this->pharmacist)
            ->postJson("/api/v1/pharmacy/prescriptions/{$prescriptionUuid}/dispense", $dispenseData)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'PHARMACY_INSUFFICIENT_STOCK');
    }

    public function test_cross_tenant_prescription_isolation(): void
    {
        $otherCompany = Company::factory()->create();
        $otherPatient = Patient::factory()->create(['company_id' => $otherCompany->id]);

        $prescriptionData = [
            'patient_uuid' => $otherPatient->uuid,
            'items' => [
                [
                    'medication_uuid' => $this->amoxicillin->uuid,
                    'quantity' => 5,
                ],
            ],
        ];

        $this->withTenantContext($this->pharmacist)
            ->postJson('/api/v1/pharmacy/prescriptions', $prescriptionData)
            ->assertStatus(404);
    }
}
