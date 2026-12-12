import { describe, expect, it } from 'vitest'
import {
  inventoryDashboardSchema,
  inventoryItemSchema,
  procurementDashboardSchema,
  purchaseRequisitionSchema,
} from './procurement'

describe('procurement contracts', () => {
  it('accepts dashboard counters', () => {
    expect(procurementDashboardSchema.safeParse({ active_suppliers: 2, open_requisitions: 3, open_purchase_orders: 1, unpaid_supplier_invoices: 4 }).success).toBe(true)
    expect(inventoryDashboardSchema.safeParse({ warehouses: 1, active_items: 8, low_stock_items: 2, expiring_lots: 1, in_transit_transfers: 0 }).success).toBe(true)
  })

  it('accepts inventory decimal values from Laravel', () => {
    expect(inventoryItemSchema.safeParse({
      uuid: '9e3d2d53-bdf6-4231-bb5d-e6bbbe1b635d', item_type: 'medication', sku: 'MED-1', barcode: null,
      name: 'Medicine', name_ar: 'دواء', category: 'Pharmacy', base_unit: 'box', status: 'active', reorder_point: '10.0000',
      balance: { on_hand: '20.0000', available: '18.0000', reserved: '2.0000', in_transit: '0.0000' },
    }).success).toBe(true)
  })

  it('rejects requisition lines without stable UUIDs', () => {
    expect(purchaseRequisitionSchema.safeParse({
      uuid: 'invalid', requisition_number: 'REQ-1', department: null, needed_by: null, priority: 'normal', status: 'draft', lines: [], created_at: null,
    }).success).toBe(false)
  })
})
