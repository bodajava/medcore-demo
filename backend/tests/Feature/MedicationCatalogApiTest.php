<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MedicationStatus;
use App\Enums\MembershipStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Medication;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationCatalogSectorAssignment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicationCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Branch $branch;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->company = Company::factory()->create(['code' => 'CAT-CO', 'name' => 'Catalog Test Company']);
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id]);

        $this->user = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $role = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Catalog Manager']);
        $permissions = [
            'medication-catalog.view',
            'medication-catalog.manage',
            'medication-sectors.manage',
            'company-medications.manage',
        ];
        foreach ($permissions as $code) {
            $permission = Permission::firstOrCreate(['code' => $code], ['name' => $code, 'module' => 'pharmacy', 'description' => $code]);
            $role->permissions()->attach($permission->id);
        }
        (new AssignRoleAction)->execute($this->user, $membership, $role);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($this->branch);
    }

    private function actingUser(): self
    {
        return $this->actingAs($this->user)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ]);
    }

    public function test_index_lists_catalog_items_with_search_and_sector_filters(): void
    {
        $amoxil = MedicationCatalogItem::factory()->create(['generic_name' => 'Amoxicillin', 'gtin' => '6291041500213']);
        $panadol = MedicationCatalogItem::factory()->create(['generic_name' => 'Paracetamol', 'gtin' => '6291041500220']);
        $brufen = MedicationCatalogItem::factory()->create(['generic_name' => 'Ibuprofen', 'gtin' => '6291041500237']);

        MedicationCatalogSectorAssignment::create(['catalog_item_id' => $amoxil->id, 'sector_type' => 'pharmacy']);
        MedicationCatalogSectorAssignment::create(['catalog_item_id' => $amoxil->id, 'sector_type' => 'clinic']);

        $response = $this->actingUser()->getJson('/api/v1/pharmacy/catalog?search=Amoxi')
            ->assertStatus(200);

        $this->assertSame(1, $response->json('meta.pagination.total'));
        $this->assertSame('Amoxicillin', $response->json('data.0.generic_name'));
        $this->assertContains('pharmacy', $response->json('data.0.sectors'));

        $this->actingUser()->getJson('/api/v1/pharmacy/catalog?sector=clinic')
            ->assertStatus(200)
            ->assertJsonPath('meta.pagination.total', 1);

        $this->actingUser()->getJson('/api/v1/pharmacy/catalog?status=active')
            ->assertStatus(200)
            ->assertJsonPath('meta.pagination.total', 3);

        $this->actingUser()->getJson('/api/v1/pharmacy/catalog?controlled_substance=1')
            ->assertStatus(200)
            ->assertJsonPath('meta.pagination.total', 0);
    }

    public function test_show_returns_catalog_item_with_sectors(): void
    {
        $item = MedicationCatalogItem::factory()->create(['generic_name' => 'Amoxicillin']);
        MedicationCatalogSectorAssignment::create(['catalog_item_id' => $item->id, 'sector_type' => 'hospital']);

        $this->actingUser()->getJson('/api/v1/pharmacy/catalog/'.$item->id)
            ->assertStatus(200)
            ->assertJsonPath('data.generic_name', 'Amoxicillin')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.sectors.0', 'hospital');
    }

    public function test_show_missing_item_returns_404(): void
    {
        $this->actingUser()->getJson('/api/v1/pharmacy/catalog/999999')
            ->assertStatus(404);
    }

    public function test_sectors_endpoint_reports_counts_per_sector(): void
    {
        $a = MedicationCatalogItem::factory()->create();
        $b = MedicationCatalogItem::factory()->create();

        MedicationCatalogSectorAssignment::create(['catalog_item_id' => $a->id, 'sector_type' => 'pharmacy']);
        MedicationCatalogSectorAssignment::create(['catalog_item_id' => $b->id, 'sector_type' => 'pharmacy']);
        MedicationCatalogSectorAssignment::create(['catalog_item_id' => $a->id, 'sector_type' => 'clinic']);

        $this->actingUser()->getJson('/api/v1/pharmacy/catalog/sectors')
            ->assertStatus(200)
            ->assertJsonPath('data.pharmacy', 2)
            ->assertJsonPath('data.clinic', 1)
            ->assertJsonPath('data.hospital', 0)
            ->assertJsonPath('data.total', 2);
    }

    public function test_update_sectors_replaces_existing_assignments(): void
    {
        $item = MedicationCatalogItem::factory()->create();
        MedicationCatalogSectorAssignment::create(['catalog_item_id' => $item->id, 'sector_type' => 'pharmacy']);

        $this->actingUser()->putJson('/api/v1/pharmacy/catalog/'.$item->id.'/sectors', [
            'sectors' => ['clinic', 'clinic', 'hospital'],
        ])->assertStatus(200);

        $this->assertSame(2, MedicationCatalogSectorAssignment::where('catalog_item_id', $item->id)->count());
        $this->assertTrue(MedicationCatalogSectorAssignment::where('catalog_item_id', $item->id)->where('sector_type', 'clinic')->exists());
        $this->assertTrue(MedicationCatalogSectorAssignment::where('catalog_item_id', $item->id)->where('sector_type', 'hospital')->exists());
        $this->assertFalse(MedicationCatalogSectorAssignment::where('catalog_item_id', $item->id)->where('sector_type', 'pharmacy')->exists());
    }

    public function test_update_sectors_rejects_unknown_sector(): void
    {
        $item = MedicationCatalogItem::factory()->create();

        $this->actingUser()->putJson('/api/v1/pharmacy/catalog/'.$item->id.'/sectors', [
            'sectors' => ['laboratory'],
        ])->assertStatus(422);
    }

    public function test_activate_creates_company_medications_and_sector_assignments(): void
    {
        $a = MedicationCatalogItem::factory()->create([
            'generic_name' => 'Amoxicillin',
            'brand_name' => 'Amoxil',
            'gtin' => '6291041500213',
            'strength_value' => 500,
            'strength_unit' => 'mg',
            'package_unit' => 'capsule',
            'requires_prescription' => true,
        ]);
        $b = MedicationCatalogItem::factory()->create(['generic_name' => 'Paracetamol']);

        $this->actingUser()->postJson('/api/v1/pharmacy/catalog/activate', [
            'catalog_ids' => [$a->id, $b->id],
            'sectors' => ['pharmacy'],
            'reorder_level' => 25,
        ])->assertStatus(200)
            ->assertJsonPath('data.activated', 2)
            ->assertJsonPath('data.total', 2);

        $medication = Medication::where('company_id', $this->company->id)
            ->where('catalog_item_id', $a->id)
            ->firstOrFail();

        $this->assertSame('Amoxicillin', $medication->generic_name);
        $this->assertSame('500 mg', $medication->strength);
        $this->assertSame(25, (int) $medication->reorder_level);
        $this->assertSame(1, $medication->requires_prescription ? 1 : 0);
        $this->assertSame(2, MedicationCatalogSectorAssignment::whereIn('catalog_item_id', [$a->id, $b->id])->count());

        // Re-activating the same items updates instead of duplicating.
        $this->actingUser()->postJson('/api/v1/pharmacy/catalog/activate', [
            'catalog_ids' => [$a->id],
            'status' => 'discontinued',
        ])->assertStatus(200)
            ->assertJsonPath('data.activated', 0)
            ->assertJsonPath('data.updated', 1);

        $this->assertSame(MedicationStatus::Discontinued, Medication::where('company_id', $this->company->id)
            ->where('catalog_item_id', $a->id)
            ->value('status'));

        $this->assertSame(2, Medication::where('company_id', $this->company->id)->count());
    }

    public function test_activate_rejects_unknown_catalog_items(): void
    {
        $this->actingUser()->postJson('/api/v1/pharmacy/catalog/activate', [
            'catalog_ids' => [999999],
        ])->assertStatus(422);
    }

    public function test_catalog_endpoints_require_permission(): void
    {
        $forbidden = User::factory()->create();
        $membership = CompanyMembership::factory()->create([
            'user_id' => $forbidden->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => false,
        ]);
        (new AssignRoleAction)->execute(
            $forbidden,
            $membership,
            Role::factory()->create(['company_id' => $this->company->id, 'name' => 'No Access'])
        );

        $item = MedicationCatalogItem::factory()->create();

        $this->actingAs($forbidden)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ])->getJson('/api/v1/pharmacy/catalog')->assertStatus(403);

        $this->actingAs($forbidden)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ])->putJson('/api/v1/pharmacy/catalog/'.$item->id.'/sectors', ['sectors' => ['clinic']])->assertStatus(403);

        $this->actingAs($forbidden)->withHeaders([
            'X-Company-ID' => $this->company->uuid,
            'X-Branch-ID' => $this->branch->uuid,
        ])->postJson('/api/v1/pharmacy/catalog/activate', ['catalog_ids' => [$item->id]])->assertStatus(403);
    }
}
