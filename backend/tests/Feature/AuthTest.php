<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BranchStatus;
use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private CompanyMembership $membership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'password' => Hash::make('password123'),
            'status' => UserStatus::Active,
        ]);
        $this->company = Company::factory()->create([
            'status' => CompanyStatus::Active,
        ]);
        $this->membership = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);
    }

    private function extractSessionCookie(TestResponse $response): string
    {
        $cookie = $response->getCookie(config('session.cookie'));

        return $cookie ? $cookie->getValue() : '';
    }

    // ---- REAL SEQUENTIAL LOGIN FLOW ----

    public function test_full_login_me_logout_flow(): void
    {
        $sessionCookieName = config('session.cookie');

        $oldSessionId = session()->getId();

        $this->get('/sanctum/csrf-cookie');

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200);
        $this->assertTrue(Auth::check());
        $this->assertSame($this->user->id, Auth::id());
        $this->assertNotSame($oldSessionId, session()->getId());

        $sessionId = session()->getId();

        $this->withUnencryptedCookies([$sessionCookieName]);

        $this->withCookie($sessionCookieName, $sessionId);

        $meResponse = $this->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => ['email' => $this->user->email],
                ],
            ]);

        $this->assertSame($this->user->email, $meResponse->json('data.user.email'));

        $logoutResponse = $this->postJson('/api/v1/auth/logout');
        $logoutResponse->assertStatus(200);
    }

    // ---- LOGIN ----

    public function test_login_success(): void
    {
        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success', 'data' => ['user', 'companies', 'active_company'],
            ]);
    }

    public function test_login_bad_credentials(): void
    {
        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
    }

    public function test_login_inactive_user(): void
    {
        $inactiveUser = User::factory()->inactive()->create([
            'password' => Hash::make('password123'),
        ]);
        CompanyMembership::factory()->create([
            'user_id' => $inactiveUser->id,
            'company_id' => $this->company->id,
        ]);

        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $inactiveUser->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(401);
    }

    public function test_login_validation_422(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
            'password' => '',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR'],
            ]);
    }

    public function test_login_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $response = $this->postJson('/api/v1/auth/login', [
                'email' => $this->user->email,
                'password' => 'wrongpassword',
            ]);
        }

        $response->assertStatus(429);
    }

    public function test_login_response_no_password_hash(): void
    {
        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);

        $response->assertJsonMissing(['password']);
        $response->assertJsonMissing(['hash']);
    }

    public function test_login_no_token_in_response(): void
    {
        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);

        $response->assertJsonMissing(['token']);
        $response->assertJsonMissing(['access_token']);
    }

    public function test_login_with_default_fallback_null(): void
    {
        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'active_company' => null,
                'active_branch' => null,
            ],
        ]);
    }

    // ---- LOGOUT ----

    public function test_logout_unauthenticated(): void
    {
        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(401);
    }

    // ---- ME ----

    public function test_me_unauthenticated_returns_401(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    public function test_me_no_password_exposed(): void
    {
        $this->actingAs($this->user);

        $response = $this->getJson('/api/v1/auth/me');

        $response->assertJsonMissing(['password']);
        $response->assertJsonMissing(['hash']);
    }

    public function test_me_request_id_present(): void
    {
        $this->actingAs($this->user);

        $response = $this->getJson('/api/v1/auth/me');

        $response->assertHeader('X-Request-Id');
    }

    // ---- CONTEXT ----

    public function test_context_select_own_company(): void
    {
        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->company->uuid,
        ]);

        $response->assertStatus(200);
    }

    public function test_context_unauthenticated_returns_401(): void
    {
        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->company->uuid,
        ]);

        $response->assertStatus(401);
    }

    // ---- PERMISSIONS ----

    public function test_permissions_unauthenticated(): void
    {
        $response = $this->getJson('/api/v1/auth/permissions');

        $response->assertStatus(401);
    }

    public function test_permissions_without_context_returns_409(): void
    {
        $this->actingAs($this->user);

        $response = $this->getJson('/api/v1/auth/permissions');

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'TENANT_CONTEXT_REQUIRED'],
            ]);
    }

    // ---- TENANT ISOLATION ----

    public function test_cannot_set_context_for_unowned_company(): void
    {
        $otherCompany = Company::factory()->create(['status' => CompanyStatus::Active]);
        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $otherCompany->uuid,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'TENANT_ACCESS_DENIED'],
            ]);
    }

    public function test_inactive_membership_denied(): void
    {
        $inactiveMembership = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'status' => MembershipStatus::Suspended,
        ]);

        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $inactiveMembership->company->uuid,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'TENANT_ACCESS_DENIED'],
            ]);
    }

    public function test_suspended_company_denied(): void
    {
        $suspendedCompany = Company::factory()->create(['status' => CompanyStatus::Suspended]);
        CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $suspendedCompany->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $suspendedCompany->uuid,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'TENANT_ACCESS_DENIED'],
            ]);
    }

    public function test_branch_from_other_company_denied(): void
    {
        $otherCompany = Company::factory()->create(['status' => CompanyStatus::Active]);
        $branchFromOther = Branch::factory()->create(['company_id' => $otherCompany->id]);

        $this->actingAs($this->user);

        $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->company->uuid,
        ]);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->company->uuid,
            'branch_uuid' => $branchFromOther->uuid,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR'],
            ]);
    }

    public function test_inactive_branch_denied(): void
    {
        $inactiveBranch = Branch::factory()->create([
            'company_id' => $this->company->id,
            'status' => BranchStatus::Inactive,
        ]);

        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->company->uuid,
            'branch_uuid' => $inactiveBranch->uuid,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'BRANCH_ACCESS_DENIED'],
            ]);
    }

    public function test_no_company_leak_in_error(): void
    {
        $otherCompany = Company::factory()->create(['status' => CompanyStatus::Active]);
        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $otherCompany->uuid,
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'error' => ['code' => 'TENANT_ACCESS_DENIED'],
        ]);
    }

    // ---- SECURITY ----

    public function test_generic_credential_error(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nonexistent@test.com',
            'password' => 'anypassword',
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'error' => ['code' => 'UNAUTHENTICATED'],
        ]);
    }

    public function test_unknown_endpoint_returns_404_json(): void
    {
        $response = $this->getJson('/api/v1/nonexistent-route');

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    public function test_health_endpoint_still_works(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_requests_have_request_id(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertHeader('X-Request-Id');
        $this->assertNotEmpty($response->headers->get('X-Request-Id'));
    }
}
