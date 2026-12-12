import { z } from 'zod'
import { LaravelEnvelopeSchema } from './shared'

// --- Billing Schemas ---
export const invoiceItemSchema = z.object({
  id: z.number(),
  item_type: z.string(),
  description: z.string(),
  quantity: z.union([z.number(), z.string()]),
  unit_price: z.union([z.number(), z.string()]),
  subtotal: z.union([z.number(), z.string()]),
  discount_amount: z.union([z.number(), z.string()]),
  tax_amount: z.union([z.number(), z.string()]),
  total_amount: z.union([z.number(), z.string()]),
})

export const paymentSchema = z.object({
  uuid: z.string(),
  payment_number: z.string(),
  payment_method: z.string(),
  amount: z.union([z.number(), z.string()]),
  status: z.string(),
  paid_at: z.string().nullable().optional(),
})

export const invoiceSchema = z.object({
  uuid: z.string(),
  invoice_number: z.string(),
  patient: z.object({
    uuid: z.string(),
    name: z.string(),
  }).nullable().optional(),
  status: z.string(),
  currency: z.string(),
  subtotal: z.union([z.number(), z.string()]),
  discount_amount: z.union([z.number(), z.string()]),
  tax_amount: z.union([z.number(), z.string()]),
  total_amount: z.union([z.number(), z.string()]),
  paid_amount: z.union([z.number(), z.string()]),
  balance_amount: z.union([z.number(), z.string()]),
  items: z.array(invoiceItemSchema).optional(),
  payments: z.array(paymentSchema).optional(),
  created_at: z.string().nullable().optional(),
})

export const invoicesListResponseSchema = LaravelEnvelopeSchema(z.array(invoiceSchema))
export const invoiceSingleResponseSchema = LaravelEnvelopeSchema(invoiceSchema)

// --- Accounting Schemas ---
export const accountSchema = z.object({
  uuid: z.string(),
  code: z.string(),
  name: z.string(),
  type: z.string(),
  balance: z.union([z.number(), z.string()]),
  is_active: z.boolean(),
})

export const journalLineSchema = z.object({
  id: z.number(),
  account_code: z.string().optional(),
  account_name: z.string().optional(),
  debit: z.union([z.number(), z.string()]),
  credit: z.union([z.number(), z.string()]),
  description: z.string().nullable().optional(),
})

export const journalEntrySchema = z.object({
  uuid: z.string(),
  entry_number: z.string(),
  date: z.string(),
  description: z.string().nullable().optional(),
  status: z.string(),
  lines: z.array(journalLineSchema).optional(),
})

export const accountingPeriodSchema = z.object({
  uuid: z.string(),
  name: z.string(),
  start_date: z.string(),
  end_date: z.string(),
  status: z.string(),
})

export const accountsListResponseSchema = LaravelEnvelopeSchema(z.array(accountSchema))
export const journalEntriesListResponseSchema = LaravelEnvelopeSchema(z.array(journalEntrySchema))
export const accountingPeriodsListResponseSchema = LaravelEnvelopeSchema(z.array(accountingPeriodSchema))

// --- Laboratory Schemas ---
export const labTestSchema = z.object({
  uuid: z.string(),
  code: z.string(),
  name: z.string(),
  category: z.string(),
  price: z.union([z.number(), z.string()]),
  specimen_type: z.string().nullable().optional(),
  is_active: z.boolean(),
})

export const labResultSchema = z.object({
  id: z.number(),
  parameter: z.string(),
  value: z.string(),
  unit: z.string().nullable().optional(),
  reference_range: z.string().nullable().optional(),
  flag: z.string().nullable().optional(),
  is_amended: z.boolean().optional(),
  verified_at: z.string().nullable().optional(),
})

export const labOrderItemSchema = z.object({
  id: z.number(),
  lab_test: labTestSchema.nullable().optional(),
  status: z.string(),
  results: z.array(labResultSchema).optional(),
})

