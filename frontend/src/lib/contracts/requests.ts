import { z } from 'zod'

const uuidField = z.string().uuid()

export const createInvoiceItemSchema = z.object({
  description: z.string().min(1),
  item_type: z.string().optional(),
  quantity: z.number().int().positive(),
  unit_price: z.union([z.number(), z.string()]),
  discount_amount: z.number().optional(),
  tax_rate: z.number().optional(),
})

export const createInvoiceSchema = z.object({
  patient_uuid: uuidField,
  notes: z.string().optional(),
  items: z.array(createInvoiceItemSchema).min(1),
})
export type CreateInvoicePayload = z.infer<typeof createInvoiceSchema>

export const createLabOrderItemSchema = z.object({
  lab_test_uuid: uuidField,
})

export const createLabOrderSchema = z.object({
  patient_uuid: uuidField,
  doctor_uuid: uuidField.optional(),
  priority: z.string().optional(),
  clinical_notes: z.string().optional(),
  items: z.array(createLabOrderItemSchema).min(1),
})
export type CreateLabOrderPayload = z.infer<typeof createLabOrderSchema>

export const createPrescriptionItemSchema = z.object({
  medication_uuid: uuidField,
  dose: z.string().optional(),
  route: z.string().optional(),
  frequency: z.string().optional(),
  duration: z.string().optional(),
  quantity: z.number().int().positive(),
  instructions: z.string().optional(),
  substitution_allowed: z.boolean().optional(),
})

export const createPrescriptionSchema = z.object({
  patient_uuid: uuidField,
  doctor_uuid: uuidField.optional(),
  prescribed_at: z.string().optional(),
  notes: z.string().optional(),
  items: z.array(createPrescriptionItemSchema).min(1),
})
export type CreatePrescriptionPayload = z.infer<typeof createPrescriptionSchema>

export const createAppointmentSchema = z.object({
  patient_uuid: uuidField,
  doctor_uuid: uuidField,
  branch_uuid: uuidField.optional(),
  appointment_date: z.string(),
  start_at: z.string(),
  end_at: z.string().optional(),
  type: z.string().optional(),
  reason: z.string().optional(),
  notes: z.string().optional(),
})
export type CreateAppointmentInput = z.infer<typeof createAppointmentSchema>

export type ValidationResult<T> = { success: true; data: T } | { success: false; message: string }

export const createInsurancePayerSchema = z.object({
  code: z.string().min(1),
  name: z.string().min(1),
  name_ar: z.string().optional(),
  payer_type: z.string().optional(),
  contact_email: z.string().email().optional(),
  contact_phone: z.string().optional(),
  claims_email: z.string().email().optional(),
  electronic_payer_code: z.string().optional(),
  payment_terms_days: z.number().int().min(0).optional(),
})
export type CreateInsurancePayerPayload = z.infer<typeof createInsurancePayerSchema>

export const createInsurancePlanSchema = z.object({
  payer_uuid: uuidField,
  code: z.string().optional(),
  name: z.string().min(1),
  plan_type: z.string().optional(),
  coverage_percentage: z.number().min(0).max(100).optional(),
  deductible_amount: z.number().min(0).optional(),
  copay_amount: z.number().min(0).optional(),
  annual_limit: z.number().min(0).optional(),
  requires_pre_authorization: z.boolean().optional(),
  effective_from: z.string().optional(),
  effective_to: z.string().optional(),
})
export type CreateInsurancePlanPayload = z.infer<typeof createInsurancePlanSchema>

export const createInsuranceRemittanceSchema = z.object({
  payer_uuid: uuidField,
  received_at: z.string().optional(),
  total_amount: z.number().min(0),
  reference: z.string().optional(),
})
export type CreateInsuranceRemittancePayload = z.infer<typeof createInsuranceRemittanceSchema>

export const insuranceAdjudicationLineSchema = z.object({
  line_uuid: uuidField,
  approved_amount: z.number().min(0),
  denied_amount: z.number().min(0).optional(),
  denial_code: z.string().optional(),
  denial_reason: z.string().optional(),
})

export const insuranceClaimAdjudicationSchema = z.object({
  decision: z.enum(['accepted', 'partially_accepted', 'denied', 'resubmission_required']),
  lines: z.array(insuranceAdjudicationLineSchema).min(1),
})
export type InsuranceClaimAdjudicationPayload = z.infer<typeof insuranceClaimAdjudicationSchema>

export const insuranceRemittanceApplyLineSchema = z.object({
  claim_uuid: uuidField,
  claim_line_uuid: uuidField.optional(),
  paid_amount: z.number().min(0),
  adjustment_amount: z.number().min(0).optional(),
  patient_responsibility: z.number().min(0).optional(),
  adjustment_code: z.string().optional(),
  adjustment_reason: z.string().optional(),
})

export const insuranceRemittanceApplySchema = z.object({
  lines: z.array(insuranceRemittanceApplyLineSchema).min(1),
})
export type InsuranceRemittanceApplyPayload = z.infer<typeof insuranceRemittanceApplySchema>

export function summarizeIssues(issues: z.ZodIssue[]): string {
  const first = issues[0]
  if (first) {
    const field = first.path.length ? first.path.join('.') : 'form'
    return `${field}: ${first.message}`
  }
  return 'Invalid form data'
}
