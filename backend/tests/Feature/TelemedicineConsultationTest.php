<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\ConsultationStatus;
use App\Enums\MembershipStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Consultation;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelemedicineConsultationTest extends TestCase
{
    use RefreshDatabase;

    private User $staffUser;

    private User $patientUser;

    private Company $company;

    private Branch $branch;

    private Patient $patient;

    private Doctor $doctor;

    private Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id, 'is_main' => true]);

        $this->staffUser = User::factory()->create();
        CompanyMembership::factory()->create([
            'user_id' => $this->staffUser->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $tenantContext = app(TenantContext::class);
        $tenantContext->setCompany($this->company);
        $tenantContext->setBranch($this->branch);

        $role = Role::factory()->create(['company_id' => $this->company->id]);
        foreach (['telemedicine.view', 'telemedicine.manage'] as $code) {
            $perm = Permission::factory()->create(['code' => $code]);
            $role->permissions()->attach($perm);
        }
        $membership = CompanyMembership::where('user_id', $this->staffUser->id)->where('company_id', $this->company->id)->firstOrFail();
        (new AssignRoleAction)->execute($this->staffUser, $membership, $role);

        $this->patientUser = User::factory()->create();
        $this->patient = Patient::factory()->create([
            'company_id' => $this->company->id,
            'user_id' => $this->patientUser->id,
        ]);
        $this->doctor = Doctor::factory()->create(['company_id' => $this->company->id]);

        $this->appointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'status' => AppointmentStatus::Scheduled,
            'type' => AppointmentType::Telemedicine,
            'appointment_date' => now()->toDateString(),
        ]);
    }

    public function test_waiting_room_lists_todays_telemedicine_appointments(): void
    {
        $this->actingAs($this->staffUser);

        $response = $this->getJson('/api/v1/telemedicine/consultations');

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($this->appointment->uuid, $response->json('data.0.appointment_uuid'));
        $this->assertNull($response->json('data.0.consultation'));
    }

    public function test_waiting_room_excludes_other_companies(): void
    {
        $otherCompany = Company::factory()->create();
        $otherBranch = Branch::factory()->create(['company_id' => $otherCompany->id]);
        $otherPatient = Patient::factory()->create(['company_id' => $otherCompany->id]);
        $otherDoctor = Doctor::factory()->create(['company_id' => $otherCompany->id]);
        Appointment::factory()->create([
            'company_id' => $otherCompany->id,
            'branch_id' => $otherBranch->id,
            'patient_id' => $otherPatient->id,
            'doctor_id' => $otherDoctor->id,
            'type' => AppointmentType::Telemedicine,
            'appointment_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->staffUser);
        $response = $this->getJson('/api/v1/telemedicine/consultations');

        $this->assertCount(1, $response->json('data'));
    }

    public function test_doctor_can_start_a_consultation(): void
    {
        $this->actingAs($this->staffUser);

        $response = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame(ConsultationStatus::Active->value, $response->json('data.status'));
        $this->assertNotNull($response->json('data.started_at'));
        $this->assertDatabaseHas('consultations', [
            'appointment_id' => $this->appointment->id,
            'status' => 'active',
        ]);
    }

    public function test_starting_twice_reuses_the_same_consultation(): void
    {
        $this->actingAs($this->staffUser);

        $first = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $second = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");

        $this->assertSame($first->json('data.uuid'), $second->json('data.uuid'));
        $this->assertSame(1, Consultation::query()->count());
    }

    public function test_start_rejects_non_telemedicine_appointment(): void
    {
        $inPersonAppointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'type' => AppointmentType::Consultation,
        ]);

        $this->actingAs($this->staffUser);
        $response = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$inPersonAppointment->uuid}/start");

        $response->assertStatus(422);
    }

    public function test_doctor_can_end_a_consultation(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $response = $this->postJson("/api/v1/telemedicine/consultations/{$uuid}/end");

        $response->assertStatus(200);
        $this->assertSame(ConsultationStatus::Ended->value, $response->json('data.status'));
        $this->assertNotNull($response->json('data.ended_at'));
    }

    public function test_doctor_can_send_and_list_messages(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $send = $this->postJson("/api/v1/telemedicine/consultations/{$uuid}/messages", ['body' => 'How are you feeling today?']);
        $send->assertStatus(201)->assertJson(['success' => true]);
        $this->assertSame('doctor', $send->json('data.sender_role'));

        $list = $this->getJson("/api/v1/telemedicine/consultations/{$uuid}/messages");
        $list->assertStatus(200);
        $this->assertCount(1, $list->json('data'));
    }

    public function test_messages_after_id_cursor_filters_older_messages(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $first = $this->postJson("/api/v1/telemedicine/consultations/{$uuid}/messages", ['body' => 'first']);
        $this->postJson("/api/v1/telemedicine/consultations/{$uuid}/messages", ['body' => 'second']);

        $list = $this->getJson("/api/v1/telemedicine/consultations/{$uuid}/messages?after_id={$first->json('data.id')}");
        $list->assertStatus(200);
        $this->assertCount(1, $list->json('data'));
        $this->assertSame('second', $list->json('data.0.body'));
    }

    public function test_doctor_can_relay_webrtc_signal_and_patient_receives_it(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $offer = $this->postJson("/api/v1/telemedicine/consultations/{$uuid}/signals", [
            'type' => 'offer',
            'payload' => ['sdp' => 'v=0...'],
        ]);
        $offer->assertStatus(201);
        $this->assertSame('offer', $offer->json('data.type'));

        $this->actingAs($this->patientUser);
        $patientSignals = $this->getJson("/api/v1/patient-portal/telemedicine/consultations/{$uuid}/signals");
        $patientSignals->assertStatus(200);
        $this->assertCount(1, $patientSignals->json('data'));
        $this->assertSame('offer', $patientSignals->json('data.0.type'));
    }

    public function test_messages_are_rejected_after_consultation_ended(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');
        $this->postJson("/api/v1/telemedicine/consultations/{$uuid}/end");

        $response = $this->postJson("/api/v1/telemedicine/consultations/{$uuid}/messages", ['body' => 'too late']);

        $response->assertStatus(409);
    }

    public function test_unauthenticated_access_returns_401(): void
    {
        auth()->logout();

        $response = $this->getJson('/api/v1/telemedicine/consultations');

        $response->assertStatus(401);
    }

    public function test_patient_cannot_join_before_doctor_starts(): void
    {
        $this->actingAs($this->patientUser);

        $response = $this->getJson("/api/v1/patient-portal/telemedicine/consultations/by-appointment/{$this->appointment->uuid}");

        $response->assertStatus(404);
    }

    public function test_patient_can_join_once_doctor_started_and_exchange_messages(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $this->assertSame(200, $start->status());

        $this->actingAs($this->patientUser);
        $show = $this->getJson("/api/v1/patient-portal/telemedicine/consultations/by-appointment/{$this->appointment->uuid}");
        $show->assertStatus(200);
        $uuid = $show->json('data.uuid');

        $send = $this->postJson("/api/v1/patient-portal/telemedicine/consultations/{$uuid}/messages", ['body' => 'Hello doctor']);
        $send->assertStatus(201);
        $this->assertSame('patient', $send->json('data.sender_role'));

        $this->actingAs($this->staffUser);
        $list = $this->getJson("/api/v1/telemedicine/consultations/{$uuid}/messages");
        $this->assertCount(1, $list->json('data'));
        $this->assertSame('Hello doctor', $list->json('data.0.body'));
    }

    public function test_patient_cannot_access_another_patients_consultation(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $otherPatientUser = User::factory()->create();
        Patient::factory()->create(['company_id' => $this->company->id, 'user_id' => $otherPatientUser->id]);

        $this->actingAs($otherPatientUser);
        $response = $this->getJson("/api/v1/patient-portal/telemedicine/consultations/{$uuid}/messages");

        $response->assertStatus(404);
    }

    public function test_doctor_can_read_empty_notes_before_any_encounter(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $response = $this->getJson("/api/v1/telemedicine/consultations/{$uuid}/notes");

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertNull($response->json('data.encounter_uuid'));
        $this->assertNull($response->json('data.chief_complaint'));
    }

    public function test_doctor_can_save_notes_creating_a_telemedicine_encounter(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $response = $this->putJson("/api/v1/telemedicine/consultations/{$uuid}/notes", [
            'chief_complaint' => 'Chest pain',
            'history_of_present_illness' => 'Onset 2 hours ago',
            'examination_summary' => 'Stable vitals',
            'assessment' => 'Suspected angina',
            'plan' => 'Admit for monitoring',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertNotNull($response->json('data.encounter_uuid'));
        $this->assertSame('Chest pain', $response->json('data.chief_complaint'));

        $this->assertDatabaseHas('encounters', [
            'appointment_id' => $this->appointment->id,
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'type' => 'telemedicine',
            'chief_complaint' => 'Chest pain',
            'plan' => 'Admit for monitoring',
        ]);
    }

    public function test_saving_notes_twice_updates_the_same_encounter(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $first = $this->putJson("/api/v1/telemedicine/consultations/{$uuid}/notes", [
            'chief_complaint' => 'Headache',
            'plan' => 'Rest',
        ]);
        $second = $this->putJson("/api/v1/telemedicine/consultations/{$uuid}/notes", [
            'chief_complaint' => 'Severe headache',
            'assessment' => 'Migraine',
        ]);

        $this->assertSame($first->json('data.encounter_uuid'), $second->json('data.encounter_uuid'));
        $this->assertSame('Severe headache', $second->json('data.chief_complaint'));
        $this->assertSame('Rest', $second->json('data.plan'));
        $this->assertSame('Migraine', $second->json('data.assessment'));
        $this->assertSame(1, Encounter::query()->count());
    }

    public function test_notes_are_rejected_after_encounter_is_signed(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');

        $saved = $this->putJson("/api/v1/telemedicine/consultations/{$uuid}/notes", ['plan' => 'Follow-up']);
        $encounter = Encounter::query()->where('uuid', $saved->json('data.encounter_uuid'))->firstOrFail();
        $encounter->update(['status' => 'signed', 'signed_at' => now(), 'signed_by' => $this->staffUser->id]);

        $response = $this->putJson("/api/v1/telemedicine/consultations/{$uuid}/notes", ['plan' => 'Changed']);

        $response->assertStatus(409);
    }

    public function test_patient_cannot_modify_notes(): void
    {
        $this->actingAs($this->staffUser);
        $start = $this->postJson("/api/v1/telemedicine/consultations/by-appointment/{$this->appointment->uuid}/start");
        $uuid = $start->json('data.uuid');
        $saved = $this->putJson("/api/v1/telemedicine/consultations/{$uuid}/notes", ['plan' => 'Original plan']);
        $encounterUuid = $saved->json('data.encounter_uuid');

        $this->actingAs($this->patientUser);
        $response = $this->putJson("/api/v1/telemedicine/consultations/{$uuid}/notes", ['plan' => 'Modified by patient']);

        $this->assertNotSame(200, $response->status());
        $this->assertNotSame(201, $response->status());
        $this->assertDatabaseHas('encounters', ['uuid' => $encounterUuid, 'plan' => 'Original plan']);
    }
}
