import { describe, it, expect } from 'vitest'
import {
  encounterSchema,
  encounterVitalSchema,
  encounterDiagnosisSchema,
  encounterProcedureSchema,
  patientAllergySchema,
  patientChronicConditionSchema,
  timelineItemSchema,
} from '@/lib/contracts/emr'
import { LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import { z } from 'zod'

const UUID = '123e4567-e89b-12d3-a456-426614174000'

describe('EMR contracts', () => {
  it('parses a valid encounter envelope with nested clinical data', () => {
    const json = {
      success: true,
      data: {
        uuid: UUID,
        encounter_number: 'ENC-00000001',
        patient_uuid: UUID,
        patient_name: 'John Doe',
        doctor_uuid: UUID,
        doctor_name: 'Dr. Smith',
        appointment_uuid: null,
        admission_uuid: null,
        amended_from_uuid: null,
        type: 'outpatient',
        status: 'signed',
        chief_complaint: 'Chest pain',
        history_of_present_illness: null,
        examination_summary: null,
        assessment: 'Stable',
        plan: 'Follow-up in 2 weeks',
        started_at: '2026-08-02T10:00:00Z',
        ended_at: '2026-08-02T10:30:00Z',
        signed_at: '2026-08-02T10:30:00Z',
        signed_by: 'Dr. Smith',
        version: 1,
        created_at: '2026-08-02T10:00:00Z',
        updated_at: '2026-08-02T10:30:00Z',
        vitals: [
          { id: 1, temperature: '37.2', pulse: 78, respiratory_rate: 16, systolic_bp: 120, diastolic_bp: 80, spo2: 98, weight: null, height: null, bmi: null, pain_score: null, recorded_at: '2026-08-02T10:05:00Z', recorded_by: 'Nurse A', source: 'doctor' },
        ],
        diagnoses: [
          { id: 1, code: 'I10', coding_system: 'ICD-10', description: 'Essential hypertension', type: 'final', is_primary: true, diagnosed_at: '2026-08-02T10:05:00Z', diagnosed_by: 'Dr. Smith' },
        ],
        procedures: [
          { id: 1, code: null, coding_system: null, name: 'ECG', description: null, performed_at: '2026-08-02T10:10:00Z', performed_by: 'Dr. Smith', status: 'completed' },
        ],
      },
      error: null,
      meta: { requestId: 'req-1', timestamp: '2026-08-02T10:31:00Z' },
    }

    const parsed = LaravelEnvelopeSchema(encounterSchema).safeParse(json)
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      expect(parsed.data.data.encounter_number).toBe('ENC-00000001')
      expect(parsed.data.data.vitals?.[0]?.pulse).toBe(78)
      expect(parsed.data.data.diagnoses?.[0]?.is_primary).toBe(true)
    }
  })

  it('parses an amended encounter (version 2, same number)', () => {
    const encounter = {
      uuid: UUID,
      encounter_number: 'ENC-00000001',
      patient_uuid: UUID,
      patient_name: 'John Doe',
      doctor_uuid: UUID,
      doctor_name: 'Dr. Smith',
      appointment_uuid: null,
      admission_uuid: null,
      amended_from_uuid: UUID,
      type: 'outpatient',
      status: 'signed',
      chief_complaint: 'Chest pain',
      history_of_present_illness: null,
      examination_summary: null,
      assessment: 'Updated assessment',
      plan: 'Add beta blocker',
      started_at: '2026-08-02T10:00:00Z',
      ended_at: null,
      signed_at: '2026-08-02T11:00:00Z',
      signed_by: 'Dr. Smith',
      version: 2,
      created_at: '2026-08-02T11:00:00Z',
      updated_at: '2026-08-02T11:00:00Z',
    }

    const parsed = encounterSchema.safeParse(encounter)
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      expect(parsed.data.version).toBe(2)
      expect(parsed.data.amended_from_uuid).toBe(UUID)
    }
  })

  it('rejects an invalid encounter (bad status value)', () => {
    const encounter = {
      uuid: UUID,
      encounter_number: 'ENC-00000002',
      patient_uuid: UUID,
      patient_name: 'John Doe',
      doctor_uuid: null,
      doctor_name: null,
      appointment_uuid: null,
      admission_uuid: null,
      amended_from_uuid: null,
      type: 'outpatient',
      status: 'finalized',
      chief_complaint: null,
      history_of_present_illness: null,
      examination_summary: null,
      assessment: null,
      plan: null,
      started_at: null,
      ended_at: null,
      signed_at: null,
      signed_by: null,
      version: 1,
      created_at: null,
      updated_at: null,
    }

    const parsed = encounterSchema.safeParse(encounter)
    expect(parsed.success).toBe(false)
  })

  it('parses allergy, condition and timeline items', () => {
    const allergy = {
      id: 1,
      patient_uuid: UUID,
      substance: 'Penicillin',
      reaction: 'Rash',
      severity: 'moderate',
      status: 'active',
      onset_date: null,
      recorded_by: 'Dr. Smith',
      created_at: '2026-08-02T10:00:00Z',
      updated_at: '2026-08-02T10:00:00Z',
    }
    expect(patientAllergySchema.safeParse(allergy).success).toBe(true)

    const condition = {
      id: 1,
      patient_uuid: UUID,
      code: 'I10',
      coding_system: 'ICD-10',
      name: 'Hypertension',
      diagnosed_on: '2020-01-01',
      status: 'controlled',
      notes: null,
      recorded_by: 'Dr. Smith',
      created_at: '2026-08-02T10:00:00Z',
      updated_at: '2026-08-02T10:00:00Z',
    }
    expect(patientChronicConditionSchema.safeParse(condition).success).toBe(true)

    const timeline = {
      id: UUID,
      type: 'encounter',
      timestamp: '2026-08-02T10:00:00Z',
      title: 'Encounter ENC-00000001',
      subtitle: 'signed',
      metadata: { encounter_number: 'ENC-00000001', version: 1 },
    }
    expect(timelineItemSchema.safeParse(timeline).success).toBe(true)

    const badTimeline = { ...timeline, type: 'unknown' }
    expect(timelineItemSchema.safeParse(badTimeline).success).toBe(false)
  })
})
