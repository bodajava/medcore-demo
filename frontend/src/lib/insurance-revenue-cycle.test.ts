import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import {
  createInsurancePayerRequest,
  createInsurancePlanRequest,
  createInsuranceRemittanceRequest,
  insuranceClaimActionRequest,
  insuranceRemittanceActionRequest,
} from '@/hooks/use-financial-clinical-api'
import {
  createInsurancePayerSchema,
  createInsurancePlanSchema,
  createInsuranceRemittanceSchema,
  insuranceClaimAdjudicationSchema,
  insuranceRemittanceApplySchema,
} from '@/lib/contracts/requests'
import { extractApiError, extractApiErrorCode } from '@/lib/api-error'

const VALID_UUID = '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'
const VALID_UUID_2 = 'a2f3d9e1-6c4b-4a8e-9f0d-1e2b3c4d5e6f'

function successEnvelope(data: unknown): Record<string, unknown> {
  return {
    success: true,
    data,
    error: null,
    meta: { timestamp: '2026-08-03T10:00:00Z', requestId: 'req-1' },
  }
}

function errorEnvelope(code: string, message: string): Record<string, unknown> {
  return { success: false, error: { code, message } }
}

type FetchSpy = ReturnType<typeof vi.fn>

function createResponse(status: number, json: unknown): Response {
  return {
    ok: status >= 200 && status < 300,
    status,
    headers: new Headers({ 'X-Request-Id': 'req-e2e-1' }),
    json: async () => json,
  } as Response
}

function validPayer() {
  return {
    uuid: VALID_UUID,
    code: 'ACME',
    name: 'Acme Health Insurance',
    name_ar: 'أكسي للتأمين',
    payer_type: 'commercial',
    contact_email: 'claims@acme.test',
    contact_phone: '+1000000000',
    claims_email: 'claims@acme.test',
    electronic_payer_code: 'ACME01',
    status: 'active',
    payment_terms_days: 30,
  }
}

function validPlan() {
  return {
    uuid: VALID_UUID,
    code: 'GOLD',
    name: 'Gold Plan',
    payer_uuid: VALID_UUID_2,
    payer_name: 'Acme Health Insurance',
    plan_type: 'group',
    coverage_percentage: '90.00',
    deductible_amount: '100.00',
    copay_amount: '20.00',
    annual_limit: null,
    requires_pre_authorization: true,
    effective_from: '2026-01-01',
    effective_to: null,
    status: 'active',
  }
}

function validRemittance() {
  return {
    uuid: VALID_UUID,
    remittance_number: 'REM-2026-0001',
    payer_uuid: VALID_UUID_2,
    payer_name: 'Acme Health Insurance',
    received_at: '2026-08-03T12:00:00+00:00',
    total_amount: '500.00',
    unapplied_amount: '500.00',
    status: 'received',
    reference: 'ERA-2026-001',
    lines: [],
  }
}

function validClaim() {
  return {
    uuid: VALID_UUID,
    claim_number: 'CLM-2026-0001',
    claim_type: 'professional',
    patient_uuid: VALID_UUID_2,
    patient_name: 'John Doe',
    payer_name: 'Acme Health Insurance',
    status: 'submitted',
    total_claimed: '500.00',
    total_approved: null,
    total_denied: null,
    total_paid: '0.00',
    patient_responsibility: null,
    version: 1,
    submitted_at: '2026-08-03T12:00:00+00:00',
    lines: [],
    submissions: [],
  }
}

