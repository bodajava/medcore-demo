<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\AppointmentStatus;
use App\Enums\MembershipStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private Branch $branch;

    private TenantContext $tenantContext;

    private Patient $patient;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->company = Company::factory()->create();
        $this->branch = Branch::factory()->create([
            'company_id' => $this->company->id,
            'is_main' => true,
        ]);
        CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $this->tenantContext = app(TenantContext::class);
        $this->tenantContext->setCompany($this->company);
        $this->tenantContext->setBranch($this->branch);

        $role = Role::factory()->create(['company_id' => $this->company->id]);
        foreach (['appointments.view', 'appointments.create', 'appointments.update', 'appointments.cancel', 'appointments.check_in', 'appointments.complete'] as $code) {
            $perm = Permission::factory()->create(compact('code'));
            $role->permissions()->attach($perm);
        }
        $membership = CompanyMembership::where('user_id', $this->user->id)->where('company_id', $this->company->id)->firstOrFail();
        $assignAction = new AssignRoleAction;
        $assignAction->execute($this->user, $membership, $role);

        $this->patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $this->doctor = Doctor::factory()->create(['company_id' => $this->company->id]);

        $this->actingAs($this->user);
    }

    public function test_index_returns_appointments(): void
    {
        Appointment::factory()->count(3)->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
        ]);

        $response = $this->getJson('/api/v1/appointments');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success', 'data', 'meta' => ['pagination'],
            ]);
        $this->assertCount(3, $response->json('data'));
    }

    public function test_index_is_scoped_to_company(): void
    {
        $otherCompany = Company::factory()->create();
        $otherBranch = Branch::factory()->create(['company_id' => $otherCompany->id]);
        $otherPatient = Patient::factory()->create(['company_id' => $otherCompany->id]);
        $otherDoctor = Doctor::factory()->create(['company_id' => $otherCompany->id]);
        Appointment::factory()->count(5)->create([
            'company_id' => $otherCompany->id,
            'patient_id' => $otherPatient->id,
            'doctor_id' => $otherDoctor->id,
            'branch_id' => $otherBranch->id,
        ]);

        $response = $this->getJson('/api/v1/appointments');

        $this->assertCount(0, $response->json('data'));
    }

    public function test_store_creates_appointment(): void
    {
        $response = $this->postJson('/api/v1/appointments', [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'branch_uuid' => $this->branch->uuid,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '09:30',
            'type' => 'consultation',
            'reason' => 'Check-up',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);
        $this->assertDatabaseHas('appointments', ['reason' => 'Check-up']);
    }

    public function test_store_returns_uuid(): void
    {
        $response = $this->postJson('/api/v1/appointments', [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'branch_uuid' => $this->branch->uuid,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '09:30',
        ]);

        $response->assertStatus(201);
        $this->assertNotEmpty($response->json('data.uuid'));
    }

    public function test_store_validation_fails_on_missing_required(): void
    {
        $response = $this->postJson('/api/v1/appointments', []);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR'],
            ]);
    }

    public function test_store_generates_appointment_number(): void
    {
        $response = $this->postJson('/api/v1/appointments', [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'branch_uuid' => $this->branch->uuid,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '09:30',
        ]);

        $response->assertStatus(201);
        $number = $response->json('data.appointment_number');
        $this->assertStringStartsWith('APT-', $number);
    }

    public function test_store_rejects_conflicting_appointment(): void
    {
        $this->postJson('/api/v1/appointments', [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'branch_uuid' => $this->branch->uuid,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '09:30',
        ]);

        $response = $this->postJson('/api/v1/appointments', [
            'patient_uuid' => $this->patient->uuid,
            'doctor_uuid' => $this->doctor->uuid,
            'branch_uuid' => $this->branch->uuid,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '09:30',
        ]);

        $response->assertStatus(409);
    }

    public function test_cancel_updates_status(): void
    {
        $appointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'status' => AppointmentStatus::Scheduled,
        ]);

        $response = $this->putJson("/api/v1/appointments/{$appointment->uuid}/cancel", [
            'reason' => 'Patient requested',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(AppointmentStatus::Cancelled->value, $response->json('data.status'));
        $this->assertNotNull($response->json('data.cancelled_at'));
        $this->assertEquals('Patient requested', $response->json('data.cancellation_reason'));
    }

    public function test_check_in_updates_status(): void
    {
        $appointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'status' => AppointmentStatus::Scheduled,
        ]);

        $response = $this->putJson("/api/v1/appointments/{$appointment->uuid}/check-in");

        $response->assertStatus(200);
        $this->assertEquals(AppointmentStatus::CheckedIn->value, $response->json('data.status'));
        $this->assertNotNull($response->json('data.checked_in_at'));
    }

    public function test_complete_updates_status(): void
    {
        $appointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'status' => AppointmentStatus::CheckedIn,
        ]);

        $response = $this->putJson("/api/v1/appointments/{$appointment->uuid}/complete");

        $response->assertStatus(200);
        $this->assertEquals(AppointmentStatus::Completed->value, $response->json('data.status'));
        $this->assertNotNull($response->json('data.completed_at'));
    }

    public function test_cancel_rejects_completed_appointment(): void
    {
        $appointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'status' => AppointmentStatus::Completed,
        ]);

        $response = $this->putJson("/api/v1/appointments/{$appointment->uuid}/cancel");

        $response->assertStatus(409);
    }

    public function test_unauthenticated_access_returns_401(): void
    {
        auth()->logout();

        $response = $this->getJson('/api/v1/appointments');

        $response->assertStatus(401);
    }
}
