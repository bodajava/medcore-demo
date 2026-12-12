<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\MembershipStatus;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Room;
use App\Models\User;
use App\Models\Ward;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private Branch $branch;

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

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($this->branch);

        $this->actingAs($this->user);
    }

    public function test_dashboard_returns_complete_payload_when_empty(): void
    {
        $response = $this->getJson('/api/v1/home/dashboard');

        $response->assertStatus(200)->assertJsonPath('success', true);

        $data = $response->json('data');
        $this->assertEquals(0, $data['kpis']['today_patients']);
        $this->assertEquals(0, $data['kpis']['today_appointments']);
        $this->assertIsArray($data['appointments']);
        $this->assertIsArray($data['critical_patients']);
        $this->assertCount(7, $data['weekly_revenue_expenses']);
        $this->assertCount(12, $data['monthly_revenue']);
        $this->assertCount(7, $data['kpi_trends']['today_appointments']);
        $this->assertCount(7, $data['weekly_visits']);
        $this->assertIsArray($data['staff_on_duty']['list']);
        $this->assertIsArray($data['bed_grid']);
        $this->assertIsArray($data['alerts']);
        $this->assertIsArray($data['live_activities']);
        $this->assertIsArray($data['quick_stats']);
        $this->assertIsArray($data['patient_flow']);
        $this->assertIsArray($data['pending_tasks']);
        $this->assertIsArray($data['demographics']);
    }

    public function test_dashboard_reflects_today_activity(): void
    {
        $patient = Patient::factory()->create(['company_id' => $this->company->id]);
        $doctor = Doctor::factory()->create([
            'company_id' => $this->company->id,
            'specialty' => 'Cardiology',
            'status' => 'available',
        ]);

        Appointment::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => now()->toDateString(),
            'start_at' => '09:00',
            'end_at' => '09:30',
            'status' => AppointmentStatus::Scheduled,
        ]);

        $invoice = Invoice::factory()->issued()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'total_amount' => 100.00,
            'balance_amount' => 100.00,
        ]);

        Payment::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'invoice_id' => $invoice->id,
            'amount' => 50.00,
            'paid_at' => now(),
            'status' => 'completed',
        ]);

        LabOrder::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'ordered_at' => now(),
            'status' => 'ordered',
        ]);

        Prescription::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'prescribed_at' => now(),
            'status' => 'active',
        ]);

        $ward = Ward::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'code' => 'W-1',
            'name' => 'General Ward',
            'status' => 'active',
        ]);
        $room = Room::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'ward_id' => $ward->id,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'code' => '101',
            'name' => 'Room 101',
            'status' => 'occupied',
        ]);
        $bed = Bed::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'ward_id' => $ward->id,
            'room_id' => $room->id,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'code' => 'B01',
            'label' => 'Bed 1',
            'status' => 'occupied',
        ]);

        Admission::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'admission_number' => 'ADM-1001',
            'patient_id' => $patient->id,
            'attending_doctor_id' => $doctor->id,
            'source' => 'direct',
            'admission_type' => 'inpatient',
            'priority' => 'routine',
            'status' => 'admitted',
            'admitted_at' => now(),
            'reason' => 'Observation',
            'created_by' => $this->user->id,
        ]);

        $bed->forceFill(['current_admission_id' => Admission::query()->where('admission_number', 'ADM-1001')->value('id')])->save();

        $response = $this->getJson('/api/v1/home/dashboard');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertSame(1, $data['kpis']['today_appointments']);
        $this->assertSame(1, $data['kpis']['today_patients']);
        $this->assertEqualsWithDelta(50.0, $data['kpis']['today_revenue'], 0.001);
        $this->assertEqualsWithDelta(100.0, $data['kpis']['outstanding_bills'], 0.001);
        $this->assertSame(1, $data['kpis']['lab_tests_today']);
        $this->assertSame(100, $data['kpis']['bed_occupancy']);
        $this->assertSame($patient->uuid, $data['appointments'][0]['patient_uuid']);

        $billingActivity = collect($data['live_activities'])->firstWhere('kind', 'billing');
        $this->assertNotNull($billingActivity);
        $this->assertEqualsWithDelta(50.0, $billingActivity['amount'], 0.001);
    }

    public function test_dashboard_requires_authentication(): void
    {
        auth()->logout();

        $this->getJson('/api/v1/home/dashboard')->assertStatus(401);
    }
}