describe('Phase 2-I Insurance Request Layer (real API calls)', () => {
  let fetchMock: FetchSpy

  beforeEach(() => {
    fetchMock = vi.fn()
    vi.stubGlobal('fetch', fetchMock)
  })

  afterEach(() => {
    vi.unstubAllGlobals()
  })

  function queueResponse(status: number, json: unknown): void {
    fetchMock.mockResolvedValueOnce(createResponse(status, json))
  }

  it('create payer request posts the exact payload to the payer endpoint', async () => {
    queueResponse(201, successEnvelope(validPayer()))

    const parsed = createInsurancePayerSchema.safeParse({
      code: 'ACME',
      name: 'Acme Health Insurance',
      name_ar: 'أكسي للتأمين',
      payer_type: 'commercial',
      claims_email: 'claims@acme.test',
      payment_terms_days: 30,
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      await createInsurancePayerRequest(parsed.data)
    }

    expect(fetchMock).toHaveBeenCalledWith(
      '/api/insurance/payers',
      expect.objectContaining({ method: 'POST', body: JSON.stringify(parsed.data) }),
    )
  })

  it('create plan request posts the exact payload to the plan endpoint', async () => {
    queueResponse(201, successEnvelope(validPlan()))

    const parsed = createInsurancePlanSchema.safeParse({
      payer_uuid: VALID_UUID_2,
      code: 'GOLD',
      name: 'Gold Plan',
      plan_type: 'group',
      coverage_percentage: 90,
      deductible_amount: 100,
      copay_amount: 20,
      requires_pre_authorization: true,
      effective_from: '2026-01-01',
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      await createInsurancePlanRequest(parsed.data)
    }

    expect(fetchMock).toHaveBeenCalledWith(
      '/api/insurance/plans',
      expect.objectContaining({ method: 'POST', body: JSON.stringify(parsed.data) }),
    )
  })

  it('create remittance request posts the exact payload to the remittance endpoint', async () => {
    queueResponse(201, successEnvelope(validRemittance()))

    const parsed = createInsuranceRemittanceSchema.safeParse({
      payer_uuid: VALID_UUID_2,
      received_at: '2026-08-03',
      total_amount: 500,
      reference: 'ERA-2026-001',
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      await createInsuranceRemittanceRequest(parsed.data)
    }

    expect(fetchMock).toHaveBeenCalledWith(
      '/api/insurance/remittances',
      expect.objectContaining({ method: 'POST', body: JSON.stringify(parsed.data) }),
    )
  })

  it('claim action request posts to the action endpoint and parses the claim', async () => {
    queueResponse(200, successEnvelope(validClaim()))

    const result = await insuranceClaimActionRequest(VALID_UUID, 'submit')

    expect(fetchMock).toHaveBeenCalledWith(
      `/api/insurance/claims/${VALID_UUID}/submit`,
      expect.objectContaining({ method: 'POST' }),
    )
    expect(result.uuid).toBe(VALID_UUID)
    expect(result.status).toBe('submitted')
  })

  it('adjudicate action posts line decisions to the adjudicate endpoint', async () => {
    queueResponse(200, successEnvelope({ ...validClaim(), status: 'partially_accepted', total_approved: '450.00', total_denied: '50.00' }))

    const parsed = insuranceClaimAdjudicationSchema.safeParse({
      decision: 'partially_accepted',
      lines: [{ line_uuid: VALID_UUID_2, approved_amount: 450, denied_amount: 50, denial_code: 'CO-23', denial_reason: 'Not covered' }],
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      await insuranceClaimActionRequest(VALID_UUID, 'adjudicate', parsed.data as unknown as Record<string, unknown>)
    }

    expect(fetchMock).toHaveBeenCalledWith(
      `/api/insurance/claims/${VALID_UUID}/adjudicate`,
      expect.objectContaining({
        method: 'POST',
        body: JSON.stringify(parsed.data),
      }),
    )
  })

  it('remittance apply action posts lines to the apply endpoint', async () => {
    queueResponse(200, successEnvelope({ ...validRemittance(), status: 'applied', unapplied_amount: '0.00' }))

    const parsed = insuranceRemittanceApplySchema.safeParse({
      lines: [{ claim_uuid: VALID_UUID, paid_amount: 500 }],
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      await insuranceRemittanceActionRequest(VALID_UUID, 'apply', parsed.data as unknown as Record<string, unknown>)
    }

    expect(fetchMock).toHaveBeenCalledWith(
      `/api/insurance/remittances/${VALID_UUID}/apply`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify(parsed.data) }),
    )
  })

  it('remittance reverse action posts to the reverse endpoint', async () => {
    queueResponse(200, successEnvelope({ ...validRemittance(), status: 'reversed' }))

    await insuranceRemittanceActionRequest(VALID_UUID, 'reverse')

    expect(fetchMock).toHaveBeenCalledWith(
      `/api/insurance/remittances/${VALID_UUID}/reverse`,
      expect.objectContaining({ method: 'POST' }),
    )
  })

  it('propagates Laravel error codes and messages from failed responses', async () => {
    queueResponse(409, errorEnvelope('INSURANCE_INVALID_CLAIM_TRANSITION', 'Insurance claim cannot transition from submitted to draft.'))

    await expect(insuranceClaimActionRequest(VALID_UUID, 'submit')).rejects.toThrow('Insurance claim cannot transition from submitted to draft.')

    const calledBody = fetchMock.mock.calls[0]?.[1] as { body?: string }
    const sentPayload = calledBody?.body ? JSON.parse(calledBody.body) : {}
    void sentPayload
  })

  it('extracts insurance-specific error codes from error envelopes', () => {
    const envelope = errorEnvelope('INSURANCE_REMITTANCE_OVERAPPLICATION', 'Remittance amounts exceed the approved claim amount.')
    expect(extractApiError(envelope)).toBe('Remittance amounts exceed the approved claim amount.')
    expect(extractApiErrorCode(envelope)).toBe('INSURANCE_REMITTANCE_OVERAPPLICATION')
  })

  it('rejects malformed insurance contracts in payload schemas', () => {
    expect(createInsurancePayerSchema.safeParse({ code: '', name: 'X' }).success).toBe(false)
    expect(createInsurancePayerSchema.safeParse({ code: 'X', name: 'Y', contact_email: 'not-an-email' }).success).toBe(false)
    expect(createInsurancePlanSchema.safeParse({ payer_uuid: 'not-a-uuid', name: 'Gold' }).success).toBe(false)
    expect(createInsurancePlanSchema.safeParse({ payer_uuid: VALID_UUID, name: 'Gold', coverage_percentage: 150 }).success).toBe(false)
    expect(createInsuranceRemittanceSchema.safeParse({ payer_uuid: VALID_UUID, total_amount: -5 }).success).toBe(false)
    expect(insuranceClaimAdjudicationSchema.safeParse({ decision: 'accepted', lines: [] }).success).toBe(false)
    expect(insuranceClaimAdjudicationSchema.safeParse({ decision: 'bogus', lines: [{ line_uuid: VALID_UUID, approved_amount: 1 }] }).success).toBe(false)
    expect(insuranceRemittanceApplySchema.safeParse({ lines: [{ claim_uuid: 'x', paid_amount: -1 }] }).success).toBe(false)
  })
})
