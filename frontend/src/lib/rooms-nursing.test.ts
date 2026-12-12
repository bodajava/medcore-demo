import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import {
  WardSchema,
  RoomSchema,
  BedSchema,
  AdmissionSchema,
  NursingVitalSchema,
  CarePlanSchema,
  RoomMaintenanceRequestSchema,
  LaravelEnvelopeSchema,
  AdmitPatientInputSchema,
  AssignBedInputSchema,
  TransferPatientInputSchema,
  DischargePatientInputSchema,
  RecordVitalsInputSchema,
  CreateNursingNoteInputSchema,
  CreateCarePlanInputSchema,
  CreateMaintenanceRequestInputSchema,
} from './contracts/rooms-nursing'
import { extractApiError, extractApiErrorCode, laravelErrorFrom, ApiLaravelError } from './api-error'
import {
  buildAdmitPayload,
  buildAssignBedPayload,
  buildTransferPayload,
  buildDischargePayload,
  buildVitalsPayload,
  buildNursingNotePayload,
  buildCarePlanPayload,
  buildMaintenancePayload,
} from './rooms-nursing-forms'
import {
  admitPatientRequest,
  assignBedRequest,
  transferPatientRequest,
  dischargePatientRequest,
  recordVitalsRequest,
  createNursingNoteRequest,
  createCarePlanRequest,
  completeCarePlanRequest,
  createMaintenanceRequest,
  startMaintenanceRequest,
  completeMaintenanceRequest,
} from './rooms-nursing-api'
import {
  invalidateAdmissionWorkflow,
  invalidateVitals,
  invalidateNursingNotes,
  invalidateCarePlans,
  invalidateMaintenance,
} from './query-keys'
import { ApiContractError } from './contracts/shared'

const VALID_UUID = '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'

function successEnvelope(data: unknown): Record<string, unknown> {
  return {
    success: true,
    data,
    error: null,
    meta: { timestamp: '2026-08-01T10:00:00Z', requestId: 'req-1' },
  }
}

