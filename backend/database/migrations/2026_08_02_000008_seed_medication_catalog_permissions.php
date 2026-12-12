<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registers the Phase 2-G medication catalog permissions.
 *
 * This is an additive, idempotent data migration (not a seeder): it inserts
 * the new permission codes if missing and attaches them to any system admin
 * role that already carries the full permission set, so development and
 * existing installations remain functional without running seeders.
 *
 * Rollback safety: permission ids actually inserted by this migration are
 * recorded in a dedicated tracking table (medication_catalog_permission_ids)
 * so down() only removes rows this migration created. Permissions that
 * already existed before this migration ran (same codes, inserted by an
 * earlier migration or seeder) are never deleted, and pivot relations are
 * detached explicitly before the permission rows are removed, so no orphan
 * rows remain and tenant/RBAC isolation is preserved.
 */
return new class extends Migration
{
    private const TRACKING_TABLE = 'medication_catalog_permission_ids';

    private const PERMISSIONS = [
        ['medication-catalog.view', 'View Medication Catalog', 'رؤية كتالوج الأدوية', 'pharmacy', 'View the global medication master catalog'],
        ['medication-catalog.manage', 'Manage Medication Catalog', 'إدارة كتالوج الأدوية', 'pharmacy', 'Manage global medication catalog items and sectors'],
        ['medication-imports.view', 'View Medication Imports', 'رؤية عمليات استيراد الأدوية', 'pharmacy', 'View medication import jobs and progress'],
        ['medication-imports.create', 'Create Medication Imports', 'إنشاء عمليات استيراد الأدوية', 'pharmacy', 'Upload files and create medication import jobs'],
        ['medication-imports.execute', 'Execute Medication Imports', 'تنفيذ عمليات استيراد الأدوية', 'pharmacy', 'Confirm and run medication imports'],
        ['medication-imports.cancel', 'Cancel Medication Imports', 'إلغاء عمليات استيراد الأدوية', 'pharmacy', 'Cancel or pause running medication imports'],
        ['medication-imports.download-errors', 'Download Import Error Reports', 'تنزيل تقارير أخطاء الاستيراد', 'pharmacy', 'Download sanitized import error reports'],
        ['medication-sectors.manage', 'Manage Medication Sectors', 'إدارة قطاعات الأدوية', 'pharmacy', 'Assign catalog items to pharmacy, clinic and hospital sectors'],
        ['company-medications.manage', 'Manage Company Medications', 'إدارة أدوية الشركة', 'pharmacy', 'Activate catalog items as company medications'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable(self::TRACKING_TABLE)) {
            Schema::create(self::TRACKING_TABLE, function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id')->primary();
                $table->timestamps();
            });
        }

        $now = now();
        $codes = array_column(self::PERMISSIONS, 0);

        // Permission ids that already exist before this migration runs are
        // treated as pre-existing and are never tracked for rollback.
        $preExisting = DB::table('permissions')->whereIn('code', $codes)->pluck('id');

        foreach (self::PERMISSIONS as [$code, $name, $nameAr, $module, $description]) {
            DB::table('permissions')->insertOrIgnore([
                'code' => $code,
                'name' => $name,
                'name_ar' => $nameAr,
                'module' => $module,
                'description' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Record only the ids this migration actually inserted.
        $inserted = DB::table('permissions')
            ->whereIn('code', $codes)
            ->whereNotIn('id', $preExisting)
            ->pluck('id');

        foreach ($inserted as $permissionId) {
            DB::table(self::TRACKING_TABLE)->insertOrIgnore([
                'permission_id' => $permissionId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Attach the new permissions to system admin roles so administrators
        // keep full access without re-running any seeder.
        $roleIds = DB::table('roles')
            ->where('is_system', true)
            ->where('slug', 'admin')
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            $permissionIds = DB::table('permissions')
                ->whereIn('code', $codes)
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TRACKING_TABLE)) {
            return;
        }

        $tracked = DB::table(self::TRACKING_TABLE)->pluck('permission_id');

        if ($tracked->isNotEmpty()) {
            // Detach pivot relations first so no orphan rows can remain.
            DB::table('permission_role')->whereIn('permission_id', $tracked)->delete();

            // Delete only the rows this migration created; pre-existing
            // permissions with the same codes are never touched.
            DB::table('permissions')->whereIn('id', $tracked)->delete();
        }

        Schema::dropIfExists(self::TRACKING_TABLE);
    }
};
