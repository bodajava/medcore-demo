<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BranchStatus;
use App\Enums\CompanyStatus;
use App\Models\Branch;
use App\Models\BranchAccess;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PatientRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create([
            'code' => 'PUBLIC-HOSPITAL',
            'status' => CompanyStatus::Active,
        ]);
        $this->branch = Branch::factory()->main()->create([
            'company_id' => $this->company->id,
            'code' => 'PUBLIC-BRANCH',
            'status' => BranchStatus::Active,
        ]);

        config()->set('auth.public_registration.company_code', 'PUBLIC-HOSPITAL');
        config()->set('auth.public_registration.branch_code', 'PUBLIC-BRANCH');
    }

    public function test_public_registration_creates_only_a_patient_account_and_logs_it_in(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Portal Patient',
            'name_ar' => 'مريض البوابة',
            'email' => 'portal.patient@example.test',
            'phone' => '+201000000001',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'date_of_birth' => '1990-04-12',
            'gender' => 'female',
            'locale' => 'ar',
            'role' => 'admin',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'portal.patient@example.test')
            ->assertJsonPath('data.roles.0', 'patient')
            ->assertJsonPath('data.active_company.uuid', $this->company->uuid)
            ->assertJsonPath('data.active_branch.uuid', $this->branch->uuid);

        $user = User::query()->where('email', 'portal.patient@example.test')->firstOrFail();
        $patient = Patient::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertTrue(Auth::check());
        $this->assertSame($user->id, Auth::id());
        $this->assertTrue(Hash::check('SecurePass123', $user->password));
        $this->assertSame($this->company->id, $patient->company_id);
        $this->assertSame($this->branch->id, $patient->branch_id);
        $this->assertDatabaseHas('company_user', [
            'company_id' => $this->company->id,
            'user_id' => $user->id,
            'status' => 'active',
            'is_owner' => false,
        ]);
        $this->assertTrue(BranchAccess::query()
            ->where('branch_id', $this->branch->id)
            ->where('user_id', $user->id)
            ->where('is_default', true)
            ->exists());

        $membership = CompanyMembership::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('patient', $membership->roles()->firstOrFail()->role->slug);

        $this->getJson('/api/v1/patient-portal/dashboard')
            ->assertOk()
            ->assertJsonPath('data.patient.uuid', $patient->uuid)
            ->assertJsonPath('data.patient.email', 'portal.patient@example.test')
            ->assertJsonCount(0, 'data.appointments')
            ->assertJsonCount(0, 'data.prescriptions')
            ->assertJsonCount(0, 'data.lab_orders')
            ->assertJsonCount(0, 'data.invoices');
    }

    public function test_registration_validates_confirmation_and_unique_email(): void
    {
        User::factory()->create(['email' => 'existing@example.test']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplicate Patient',
            'email' => 'existing@example.test',
            'phone' => '+201000000002',
            'password' => 'SecurePass123',
            'password_confirmation' => 'DifferentPass123',
            'gender' => 'male',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['email', 'password']]]);
    }

    public function test_registration_fails_closed_when_public_facility_is_not_configured(): void
    {
        config()->set('auth.public_registration.company_code', 'MISSING');

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Portal Patient',
            'email' => 'unconfigured@example.test',
            'phone' => '+201000000003',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'gender' => 'male',
        ]);

        $response->assertServiceUnavailable();
        $this->assertDatabaseMissing('users', ['email' => 'unconfigured@example.test']);
    }
}
