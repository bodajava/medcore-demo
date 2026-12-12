import { describe, it, expect, vi } from 'vitest'
import {
  invoiceSchema,
  accountSchema,
  journalEntrySchema,
  labOrderSchema,
  medicationSchema,
  prescriptionSchema,
  insurancePayerSchema,
  insurancePlanSchema,
  insurancePolicySchema,
  insurancePreAuthorizationSchema,
  insuranceClaimSchema,
  insuranceRemittanceSchema,
  insuranceDashboardSchema,
} from '@/lib/contracts/financial-clinical'
import { LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import { z } from 'zod'

describe('Financial & Clinical UI Hooks & Contracts', () => {
  it('parses valid invoice envelope', () => {
    const json = {
      success: true,
      data: [
        {
          uuid: '11111111-1111-1111-1111-111111111111',
          invoice_number: 'INV-2026-0001',
          status: 'issued',
          currency: 'USD',
          subtotal: '100.00',
          discount_amount: '0.00',
          tax_amount: '15.00',
          total_amount: '115.00',
          paid_amount: '0.00',
          balance_amount: '115.00',
        },
      ],
      error: null,
      meta: { requestId: 'req-123', timestamp: '2026-07-31T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(z.array(invoiceSchema))
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(true)
  })

  it('rejects invalid contract response schema', () => {
    const json = {
      success: true,
      data: [
        {
          uuid: 'invalid-uuid',
          // missing required fields for invoiceSchema
        },
      ],
      error: null,
      meta: { requestId: 'req-456', timestamp: '2026-07-31T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(z.array(invoiceSchema))
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(false)
  })

  it('validates accountSchema contract envelope successfully', () => {
    const json = {
      success: true,
      data: [
        {
          uuid: '22222222-2222-2222-2222-222222222222',
          code: '1000',
          name: 'Cash Account',
          type: 'asset',
          currency: 'USD',
          balance: '5000.00',
          is_active: true,
        },
      ],
      error: null,
      meta: { requestId: 'req-789', timestamp: '2026-07-31T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(z.array(accountSchema))
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(true)
  })

  it('validates labOrderSchema contract envelope successfully', () => {
    const json = {
      success: true,
      data: [
        {
          uuid: '33333333-3333-3333-3333-333333333333',
          order_number: 'LAB-2026-0001',
          priority: 'urgent',
          status: 'ordered',
          ordered_at: '2026-07-31 12:00:00',
        },
      ],
      error: null,
      meta: { requestId: 'req-101', timestamp: '2026-07-31T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(z.array(labOrderSchema))
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(true)
  })

  it('validates medicationSchema contract envelope successfully', () => {
    const json = {
      success: true,
      data: [
        {
          uuid: '44444444-4444-4444-4444-444444444444',
          generic_name: 'Amoxicillin',
          dosage_form: 'capsule',
          strength: '500mg',
        },
      ],
      error: null,
      meta: { requestId: 'req-102', timestamp: '2026-07-31T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(z.array(medicationSchema))
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(true)
  })

  it('filters patient and doctor related records correctly', () => {
    const prescriptions = [
      { uuid: 'rx-1', patient: { uuid: 'pat-1', name: 'John Doe' }, doctor: { uuid: 'doc-1', name: 'Dr. Smith' } },
      { uuid: 'rx-2', patient: { uuid: 'pat-2', name: 'Jane Doe' }, doctor: { uuid: 'doc-2', name: 'Dr. Adams' } },
    ]
    const patientFiltered = prescriptions.filter(p => p.patient.uuid === 'pat-1')
    const doctorFiltered = prescriptions.filter(p => p.doctor.uuid === 'doc-1')
    expect(patientFiltered).toHaveLength(1)
    expect(patientFiltered[0]?.uuid).toBe('rx-1')
    expect(doctorFiltered).toHaveLength(1)
    expect(doctorFiltered[0]?.uuid).toBe('rx-1')
  })

  it('validates insurance claim contract envelope successfully', () => {
    const json = {
      success: true,
      data: [
        {
          uuid: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
          claim_number: 'CLM-2026-0001',
          claim_type: 'professional',
          patient_uuid: 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
          patient_name: 'John Doe',
          payer_name: 'Acme Health',
          status: 'submitted',
          total_claimed: '500.00',
          total_approved: null,
          total_denied: null,
          total_paid: '0.00',
          patient_responsibility: null,
          version: 1,
          submitted_at: '2026-08-01T10:00:00+00:00',
          lines: [],
          submissions: [],
        },
      ],
      error: null,
      meta: { requestId: 'req-200', timestamp: '2026-08-02T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(z.array(insuranceClaimSchema))
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(true)
  })

  it('validates insurance payer/plan/policy/preauth contracts', () => {
    const payer = {
      uuid: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
      code: 'ACME',
      name: 'Acme Health Insurance',
      payer_type: 'commercial',
      status: 'active',
    }
    const plan = {
      uuid: 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
      name: 'Gold Plan',
      payer_uuid: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
      payer_name: 'Acme Health Insurance',
      plan_type: 'group',
      coverage_percentage: '90.00',
      deductible_amount: '100.00',
      copay_amount: '20.00',
      annual_limit: null,
      requires_pre_authorization: true,
      status: 'active',
    }
    const policy = {
      uuid: 'cccccccc-cccc-4ccc-8ccc-cccccccccccc',
      patient_uuid: 'dddddddd-dddd-4ddd-8ddd-dddddddddddd',
      patient_name: 'John Doe',
      plan_uuid: 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
      plan_name: 'Gold Plan',
      masked_member_number: '****-1234',
      is_primary: true,
      status: 'active',
    }
    const preAuth = {
      uuid: 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee',
      pre_authorization_number: 'PA-2026-0001',
      masked_authorization_number: 'AUTH-****-1234',
      patient_uuid: 'dddddddd-dddd-4ddd-8ddd-dddddddddddd',
      requested_amount: '1500.00',
      approved_amount: null,
      status: 'pending',
    }
    expect(LaravelEnvelopeSchema(insurancePayerSchema).safeParse({ ...envelope(), data: payer }).success).toBe(true)
    expect(LaravelEnvelopeSchema(insurancePlanSchema).safeParse({ ...envelope(), data: plan }).success).toBe(true)
    expect(LaravelEnvelopeSchema(insurancePolicySchema).safeParse({ ...envelope(), data: policy }).success).toBe(true)
    expect(LaravelEnvelopeSchema(insurancePreAuthorizationSchema).safeParse({ ...envelope(), data: preAuth }).success).toBe(true)
  })

  it('validates insurance remittance and dashboard contracts', () => {
    const remittance = {
      uuid: 'ffffffff-ffff-4fff-8fff-ffffffffffff',
      remittance_number: 'REM-2026-0001',
      payer_uuid: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
      payer_name: 'Acme Health Insurance',
      received_at: '2026-08-02T12:00:00+00:00',
      total_amount: '500.00',
      unapplied_amount: '500.00',
      status: 'received',
      reference: 'ERA-2026-001',
      lines: [],
    }
    const dashboard = {
      outstanding_claims: 3,
      submitted_amount: 1500,
      accepted_amount: 1200,
      denied_amount: 300,
      paid_amount: 500,
      denial_rate: 20,
      average_days_to_adjudication: 5,
      aging: { days_0_30: 2, days_31_60: 1, days_61_90: 0, days_90_plus: 0 },
    }
    expect(LaravelEnvelopeSchema(insuranceRemittanceSchema).safeParse({ ...envelope(), data: remittance }).success).toBe(true)
    expect(LaravelEnvelopeSchema(insuranceDashboardSchema).safeParse({ ...envelope(), data: dashboard }).success).toBe(true)
  })
})

function envelope() {
  return { success: true, error: null, meta: { requestId: 'req-x', timestamp: '2026-08-02T12:00:00Z' } }
}
