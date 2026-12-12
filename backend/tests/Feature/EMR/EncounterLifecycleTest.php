<?php

declare(strict_types=1);

namespace Tests\Feature\EMR;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\EncounterStatus;
use App\Enums\MembershipStatus;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EncounterLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $companyA;

    private Company $companyB;

    private Branch $branchA;

    private Branch $branchB;

    private TenantContext $tenantContext;

    private Patient $patientA;

    private Doctor $doctorA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->companyA = Company::factory()->create(['code' => 'EMR-A', 'name' => 'EMR Company A']);
        $this->companyB = Company::factory()->create(['code' => 'EMR-B', 'name' => 'EMR Company B']);

        $this->branchA = Branch::factory()->create([
            'company_id' => $this->companyA->id,
            'is_main' => true,
            'code' => 'EMR-BR-A',
        ]);
        $this->branchB = Branch::factory()->create([
            'company_id' => $this->companyB->id,
            'is_main' => true,
            'code' => 'EMR-BR-B',
        ]);

        CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->companyA->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->companyB->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $this->tenantContext = app(TenantContext::class);
        $this->tenantContext->setCompany($this->companyA);
        $this->tenantContext->setBranch($this->branchA);

        $codes = [
            'encounters.view', 'encounters.create', 'encounters.update', 'encounters.sign',
            'encounters.amend', 'encounters.cancel',
            'encounter-vitals.create', 'encounter-diagnoses.create', 'encounter-procedures.create',
            'patient-allergies.manage', 'patient-conditions.manage',
        ];

        $this->setUpPermissions($this->companyA, $codes);
        $this->setUpPermissions($this->companyB, $codes);

        $this->patientA = Patient::factory()->create(['company_id' => $this->companyA->id]);
        $this->doctorA = Doctor::factory()->create(['company_id' => $this->companyA->id]);

        $this->actingAs($this->user);
    }

    private function setUpPermissions(Company $company, array $codes): void
    {
        $role = Role::factory()->create(['company_id' => $company->id]);
        foreach ($codes as $code) {
            $perm = Permission::firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'module' => 'emr', 'description' => $code],
            );
            $role->permissions()->attach($perm);
        }
        $membership = CompanyMembership::where('user_id', $this->user->id)
            ->where('company_id', $company->id)
            ->firstOrFail();
        (new AssignRoleAction)->execute($this->user, $membership, $role);
    }

    private function createEncounterPayload(array $overrides = []): array
    {
        return array_merge([
            'patient_uuid' => $this->patientA->uuid,
            'doctor_uuid' => $this->doctorA->uuid,
            'type' => 'outpatient',
            'chief_complaint' => 'Chest pain',
            'plan' => 'Rest and follow-up',
        ], $overrides);
    }

    private function createEncounter(): Encounter
    {
        $response = $this->postJson('/api/v1/encounters', $this->createEncounterPayload());
        $response->assertStatus(201);

        return Encounter::where('uuid', $response->json('data.uuid'))->firstOrFail();
    }

    public function test_create_encounter_generates_sequential_number(): void
    {
        $first = $this->createEncounter();
        $second = $this->createEncounter();

        $this->assertSame('ENC-00000001', $first->encounter_number);
        $this->assertSame('ENC-00000002', $second->encounter_number);
        $this->assertSame(EncounterStatus::Draft, $first->status);
        $this->assertSame($this->companyA->id, $first->company_id);
        $this->assertSame($this->branchA->id, $first->branch_id);
        $this->assertSame(1, $first->version);
    }

    public function test_encounter_numbers_are_unique_per_company(): void
    {
        $a = $this->createEncounter();

        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);
        $doctorB = Doctor::factory()->create(['company_id' => $this->companyB->id]);

        $response = $this->postJson('/api/v1/encounters', [
            'patient_uuid' => $patientB->uuid,
            'doctor_uuid' => $doctorB->uuid,
            'type' => 'emergency',
        ]);

        $response->assertStatus(201);
        $this->assertSame('ENC-00000001', $response->json('data.encounter_number'));
    }

    public function test_cross_tenant_patient_cannot_start_encounter(): void
    {
        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);

        $response = $this->postJson('/api/v1/encounters', [
            'patient_uuid' => $patientB->uuid,
            'doctor_uuid' => $this->doctorA->uuid,
            'type' => 'outpatient',
        ]);

        $response->assertStatus(404);
    }

    public function test_cross_tenant_doctor_rejected(): void
    {
        $doctorB = Doctor::factory()->create(['company_id' => $this->companyB->id]);

        $response = $this->postJson('/api/v1/encounters', [
            'patient_uuid' => $this->patientA->uuid,
            'doctor_uuid' => $doctorB->uuid,
            'type' => 'outpatient',
        ]);

        $response->assertStatus(404);
    }

    public function test_update_draft_encounter(): void
    {
        $encounter = $this->createEncounter();

        $response = $this->putJson("/api/v1/encounters/{$encounter->uuid}", [
            'status' => 'in_progress',
            'assessment' => 'Stable, no acute findings',
        ]);

        $response->assertStatus(200);
        $this->assertSame('in_progress', $response->json('data.status'));
        $this->assertSame('Stable, no acute findings', $response->json('data.assessment'));
    }

    public function test_signed_encounter_is_immutable_via_update(): void
    {
        $encounter = $this->createEncounter();

        $this->postJson("/api/v1/encounters/{$encounter->uuid}/sign")->assertStatus(200);
        $encounter->refresh();
        $this->assertSame(EncounterStatus::Signed, $encounter->status);
        $this->assertNotNull($encounter->signed_at);

        $response = $this->putJson("/api/v1/encounters/{$encounter->uuid}", [
            'assessment' => 'Changed after signing',
        ]);

        $response->assertStatus(409)
            ->assertJson(['error' => ['code' => 'ENCOUNTER_SIGNED_IMMUTABLE']]);
    }

    public function test_vitals_cannot_be_recorded_on_signed_encounter(): void
    {
        $encounter = $this->createEncounter();
        $this->postJson("/api/v1/encounters/{$encounter->uuid}/sign")->assertStatus(200);

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/vitals", [
            'temperature' => 37.2,
            'pulse' => 78,
        ]);

        $response->assertStatus(409)
            ->assertJson(['error' => ['code' => 'ENCOUNTER_SIGNED_IMMUTABLE']]);
    }

    public function test_record_vitals_computes_bmi(): void
    {
        $encounter = $this->createEncounter();

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/vitals", [
            'temperature' => 37.2,
            'pulse' => 78,
            'respiratory_rate' => 16,
            'systolic_bp' => 120,
            'diastolic_bp' => 80,
            'spo2' => 98,
            'weight' => 70,
            'height' => 175,
            'pain_score' => 2,
            'source' => 'doctor',
        ]);

        $response->assertStatus(201);
        $this->assertSame(22.9, (float) $response->json('data.bmi'));
        $this->assertSame('doctor', $response->json('data.source'));
    }

    public function test_record_diagnoses_and_primary_conflict(): void
    {
        $encounter = $this->createEncounter();

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/diagnoses", [
            'diagnoses' => [
                ['code' => 'I10', 'coding_system' => 'ICD-10', 'description' => 'Essential hypertension', 'is_primary' => true],
                ['code' => 'E11', 'coding_system' => 'ICD-10', 'description' => 'Type 2 diabetes'],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertCount(2, $response->json('data'));

        $conflict = $this->postJson("/api/v1/encounters/{$encounter->uuid}/diagnoses", [
            'diagnoses' => [
                ['description' => 'Primary one', 'is_primary' => true],
                ['description' => 'Primary two', 'is_primary' => true],
            ],
        ]);

        $conflict->assertStatus(409)
            ->assertJson(['error' => ['code' => 'ENCOUNTER_PRIMARY_DIAGNOSIS_CONFLICT']]);
    }

    public function test_record_procedures(): void
    {
        $encounter = $this->createEncounter();

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/procedures", [
            'procedures' => [
                ['name' => 'ECG', 'status' => 'completed', 'performed_at' => now()->toISOString()],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertSame('ECG', $response->json('data.0.name'));
        $this->assertSame('completed', $response->json('data.0.status'));
    }

    public function test_amend_creates_next_version_preserving_encounter_number(): void
    {
        $encounter = $this->createEncounter();

        $this->postJson("/api/v1/encounters/{$encounter->uuid}/diagnoses", [
            'diagnoses' => [
                ['code' => 'I10', 'description' => 'Essential hypertension', 'is_primary' => true],
            ],
        ])->assertStatus(201);

        $this->postJson("/api/v1/encounters/{$encounter->uuid}/sign")->assertStatus(200);
        $encounter->refresh();

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/amend", [
            'amendment_reason' => 'Correcting the plan',
            'plan' => 'Add beta blocker',
        ]);

        $response->assertStatus(200);
        $this->assertSame($encounter->encounter_number, $response->json('data.encounter_number'));
        $this->assertSame(2, $response->json('data.version'));
        $this->assertSame('signed', $response->json('data.status'));
        $this->assertSame($encounter->uuid, $response->json('data.amended_from_uuid'));

        $amendment = Encounter::where('uuid', $response->json('data.uuid'))->firstOrFail();
        $this->assertSame(1, $amendment->diagnoses()->count());
        $this->assertSame($encounter->id, $amendment->amended_from_id);

        $original = Encounter::findOrFail($encounter->id);
        $this->assertSame('Rest and follow-up', $original->plan);
        $this->assertSame(1, $original->version);
    }

    public function test_amend_requires_signed_encounter(): void
    {
        $encounter = $this->createEncounter();

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/amend", [
            'amendment_reason' => 'Not allowed',
        ]);

        $response->assertStatus(409)
            ->assertJson(['error' => ['code' => 'ENCOUNTER_INVALID_TRANSITION']]);
    }

    public function test_cancel_draft_encounter(): void
    {
        $encounter = $this->createEncounter();

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/cancel", [
            'reason' => 'Patient no-show',
        ]);

        $response->assertStatus(200);
        $this->assertSame('cancelled', $response->json('data.status'));
    }

    public function test_signed_encounter_cannot_be_cancelled(): void
    {
        $encounter = $this->createEncounter();
        $this->postJson("/api/v1/encounters/{$encounter->uuid}/sign")->assertStatus(200);

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/cancel", [
            'reason' => 'Late cancellation',
        ]);

        $response->assertStatus(409)
            ->assertJson(['error' => ['code' => 'ENCOUNTER_INVALID_TRANSITION']]);
    }

    public function test_cancelled_encounter_cannot_be_signed(): void
    {
        $encounter = $this->createEncounter();
        $this->postJson("/api/v1/encounters/{$encounter->uuid}/cancel", ['reason' => 'No-show'])->assertStatus(200);

        $response = $this->postJson("/api/v1/encounters/{$encounter->uuid}/sign");

        $response->assertStatus(409)
            ->assertJson(['error' => ['code' => 'ENCOUNTER_INVALID_TRANSITION']]);
    }

    public function test_company_b_encounter_not_visible_from_company_a(): void
    {
        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);
        $doctorB = Doctor::factory()->create(['company_id' => $this->companyB->id]);

        $response = $this->postJson('/api/v1/encounters', [
            'patient_uuid' => $patientB->uuid,
            'doctor_uuid' => $doctorB->uuid,
            'type' => 'outpatient',
        ]);
        $response->assertStatus(201);
        $uuidB = $response->json('data.uuid');

        $this->tenantContext->setCompany($this->companyA);
        $this->tenantContext->setBranch($this->branchA);

        $this->getJson("/api/v1/encounters/{$uuidB}")->assertStatus(404);
        $this->putJson("/api/v1/encounters/{$uuidB}", ['plan' => 'X'])->assertStatus(404);
        $this->postJson("/api/v1/encounters/{$uuidB}/sign")->assertStatus(404);
    }

    public function test_encounter_index_scoped_to_company(): void
    {
        $this->createEncounter();

        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);
        $doctorB = Doctor::factory()->create(['company_id' => $this->companyB->id]);
        $this->postJson('/api/v1/encounters', [
            'patient_uuid' => $patientB->uuid,
            'doctor_uuid' => $doctorB->uuid,
            'type' => 'emergency',
        ])->assertStatus(201);

        $response = $this->getJson('/api/v1/encounters');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));

        $this->tenantContext->setCompany($this->companyA);
        $this->tenantContext->setBranch($this->branchA);

        $response = $this->getJson('/api/v1/encounters');
        $this->assertCount(1, $response->json('data'));
    }

    public function test_missing_permission_returns_403(): void
    {
        $user = User::factory()->create();
        CompanyMembership::factory()->create([
            'user_id' => $user->id,
            'company_id' => $this->companyA->id,
            'status' => MembershipStatus::Active,
            'is_owner' => false,
        ]);
        $ctx = app(TenantContext::class);
        $ctx->setCompany($this->companyA);
        $ctx->setBranch($this->branchA);

        $this->actingAs($user);

        $this->getJson('/api/v1/encounters')->assertStatus(403);
        $this->postJson('/api/v1/encounters', $this->createEncounterPayload())->assertStatus(403);
    }

    public function test_lifecycle_is_audited_without_clinical_narrative(): void
    {
        $encounter = $this->createEncounter();
        $this->postJson("/api/v1/encounters/{$encounter->uuid}/sign")->assertStatus(200);
        $this->postJson("/api/v1/encounters/{$encounter->uuid}/amend", [
            'amendment_reason' => 'Plan correction',
            'plan' => 'Updated plan',
        ])->assertStatus(200);

        $encounter->refresh();

        $audits = AuditLog::query()
            ->where('entity_type', 'encounter')
            ->orderBy('id')
            ->get();

        $this->assertSame(['emr.encounter_created', 'emr.encounter_signed', 'emr.encounter_amended'], $audits->pluck('action')->all());

        foreach ($audits as $audit) {
            $this->assertNotNull($audit->metadata);
            $this->assertArrayNotHasKey('chief_complaint', $audit->metadata);
            $this->assertArrayNotHasKey('plan', $audit->metadata);
            $this->assertArrayNotHasKey('assessment', $audit->metadata);
            $this->assertStringNotContainsString('Chest pain', (string) json_encode($audit->metadata));
        }

        $this->assertSame(2, $audits->last()->metadata['version']);
        $this->assertSame(1, $audits->last()->metadata['previous_version']);
    }
}
