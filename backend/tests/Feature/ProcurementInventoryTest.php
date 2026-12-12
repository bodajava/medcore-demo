<?php

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\GoodsReceipt;
use App\Models\InventoryBalance;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\Permission;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected Branch $branch1;

    protected Branch $branch2;

    protected User $user;

    protected Warehouse $warehouse1;

    protected Warehouse $warehouse2;

    protected Supplier $supplier;

    protected InventoryItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create(['name' => 'Procurement Corp']);
        $this->company->update(['settings' => ['procurement' => [
            'inventory_account' => '1200',
            'grni_account' => '2100',
            'ap_account' => '2101',
            'expense_account' => '5000',
        ]]]);
        foreach (['1200', '2100', '2101', '5000'] as $code) {
            Account::factory()->create(['company_id' => $this->company->id, 'code' => $code]);
        }
        AccountingPeriod::factory()->create(['company_id' => $this->company->id]);
        $this->branch1 = Branch::factory()->create(['company_id' => $this->company->id, 'name' => 'Main Branch']);
        $this->branch2 = Branch::factory()->create(['company_id' => $this->company->id, 'name' => 'North Branch']);

        $this->user = User::factory()->create(['email' => 'procurement_admin@medcore.test']);

        $membership = CompanyMembership::create([
            'company_id' => $this->company->id,
            'user_id' => $this->user->id,
            'status' => 'active',
            'is_owner' => true,
        ]);

        $role = Role::factory()->create(['company_id' => $this->company->id]);
        $permissionCodes = [
            'suppliers.view', 'suppliers.manage',
            'warehouses.view', 'warehouses.manage',
            'inventory-items.view', 'inventory-items.manage',
            'inventory-stock.view', 'inventory-stock.adjust',
            'purchase-requisitions.view', 'purchase-requisitions.create', 'purchase-requisitions.approve',
            'purchase-orders.view', 'purchase-orders.create', 'purchase-orders.approve', 'purchase-orders.send',
            'goods-receipts.view', 'goods-receipts.create', 'goods-receipts.inspect', 'goods-receipts.post',
            'stock-transfers.view', 'stock-transfers.create', 'stock-transfers.approve', 'stock-transfers.ship', 'stock-transfers.receive',
            'supplier-returns.view', 'supplier-returns.manage',
            'stock-counts.view', 'stock-counts.create', 'stock-counts.approve', 'stock-counts.post',
            'reorder-rules.view', 'reorder-rules.manage',
            'supplier-invoices.view', 'supplier-invoices.create', 'supplier-invoices.approve',
        ];

        foreach ($permissionCodes as $code) {
            $permission = Permission::where('code', $code)->first();
            if (! $permission) {
                $permission = Permission::factory()->create(['code' => $code, 'name' => $code]);
            }
            $role->permissions()->attach($permission);
        }

        (new AssignRoleAction)->execute($this->user, $membership, $role);

        app(TenantContext::class)->setContext($this->company, $this->branch1);

        $this->warehouse1 = Warehouse::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch1->id,
            'code' => 'WH-MAIN',
            'name' => 'Main Warehouse',
        ]);

        $this->warehouse2 = Warehouse::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch2->id,
            'code' => 'WH-NORTH',
            'name' => 'North Warehouse',
        ]);

        $this->supplier = Supplier::factory()->create([
            'company_id' => $this->company->id,
            'code' => 'SUP-001',
            'name' => 'Pharma Supply Co',
        ]);

        $this->item = InventoryItem::factory()->create([
            'company_id' => $this->company->id,
            'sku' => 'SUPPLY-001',
            'name' => 'Surgical Gloves Box',
            'item_type' => 'medical_supply',
            'track_lots' => true,
        ]);
    }

    public function test_supplier_creation_and_tenant_isolation(): void
    {
        $otherCompany = Company::factory()->create();

        $response = $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson('/api/v1/procurement/suppliers', [
                'code' => 'SUP-002',
                'name' => 'Global Meds Ltd',
                'currency' => 'USD',
                'status' => 'active',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.code', 'SUP-002');

        // Isolation test
        app(TenantContext::class)->setCompany($otherCompany);
        $isoResponse = $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $otherCompany->id])
            ->getJson('/api/v1/procurement/suppliers');

        $isoResponse->assertStatus(403);
    }

    public function test_purchase_requisition_to_po_lifecycle(): void
    {
        // 1. Create Requisition
        $reqResponse = $this->actingAs($this->user)
            ->withHeaders([
                'X-Company-ID' => $this->company->id,
                'X-Branch-ID' => $this->branch1->id,
            ])
            ->postJson('/api/v1/procurement/requisitions', [
                'warehouse_uuid' => $this->warehouse1->uuid,
                'priority' => 'normal',
                'lines' => [
                    [
                        'item_uuid' => $this->item->uuid,
                        'quantity' => 50,
                        'estimated_unit_price' => 10.50,
                    ],
                ],
            ]);

        $reqResponse->assertStatus(201);
        $reqUuid = $reqResponse->json('data.uuid');

        // 2. Submit & Approve
        $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/procurement/requisitions/{$reqUuid}/submit")
            ->assertStatus(200);

        $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/procurement/requisitions/{$reqUuid}/approve", [
                'decision' => 'approved',
            ])
            ->assertStatus(200);

        // 3. Convert to PO
        $poResponse = $this->actingAs($this->user)
            ->withHeaders([
                'X-Company-ID' => $this->company->id,
                'X-Branch-ID' => $this->branch1->id,
            ])
            ->postJson("/api/v1/procurement/requisitions/{$reqUuid}/convert-to-purchase-order", [
                'supplier_uuid' => $this->supplier->uuid,
                'warehouse_uuid' => $this->warehouse1->uuid,
            ]);

        $poResponse->assertStatus(201);
        $poUuid = $poResponse->json('data.uuid');

        // 4. Approve & Send PO
        $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/procurement/purchase-orders/{$poUuid}/approve")
            ->assertStatus(200);

        $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/procurement/purchase-orders/{$poUuid}/send")
            ->assertStatus(200);

        $po = PurchaseOrder::where('uuid', $poUuid)->first();
        $this->assertEquals('sent', $po->status->value);
    }

    public function test_goods_receipt_posting_and_inventory_balance(): void
    {
        $po = PurchaseOrder::factory()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch1->id,
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse1->id,
            'status' => 'sent',
        ]);

        $poLine = PurchaseOrderLine::factory()->create([
            'purchase_order_id' => $po->id,
            'inventory_item_id' => $this->item->id,
            'ordered_quantity' => 100,
            'unit_price' => 15.00,
            'line_total' => 1500.00,
        ]);

        // Create Goods Receipt
        $grResponse = $this->actingAs($this->user)
            ->withHeaders([
                'X-Company-ID' => $this->company->id,
                'X-Branch-ID' => $this->branch1->id,
            ])
            ->postJson('/api/v1/inventory/goods-receipts', [
                'warehouse_uuid' => $this->warehouse1->uuid,
                'purchase_order_uuid' => $po->uuid,
                'received_at' => now()->toDateTimeString(),
                'lines' => [
                    [
                        'po_line_uuid' => $poLine->uuid,
                        'received_quantity' => 100,
                        'unit_cost' => 15.00,
                        'lot_number' => 'LOT-2026-001',
                        'expires_at' => now()->addYear()->toDateString(),
                    ],
                ],
            ]);

        $grResponse->assertStatus(201);
        $grUuid = $grResponse->json('data.uuid');

        $receipt = GoodsReceipt::query()->where('uuid', $grUuid)->firstOrFail();
        $receiptLineUuid = $receipt->lines()->firstOrFail()->uuid;

        $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/inventory/goods-receipts/{$grUuid}/inspect", [
                'lines' => [['uuid' => $receiptLineUuid, 'decision' => 'accept']],
            ])->assertStatus(200);

        // Post Goods Receipt
        $postResponse = $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/inventory/goods-receipts/{$grUuid}/post");

        $postResponse->assertStatus(200);

        // Verify Inventory Balance
        $balance = InventoryBalance::where([
            'company_id' => $this->company->id,
            'warehouse_id' => $this->warehouse1->id,
            'inventory_item_id' => $this->item->id,
        ])->first();

        $this->assertNotNull($balance);
        $this->assertEquals(100, $balance->on_hand);
        $this->assertEquals(100, $balance->available);

        // Verify Inventory Lot
        $lot = InventoryLot::where([
            'company_id' => $this->company->id,
            'lot_number' => 'LOT-2026-001',
        ])->first();

        $this->assertNotNull($lot);
        $this->assertEquals(100, $lot->available_quantity);
    }

    public function test_stock_transfer_between_warehouses(): void
    {
        // Seed initial balance in WH1
        InventoryBalance::create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'inventory_item_id' => $this->item->id,
            'on_hand' => 100,
            'available' => 100,
            'reserved' => 0,
            'quarantined' => 0,
            'in_transit' => 0,
            'average_cost' => 10.00,
        ]);
        InventoryLot::factory()->create([
            'company_id' => $this->company->id,
            'inventory_item_id' => $this->item->id,
            'warehouse_id' => $this->warehouse1->id,
            'lot_number' => 'TRANSFER-LOT-001',
            'received_quantity' => 100,
            'available_quantity' => 100,
            'unit_cost' => 10,
            'status' => 'available',
        ]);

        // Create Stock Transfer Request
        $tfResponse = $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson('/api/v1/inventory/transfers', [
                'source_warehouse_uuid' => $this->warehouse1->uuid,
                'destination_warehouse_uuid' => $this->warehouse2->uuid,
                'lines' => [
                    [
                        'item_uuid' => $this->item->uuid,
                        'quantity' => 30,
                    ],
                ],
            ]);

        $tfResponse->assertStatus(201);
        $tfUuid = $tfResponse->json('data.uuid');

        // Approve -> Ship -> Receive
        $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/inventory/transfers/{$tfUuid}/approve")
            ->assertStatus(200);

        $shipResponse = $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/inventory/transfers/{$tfUuid}/ship");
        $shipResponse->assertStatus(200);

        // Verify In-Transit
        $wh1Bal = InventoryBalance::where('warehouse_id', $this->warehouse1->id)->first();
        $this->assertEquals(70, $wh1Bal->on_hand);

        $receiveResponse = $this->actingAs($this->user)
            ->withHeaders(['X-Company-ID' => $this->company->id])
            ->postJson("/api/v1/inventory/transfers/{$tfUuid}/receive");
        self::assertSame(200, $receiveResponse->status(), json_encode($receiveResponse->json(), JSON_THROW_ON_ERROR));

        // Verify Destination Balance
        $wh2Bal = InventoryBalance::where('warehouse_id', $this->warehouse2->id)->first();
        $this->assertNotNull($wh2Bal);
        $this->assertEquals(30, $wh2Bal->on_hand);
    }
}
