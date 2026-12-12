import { describe, it, expect } from 'vitest'
import {
  buildInvoicePayload,
  buildLabOrderPayload,
  buildPrescriptionPayload,
  buildAppointmentPayload,
  computeEndTime,
} from '@/lib/payload-builders'

const UUID = '11111111-1111-4111-8111-111111111111'

describe('computeEndTime', () => {
  it('adds duration to start time', () => {
    expect(computeEndTime('09:30', 30)).toBe('10:00')
    expect(computeEndTime('23:45', 30)).toBe('00:15')
    expect(computeEndTime('08:00', 90)).toBe('09:30')
  })
})

describe('buildInvoicePayload', () => {
  it('builds a valid Laravel-shaped payload', () => {
    const result = buildInvoicePayload({
      patientId: UUID,
      items: [{ name: 'Consultation', quantity: 2, unitPrice: 150 }],
      notes: 'Follow-up visit',
    })
    expect(result.success).toBe(true)
    if (result.success) {
      expect(result.data.patient_uuid).toBe(UUID)
      expect(result.data.items[0]).toMatchObject({
        description: 'Consultation',
        item_type: 'other',
        quantity: 2,
        unit_price: 150,
        discount_amount: 0,
        tax_rate: 15,
      })
      expect(result.data.notes).toBe('Follow-up visit')
    }
  })

  it('accepts numeric and string unit prices (numeric conversion)', () => {
    const numeric = buildInvoicePayload({ patientId: UUID, items: [{ name: 'X', quantity: 1, unitPrice: 100 }], notes: '' })
    const stringPrice = buildInvoicePayload({ patientId: UUID, items: [{ name: 'X', quantity: 1, unitPrice: '99.99' }], notes: '' })
    expect(numeric.success).toBe(true)
    expect(stringPrice.success).toBe(true)
  })

  it('fails on invalid patient UUID', () => {
    const result = buildInvoicePayload({ patientId: 'not-a-uuid', items: [{ name: 'X', quantity: 1, unitPrice: 10 }], notes: '' })
    expect(result.success).toBe(false)
    if (!result.success) {
      expect(result.message).toMatch(/patient_uuid/i)
    }
  })

  it('fails on empty items', () => {
    const result = buildInvoicePayload({ patientId: UUID, items: [], notes: '' })
    expect(result.success).toBe(false)
    if (!result.success) {
      expect(result.message.length).toBeGreaterThan(0)
    }
  })

  it('omits optional notes when empty', () => {
    const result = buildInvoicePayload({ patientId: UUID, items: [{ name: 'X', quantity: 1, unitPrice: 10 }], notes: '' })
    expect(result.success).toBe(true)
    if (result.success) {
      expect(result.data.notes).toBeUndefined()
    }
  })

  it('rejects non-positive quantity', () => {
    const result = buildInvoicePayload({ patientId: UUID, items: [{ name: 'X', quantity: 0, unitPrice: 10 }], notes: '' })
    expect(result.success).toBe(false)
  })
})

describe('buildLabOrderPayload', () => {
  it('builds a valid payload including optional doctor', () => {
    const result = buildLabOrderPayload({ patientId: UUID, doctorId: UUID, testUuid: UUID, priority: 'urgent', notes: 'stat' })
    expect(result.success).toBe(true)
    if (result.success) {
      expect(result.data.items[0]?.lab_test_uuid).toBe(UUID)
      expect(result.data.doctor_uuid).toBe(UUID)
      expect(result.data.priority).toBe('urgent')
    }
  })

  it('omits optional doctor_uuid when not provided (missing optional fields)', () => {
    const result = buildLabOrderPayload({ patientId: UUID, testUuid: UUID, priority: 'routine', notes: '' })
    expect(result.success).toBe(true)
    if (result.success) {
      expect(result.data.doctor_uuid).toBeUndefined()
      expect(result.data.clinical_notes).toBeUndefined()
    }
  })

  it('fails on invalid test UUID', () => {
    const result = buildLabOrderPayload({ patientId: UUID, testUuid: 'bad', priority: 'routine', notes: '' })
    expect(result.success).toBe(false)
  })
})

describe('buildPrescriptionPayload', () => {
  const validMed = {
    name: 'Amoxicillin',
    dosage: '500mg',
    frequency: 'Twice daily',
    duration: '7 days',
    quantity: 14,
    instructions: 'Take with food',
    medicationUuid: UUID,
  }

  it('builds a valid payload', () => {
    const result = buildPrescriptionPayload({
      patientId: UUID,
      doctorId: UUID,
      medications: [validMed],
      prescribedAt: '2026-08-01',
      notes: '',
    })
    expect(result.success).toBe(true)
    if (result.success) {
      expect(result.data.items[0]?.medication_uuid).toBe(UUID)
      expect(result.data.items[0]?.quantity).toBe(14)
      expect(result.data.doctor_uuid).toBe(UUID)
    }
  })

  it('fails when a medication is missing medicationUuid (not silently removed)', () => {
    const { medicationUuid: _medicationUuid, ...medWithoutUuid } = validMed
    const result = buildPrescriptionPayload({
      patientId: UUID,
      doctorId: UUID,
      medications: [medWithoutUuid],
      prescribedAt: '2026-08-01',
      notes: '',
    })
    expect(result.success).toBe(false)
    if (!result.success) {
      expect(result.message).toMatch(/medication_uuid/i)
    }
  })

  it('fails on invalid patient UUID', () => {
    const result = buildPrescriptionPayload({ patientId: 'nope', doctorId: UUID, medications: [validMed], prescribedAt: '2026-08-01', notes: '' })
    expect(result.success).toBe(false)
  })

  it('rejects non-positive quantity', () => {
    const result = buildPrescriptionPayload({
      patientId: UUID,
      doctorId: UUID,
      medications: [{ ...validMed, quantity: 0 }],
      prescribedAt: '2026-08-01',
      notes: '',
    })
    expect(result.success).toBe(false)
  })
})

describe('buildAppointmentPayload', () => {
  it('builds a valid payload with computed end_at', () => {
    const result = buildAppointmentPayload({
      patientId: UUID,
      doctorId: UUID,
      branchUuid: UUID,
      date: '2026-08-01',
      time: '09:30',
      duration: 30,
      type: 'consultation',
      notes: 'checkup',
    })
    expect(result.success).toBe(true)
    if (result.success) {
      expect(result.data.end_at).toBe('10:00')
      expect(result.data.branch_uuid).toBe(UUID)
      expect(result.data.notes).toBe('checkup')
    }
  })

  it('omits optional notes when empty (missing optional fields)', () => {
    const result = buildAppointmentPayload({
      patientId: UUID,
      doctorId: UUID,
      branchUuid: UUID,
      date: '2026-08-01',
      time: '09:00',
      duration: 15,
      type: 'consultation',
      notes: '',
    })
    expect(result.success).toBe(true)
    if (result.success) {
      expect(result.data.notes).toBeUndefined()
    }
  })

  it('fails on invalid branch UUID', () => {
    const result = buildAppointmentPayload({
      patientId: UUID,
      doctorId: UUID,
      branchUuid: 'not-a-uuid',
      date: '2026-08-01',
      time: '09:00',
      duration: 15,
      type: 'consultation',
      notes: '',
    })
    expect(result.success).toBe(false)
    if (!result.success) {
      expect(result.message).toMatch(/branch_uuid/i)
    }
  })
})
