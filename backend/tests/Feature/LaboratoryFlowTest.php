<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\LabOrderPriority;
use App\Enums\LabOrderStatus;
use App\Enums\LabResultFlag;
use App\Enums\MembershipStatus;
use App\Events\Laboratory\LabResultVerified;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\LabTestCatalog;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class LaboratoryFlowTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Branch $branch;

    private User $labTech;

    private Patient $patient;

    private Doctor $doctor;

    private Appointment $appointment;

    private LabTestCatalog $testCbc;

    private LabTestCatalog $testUrine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->company = Company::factory()->create(['code' => 'LAB-CO', 'name' => 'Lab Test Company']);
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id, 'name' => 'Main Lab Branch']);

        $this->labTech = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $this->labTech->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $role = Role::factory()->create([
            'company_id' => $this->company->id,
            'name' => 'Lab Tech',
        ]);

        foreach (['laboratory.view', 'laboratory.order', 'laboratory.collect', 'laboratory.result', 'laboratory.verify', 'laboratory.amend'] as $code) {
            $permission = Permission::firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'module' => 'laboratory', 'description' => $code]
            );
            $role->permissions()->attach($permission->id);
        }

        (new AssignRoleAction)->execute($this->labTech, $membership, $role);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($this->branch);

        $this->patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $this->doctor = Doctor::factory()->create(['company_id' => $this->company->id]);
        $this->appointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ]);

        $this->testCbc = LabTestCatalog::create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'code' => 'CBC',
            'name' => 'Complete Blood Count',
            'category' => 'Hematology',
            'specimen_type' => 'Whole Blood',
            'price' => '50.00',
            'is_active' => true,
        ]);

        $this->testUrine = LabTestCatalog::create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'code' => 'URINE',
            'name' => 'Urinalysis',
            'category' => 'Biochemistry',
            'specimen_type' => 'Urine',
            'price' => '30.00',
            'is_active' => true,
        ]);
    }

    private function withTenantContext(User $user): self
    {
        return $this->actingAs($user)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ]);
    }

    public function test_lab_test_catalog_creation_and_index(): void
    {
        $response = $this->withTenantContext($this->labTech)
            ->postJson('/api/v1/laboratory/lab-tests', [
                'code' => 'LFT',
                'name' => 'Liver Function Test',
                'category' => 'Biochemistry',
                'specimen_type' => 'Serum',
                'price' => 75.50,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.code', 'LFT');

        $list = $this->withTenantContext($this->labTech)
            ->getJson('/api/v1/laboratory/lab-tests');

        $list->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_full_laboratory_order_lifecycle(): void
    {
        Event::fake([LabResultVerified::class]);

        // 1. Create Order
        $orderData = [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'appointment_uuid' => $this->appointment->uuid,
            'priority' => LabOrderPriority::Routine->value,
            'clinical_notes' => 'Routine checkup',
            'items' => [
                ['lab_test_uuid' => $this->testCbc->uuid, 'instructions' => 'Fasting'],
                ['lab_test_uuid' => $this->testUrine->uuid],
            ],
        ];

        $response = $this->withTenantContext($this->labTech)
            ->postJson('/api/v1/laboratory/lab-orders', $orderData);

        $response->assertCreated()
            ->assertJsonPath('data.status', LabOrderStatus::Ordered->value);

        $orderUuid = $response->json('data.uuid');
        $order = LabOrder::query()->where('uuid', $orderUuid)->firstOrFail();
        $this->assertCount(2, $order->items);

        // 2. Collect Specimen
        $collectResponse = $this->withTenantContext($this->labTech)
            ->putJson("/api/v1/laboratory/lab-orders/{$orderUuid}/collect", [
                'specimens' => [
                    ['lab_order_item_id' => $order->items[0]->id, 'specimen_type' => 'Whole Blood', 'notes' => 'Collected 5ml'],
                    ['lab_order_item_id' => $order->items[1]->id, 'specimen_type' => 'Urine'],
                ],
            ]);

        $collectResponse->assertOk()
            ->assertJsonPath('data.status', LabOrderStatus::Collected->value);

        // 3. Submit Results with one critical flag
        $resultData = [
            'results' => [
                [
                    'lab_order_item_id' => $order->items[0]->id,
                    'parameter' => 'WBC',
                    'value' => '25.0',
                    'numeric_value' => 25.0,
                    'unit' => '10^3/uL',
                    'reference_low' => '4.5',
                    'reference_high' => '11.0',
                    'flag' => LabResultFlag::Critical->value,
                ],
                [
                    'lab_order_item_id' => $order->items[1]->id,
                    'parameter' => 'pH',
                    'value' => '6.0',
                    'numeric_value' => 6.0,
                    'flag' => LabResultFlag::Normal->value,
                ],
            ],
        ];

        $resultResponse = $this->withTenantContext($this->labTech)
            ->postJson("/api/v1/laboratory/lab-orders/{$orderUuid}/results", $resultData);

        $resultResponse->assertOk()
            ->assertJsonPath('data.status', LabOrderStatus::Resulted->value);

        // 4. Verify Results
        $order->refresh();
        $resultIds = LabResult::query()->whereIn('lab_order_item_id', $order->items->pluck('id'))->pluck('id')->all();

        $verifyResponse = $this->withTenantContext($this->labTech)
            ->postJson("/api/v1/laboratory/lab-orders/{$orderUuid}/verify", [
                'result_ids' => $resultIds,
            ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('data.status', LabOrderStatus::Verified->value);

        Event::assertDispatched(LabResultVerified::class, fn ($e) => $e->critical === true);

        // 5. Amend Result
        $firstResultId = $resultIds[0];
        $amendResponse = $this->withTenantContext($this->labTech)
            ->postJson("/api/v1/laboratory/lab-orders/{$orderUuid}/results/{$firstResultId}/amend", [
                'value' => '7.0',
                'numeric_value' => 7.0,
                'flag' => LabResultFlag::Normal->value,
                'notes' => 'Correction upon re-check',
            ]);

        $amendResponse->assertOk()
            ->assertJsonPath('data.is_amended', true)
            ->assertJsonPath('data.supersedes_result_id', $firstResultId);

        $order->refresh();
        $this->assertSame(LabOrderStatus::Resulted, $order->status);
    }

    public function test_cannot_result_before_collection(): void
    {
        $orderData = [
            'patient_uuid' => $this->patient->uuid,
            'priority' => LabOrderPriority::Routine->value,
            'items' => [['lab_test_uuid' => $this->testCbc->uuid]],
        ];

        $response = $this->withTenantContext($this->labTech)
            ->postJson('/api/v1/laboratory/lab-orders', $orderData);
        $response->assertCreated();
        $orderUuid = $response->json('data.uuid');
        $order = LabOrder::query()->where('uuid', $orderUuid)->firstOrFail();

        $resultData = [
            'results' => [
                [
                    'lab_order_item_id' => $order->items[0]->id,
                    'parameter' => 'WBC',
                    'value' => '6.5',
                ],
            ],
        ];

        $this->withTenantContext($this->labTech)
            ->postJson("/api/v1/laboratory/lab-orders/{$orderUuid}/results", $resultData)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'LAB_INVALID_TRANSITION');
    }

    public function test_verified_result_is_immutable(): void
    {
        $order = LabOrder::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'order_number' => 'LAB-IMM-001',
            'priority' => LabOrderPriority::Routine,
            'status' => LabOrderStatus::Resulted,
            'ordered_at' => now(),
        ]);

        $item = $order->items()->create([
            'lab_test_catalog_id' => $this->testCbc->id,
            'status' => 'resulted',
        ]);

        $result = LabResult::create([
            'lab_order_item_id' => $item->id,
            'parameter' => 'WBC',
            'value' => '5.0',
            'flag' => LabResultFlag::Normal,
            'entered_by' => $this->labTech->id,
            'verified_at' => now(),
            'verified_by' => $this->labTech->id,
        ]);

        // Attempting to verify again should fail with 409
        $this->withTenantContext($this->labTech)
            ->postJson("/api/v1/laboratory/lab-orders/{$order->uuid}/verify", [
                'result_ids' => [$result->id],
            ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'LAB_RESULT_VERIFIED_IMMUTABLE');
    }

    public function test_cross_tenant_patient_or_doctor_rejection(): void
    {
        $otherCompany = Company::factory()->create();
        $otherPatient = Patient::factory()->create(['company_id' => $otherCompany->id]);

        $orderData = [
            'patient_uuid' => $otherPatient->uuid,
            'priority' => LabOrderPriority::Routine->value,
            'items' => [['lab_test_uuid' => $this->testCbc->uuid]],
        ];

        $this->withTenantContext($this->labTech)
            ->postJson('/api/v1/laboratory/lab-orders', $orderData)
            ->assertStatus(404);
    }

    public function test_permission_denial_on_lab_order(): void
    {
        $noPermUser = User::factory()->create();
        CompanyMembership::factory()->create([
            'user_id' => $noPermUser->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
        ]);

        $this->actingAs($noPermUser)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ])
            ->getJson('/api/v1/laboratory/lab-orders')
            ->assertStatus(403);
    }
}
