<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\Clinical\AppointmentConflictService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentConflictServiceTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentConflictService $service;

    private Company $company;

    private Branch $branch;

    private Patient $patient;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AppointmentConflictService;
        $this->company = Company::factory()->create();
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id]);
        $this->patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $this->doctor = Doctor::factory()->create(['company_id' => $this->company->id]);
    }

    public function test_no_conflict_when_no_overlap(): void
    {
        Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
            'status' => AppointmentStatus::Scheduled,
        ]);

        $result = $this->service->checkForConflicts([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '10:30',
            'end_at' => '11:00',
        ]);

        $this->assertNull($result);
    }

    public function test_detects_doctor_conflict(): void
    {
        Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
            'status' => AppointmentStatus::Scheduled,
        ]);

        $result = $this->service->checkForConflicts([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:30',
            'end_at' => '10:30',
        ]);

        $this->assertNotNull($result);
        $this->assertEquals('doctor_conflict', $result[0]['type']);
    }

    public function test_ignores_cancelled_appointments(): void
    {
        Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
            'status' => AppointmentStatus::Cancelled,
        ]);

        $result = $this->service->checkForConflicts([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
        ]);

        $this->assertNull($result);
    }

    public function test_ignores_completed_appointments(): void
    {
        Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
            'status' => AppointmentStatus::Completed,
        ]);

        $result = $this->service->checkForConflicts([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
        ]);

        $this->assertNull($result);
    }

    public function test_detects_patient_conflict(): void
    {
        $otherDoctor = Doctor::factory()->create(['company_id' => $this->company->id]);

        Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $otherDoctor->id,
            'branch_id' => $this->branch->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
            'status' => AppointmentStatus::Scheduled,
        ]);

        $result = $this->service->checkForConflicts([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
        ]);

        $this->assertNotNull($result);
        $this->assertEquals('patient_conflict', $result[0]['type']);
    }

    public function test_excludes_self_when_exclude_id_provided(): void
    {
        $appointment = Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
            'status' => AppointmentStatus::Scheduled,
        ]);

        $result = $this->service->checkForConflicts([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
        ], $appointment->id);

        $this->assertNull($result);
    }

    public function test_returns_null_for_incomplete_data(): void
    {
        $result = $this->service->checkForConflicts([]);
        $this->assertNull($result);
    }

    public function test_handles_exact_boundary_overlap(): void
    {
        Appointment::factory()->create([
            'company_id' => $this->company->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '10:00',
            'status' => AppointmentStatus::Scheduled,
        ]);

        $result = $this->service->checkForConflicts([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => '2026-08-15',
            'start_at' => '10:00',
            'end_at' => '11:00',
        ]);

        $this->assertNull($result);
    }
}