export const labOrderSchema = z.object({
  uuid: z.string(),
  order_number: z.string(),
  patient: z.object({
    uuid: z.string(),
    name: z.string(),
  }).nullable().optional(),
  priority: z.string(),
  status: z.string(),
  ordered_at: z.string(),
  items: z.array(labOrderItemSchema).optional(),
})

export const labTestCatalogSchema = labTestSchema

// --- Pharmacy Schemas ---
export const medicationSchema = z.object({
  uuid: z.string(),
  code: z.string().optional(),
  sku: z.string().optional(),
  trade_name: z.string().optional(),
  generic_name: z.string(),
  brand_name: z.string().nullable().optional(),
  dosage_form: z.string(),
  strength: z.string(),
  unit: z.string().optional(),
  controlled_substance: z.boolean().optional(),
  status: z.string().optional(),
})

export const medicationBatchSchema = z.object({
  uuid: z.string().optional(),
  id: z.number().optional(),
  batch_number: z.string(),
  quantity_available: z.union([z.number(), z.string()]),
  expiry_date: z.string(),
})

export const prescriptionItemSchema = z.object({
  id: z.number(),
  medication: medicationSchema.nullable().optional(),
  dosage: z.string().nullable().optional(),
  frequency: z.string().nullable().optional(),
  duration: z.string().nullable().optional(),
  quantity: z.number(),
})

export const prescriptionSchema = z.object({
  uuid: z.string(),
  prescription_number: z.string(),
  patient: z.object({
    uuid: z.string(),
    name: z.string(),
  }).nullable().optional(),
  doctor: z.object({
    uuid: z.string(),
    name: z.string(),
  }).nullable().optional(),
  status: z.string(),
  prescribed_at: z.string(),
  notes: z.string().nullable().optional(),
  items: z.array(prescriptionItemSchema).optional(),
})

export const dispensingSchema = z.object({
  uuid: z.string(),
  dispensing_number: z.string(),
  status: z.string(),
  dispensed_at: z.string(),
})

export const medicationsListResponseSchema = LaravelEnvelopeSchema(z.array(medicationSchema))
export const prescriptionsListResponseSchema = LaravelEnvelopeSchema(z.array(prescriptionSchema))
export const prescriptionSingleResponseSchema = LaravelEnvelopeSchema(prescriptionSchema)

