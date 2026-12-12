import { describe, it, expect } from 'vitest'
import { z } from 'zod'
import { getDemoFallback } from '@/lib/laravel-proxy'
import { LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import { rawPatientReadSchema } from '@/lib/contracts/patients'
import { rawDoctorReadSchema } from '@/lib/contracts/doctors'
import { rawAppointmentReadSchema } from '@/lib/contracts/appointments'

function expectEnvelope<T extends z.ZodTypeAny>(schema: T, result: ReturnType<typeof getDemoFallback>) {
  expect(result.status).toBe(200)
  const parsed = LaravelEnvelopeSchema(schema).safeParse(result.data)
  if (!parsed.success) {
    throw new Error('Expected demo fallback to satisfy its API contract')
  }
  return parsed
}

describe('Demo fallback contracts', () => {
  it('returns a patients list that satisfies the patients list contract', () => {
    expectEnvelope(z.array(rawPatientReadSchema), getDemoFallback('/patients'))
  })

  it('returns a doctors list that satisfies the doctors list contract', () => {
    expectEnvelope(z.array(rawDoctorReadSchema), getDemoFallback('/doctors'))
  })

  it('returns an appointments list that satisfies the appointments list contract', () => {
    expectEnvelope(z.array(rawAppointmentReadSchema), getDemoFallback('/appointments'))
  })

  it('returns a single patient envelope for /patients/{uuid}', () => {
    expectEnvelope(rawPatientReadSchema, getDemoFallback('/patients/pat-1'))
  })

  it('returns a single doctor envelope for /doctors/{uuid}', () => {
    expectEnvelope(rawDoctorReadSchema, getDemoFallback('/doctors/doc-1'))
  })

  it('returns a single appointment envelope for /appointments/{uuid}', () => {
    expectEnvelope(rawAppointmentReadSchema, getDemoFallback('/appointments/apt-1'))
  })

  it('returns an empty list envelope for patient sub-resources', () => {
    expectEnvelope(z.array(rawPatientReadSchema), getDemoFallback('/patients/pat-1/allergies'))
  })

  it('returns an envelope with a generated uuid for POST /patients', () => {
    const result = getDemoFallback('/patients', 'POST', { name: 'New Patient', phone: '0500000009' })
    const parsed = expectEnvelope(rawPatientReadSchema, result)
    expect(parsed.data.data.uuid).toBe('pat-new')
  })

  it('returns an envelope with a generated uuid for POST /appointments', () => {
    const result = getDemoFallback('/appointments', 'POST', { appointment_date: '2026-08-09' })
    const parsed = expectEnvelope(rawAppointmentReadSchema, result)
    expect(parsed.data.data.uuid).toBe('apt-new')
  })
})
