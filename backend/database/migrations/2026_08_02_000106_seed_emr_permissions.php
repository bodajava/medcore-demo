<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registers the Phase 2-H EMR permissions.
 *
 * Additive and idempotent (same contract as the Phase 2-G permission
 * migration): inserts the new permission codes if missing and attaches
 * them to system admin roles so existing installations keep full access
 * without re-running seeders.
 *
 * Rollback safety: permission ids actually inserted by this migration are
 * recorded in a dedicated tracking table (emr_permission_ids) so down()
 * only removes rows this migration created. Permissions that already
 * existed before this migration ran (same codes) are never deleted, and
 * pivot relations are detached explicitly before the permission rows are
 * removed, so no orphan rows remain.
 */
return new class extends Migration
{
    private const TRACKING_TABLE = 'emr_permission_ids';

    private const PERMISSIONS = [
        ['encounters.view', 'View Encounters', 'رؤية الزيارات الطبية', 'emr', 'View clinical encounters and their SOAP sections'],
        ['encounters.create', 'Create Encounters', 'إنشاء الزيارات الطبية', 'emr', 'Open new patient encounters'],
        ['encounters.update', 'Update Encounters', 'تعديل الزيارات الطبية', 'emr', 'Edit draft or in-progress encounters'],
        ['encounters.sign', 'Sign Encounters', 'توقيع الزيارات الطبية', 'emr', 'Sign encounters to make them final'],
        ['encounters.amend', 'Amend Encounters', 'تعديل الزيارات الموقعة', 'emr', 'Create amendments of signed encounters'],
        ['encounters.cancel', 'Cancel Encounters', 'إلغاء الزيارات الطبية', 'emr', 'Cancel non-terminal encounters'],
        ['encounter-vitals.create', 'Record Encounter Vitals', 'تسجيل العلامات الحيوية', 'emr', 'Record vital signs on encounters'],
        ['encounter-diagnoses.create', 'Record Encounter Diagnoses', 'تسجيل التشخيصات', 'emr', 'Add and manage encounter diagnoses'],
        ['encounter-procedures.create', 'Record Encounter Procedures', 'تسجيل الإجراءات', 'emr', 'Add and manage encounter procedures'],
        ['patient-allergies.manage', 'Manage Patient Allergies', 'إدارة الحساسيات', 'emr', 'Record and update patient allergies'],
        ['patient-conditions.manage', 'Manage Chronic Conditions', 'إدارة الأمراض المزمنة', 'emr', 'Record and update patient chronic conditions'],
        ['patient-timeline.view', 'View Patient Timeline', 'رؤية الخط الزمني للمريض', 'emr', 'View the unified patient medical timeline'],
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
            DB::table('permission_role')->whereIn('permission_id', $tracked)->delete();
            DB::table('permissions')->whereIn('id', $tracked)->delete();
        }

        Schema::dropIfExists(self::TRACKING_TABLE);
    }
};
