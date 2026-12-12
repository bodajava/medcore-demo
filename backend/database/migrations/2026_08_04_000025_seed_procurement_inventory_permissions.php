<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registers the Phase 2-J procurement and inventory permissions.
 *
 * Additive, idempotent data migration following the medication catalog
 * pattern: new permission codes are inserted if missing and attached to
 * system admin roles. Rollback only removes rows this migration created.
 */
return new class extends Migration
{
    private const TRACKING_TABLE = 'procurement_inventory_permission_ids';

    private const PERMISSIONS = [
        ['suppliers.view', 'View Suppliers', 'رؤية الموردين', 'procurement', 'View supplier list and details'],
        ['suppliers.manage', 'Manage Suppliers', 'إدارة الموردين', 'procurement', 'Create and update suppliers'],
        ['warehouses.view', 'View Warehouses', 'رؤية المستودعات', 'inventory', 'View warehouses and locations'],
        ['warehouses.manage', 'Manage Warehouses', 'إدارة المستودعات', 'inventory', 'Create and update warehouses and locations'],
        ['inventory-items.view', 'View Inventory Items', 'رؤية الأصناف', 'inventory', 'View inventory items, lots, balances and movements'],
        ['inventory-items.manage', 'Manage Inventory Items', 'إدارة الأصناف', 'inventory', 'Create and update inventory items'],
        ['inventory-stock.view', 'View Inventory Stock', 'رؤية المخزون', 'inventory', 'View stock balances and availability'],
        ['inventory-stock.adjust', 'Adjust Inventory Stock', 'تسوية المخزون', 'inventory', 'Post manual stock adjustments'],
        ['purchase-requisitions.view', 'View Requisitions', 'رؤية طلبات الشراء', 'procurement', 'View purchase requisitions'],
        ['purchase-requisitions.create', 'Create Requisitions', 'إنشاء طلبات الشراء', 'procurement', 'Create and submit purchase requisitions'],
        ['purchase-requisitions.approve', 'Approve Requisitions', 'اعتماد طلبات الشراء', 'procurement', 'Approve or reject purchase requisitions'],
        ['purchase-orders.view', 'View Purchase Orders', 'رؤية أوامر الشراء', 'procurement', 'View purchase orders'],
        ['purchase-orders.create', 'Create Purchase Orders', 'إنشاء أوامر الشراء', 'procurement', 'Create purchase orders and convert requisitions'],
        ['purchase-orders.approve', 'Approve Purchase Orders', 'اعتماد أوامر الشراء', 'procurement', 'Approve or cancel purchase orders'],
        ['purchase-orders.send', 'Send Purchase Orders', 'إرسال أوامر الشراء', 'procurement', 'Send and acknowledge purchase orders'],
        ['goods-receipts.view', 'View Goods Receipts', 'رؤية إيصالات الاستلام', 'inventory', 'View goods receipts'],
        ['goods-receipts.create', 'Create Goods Receipts', 'إنشاء إيصالات الاستلام', 'inventory', 'Receive goods against purchase orders'],
        ['goods-receipts.inspect', 'Inspect Goods Receipts', 'فحص البضائع المستلمة', 'inventory', 'Inspect received goods and accept or reject quantities'],
        ['goods-receipts.post', 'Post Goods Receipts', 'ترحيل إيصالات الاستلام', 'inventory', 'Post goods receipts into stock and accounting'],
        ['stock-transfers.view', 'View Stock Transfers', 'رؤية التحويلات', 'inventory', 'View stock transfers between warehouses'],
        ['stock-transfers.create', 'Create Stock Transfers', 'إنشاء التحويلات', 'inventory', 'Create and request stock transfers'],
        ['stock-transfers.approve', 'Approve Stock Transfers', 'اعتماد التحويلات', 'inventory', 'Approve or cancel stock transfers'],
        ['stock-transfers.ship', 'Ship Stock Transfers', 'شحن التحويلات', 'inventory', 'Ship stock transfers'],
        ['stock-transfers.receive', 'Receive Stock Transfers', 'استلام التحويلات', 'inventory', 'Receive stock transfers at the destination warehouse'],
        ['supplier-returns.view', 'View Supplier Returns', 'رؤية مرتجعات الموردين', 'procurement', 'View supplier returns'],
        ['supplier-returns.manage', 'Manage Supplier Returns', 'إدارة مرتجعات الموردين', 'procurement', 'Create, approve, ship and credit supplier returns'],
        ['stock-counts.view', 'View Stock Counts', 'رؤية الجرد', 'inventory', 'View stock counts and variances'],
        ['stock-counts.create', 'Create Stock Counts', 'إنشاء الجرد', 'inventory', 'Create and run stock counts'],
        ['stock-counts.approve', 'Approve Stock Counts', 'اعتماد الجرد', 'inventory', 'Approve stock count variances'],
        ['stock-counts.post', 'Post Stock Counts', 'ترحيل الجرد', 'inventory', 'Post stock count adjustments'],
        ['reorder-rules.view', 'View Reorder Rules', 'رؤية قواعد إعادة الطلب', 'inventory', 'View reorder rules and suggestions'],
        ['reorder-rules.manage', 'Manage Reorder Rules', 'إدارة قواعد إعادة الطلب', 'inventory', 'Create and update reorder rules'],
        ['supplier-invoices.view', 'View Supplier Invoices', 'رؤية فواتير الموردين', 'procurement', 'View supplier invoices'],
        ['supplier-invoices.create', 'Create Supplier Invoices', 'إنشاء فواتير الموردين', 'procurement', 'Create supplier invoices'],
        ['supplier-invoices.approve', 'Approve Supplier Invoices', 'اعتماد فواتير الموردين', 'procurement', 'Match and approve supplier invoices'],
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
            $permissionIds = DB::table('permissions')->whereIn('code', $codes)->pluck('id');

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
