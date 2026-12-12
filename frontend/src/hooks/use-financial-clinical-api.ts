import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { LaravelEnvelopeSchema, ApiContractError } from '@/lib/contracts/shared'
import { z } from 'zod'
import {
  invoiceSchema,
  accountSchema,
  journalEntrySchema,
  accountingPeriodSchema,
  labOrderSchema,
  labTestCatalogSchema,
  medicationSchema,
  prescriptionSchema,
  insurancePayerSchema,
  insurancePlanSchema,
  insurancePreAuthorizationSchema,
  insuranceClaimSchema,
  insuranceRemittanceSchema,
  insuranceDashboardSchema,
  type Invoice,
  type LabOrder,
  type Prescription,
  type InsurancePayer,
  type InsurancePlan,
  type InsurancePreAuthorization,
  type InsuranceClaim,
  type InsuranceRemittance,
  type InsuranceDashboard,
} from '@/lib/contracts/financial-clinical'
import {
  billingKeys,
  laboratoryKeys,
  pharmacyKeys,
  insuranceKeys,
  invalidateQuery,
  invalidateInsurance,
  invalidateInsuranceClaim,
  invalidateInsuranceRemittance,
} from '@/lib/query-keys'
import { extractApiError } from '@/lib/api-error'
import type {
  CreateInvoicePayload,
  CreateLabOrderPayload,
  CreatePrescriptionPayload,
  CreateInsurancePayerPayload,
  CreateInsurancePlanPayload,
  CreateInsuranceRemittancePayload,
} from '@/lib/contracts/requests'

// ─── Billing Hooks ──────────────────────────────────────────────────────────

