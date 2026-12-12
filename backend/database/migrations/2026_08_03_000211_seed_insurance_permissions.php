<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registers the Phase 2-I insurance & revenue cycle permissions.
 *
 * Same additive/idempotent contract as the Phase 2-G / 2-H permission
 * migrations: inserts missing codes and attaches them to system admin
 * roles. Rollback removes only rows this migration inserted.
 */
return new class extends Migration
{
    private const TRACKING_TABLE = 'insurance_permission_ids';

    private const PERMISSIONS = [
        ['insurance-payers.view', 'View Insurance Payers', 'رؤية شركات التأمين', 'insurance', 'View insurance payer records'],
        ['insurance-payers.manage', 'Manage Insurance Payers', 'إدارة شركات التأمين', 'insurance', 'Create and update insurance payers'],
        ['insurance-plans.view', 'View Insurance Plans', 'رؤية خطط التأمين', 'insurance', 'View insurance plan records'],
        ['insurance-plans.manage', 'Manage Insurance Plans', 'إدارة خطط التأمين', 'insurance', 'Create and update insurance plans'],
        ['patient-policies.view', 'View Patient Policies', 'رؤية وثائق تأمين المرضى', 'insurance', 'View patient insurance policies'],
        ['patient-policies.manage', 'Manage Patient Policies', 'إدارة وثائق تأمين المرضى', 'insurance', 'Register, verify and deactivate patient policies'],
        ['eligibility-checks.create', 'Run Eligibility Checks', 'إجراء تحقق الأهلية', 'insurance', 'Run insurance eligibility checks'],
        ['pre-authorizations.view', 'View Pre-Authorizations', 'رؤية الموافقات المسبقة', 'insurance', 'View pre-authorization requests'],
        ['pre-authorizations.create', 'Create Pre-Authorizations', 'إنشاء الموافقات المسبقة', 'insurance', 'Create and submit pre-authorization requests'],
        ['pre-authorizations.decide', 'Decide Pre-Authorizations', 'البت في الموافقات المسبقة', 'insurance', 'Approve or deny pre-authorization requests'],
        ['insurance-claims.view', 'View Insurance Claims', 'رؤية مطالبات التأمين', 'insurance', 'View insurance claims and submissions'],
        ['insurance-claims.create', 'Create Insurance Claims', 'إنشاء مطالبات التأمين', 'insurance', 'Create claims from invoices'],
        ['insurance-claims.submit', 'Submit Insurance Claims', 'إرسال مطالبات التأمين', 'insurance', 'Validate, submit and acknowledge claims'],
        ['insurance-claims.adjudicate', 'Adjudicate Insurance Claims', 'تحكيم مطالبات التأمين', 'insurance', 'Adjudicate claim payments and denials'],
        ['insurance-claims.resubmit', 'Resubmit Insurance Claims', 'إعادة تقديم المطالبات', 'insurance', 'Create resubmission versions of claims'],
        ['insurance-remittances.view', 'View Remittances', 'رؤية التسويات المالية', 'insurance', 'View insurance remittances'],
        ['insurance-remittances.manage', 'Manage Remittances', 'إدارة التسويات المالية', 'insurance', 'Record and apply insurance remittances'],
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
