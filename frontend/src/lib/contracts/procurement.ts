import { z } from 'zod'

const nullableString = z.string().nullable().optional()
const quantity = z.union([z.string(), z.number()])

export const procurementDashboardSchema = z.object({
  active_suppliers: z.number(),
  open_requisitions: z.number(),
  open_purchase_orders: z.number(),
  unpaid_supplier_invoices: z.number(),
})

export const inventoryDashboardSchema = z.object({
  warehouses: z.number(),
  active_items: z.number(),
  low_stock_items: z.number(),
  expiring_lots: z.number(),
  in_transit_transfers: z.number(),
})

export const warehouseSchema = z.object({
  uuid: z.string().uuid(),
  code: z.string(),
  name: z.string(),
  name_ar: nullableString,
  type: nullableString,
  status: nullableString,
  allow_negative_stock: z.boolean(),
})

export const supplierSchema = z.object({
  uuid: z.string().uuid(),
  code: z.string(),
  name: z.string(),
  name_ar: nullableString,
  email: nullableString,
  phone: nullableString,
  currency: z.string(),
  rating: quantity.nullable().optional(),
  status: nullableString,
})

export const inventoryItemSchema = z.object({
  uuid: z.string().uuid(),
  item_type: nullableString,
  sku: z.string(),
  barcode: nullableString,
  name: z.string(),
  name_ar: nullableString,
  category: nullableString,
  base_unit: z.string(),
  status: nullableString,
  reorder_point: quantity.nullable(),
  balance: z.object({
    on_hand: quantity,
    available: quantity,
    reserved: quantity,
    in_transit: quantity,
  }).optional(),
})

const requisitionLineSchema = z.object({
  uuid: z.string().uuid(),
  item: z.object({ uuid: z.string().uuid(), name: z.string(), sku: z.string() }),
  requested_quantity: quantity,
  approved_quantity: quantity.nullable().optional(),
  unit: z.string(),
  estimated_unit_price: quantity.nullable().optional(),
  justification: nullableString,
  status: nullableString,
})

export const purchaseRequisitionSchema = z.object({
  uuid: z.string().uuid(),
  requisition_number: z.string(),
  department: nullableString,
  needed_by: nullableString,
  priority: nullableString,
  status: nullableString,
  warehouse: z.object({ uuid: z.string().uuid(), name: z.string(), code: z.string() }).optional(),
  lines: z.array(requisitionLineSchema),
  created_at: nullableString,
})

export const purchaseOrderSchema = z.object({
  uuid: z.string().uuid(),
  purchase_order_number: z.string(),
  currency: z.string(),
  total_amount: quantity,
  status: nullableString,
  expected_delivery_at: nullableString,
  supplier: z.object({ uuid: z.string().uuid(), name: z.string(), code: z.string() }).optional(),
  warehouse: z.object({ uuid: z.string().uuid(), name: z.string() }).optional(),
  created_at: nullableString,
})

export type ProcurementDashboard = z.infer<typeof procurementDashboardSchema>
export type InventoryDashboard = z.infer<typeof inventoryDashboardSchema>
export type Warehouse = z.infer<typeof warehouseSchema>
export type Supplier = z.infer<typeof supplierSchema>
export type InventoryItem = z.infer<typeof inventoryItemSchema>
export type PurchaseRequisition = z.infer<typeof purchaseRequisitionSchema>
export type PurchaseOrder = z.infer<typeof purchaseOrderSchema>

export interface CreateRequisitionPayload {
  warehouse_uuid: string
  department?: string
  needed_by?: string
  priority?: 'normal' | 'urgent' | 'critical'
  notes?: string
  lines: Array<{
    item_uuid: string
    quantity: number
    estimated_unit_price?: number
    justification?: string
  }>
}
