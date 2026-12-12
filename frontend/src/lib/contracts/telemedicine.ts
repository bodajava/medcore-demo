import { z } from 'zod'

const nullableString = z.string().nullable().optional()

const personSchema = z.object({
  uuid: z.string().uuid(),
  name: z.string(),
  name_ar: nullableString,
})

export const waitingRoomEntrySchema = z.object({
  appointment_uuid: z.string().uuid(),
  appointment_number: z.string(),
  start_at: z.string(),
  reason: nullableString,
  status: z.string(),
  patient: personSchema.extend({
    blood_type: nullableString,
    date_of_birth: nullableString,
  }),
  doctor: personSchema,
  consultation: z.object({
    uuid: z.string().uuid(),
    status: z.enum(['waiting', 'active', 'ended']),
    started_at: nullableString,
  }).nullable(),
})

export const consultationSchema = z.object({
  uuid: z.string().uuid(),
  status: z.enum(['waiting', 'active', 'ended']),
  started_at: nullableString,
  ended_at: nullableString,
  appointment: z.object({
    uuid: z.string().uuid(),
    number: z.string(),
    date: nullableString,
    start_at: nullableString,
    reason: nullableString,
  }).optional(),
  doctor: personSchema.extend({ specialty: nullableString }).optional(),
  patient: personSchema.extend({
    blood_type: nullableString,
    date_of_birth: nullableString,
  }).optional(),
  created_at: nullableString,
})

export const consultationMessageSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  sender_role: z.enum(['doctor', 'patient']),
  sender_name: nullableString,
  body: z.string(),
  created_at: nullableString,
})

export const consultationSignalSchema = z.object({
  id: z.number(),
  sender_role: z.enum(['doctor', 'patient']),
  type: z.enum(['offer', 'answer', 'candidate', 'end']),
  payload: z.record(z.string(), z.unknown()),
  created_at: nullableString,
})

export const consultationNotesSchema = z.object({
  encounter_uuid: z.string().uuid().nullable(),
  encounter_number: nullableString,
  encounter_status: nullableString,
  chief_complaint: nullableString,
  history_of_present_illness: nullableString,
  examination_summary: nullableString,
  assessment: nullableString,
  plan: nullableString,
  updated_at: nullableString,
})

export type WaitingRoomEntry = z.infer<typeof waitingRoomEntrySchema>
export type Consultation = z.infer<typeof consultationSchema>
export type ConsultationMessage = z.infer<typeof consultationMessageSchema>
export type ConsultationSignal = z.infer<typeof consultationSignalSchema>
export type ConsultationNotes = z.infer<typeof consultationNotesSchema>