export function useInvoices() {
  return useQuery({
    queryKey: ['billing', 'invoices'],
    queryFn: async () => {
      const res = await fetch('/api/billing')
      if (!res.ok) throw new Error('Failed to fetch invoices')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(invoiceSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid invoices API response', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

// ─── Accounting Hooks ───────────────────────────────────────────────────────

export function useAccounts() {
  return useQuery({
    queryKey: ['accounting', 'accounts'],
    queryFn: async () => {
      const res = await fetch('/api/accounting/accounts')
      if (!res.ok) throw new Error('Failed to fetch accounts')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(accountSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid accounts API response', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

export function useJournalEntries() {
  return useQuery({
    queryKey: ['accounting', 'journal-entries'],
    queryFn: async () => {
      const res = await fetch('/api/accounting/journal-entries')
      if (!res.ok) throw new Error('Failed to fetch journal entries')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(journalEntrySchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid journal entries API response', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

// ─── Laboratory Hooks ───────────────────────────────────────────────────────

export function useLabOrders() {
  return useQuery({
    queryKey: ['laboratory', 'lab-orders'],
    queryFn: async () => {
      const res = await fetch('/api/laboratory')
      if (!res.ok) throw new Error('Failed to fetch lab orders')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(labOrderSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid lab orders API response', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

export function useLabTestCatalog() {
  return useQuery({
    queryKey: ['laboratory', 'lab-tests'],
    queryFn: async () => {
      const res = await fetch('/api/laboratory/lab-tests')
      if (!res.ok) throw new Error('Failed to fetch lab test catalog')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(labTestCatalogSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid lab test catalog response', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

// ─── Pharmacy Hooks ─────────────────────────────────────────────────────────

export function useMedications() {
  return useQuery({
    queryKey: ['pharmacy', 'medications'],
    queryFn: async () => {
      const res = await fetch('/api/pharmacy/medications')
      if (!res.ok) throw new Error('Failed to fetch medications')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(medicationSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid medications API response', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

export function usePrescriptions() {
  return useQuery({
    queryKey: ['pharmacy', 'prescriptions'],
    queryFn: async () => {
      const res = await fetch('/api/prescriptions')
      if (!res.ok) throw new Error('Failed to fetch prescriptions')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(prescriptionSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid prescriptions API response', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

// ─── Create request functions (testable, no React hooks) ─────────────────────

export async function createInvoiceRequest(data: CreateInvoicePayload): Promise<Invoice> {
  const res = await fetch('/api/billing', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) {
    throw new Error(extractApiError(json) ?? 'Failed to create invoice')
  }
  const parsed = LaravelEnvelopeSchema(invoiceSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid invoice creation response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

export async function createLabOrderRequest(data: CreateLabOrderPayload): Promise<LabOrder> {
  const res = await fetch('/api/laboratory', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) {
    throw new Error(extractApiError(json) ?? 'Failed to create lab order')
  }
  const parsed = LaravelEnvelopeSchema(labOrderSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid lab order creation response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

export async function createPrescriptionRequest(data: CreatePrescriptionPayload): Promise<Prescription> {
  const res = await fetch('/api/prescriptions', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) {
    throw new Error(extractApiError(json) ?? 'Failed to create prescription')
  }
  const parsed = LaravelEnvelopeSchema(prescriptionSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid prescription creation response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

// ─── Create mutations ─────────────────────────────────────────────────────────

export function useCreateInvoice() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: createInvoiceRequest,
    onSuccess: () => {
      invalidateQuery(qc, billingKeys.invoices)
      toast.success('Invoice created successfully')
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}

export function useCreateLabOrder() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: createLabOrderRequest,
    onSuccess: () => {
      invalidateQuery(qc, laboratoryKeys.labOrders)
      toast.success('Lab order created successfully')
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}

export function useCreatePrescription() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: createPrescriptionRequest,
    onSuccess: () => {
      invalidateQuery(qc, pharmacyKeys.prescriptions)
      toast.success('Prescription created successfully')
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}

// ─── Insurance Hooks ─────────────────────────────────────────────────────────

async function insuranceFetch<T>(url: string, schema: z.ZodTypeAny, errorLabel: string): Promise<T> {
  const res = await fetch(url)
  if (!res.ok) throw new Error(`Failed to fetch ${errorLabel}`)
  const json = await res.json()
  const parsed = LaravelEnvelopeSchema(schema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError(`Invalid ${errorLabel} response`, parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data as T
}

export function useInsuranceDashboard() {
  return useQuery({
    queryKey: insuranceKeys.dashboard,
    queryFn: () => insuranceFetch<InsuranceDashboard>('/api/insurance/dashboard', insuranceDashboardSchema, 'insurance dashboard'),
    staleTime: 30 * 1000,
  })
}

export function useInsurancePayers() {
  return useQuery({
    queryKey: insuranceKeys.payers,
    queryFn: () => insuranceFetch<InsurancePayer[]>('/api/insurance/payers', z.array(insurancePayerSchema), 'insurance payers'),
    staleTime: 30 * 1000,
  })
}

export function useInsurancePlans() {
  return useQuery({
    queryKey: insuranceKeys.plans,
    queryFn: () => insuranceFetch<InsurancePlan[]>('/api/insurance/plans', z.array(insurancePlanSchema), 'insurance plans'),
    staleTime: 30 * 1000,
  })
}

export function useInsurancePreAuthorizations() {
  return useQuery({
    queryKey: insuranceKeys.preAuthorizations,
    queryFn: () => insuranceFetch<InsurancePreAuthorization[]>('/api/insurance/pre-authorizations', z.array(insurancePreAuthorizationSchema), 'pre-authorizations'),
    staleTime: 30 * 1000,
  })
}

export function useInsuranceClaims() {
  return useQuery({
    queryKey: insuranceKeys.claims,
    queryFn: () => insuranceFetch<InsuranceClaim[]>('/api/insurance/claims', z.array(insuranceClaimSchema), 'insurance claims'),
    staleTime: 30 * 1000,
  })
}

export function useInsuranceClaim(uuid: string | null) {
  return useQuery({
    queryKey: insuranceKeys.claimDetail(uuid ?? ''),
    enabled: uuid !== null && uuid !== '',
    queryFn: () => insuranceFetch<InsuranceClaim>(`/api/insurance/claims/${uuid}`, insuranceClaimSchema, 'insurance claim'),
    staleTime: 30 * 1000,
  })
}

export function useInsuranceRemittances() {
  return useQuery({
    queryKey: insuranceKeys.remittances,
    queryFn: () => insuranceFetch<InsuranceRemittance[]>('/api/insurance/remittances', z.array(insuranceRemittanceSchema), 'insurance remittances'),
    staleTime: 30 * 1000,
  })
}

// ─── Insurance create request functions (testable, no React hooks) ──────────

export async function createInsurancePayerRequest(data: CreateInsurancePayerPayload): Promise<InsurancePayer> {
  const res = await fetch('/api/insurance/payers', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) throw new Error(extractApiError(json) ?? 'Failed to create insurance payer')
  const parsed = LaravelEnvelopeSchema(insurancePayerSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid payer creation response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

export async function createInsurancePlanRequest(data: CreateInsurancePlanPayload): Promise<InsurancePlan> {
  const res = await fetch('/api/insurance/plans', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) throw new Error(extractApiError(json) ?? 'Failed to create insurance plan')
  const parsed = LaravelEnvelopeSchema(insurancePlanSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid plan creation response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

export async function createInsuranceRemittanceRequest(data: CreateInsuranceRemittancePayload): Promise<InsuranceRemittance> {
  const res = await fetch('/api/insurance/remittances', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) throw new Error(extractApiError(json) ?? 'Failed to create insurance remittance')
  const parsed = LaravelEnvelopeSchema(insuranceRemittanceSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid remittance creation response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

export async function insuranceClaimActionRequest(uuid: string, action: string, body: Record<string, unknown> = {}): Promise<InsuranceClaim> {
  const res = await fetch(`/api/insurance/claims/${uuid}/${action}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) throw new Error(extractApiError(json) ?? `Failed to ${action} insurance claim`)
  const parsed = LaravelEnvelopeSchema(insuranceClaimSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid claim action response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

export async function insuranceRemittanceActionRequest(uuid: string, action: string, body: Record<string, unknown> = {}): Promise<InsuranceRemittance> {
  const res = await fetch(`/api/insurance/remittances/${uuid}/${action}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  })
  const json = await res.json().catch(() => null)
  if (!res.ok) throw new Error(extractApiError(json) ?? `Failed to ${action} insurance remittance`)
  const parsed = LaravelEnvelopeSchema(insuranceRemittanceSchema).safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid remittance action response', parsed.error.issues, json?.meta?.requestId)
  }
  return parsed.data.data
}

// ─── Insurance mutations ─────────────────────────────────────────────────────

export function useCreateInsurancePayer() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: createInsurancePayerRequest,
    onSuccess: () => {
      invalidateQuery(qc, insuranceKeys.payers)
      toast.success('Insurance payer created successfully')
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}

export function useCreateInsurancePlan() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: createInsurancePlanRequest,
    onSuccess: () => {
      invalidateQuery(qc, insuranceKeys.plans)
      toast.success('Insurance plan created successfully')
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}

export function useCreateInsuranceRemittance() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: createInsuranceRemittanceRequest,
    onSuccess: () => {
      invalidateQuery(qc, insuranceKeys.remittances)
      toast.success('Insurance remittance recorded')
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}

export function useInsuranceClaimAction(action: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ uuid, body }: { uuid: string; body?: Record<string, unknown> }) =>
      insuranceClaimActionRequest(uuid, action, body),
    onSuccess: (_data, vars) => {
      invalidateInsuranceClaim(qc, vars.uuid)
      toast.success(`Claim ${action.replace(/-/g, ' ')}d successfully`)
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}

export function useInsuranceRemittanceAction(action: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ uuid, body }: { uuid: string; body?: Record<string, unknown> }) =>
      insuranceRemittanceActionRequest(uuid, action, body),
    onSuccess: (_data, vars) => {
      invalidateInsuranceRemittance(qc, vars.uuid)
      toast.success(`Remittance ${action.replace(/-/g, ' ')}d successfully`)
    },
    onError: (err: Error) => {
      toast.error(err.message)
    },
  })
}
