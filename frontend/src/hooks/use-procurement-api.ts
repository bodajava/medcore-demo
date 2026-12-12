import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { z } from 'zod'
import { extractApiError } from '@/lib/api-error'
import { ApiContractError, LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import {
  inventoryDashboardSchema,
  inventoryItemSchema,
  procurementDashboardSchema,
  purchaseOrderSchema,
  purchaseRequisitionSchema,
  supplierSchema,
  warehouseSchema,
  type CreateRequisitionPayload,
  type PurchaseRequisition,
} from '@/lib/contracts/procurement'

const procurementKeys = {
  all: ['procurement'] as const,
  dashboard: ['procurement', 'dashboard'] as const,
  requisitions: ['procurement', 'requisitions'] as const,
  orders: ['procurement', 'orders'] as const,
  suppliers: ['procurement', 'suppliers'] as const,
  inventoryDashboard: ['inventory', 'dashboard'] as const,
  items: ['inventory', 'items'] as const,
  warehouses: ['inventory', 'warehouses'] as const,
}

async function readEnvelope<T>(url: string, schema: z.ZodType<T>): Promise<T> {
  const response = await fetch(url)
  const json: unknown = await response.json().catch(() => null)
  if (!response.ok) throw new Error(extractApiError(json) ?? 'Request failed')
  const parsed = LaravelEnvelopeSchema(schema).safeParse(json)
  if (!parsed.success) throw new ApiContractError(`Invalid API response: ${url}`, parsed.error.issues)
  return parsed.data.data
}

export const useProcurementDashboard = () => useQuery({ queryKey: procurementKeys.dashboard, queryFn: () => readEnvelope('/api/procurement/dashboard', procurementDashboardSchema) })
export const useInventoryDashboard = () => useQuery({ queryKey: procurementKeys.inventoryDashboard, queryFn: () => readEnvelope('/api/inventory/dashboard', inventoryDashboardSchema) })
export const useInventoryItems = () => useQuery({ queryKey: procurementKeys.items, queryFn: () => readEnvelope('/api/inventory/items?per_page=100', z.array(inventoryItemSchema)) })
export const useWarehouses = () => useQuery({ queryKey: procurementKeys.warehouses, queryFn: () => readEnvelope('/api/inventory/warehouses?per_page=100', z.array(warehouseSchema)) })
export const useSuppliers = () => useQuery({ queryKey: procurementKeys.suppliers, queryFn: () => readEnvelope('/api/procurement/suppliers?per_page=100', z.array(supplierSchema)) })
export const usePurchaseRequisitions = () => useQuery({ queryKey: procurementKeys.requisitions, queryFn: () => readEnvelope('/api/procurement/requisitions?per_page=100', z.array(purchaseRequisitionSchema)) })
export const usePurchaseOrders = () => useQuery({ queryKey: procurementKeys.orders, queryFn: () => readEnvelope('/api/procurement/purchase-orders?per_page=100', z.array(purchaseOrderSchema)) })

export async function createRequisitionRequest(payload: CreateRequisitionPayload): Promise<PurchaseRequisition> {
  const response = await fetch('/api/procurement/requisitions', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
  })
  const json: unknown = await response.json().catch(() => null)
  if (!response.ok) throw new Error(extractApiError(json) ?? 'Failed to create requisition')
  const parsed = LaravelEnvelopeSchema(purchaseRequisitionSchema).safeParse(json)
  if (!parsed.success) throw new ApiContractError('Invalid requisition response', parsed.error.issues)
  return parsed.data.data
}

export function useCreateRequisition() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: createRequisitionRequest,
    onSuccess: async () => {
      await Promise.all([
        client.invalidateQueries({ queryKey: procurementKeys.requisitions }),
        client.invalidateQueries({ queryKey: procurementKeys.dashboard }),
      ])
    },
  })
}
