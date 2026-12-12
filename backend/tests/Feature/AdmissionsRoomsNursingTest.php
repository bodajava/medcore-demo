<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomMaintenanceRequest;
use App\Models\User;
use App\Models\Ward;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionsRoomsNursingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private User $otherUser;

    private Company $otherCompany;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->user = User::factory()->create();

        $membership = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
        ]);

        $role = Role::factory()->create([
            'company_id' => $this->company->id,
            'name' => 'Admin',
            'is_system' => false,
        ]);

        $permissionCodes = [
            'rooms.view', 'rooms.manage', 'beds.assign',
            'admissions.view', 'admissions.create', 'admissions.transfer', 'admissions.discharge',
            'nursing.vitals.view', 'nursing.vitals.create',
            'nursing.notes.view', 'nursing.notes.create',
            'nursing.care-plans.view', 'nursing.care-plans.manage',
            'maintenance.view', 'maintenance.manage',
        ];

        foreach ($permissionCodes as $code) {
            $perm = Permission::firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'module' => 'test', 'description' => 'test']
            );
            $role->permissions()->attach($perm->id);
        }

        (new AssignRoleAction)->execute($this->user, $membership, $role);

        // Setup secondary tenant for multi-tenancy tests
        $this->otherCompany = Company::factory()->create();
        $this->otherUser = User::factory()->create();
        $otherMembership = CompanyMembership::factory()->create([
            'user_id' => $this->otherUser->id,
            'company_id' => $this->otherCompany->id,
            'status' => MembershipStatus::Active,
        ]);
        $otherRole = Role::factory()->create([
            'company_id' => $this->otherCompany->id,
            'name' => 'OtherAdmin',
            'is_system' => false,
        ]);
        foreach ($permissionCodes as $code) {
            $perm = Permission::firstOrCreate(['code' => $code], ['name' => $code, 'module' => 'test', 'description' => 'test']);
            $otherRole->permissions()->attach($perm->id);
        }
        (new AssignRoleAction)->execute($this->otherUser, $otherMembership, $otherRole);
    }

    private function actingAsTenantUser(): self
    {
        $context = app(TenantContext::class);
        $context->setCompany($this->company);

        return $this->actingAs($this->user);
    }

    public function test_unauthenticated_access_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/wards');
        $response->assertStatus(401);
    }

    public function test_permission_denial_when_user_lacks_permission(): void
    {
        $restrictedUser = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $restrictedUser->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
        ]);
        $noPermRole = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'NoPerm']);
        (new AssignRoleAction)->execute($restrictedUser, $membership, $noPermRole);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);

        $this->actingAs($restrictedUser)->getJson('/api/v1/wards')->assertStatus(403);
        $this->actingAs($restrictedUser)->getJson('/api/v1/admissions')->assertStatus(403);
    }

    public function test_branch_isolation_and_filtering(): void
    {
        $ward1 = Ward::create(['company_id' => $this->company->id, 'code' => 'W1', 'name' => 'Ward 1']);
        $ward2 = Ward::create(['company_id' => $this->otherCompany->id, 'code' => 'W2', 'name' => 'Ward 2']);

        $res = $this->actingAsTenantUser()->getJson('/api/v1/wards');
        $res->assertStatus(200);
        $uuids = collect($res->json('data'))->pluck('uuid')->all();

        $this->assertContains($ward1->uuid, $uuids);
        $this->assertNotContains($ward2->uuid, $uuids);
    }

    public function test_duplicate_active_admission_rejection(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-DUP-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'First admission',
            'created_by' => $this->user->id,
        ]);

        $res = $this->actingAsTenantUser()->postJson('/api/v1/admissions', [
            'patient_id' => $patient->id,
            'reason' => 'Second admission attempt',
        ]);

        $res->assertStatus(409)
            ->assertJsonPath('error.code', 'PATIENT_ALREADY_ADMITTED');
        $this->assertNotNull($res->headers->get('X-Request-Id'));
    }

    public function test_occupied_bed_rejection(): void
    {
        $ward = Ward::create(['company_id' => $this->company->id, 'code' => 'W-OCC', 'name' => 'Ward Occ']);
        $room = Room::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'code' => 'R-OCC', 'name' => 'Room Occ']);
        $bed = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-OCC', 'label' => 'Bed Occ', 'status' => 'occupied']);

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $res = $this->actingAsTenantUser()->postJson('/api/v1/admissions', [
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'reason' => 'Admit to occupied bed',
        ]);

        $res->assertStatus(409)
            ->assertJsonPath('error.code', 'BED_NOT_AVAILABLE');
    }

    public function test_cross_company_bed_rejection(): void
    {
        $otherWard = Ward::create(['company_id' => $this->otherCompany->id, 'code' => 'W-OTH', 'name' => 'Other Ward']);
        $otherRoom = Room::create(['company_id' => $this->otherCompany->id, 'ward_id' => $otherWard->id, 'code' => 'R-OTH', 'name' => 'Other Room']);
        $otherBed = Bed::create(['company_id' => $this->otherCompany->id, 'ward_id' => $otherWard->id, 'room_id' => $otherRoom->id, 'code' => 'B-OTH', 'label' => 'Other Bed', 'status' => 'available']);

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $res = $this->actingAsTenantUser()->postJson('/api/v1/admissions', [
            'patient_id' => $patient->id,
            'bed_id' => $otherBed->id,
            'reason' => 'Cross tenant admit',
        ]);

        $res->assertStatus(403);
    }

    public function test_transfer_to_same_bed_rejection(): void
    {
        $ward = Ward::create(['company_id' => $this->company->id, 'code' => 'W-SAME', 'name' => 'Same Ward']);
        $room = Room::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'code' => 'R-SAME', 'name' => 'Same Room']);
        $bed = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-SAME', 'label' => 'Same Bed', 'status' => 'available']);

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-SAME-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Same bed test',
            'created_by' => $this->user->id,
        ]);
        BedAssignment::create([
            'company_id' => $this->company->id,
            'admission_id' => $admission->id,
            'bed_id' => $bed->id,
            'assigned_at' => now(),
            'assigned_by' => $this->user->id,
            'assignment_type' => 'initial',
        ]);
        $bed->update(['status' => 'occupied']);

        $res = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/transfer", [
            'bed_id' => $bed->id,
            'reason' => 'Transfer to same bed',
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_BED_TRANSFER');
    }

    public function test_previous_assignment_closed_after_transfer(): void
    {
        $ward = Ward::create(['company_id' => $this->company->id, 'code' => 'W-TR', 'name' => 'Tr Ward']);
        $room = Room::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'code' => 'R-TR', 'name' => 'Tr Room']);
        $bed1 = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-TR1', 'label' => 'Bed 1', 'status' => 'available']);
        $bed2 = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-TR2', 'label' => 'Bed 2', 'status' => 'available']);

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-TR-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Transfer test',
            'created_by' => $this->user->id,
        ]);
        $oldAssign = BedAssignment::create([
            'company_id' => $this->company->id,
            'admission_id' => $admission->id,
            'bed_id' => $bed1->id,
            'assigned_at' => now()->subHour(),
            'assigned_by' => $this->user->id,
            'assignment_type' => 'initial',
        ]);
        $bed1->update(['status' => 'occupied']);

        $res = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/transfer", [
            'bed_id' => $bed2->id,
            'reason' => 'Room change',
        ]);

        $res->assertStatus(200);
        $this->assertNotNull($oldAssign->fresh()->released_at);
        $this->assertEquals('available', $bed1->fresh()->status);
        $this->assertEquals('occupied', $bed2->fresh()->status);
    }

    public function test_repeat_discharge_rejection(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-DIS-1',
            'patient_id' => $patient->id,
            'status' => 'discharged',
            'admitted_at' => now()->subDays(2),
            'discharged_at' => now()->subDay(),
            'reason' => 'Already discharged',
            'created_by' => $this->user->id,
        ]);

        $res = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/discharge");
        $res->assertStatus(422)
            ->assertJsonPath('error.code', 'ADMISSION_NOT_ACTIVE');
    }

    public function test_invalid_vital_ranges_rejection(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-VIT-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Vitals test',
            'created_by' => $this->user->id,
        ]);

        $res = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/vitals", [
            'temperature' => 60.0,
            'pulse' => 350,
        ]);

        $res->assertStatus(422);
    }

    public function test_vitals_notes_rejected_after_discharge(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-CLOSED-1',
            'patient_id' => $patient->id,
            'status' => 'discharged',
            'admitted_at' => now()->subDays(2),
            'discharged_at' => now()->subDay(),
            'reason' => 'Closed',
            'created_by' => $this->user->id,
        ]);

        $vitalsResp = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/vitals", [
            'temperature' => 37.0,
            'pulse' => 75,
        ]);
        $vitalsResp->assertStatus(422)
            ->assertJsonPath('error.code', 'ADMISSION_NOT_ACTIVE');

        $notesResp = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/nursing-notes", [
            'note_type' => 'routine',
            'content' => 'Post discharge note',
        ]);
        $notesResp->assertStatus(422)
            ->assertJsonPath('error.code', 'ADMISSION_NOT_ACTIVE');
    }

    public function test_care_plan_creation_and_completion_lifecycle(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-CARE-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Diabetes care',
            'created_by' => $this->user->id,
        ]);

        $createResp = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/care-plans", [
            'title' => 'Glucose Control Plan',
            'diagnosis_or_problem' => 'Type 2 Diabetes Mellitus',
            'goal' => 'Maintain fasting glucose < 130 mg/dL',
            'interventions' => 'Check blood glucose QID',
        ]);

        $createResp->assertStatus(201)
            ->assertJsonPath('data.status', 'active');

        $carePlanUuid = $createResp->json('data.uuid');

        $completeResp = $this->actingAsTenantUser()->postJson("/api/v1/care-plans/{$carePlanUuid}/complete", [
            'evaluation_notes' => 'Goal achieved before discharge',
        ]);

        $completeResp->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_maintenance_request_locking_and_conflict_handling(): void
    {
        $ward = Ward::create(['company_id' => $this->company->id, 'code' => 'WARD-M', 'name' => 'Maint Ward']);
        $room = Room::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'code' => 'ROOM-M1', 'name' => 'Maint Room']);
        $bed = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'BED-M1A', 'label' => 'Bed M1-A', 'status' => 'occupied']);

        $maint = RoomMaintenanceRequest::create([
            'company_id' => $this->company->id,
            'bed_id' => $bed->id,
            'description' => 'Fix bed motor',
            'priority' => 'high',
            'status' => 'requested',
            'requested_by' => $this->user->id,
            'requested_at' => now(),
        ]);

        $startResp = $this->actingAsTenantUser()->postJson("/api/v1/maintenance-requests/{$maint->uuid}/start");
        $startResp->assertStatus(409)
            ->assertJsonPath('error.code', 'MAINTENANCE_CONFLICT');

        $bed->update(['status' => 'available']);
        $startResp2 = $this->actingAsTenantUser()->postJson("/api/v1/maintenance-requests/{$maint->uuid}/start");
        $startResp2->assertStatus(200)
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertEquals('maintenance', $bed->fresh()->status);

        $compResp = $this->actingAsTenantUser()->postJson("/api/v1/maintenance-requests/{$maint->uuid}/complete", [
            'completion_notes' => 'Motor replaced',
        ]);
        $compResp->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');

        $this->assertEquals('available', $bed->fresh()->status);
    }

    private function restrictedUser(array $permissionCodes): User
    {
        $user = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
        ]);
        $role = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Restricted-'.uniqid(), 'is_system' => false]);
        foreach ($permissionCodes as $code) {
            $perm = Permission::firstOrCreate(['code' => $code], ['name' => $code, 'module' => 'test', 'description' => 'test']);
            $role->permissions()->attach($perm->id);
        }
        (new AssignRoleAction)->execute($user, $membership, $role);

        return $user;
    }

    public function test_rooms_permission_denial(): void
    {
        $user = $this->restrictedUser(['admissions.view']);
        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $this->actingAs($user)->getJson('/api/v1/wards')->assertStatus(403);
        $this->actingAs($user)->getJson('/api/v1/rooms')->assertStatus(403);
        $this->actingAs($user)->getJson('/api/v1/beds')->assertStatus(403);
    }

    public function test_admissions_permission_denial(): void
    {
        $user = $this->restrictedUser(['rooms.view']);
        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $this->actingAs($user)->getJson('/api/v1/admissions')->assertStatus(403);
        $this->actingAs($user)->postJson('/api/v1/admissions', [
            'patient_id' => 1,
            'reason' => 'Should be blocked',
        ])->assertStatus(403);
    }

    public function test_nursing_permission_denial(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-PERM-NUR-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Nursing permission test',
            'created_by' => $this->user->id,
        ]);

        $user = $this->restrictedUser(['admissions.view']);
        $context = app(TenantContext::class);
        $context->setCompany($this->company);

        $this->actingAs($user)->getJson("/api/v1/admissions/{$admission->uuid}/vitals")->assertStatus(403);
        $this->actingAs($user)->getJson("/api/v1/admissions/{$admission->uuid}/nursing-notes")->assertStatus(403);
        $this->actingAs($user)->getJson("/api/v1/admissions/{$admission->uuid}/care-plans")->assertStatus(403);
        $this->actingAs($user)->postJson("/api/v1/admissions/{$admission->uuid}/vitals", [
            'temperature' => 37.0,
        ])->assertStatus(403);
    }

    public function test_maintenance_permission_denial(): void
    {
        $user = $this->restrictedUser(['admissions.view', 'rooms.view']);
        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $this->actingAs($user)->getJson('/api/v1/maintenance-requests')->assertStatus(403);
        $this->actingAs($user)->postJson('/api/v1/maintenance-requests', [
            'description' => 'Fix AC unit',
        ])->assertStatus(403);
    }

    public function test_company_isolation_for_admissions(): void
    {
        $patientA = Patient::factory()->create(['company_id' => $this->company->id]);
        $patientB = Patient::factory()->create(['company_id' => $this->otherCompany->id]);

        $admA = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-ISO-A-1',
            'patient_id' => $patientA->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Company A',
            'created_by' => $this->user->id,
        ]);
        $admB = Admission::create([
            'company_id' => $this->otherCompany->id,
            'admission_number' => 'ADM-ISO-B-1',
            'patient_id' => $patientB->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Company B',
            'created_by' => $this->otherUser->id,
        ]);

        $res = $this->actingAsTenantUser()->getJson('/api/v1/admissions');
        $res->assertStatus(200);
        $uuids = collect($res->json('data'))->pluck('uuid')->all();

        $this->assertContains($admA->uuid, $uuids);
        $this->assertNotContains($admB->uuid, $uuids);
    }

    public function test_branch_isolation_for_admissions(): void
    {
        $branchA = Branch::factory()->create(['company_id' => $this->company->id]);
        $branchB = Branch::factory()->create(['company_id' => $this->company->id]);
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $admBranchA = Admission::create([
            'company_id' => $this->company->id,
            'branch_id' => $branchA->id,
            'admission_number' => 'ADM-BRN-A-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Branch A',
            'created_by' => $this->user->id,
        ]);
        $admBranchB = Admission::create([
            'company_id' => $this->company->id,
            'branch_id' => $branchB->id,
            'admission_number' => 'ADM-BRN-B-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Branch B',
            'created_by' => $this->user->id,
        ]);
        $admNull = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-BRN-NULL-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'No branch',
            'created_by' => $this->user->id,
        ]);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($branchA);

        $res = $this->actingAs($this->user)->getJson('/api/v1/admissions');
        $res->assertStatus(200);
        $uuids = collect($res->json('data'))->pluck('uuid')->all();

        $this->assertContains($admBranchA->uuid, $uuids);
        $this->assertContains($admNull->uuid, $uuids);
        $this->assertNotContains($admBranchB->uuid, $uuids);
    }

    public function test_cross_branch_bed_rejection(): void
    {
        $branchA = Branch::factory()->create(['company_id' => $this->company->id]);
        $branchB = Branch::factory()->create(['company_id' => $this->company->id]);

        $ward = Ward::create(['company_id' => $this->company->id, 'branch_id' => $branchA->id, 'code' => 'W-CRB', 'name' => 'Cross Branch Ward']);
        $room = Room::create(['company_id' => $this->company->id, 'branch_id' => $branchA->id, 'ward_id' => $ward->id, 'code' => 'R-CRB', 'name' => 'Cross Branch Room']);
        $bed = Bed::create(['company_id' => $this->company->id, 'branch_id' => $branchB->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-CRB', 'label' => 'Cross Branch Bed', 'status' => 'available']);

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($branchA);

        $res = $this->actingAs($this->user)->postJson('/api/v1/admissions', [
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'reason' => 'Cross-branch admit attempt',
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('error.code', 'BED_CROSS_TENANT');
    }

    public function test_double_assignment_protection(): void
    {
        $ward = Ward::create(['company_id' => $this->company->id, 'code' => 'W-DBL', 'name' => 'Double Ward']);
        $room = Room::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'code' => 'R-DBL', 'name' => 'Double Room']);
        $bed1 = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-DBL1', 'label' => 'Bed 1', 'status' => 'available']);

        $patient1 = Patient::factory()->create(['company_id' => $this->company->id]);
        $patient2 = Patient::factory()->create(['company_id' => $this->company->id]);

        $admission1 = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-DBL-1',
            'patient_id' => $patient1->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'First patient',
            'created_by' => $this->user->id,
        ]);
        BedAssignment::create([
            'company_id' => $this->company->id,
            'admission_id' => $admission1->id,
            'bed_id' => $bed1->id,
            'assigned_at' => now(),
            'assigned_by' => $this->user->id,
            'assignment_type' => 'admission',
        ]);
        $bed1->update(['status' => 'occupied', 'current_admission_id' => $admission1->id]);

        $admission2 = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-DBL-2',
            'patient_id' => $patient2->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Second patient',
            'created_by' => $this->user->id,
        ]);

        $res = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission2->uuid}/assign-bed", [
            'bed_id' => $bed1->id,
            'reason' => 'Attempt double assignment',
        ]);

        $res->assertStatus(409)
            ->assertJsonPath('error.code', 'BED_NOT_AVAILABLE');

        $this->assertEquals('occupied', $bed1->fresh()->status);
        $this->assertSame($admission1->id, $bed1->fresh()->current_admission_id);
        $this->assertNull(BedAssignment::where('admission_id', $admission2->id)->first());
    }

    public function test_assignment_history_preserved_after_transfer(): void
    {
        $ward = Ward::create(['company_id' => $this->company->id, 'code' => 'W-HIST', 'name' => 'History Ward']);
        $room = Room::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'code' => 'R-HIST', 'name' => 'History Room']);
        $bed1 = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-HIST1', 'label' => 'Bed 1', 'status' => 'available']);
        $bed2 = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-HIST2', 'label' => 'Bed 2', 'status' => 'available']);

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-HIST-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'History test',
            'created_by' => $this->user->id,
        ]);
        $initial = BedAssignment::create([
            'company_id' => $this->company->id,
            'admission_id' => $admission->id,
            'bed_id' => $bed1->id,
            'assigned_at' => now()->subHour(),
            'assigned_by' => $this->user->id,
            'assignment_type' => 'initial',
        ]);
        $bed1->update(['status' => 'occupied']);

        $res = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/transfer", [
            'bed_id' => $bed2->id,
            'reason' => 'History transfer',
        ]);
        $res->assertStatus(200);

        $assignments = BedAssignment::where('admission_id', $admission->id)->orderBy('id')->get();
        $this->assertCount(2, $assignments);
        $this->assertNotNull($initial->fresh()->released_at);
        $this->assertEquals('initial', $assignments[0]->assignment_type);
        $this->assertEquals('transfer', $assignments[1]->assignment_type);
        $this->assertNull($assignments[1]->released_at);
        $this->assertEquals($bed2->id, $assignments[1]->bed_id);
    }

    public function test_care_plan_creation_on_inactive_admission_rejected(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-CARE-INACTIVE-1',
            'patient_id' => $patient->id,
            'status' => 'discharged',
            'admitted_at' => now()->subDays(2),
            'discharged_at' => now()->subDay(),
            'reason' => 'Closed admission',
            'created_by' => $this->user->id,
        ]);

        $res = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/care-plans", [
            'title' => 'Invalid plan',
            'diagnosis_or_problem' => 'N/A',
            'goal' => 'N/A',
            'interventions' => 'N/A',
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('error.code', 'ADMISSION_NOT_ACTIVE');
    }

    public function test_request_id_header_on_all_error_responses(): void
    {
        // 409 - occupied bed admission
        $ward = Ward::create(['company_id' => $this->company->id, 'code' => 'W-RID', 'name' => 'RID Ward']);
        $room = Room::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'code' => 'R-RID', 'name' => 'RID Room']);
        $bed = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-RID', 'label' => 'RID Bed', 'status' => 'occupied']);
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $occupiedResp = $this->actingAsTenantUser()->postJson('/api/v1/admissions', [
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'reason' => 'Request ID test',
        ]);
        $occupiedResp->assertStatus(409)
            ->assertJsonPath('error.code', 'BED_NOT_AVAILABLE');
        $this->assertNotNull($occupiedResp->headers->get('X-Request-Id'));

        // 422 - invalid vital ranges
        $admission = Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-RID-1',
            'patient_id' => $patient->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'RID vitals',
            'created_by' => $this->user->id,
        ]);
        $vitalsResp = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/vitals", [
            'temperature' => 99.0,
        ]);
        $vitalsResp->assertStatus(422);
        $this->assertNotNull($vitalsResp->headers->get('X-Request-Id'));

        // 422 - same bed transfer
        $bed2 = Bed::create(['company_id' => $this->company->id, 'ward_id' => $ward->id, 'room_id' => $room->id, 'code' => 'B-RID2', 'label' => 'RID Bed 2', 'status' => 'available']);
        BedAssignment::create([
            'company_id' => $this->company->id,
            'admission_id' => $admission->id,
            'bed_id' => $bed2->id,
            'assigned_at' => now(),
            'assigned_by' => $this->user->id,
            'assignment_type' => 'admission',
        ]);
        $bed2->update(['status' => 'occupied']);
        $transferResp = $this->actingAsTenantUser()->postJson("/api/v1/admissions/{$admission->uuid}/transfer", [
            'bed_id' => $bed2->id,
        ]);
        $transferResp->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_BED_TRANSFER');
        $this->assertNotNull($transferResp->headers->get('X-Request-Id'));
    }

    public function test_pagination_and_filter_isolation(): void
    {
        $patientA = Patient::factory()->create(['company_id' => $this->company->id]);
        $patientB = Patient::factory()->create(['company_id' => $this->company->id]);
        $patientC = Patient::factory()->create(['company_id' => $this->otherCompany->id]);

        Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-FILT-1',
            'patient_id' => $patientA->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Active A',
            'created_by' => $this->user->id,
        ]);
        Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-FILT-2',
            'patient_id' => $patientB->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Active B',
            'created_by' => $this->user->id,
        ]);
        Admission::create([
            'company_id' => $this->company->id,
            'admission_number' => 'ADM-FILT-3',
            'patient_id' => $patientA->id,
            'status' => 'discharged',
            'admitted_at' => now()->subDays(3),
            'discharged_at' => now()->subDays(2),
            'reason' => 'Closed A',
            'created_by' => $this->user->id,
        ]);
        Admission::create([
            'company_id' => $this->otherCompany->id,
            'admission_number' => 'ADM-FILT-4',
            'patient_id' => $patientC->id,
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Active Other Company',
            'created_by' => $this->otherUser->id,
        ]);

        $res = $this->actingAsTenantUser()->getJson('/api/v1/admissions?status=admitted');
        $res->assertStatus(200);

        $rows = $res->json('data');
        $this->assertCount(2, $rows);
        $uuids = collect($rows)->pluck('uuid')->all();
        $this->assertNotContains(Admission::where('admission_number', 'ADM-FILT-3')->firstOrFail()->uuid, $uuids);
        $this->assertNotContains(Admission::where('admission_number', 'ADM-FILT-4')->firstOrFail()->uuid, $uuids);
        foreach ($rows as $row) {
            $this->assertEquals('admitted', $row['status']);
        }
    }
}