function laravelErrorEnvelope(code: string, message: string): Record<string, unknown> {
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

function validVital() {
  return {
    id: 1,
    uuid: VALID_UUID,
    admission_id: 10,
    patient_id: 100,
    recorded_by: 5,
    recorded_at: '2026-08-01T10:00:00Z',
    temperature: 37.2,
    pulse: 80,
  }
}

function validCarePlan() {
  return {
    id: 2,
    uuid: VALID_UUID,
    admission_id: 10,
    patient_id: 100,
    title: 'Post-op care',
    diagnosis_or_problem: 'Appendectomy',
    goal: 'Recovery without infection',
    interventions: 'Antibiotics and pain management',
    status: 'active',
    started_at: '2026-08-01T10:00:00Z',
  }
}

function validMaintenance() {
  return {
    id: 3,
    uuid: VALID_UUID,
    description: 'Repair AC unit',
    priority: 'high',
    status: 'requested',
    requested_by: 12,
    requested_at: '2026-08-01T08:00:00Z',
  }
}

function validAdmission() {
  return {
    id: 10,
    uuid: VALID_UUID,
    admission_number: 'ADM-TEST-1',
    patient_id: 100,
    source: 'direct',
    admission_type: 'inpatient',
    priority: 'routine',
    status: 'admitted',
    admitted_at: '2026-08-01T08:00:00Z',
    reason: 'Test admission',
  }
}

function validAssignment() {
  return {
    id: 1,
    uuid: VALID_UUID,
    admission_id: 10,
    bed_id: 5,
    assigned_at: '2026-08-01T08:00:00Z',
    assignment_type: 'admission',
  }
}

describe('Phase 2-F Zod Contracts & UI Dialog Validations', () => {
  it('validates Ward schema correctly', () => {
    const data = {
      id: 1,
      uuid: VALID_UUID,
      code: 'WARD-A',
      name: 'General Ward',
      name_ar: 'العنبر العام',
      type: 'general',
      floor: 1,
      gender_restriction: 'none',
      capacity: 10,
      status: 'active',
      rooms_count: 5,
    }
    expect(WardSchema.safeParse(data).success).toBe(true)
  })

  it('rejects invalid Ward schema missing code', () => {
    const data = {
      id: 1,
      uuid: VALID_UUID,
      name: 'General Ward',
      type: 'general',
    }
    expect(WardSchema.safeParse(data).success).toBe(false)
  })

  it('validates Room and Bed schemas correctly', () => {
    const bed = {
      id: 10,
      uuid: VALID_UUID,
      code: 'B-101A',
      label: 'Bed 101-A',
      bed_type: 'standard',
      status: 'available' as const,
      room_id: 2,
      ward_id: 1,
    }

    const room = {
      id: 2,
      uuid: '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6e',
      code: 'R-101',
      name: 'Room 101',
      room_type: 'ipd' as const,
      floor: 1,
      capacity: 2,
      status: 'available' as const,
      daily_rate: 500,
      ward_id: 1,
      beds: [bed],
    }

    expect(BedSchema.safeParse(bed).success).toBe(true)
    expect(RoomSchema.safeParse(room).success).toBe(true)
  })

  it('validates Vital, CarePlan, and Maintenance schemas', () => {
    expect(NursingVitalSchema.safeParse(validVital()).success).toBe(true)
    expect(CarePlanSchema.safeParse(validCarePlan()).success).toBe(true)
    expect(RoomMaintenanceRequestSchema.safeParse(validMaintenance()).success).toBe(true)
  })

  it('validates UI dialog input Zod schemas', () => {
    // Admit
    expect(AdmitPatientInputSchema.safeParse({ patient_id: 1, reason: 'High fever' }).success).toBe(true)
    expect(AdmitPatientInputSchema.safeParse({ patient_id: 0, reason: '' }).success).toBe(false)

    // Assign & Transfer Bed
    expect(AssignBedInputSchema.safeParse({ admissionUuid: VALID_UUID, bedId: 5 }).success).toBe(true)
    expect(AssignBedInputSchema.safeParse({ admissionUuid: 'invalid-uuid', bedId: 0 }).success).toBe(false)

    expect(TransferPatientInputSchema.safeParse({ admissionUuid: VALID_UUID, bedId: 8, reason: 'ICU transfer' }).success).toBe(true)
    expect(TransferPatientInputSchema.safeParse({ admissionUuid: VALID_UUID, bedId: 0 }).success).toBe(false)

    // Discharge
    expect(DischargePatientInputSchema.safeParse({ admissionUuid: VALID_UUID, notes: 'Fully recovered' }).success).toBe(true)

    // Vitals
    expect(RecordVitalsInputSchema.safeParse({ admissionUuid: VALID_UUID, temperature: 37.5, pulse: 72 }).success).toBe(true)
    expect(RecordVitalsInputSchema.safeParse({ admissionUuid: VALID_UUID, temperature: 50.0 }).success).toBe(false)
    expect(RecordVitalsInputSchema.safeParse({ admissionUuid: VALID_UUID, pulse: 15 }).success).toBe(false)

    // Nursing Note
    expect(CreateNursingNoteInputSchema.safeParse({ admissionUuid: VALID_UUID, note_type: 'routine', content: 'Patient rested well' }).success).toBe(true)
    expect(CreateNursingNoteInputSchema.safeParse({ admissionUuid: VALID_UUID, note_type: '', content: '' }).success).toBe(false)

    // Care Plan
    expect(CreateCarePlanInputSchema.safeParse({
      admissionUuid: VALID_UUID,
      title: 'Mobility Plan',
      diagnosis_or_problem: 'Leg fracture',
      goal: 'Walk 50m with crutches',
      interventions: 'Physical therapy twice daily'
    }).success).toBe(true)

    // Maintenance Request
    expect(CreateMaintenanceRequestInputSchema.safeParse({ description: 'Fix light bulb', priority: 'low' }).success).toBe(true)
    expect(CreateMaintenanceRequestInputSchema.safeParse({ description: '' }).success).toBe(false)
  })

  it('parses Laravel API envelope and extracts error messages properly', () => {
    const envelopeData = {
      success: true,
      data: [{ id: 1, name: 'Ward 1' }],
    }
    const parsedEnvelope = LaravelEnvelopeSchema.safeParse(envelopeData)
    expect(parsedEnvelope.success).toBe(true)

    const errorJson = laravelErrorEnvelope('BED_NOT_AVAILABLE', 'The requested bed is already occupied.')
    const extractedMsg = extractApiError(errorJson)
    expect(extractedMsg).toBe('The requested bed is already occupied.')
  })
})

describe('Phase 2-F Payload Builders (validation before mutation)', () => {
  it('builds admit payload and rejects missing patient or reason', () => {
    const ok = buildAdmitPayload({ patientId: 3, bedId: 7, reason: 'High fever', diagnosis: 'Fever', priority: 'routine' })
    expect(ok).toEqual({
      success: true,
      data: expect.objectContaining({ patient_id: 3, bed_id: 7, reason: 'High fever', diagnosis: 'Fever' }),
    })

    const noPatient = buildAdmitPayload({ patientId: 0, bedId: 0, reason: 'Fever', diagnosis: '', priority: 'routine' })
    expect(noPatient.success).toBe(false)

    const noReason = buildAdmitPayload({ patientId: 3, bedId: 0, reason: '', diagnosis: '', priority: 'routine' })
    expect(noReason.success).toBe(false)
  })

  it('builds assign-bed payload omitting empty reason', () => {
    const withReason = buildAssignBedPayload({ admissionUuid: VALID_UUID, bedId: 5, reason: 'Nursing decision' })
    expect(withReason).toEqual({ success: true, data: { admissionUuid: VALID_UUID, bedId: 5, reason: 'Nursing decision' } })

    const withoutReason = buildAssignBedPayload({ admissionUuid: VALID_UUID, bedId: 5, reason: '' })
    expect(withoutReason).toEqual({ success: true, data: { admissionUuid: VALID_UUID, bedId: 5 } })

    const noBed = buildAssignBedPayload({ admissionUuid: VALID_UUID, bedId: 0, reason: '' })
    expect(noBed.success).toBe(false)
  })

  it('builds transfer payload and rejects missing target bed', () => {
    const ok = buildTransferPayload({ admissionUuid: VALID_UUID, bedId: 8, reason: 'ICU transfer' })
    expect(ok).toEqual({ success: true, data: { admissionUuid: VALID_UUID, bedId: 8, reason: 'ICU transfer' } })

    const invalid = buildTransferPayload({ admissionUuid: VALID_UUID, bedId: 0, reason: '' })
    expect(invalid.success).toBe(false)
  })

  it('builds discharge payload with optional notes', () => {
    const ok = buildDischargePayload({ admissionUuid: VALID_UUID, notes: 'Recovered' })
    expect(ok).toEqual({ success: true, data: { admissionUuid: VALID_UUID, notes: 'Recovered' } })

    const noNotes = buildDischargePayload({ admissionUuid: VALID_UUID, notes: '' })
    expect(noNotes).toEqual({ success: true, data: { admissionUuid: VALID_UUID } })
  })

  it('validates vitals ranges and rejects out-of-range values', () => {
    const ok = buildVitalsPayload({
      admissionUuid: VALID_UUID,
      temperature: '37.5',
      pulse: '72',
      systolic_bp: '120',
      diastolic_bp: '80',
      oxygen_saturation: '98',
      respiratory_rate: '16',
      blood_glucose: '',
      pain_score: '',
    })
    expect(ok).toEqual({
      success: true,
      data: expect.objectContaining({ temperature: 37.5, pulse: 72, systolic_bp: 120, diastolic_bp: 80, oxygen_saturation: 98, respiratory_rate: 16 }),
    })

    const tooHot = buildVitalsPayload({
      admissionUuid: VALID_UUID,
      temperature: '60',
      pulse: '',
      systolic_bp: '',
      diastolic_bp: '',
      oxygen_saturation: '',
      respiratory_rate: '',
      blood_glucose: '',
      pain_score: '',
    })
    expect(tooHot.success).toBe(false)

    const nonNumeric = buildVitalsPayload({
      admissionUuid: VALID_UUID,
      temperature: 'abc',
      pulse: '',
      systolic_bp: '',
      diastolic_bp: '',
      oxygen_saturation: '',
      respiratory_rate: '',
      blood_glucose: '',
      pain_score: '',
    })
    expect(nonNumeric.success).toBe(false)
  })

  it('validates nursing-note payload and rejects empty content', () => {
    const ok = buildNursingNotePayload({ admissionUuid: VALID_UUID, note_type: 'routine', content: 'Patient stable' })
    expect(ok).toEqual({ success: true, data: { admissionUuid: VALID_UUID, note_type: 'routine', content: 'Patient stable' } })

    const empty = buildNursingNotePayload({ admissionUuid: VALID_UUID, note_type: '', content: '' })
    expect(empty.success).toBe(false)
  })

  it('validates care-plan payload and rejects missing fields', () => {
    const ok = buildCarePlanPayload({
      admissionUuid: VALID_UUID,
      title: 'Mobility Plan',
      diagnosis_or_problem: 'Leg fracture',
      goal: 'Walk 50m',
      interventions: 'Physio twice daily',
    })
    expect(ok.success).toBe(true)

    const missing = buildCarePlanPayload({
      admissionUuid: VALID_UUID,
      title: '',
      diagnosis_or_problem: '',
      goal: '',
      interventions: '',
    })
    expect(missing.success).toBe(false)
  })

  it('validates maintenance payload and rejects empty description', () => {
    const ok = buildMaintenancePayload({ bedId: 4, description: 'Fix light', priority: 'low' })
    expect(ok).toEqual({ success: true, data: { bed_id: 4, description: 'Fix light', priority: 'low' } })

    const noBed = buildMaintenancePayload({ bedId: 0, description: 'Fix light', priority: 'medium' })
    expect(noBed).toEqual({ success: true, data: { description: 'Fix light', priority: 'medium' } })

    const empty = buildMaintenancePayload({ bedId: 0, description: '', priority: 'medium' })
    expect(empty.success).toBe(false)
  })

  it('validation preventing mutation: invalid form input never produces a payload', () => {
    const invalidForms = [
      buildAdmitPayload({ patientId: 0, bedId: 0, reason: 'x', diagnosis: '', priority: 'routine' }),
      buildAssignBedPayload({ admissionUuid: 'not-a-uuid', bedId: 5, reason: '' }),
      buildTransferPayload({ admissionUuid: VALID_UUID, bedId: 0, reason: '' }),
      buildDischargePayload({ admissionUuid: 'nope', notes: '' }),
      buildVitalsPayload({ admissionUuid: VALID_UUID, temperature: '300', pulse: '', systolic_bp: '', diastolic_bp: '', oxygen_saturation: '', respiratory_rate: '', blood_glucose: '', pain_score: '' }),
      buildNursingNotePayload({ admissionUuid: VALID_UUID, note_type: 'routine', content: '' }),
      buildCarePlanPayload({ admissionUuid: VALID_UUID, title: '', diagnosis_or_problem: '', goal: '', interventions: '' }),
      buildMaintenancePayload({ bedId: 0, description: '', priority: 'high' }),
    ]
    for (const result of invalidForms) {
      expect(result.success).toBe(false)
    }
  })
})

describe('Phase 2-F Request Layer (real API calls)', () => {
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

  it('assign-bed request posts the exact payload to the right endpoint', async () => {
    queueResponse(200, successEnvelope(validAssignment()))

    await assignBedRequest({ admissionUuid: VALID_UUID, bedId: 5, reason: 'Nursing decision' })

    expect(fetchMock).toHaveBeenCalledWith(
      `/api/admissions/${VALID_UUID}/assign-bed`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ bed_id: 5, reason: 'Nursing decision' }) }),
    )
  })

  it('transfer and discharge requests post the expected payloads', async () => {
    queueResponse(200, successEnvelope(validAssignment()))

    await transferPatientRequest({ admissionUuid: VALID_UUID, bedId: 8, reason: 'Room change' })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/admissions/${VALID_UUID}/transfer`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ bed_id: 8, reason: 'Room change' }) }),
    )

    queueResponse(200, successEnvelope(validAdmission()))
    await dischargePatientRequest({ admissionUuid: VALID_UUID, notes: 'Recovered' })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/admissions/${VALID_UUID}/discharge`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ notes: 'Recovered' }) }),
    )
  })

  it('admit, vitals, and nursing-note requests post the expected payloads', async () => {
    queueResponse(201, successEnvelope(validAdmission()))

    const admitPayload = buildAdmitPayload({ patientId: 3, bedId: 7, reason: 'Fever', diagnosis: '', priority: 'routine' })
    expect(admitPayload.success).toBe(true)
    if (admitPayload.success) {
      await admitPatientRequest(admitPayload.data)
    }
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/admissions',
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ patient_id: 3, bed_id: 7, source: 'direct', admission_type: 'inpatient', priority: 'routine', reason: 'Fever' }) }),
    )

    queueResponse(201, successEnvelope(validVital()))
    await recordVitalsRequest({ admissionUuid: VALID_UUID, vitals: { temperature: 37.5, pulse: 72 } })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/admissions/${VALID_UUID}/vitals`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ temperature: 37.5, pulse: 72 }) }),
    )

    queueResponse(201, successEnvelope({ ...validVital(), id: 9, uuid: VALID_UUID, note_type: 'routine', content: 'Note', author_id: 5 }))
    await createNursingNoteRequest({ admissionUuid: VALID_UUID, note_type: 'routine', content: 'Patient stable' })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/admissions/${VALID_UUID}/nursing-notes`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ note_type: 'routine', content: 'Patient stable' }) }),
    )
  })

  it('care-plan lifecycle: create posts payload, complete posts to completion endpoint', async () => {
    queueResponse(201, successEnvelope(validCarePlan()))

    await createCarePlanRequest({
      admissionUuid: VALID_UUID,
      title: 'Post-op care',
      diagnosis_or_problem: 'Appendectomy',
      goal: 'Recovery without infection',
      interventions: 'Antibiotics and pain management',
    })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/admissions/${VALID_UUID}/care-plans`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify({
        title: 'Post-op care',
        diagnosis_or_problem: 'Appendectomy',
        goal: 'Recovery without infection',
        interventions: 'Antibiotics and pain management',
      }) }),
    )

    queueResponse(200, successEnvelope({ ...validCarePlan(), status: 'completed' }))
    await completeCarePlanRequest({ carePlanUuid: VALID_UUID })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/care-plans/${VALID_UUID}/complete`,
      expect.objectContaining({ method: 'POST' }),
    )
  })

  it('maintenance lifecycle: create, start, and complete post to the expected endpoints', async () => {
    queueResponse(201, successEnvelope(validMaintenance()))

    await createMaintenanceRequest({ bed_id: 4, description: 'Fix light', priority: 'low' })
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/maintenance-requests',
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ bed_id: 4, description: 'Fix light', priority: 'low' }) }),
    )

    queueResponse(200, successEnvelope({ ...validMaintenance(), status: 'in_progress' }))
    await startMaintenanceRequest({ uuid: VALID_UUID })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/maintenance-requests/${VALID_UUID}/start`,
      expect.objectContaining({ method: 'POST' }),
    )

    queueResponse(200, successEnvelope({ ...validMaintenance(), status: 'completed' }))
    await completeMaintenanceRequest({ uuid: VALID_UUID, completion_notes: 'Done' })
    expect(fetchMock).toHaveBeenCalledWith(
      `/api/maintenance-requests/${VALID_UUID}/complete`,
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ completion_notes: 'Done' }) }),
    )
  })

  it('propagates Laravel 403/409/422 errors with status, code, and request id', async () => {
    const cases: Array<[number, string, string]> = [
      [403, 'BED_CROSS_TENANT', 'Bed does not belong to the active company/branch.'],
      [409, 'BED_NOT_AVAILABLE', 'The requested bed is already occupied.'],
      [422, 'ADMISSION_NOT_ACTIVE', 'Cannot record vitals for a discharged or inactive admission.'],
    ]
    for (const [status, code, message] of cases) {
      queueResponse(status, laravelErrorEnvelope(code, message))
      const err = await assignBedRequest({ admissionUuid: VALID_UUID, bedId: 5 }).catch((e: unknown) => e)
      expect(err).toBeInstanceOf(ApiLaravelError)
      expect((err as ApiLaravelError).status).toBe(status)
      expect((err as ApiLaravelError).code).toBe(code)
      expect((err as ApiLaravelError).message).toBe(message)
      expect((err as ApiLaravelError).requestId).toBe('req-e2e-1')
    }
  })

  it('rejects invalid contract responses with ApiContractError', async () => {
    queueResponse(200, successEnvelope({ id: 'not-a-number', uuid: 'bad' }))
    const err = await createMaintenanceRequest({ description: 'Fix light', priority: 'medium' }).catch((e: unknown) => e)
    expect(err).toBeInstanceOf(ApiContractError)
  })

  it('laravelErrorFrom falls back when no Laravel error envelope is present', () => {
    const err = laravelErrorFrom({ message: 'boom' }, 500)
    expect(err.status).toBe(500)
    expect(err.message).toBe('Request failed with status 500')
    expect(extractApiErrorCode({ error: { code: 'X' } })).toBe('X')
  })
})

describe('Phase 2-F Query Invalidation Contract', () => {
  function recordingClient(): { qc: never; keys: () => string[][] } {
    const invalidateQueries = vi.fn()
    const qc = { invalidateQueries } as never
    return {
      qc,
      keys: () => invalidateQueries.mock.calls.map((call) => call[0]?.queryKey as string[]),
    }
  }

  it('admission workflow invalidates admissions, rooms, and beds', () => {
    const { qc, keys } = recordingClient()
    invalidateAdmissionWorkflow(qc)
    expect(keys()).toEqual(expect.arrayContaining([['admissions'], ['rooms'], ['beds']]))
  })

  it('vitals recording invalidates the vitals list for that admission plus admissions', () => {
    const { qc, keys } = recordingClient()
    invalidateVitals(qc, VALID_UUID)
    expect(keys()).toEqual(expect.arrayContaining([['vitals', VALID_UUID], ['admissions']]))
  })

  it('nursing note creation invalidates notes for that admission only', () => {
    const { qc, keys } = recordingClient()
    invalidateNursingNotes(qc, VALID_UUID)
    expect(keys()).toEqual([['nursing-notes', VALID_UUID]])
  })

  it('care-plan create invalidates the admission-scoped key, completion invalidates all care plans', () => {
    const createClient = recordingClient()
    invalidateCarePlans(createClient.qc, VALID_UUID)
    expect(createClient.keys()).toEqual([['care-plans', VALID_UUID]])

    const completeClient = recordingClient()
    invalidateCarePlans(completeClient.qc)
    expect(completeClient.keys()).toEqual([['care-plans']])
  })

  it('maintenance mutations invalidate maintenance requests, rooms, and beds', () => {
    const { qc, keys } = recordingClient()
    invalidateMaintenance(qc)
    expect(keys()).toEqual(expect.arrayContaining([['maintenance-requests'], ['rooms'], ['beds']]))
  })
})
