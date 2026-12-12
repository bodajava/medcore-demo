<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regression coverage for the Phase 2-G permission migration rollback.
 *
 * The migration records the permission ids it actually inserts in a
 * dedicated tracking table so down() only removes its own rows, detaches
 * pivot relations first and never deletes permissions that already existed
 * before the migration ran.
 */
class MedicationImportPermissionsMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const CODES = [
        'medication-catalog.view',
        'medication-catalog.manage',
        'medication-imports.view',
        'medication-imports.create',
        'medication-imports.execute',
        'medication-imports.cancel',
        'medication-imports.download-errors',
        'medication-sectors.manage',
        'company-medications.manage',
    ];

    private const TRACKING_TABLE = 'medication_catalog_permission_ids';

    public function test_migration_is_idempotent(): void
    {
        $this->assertTrue(Schema::hasTable(self::TRACKING_TABLE));
        $this->assertCount(9, DB::table('permissions')->whereIn('code', self::CODES)->pluck('id'));
        $this->assertCount(9, DB::table(self::TRACKING_TABLE)->pluck('permission_id'));

        $migration = $this->loadMigration();
        $migration->up();

        $this->assertCount(9, DB::table('permissions')->whereIn('code', self::CODES)->pluck('id'));
        $this->assertCount(9, DB::table(self::TRACKING_TABLE)->pluck('permission_id'));
    }

    public function test_down_removes_only_migration_created_rows_and_leaves_no_orphans(): void
    {
        $migration = $this->loadMigration();

        $migration->down();

        // All nine permissions created by the migration are gone.
        $this->assertCount(0, DB::table('permissions')->whereIn('code', self::CODES)->pluck('id'));
        // The tracking table is dropped with the migration.
        $this->assertFalse(Schema::hasTable(self::TRACKING_TABLE));

        // No orphan pivot rows remain.
        $orphans = DB::table('permission_role')
            ->leftJoin('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->whereNull('permissions.id')
            ->count();
        $this->assertSame(0, $orphans);

        // Re-running up() restores the full set.
        $migration->up();
        $this->assertCount(9, DB::table('permissions')->whereIn('code', self::CODES)->pluck('id'));
    }

    public function test_down_preserves_pre_existing_permissions_with_same_codes(): void
    {
        // Simulate a permission that already existed before this migration:
        // remove one of the migration-created rows entirely, then re-create
        // it as a "pre-existing" row owned by a regular (non-admin) role.
        $viewId = DB::table('permissions')->where('code', 'medication-catalog.view')->value('id');

        DB::table('permission_role')->where('permission_id', $viewId)->delete();
        DB::table('permissions')->where('id', $viewId)->delete();
        DB::table(self::TRACKING_TABLE)->where('permission_id', $viewId)->delete();

        $companyId = Company::factory()->create()->id;

        $roleId = DB::table('roles')->insertGetId([
            'uuid' => fake()->uuid(),
            'company_id' => $companyId,
            'name' => 'Regular Staff',
            'slug' => 'regular-staff',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $preExistingId = DB::table('permissions')->insertGetId([
            'code' => 'medication-catalog.view',
            'name' => 'View Medication Catalog',
            'name_ar' => null,
            'module' => 'pharmacy',
            'description' => 'pre-existing copy',
            'created_at' => now()->subYear(),
            'updated_at' => now()->subYear(),
        ]);

        DB::table('permission_role')->insert([
            'role_id' => $roleId,
            'permission_id' => $preExistingId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // up() sees the row already exists and must not track it.
        $migration = $this->loadMigration();
        $migration->up();

        $this->assertFalse(
            DB::table(self::TRACKING_TABLE)->where('permission_id', $preExistingId)->exists(),
            'Pre-existing permission must not be tracked for rollback.'
        );

        // down() must leave the pre-existing permission and its pivot intact.
        $migration->down();

        $this->assertDatabaseHas('permissions', ['id' => $preExistingId, 'code' => 'medication-catalog.view']);
        $this->assertDatabaseHas('permission_role', ['role_id' => $roleId, 'permission_id' => $preExistingId]);

        // The other eight migration-created permissions are removed.
        $remaining = DB::table('permissions')
            ->whereIn('code', self::CODES)
            ->where('id', '!=', $preExistingId)
            ->count();
        $this->assertSame(0, $remaining);

        // No orphans after rollback.
        $orphans = DB::table('permission_role')
            ->leftJoin('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->whereNull('permissions.id')
            ->count();
        $this->assertSame(0, $orphans);
    }

    private function loadMigration(): object
    {
        return require base_path('database/migrations/2026_08_02_000008_seed_medication_catalog_permissions.php');
    }
}