// --- Insurance Schemas ---
export const insurancePayerSchema = z.object({
  uuid: z.string(),
  code: z.string(),
  name: z.string(),
  name_ar: z.string().nullable().optional(),
  payer_type: z.string(),
  contact_email: z.string().nullable().optional(),
  contact_phone: z.string().nullable().optional(),
  claims_email: z.string().nullable().optional(),
  electronic_payer_code: z.string().nullable().optional(),
  status: z.string(),
  payment_terms_days: z.union([z.number(), z.string()]).optional(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
})

export const insurancePlanSchema = z.object({
  uuid: z.string(),
  code: z.string().optional(),
  name: z.string(),
  payer_uuid: z.string().nullable().optional(),
  payer_name: z.string().nullable().optional(),
  plan_type: z.string(),
  coverage_percentage: z.union([z.number(), z.string()]),
  deductible_amount: z.union([z.number(), z.string()]),
  copay_amount: z.union([z.number(), z.string()]),
  annual_limit: z.union([z.number(), z.string()]).nullable().optional(),
  requires_pre_authorization: z.boolean().optional(),
  effective_from: z.string().nullable().optional(),
  effective_to: z.string().nullable().optional(),
  status: z.string(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
})

export const insurancePolicySchema = z.object({
  uuid: z.string(),
  patient_uuid: z.string().nullable().optional(),
  patient_name: z.string().nullable().optional(),
  plan_uuid: z.string().nullable().optional(),
  plan_name: z.string().nullable().optional(),
  payer_uuid: z.string().nullable().optional(),
  payer_name: z.string().nullable().optional(),
  masked_member_number: z.string().nullable().optional(),
  masked_policy_number: z.string().nullable().optional(),
  masked_group_number: z.string().nullable().optional(),
  holder_name: z.string().nullable().optional(),
  holder_relationship: z.string().nullable().optional(),
  effective_from: z.string().nullable().optional(),
  effective_to: z.string().nullable().optional(),
  is_primary: z.boolean().optional(),
  status: z.string(),
  verified_at: z.string().nullable().optional(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
})

export const insurancePreAuthorizationSchema = z.object({
  uuid: z.string(),
  pre_authorization_number: z.string(),
  masked_authorization_number: z.string().nullable().optional(),
  patient_uuid: z.string().nullable().optional(),
  patient_name: z.string().nullable().optional(),
  policy_uuid: z.string().nullable().optional(),
  encounter_uuid: z.string().nullable().optional(),
  service_type: z.string().nullable().optional(),
  requested_amount: z.union([z.number(), z.string()]),
  approved_amount: z.union([z.number(), z.string()]).nullable().optional(),
  requested_at: z.string().nullable().optional(),
  responded_at: z.string().nullable().optional(),
  valid_from: z.string().nullable().optional(),
  valid_to: z.string().nullable().optional(),
  status: z.string(),
  denial_code: z.string().nullable().optional(),
  denial_reason: z.string().nullable().optional(),
  notes: z.string().nullable().optional(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
})

export const insuranceClaimLineSchema = z.object({
  uuid: z.string(),
  invoice_item_id: z.union([z.number(), z.string()]).nullable().optional(),
  service_code: z.string().nullable().optional(),
  description: z.string().nullable().optional(),
  quantity: z.union([z.number(), z.string()]),
  unit_price: z.union([z.number(), z.string()]),
  claimed_amount: z.union([z.number(), z.string()]),
  approved_amount: z.union([z.number(), z.string()]).nullable().optional(),
  denied_amount: z.union([z.number(), z.string()]).nullable().optional(),
  patient_responsibility: z.union([z.number(), z.string()]).nullable().optional(),
  status: z.string(),
  denial_code: z.string().nullable().optional(),
  denial_reason: z.string().nullable().optional(),
})

export const insuranceClaimSubmissionSchema = z.object({
  uuid: z.string(),
  attempt_number: z.union([z.number(), z.string()]).optional(),
  submitted_at: z.string().nullable().optional(),
  submission_channel: z.string().nullable().optional(),
  payload_checksum: z.string().nullable().optional(),
  response_status: z.string().nullable().optional(),
  response_code: z.string().nullable().optional(),
  response_received_at: z.string().nullable().optional(),
})

export const insuranceClaimSchema = z.object({
  uuid: z.string(),
  claim_number: z.string(),
  external_claim_number: z.string().nullable().optional(),
  claim_type: z.string().nullable().optional(),
  patient_uuid: z.string().nullable().optional(),
  patient_name: z.string().nullable().optional(),
  invoice_uuid: z.string().nullable().optional(),
  invoice_number: z.string().nullable().optional(),
  payer_uuid: z.string().nullable().optional(),
  payer_name: z.string().nullable().optional(),
  plan_uuid: z.string().nullable().optional(),
  plan_name: z.string().nullable().optional(),
  policy_uuid: z.string().nullable().optional(),
  encounter_uuid: z.string().nullable().optional(),
  pre_authorization_uuid: z.string().nullable().optional(),
  status: z.string(),
  total_claimed: z.union([z.number(), z.string()]),
  total_approved: z.union([z.number(), z.string()]).nullable().optional(),
  total_denied: z.union([z.number(), z.string()]).nullable().optional(),
  total_paid: z.union([z.number(), z.string()]).nullable().optional(),
  patient_responsibility: z.union([z.number(), z.string()]).nullable().optional(),
  version: z.union([z.number(), z.string()]).optional(),
  parent_claim_uuid: z.string().nullable().optional(),
  submitted_at: z.string().nullable().optional(),
  adjudicated_at: z.string().nullable().optional(),
  closed_at: z.string().nullable().optional(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
  lines: z.array(insuranceClaimLineSchema).optional(),
  submissions: z.array(insuranceClaimSubmissionSchema).optional(),
})

export const insuranceRemittanceLineSchema = z.object({
  uuid: z.string(),
  claim_uuid: z.string().nullable().optional(),
  claim_number: z.string().nullable().optional(),
  paid_amount: z.union([z.number(), z.string()]),
  adjustment_amount: z.union([z.number(), z.string()]).optional(),
  patient_responsibility: z.union([z.number(), z.string()]).optional(),
  adjustment_code: z.string().nullable().optional(),
  adjustment_reason: z.string().nullable().optional(),
})

export const insuranceRemittanceSchema = z.object({
  uuid: z.string(),
  remittance_number: z.string(),
  payer_uuid: z.string().nullable().optional(),
  payer_name: z.string().nullable().optional(),
  received_at: z.string().nullable().optional(),
  total_amount: z.union([z.number(), z.string()]),
  unapplied_amount: z.union([z.number(), z.string()]),
  status: z.string(),
  reference: z.string().nullable().optional(),
  created_at: z.string().nullable().optional(),
  lines: z.array(insuranceRemittanceLineSchema).optional(),
})

export const insuranceDashboardSchema = z.object({
  outstanding_claims: z.number(),
  submitted_amount: z.union([z.number(), z.string()]),
  accepted_amount: z.union([z.number(), z.string()]),
  denied_amount: z.union([z.number(), z.string()]),
  paid_amount: z.union([z.number(), z.string()]),
  denial_rate: z.union([z.number(), z.string()]),
  average_days_to_adjudication: z.union([z.number(), z.string()]).nullable().optional(),
  aging: z.object({
    days_0_30: z.number(),
    days_31_60: z.number(),
    days_61_90: z.number(),
    days_90_plus: z.number(),
  }),
})

export const insurancePayersListResponseSchema = LaravelEnvelopeSchema(z.array(insurancePayerSchema))
export const insurancePlansListResponseSchema = LaravelEnvelopeSchema(z.array(insurancePlanSchema))
export const insurancePoliciesListResponseSchema = LaravelEnvelopeSchema(z.array(insurancePolicySchema))
export const insurancePreAuthorizationsListResponseSchema = LaravelEnvelopeSchema(z.array(insurancePreAuthorizationSchema))
export const insuranceClaimsListResponseSchema = LaravelEnvelopeSchema(z.array(insuranceClaimSchema))
export const insuranceClaimSingleResponseSchema = LaravelEnvelopeSchema(insuranceClaimSchema)
export const insuranceRemittancesListResponseSchema = LaravelEnvelopeSchema(z.array(insuranceRemittanceSchema))
export const insuranceDashboardResponseSchema = LaravelEnvelopeSchema(insuranceDashboardSchema)

// Infer Types from Zod Contracts
export type Invoice = z.infer<typeof invoiceSchema>
export type Account = z.infer<typeof accountSchema>
export type JournalEntry = z.infer<typeof journalEntrySchema>
export type LabOrder = z.infer<typeof labOrderSchema>
export type Medication = z.infer<typeof medicationSchema>
export type Prescription = z.infer<typeof prescriptionSchema>
export type InsurancePayer = z.infer<typeof insurancePayerSchema>
export type InsurancePlan = z.infer<typeof insurancePlanSchema>
export type InsurancePolicy = z.infer<typeof insurancePolicySchema>
export type InsurancePreAuthorization = z.infer<typeof insurancePreAuthorizationSchema>
export type InsuranceClaim = z.infer<typeof insuranceClaimSchema>
export type InsuranceClaimLine = z.infer<typeof insuranceClaimLineSchema>
export type InsuranceClaimSubmission = z.infer<typeof insuranceClaimSubmissionSchema>
export type InsuranceRemittance = z.infer<typeof insuranceRemittanceSchema>
export type InsuranceDashboard = z.infer<typeof insuranceDashboardSchema>
