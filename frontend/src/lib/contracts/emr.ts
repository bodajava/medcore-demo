import { z } from 'zod'

// ─── Enums ──────────────────────────────────────────────────────────────────

export const EncounterTypeSchema = z.enum([
  'outpatient',
  'emergency',
  'inpatient',
  'telemedicine',
  'follow_up',
])

export const EncounterStatusSchema = z.enum([
  'draft',
  'in_progress',
  'signed',
  'amended',
  'cancelled',
])

export const DiagnosisTypeSchema = z.enum(['provisional', 'differential', 'final'])

export const ProcedureStatusSchema = z.enum(['planned', 'in_progress', 'completed', 'cancelled'])

export const AllergySeveritySchema = z.enum(['mild', 'moderate', 'severe', 'life_threatening'])

export const AllergyStatusSchema = z.enum(['active', 'inactive', 'resolved'])

export const ChronicConditionStatusSchema = z.enum(['active', 'controlled', 'resolved'])

export const TimelineTypeSchema = z.enum([
  'encounter',
  'admission',
  'appointment',
  'prescription',
  'lab_order',
  'allergy',
  'chronic_condition',
])

export type EncounterType = z.infer<typeof EncounterTypeSchema>
export type EncounterStatus = z.infer<typeof EncounterStatusSchema>
export type DiagnosisType = z.infer<typeof DiagnosisTypeSchema>
export type ProcedureStatus = z.infer<typeof ProcedureStatusSchema>
export type AllergySeverity = z.infer<typeof AllergySeveritySchema>
export type AllergyStatus = z.infer<typeof AllergyStatusSchema>
export type ChronicConditionStatus = z.infer<typeof ChronicConditionStatusSchema>
export type TimelineType = z.infer<typeof TimelineTypeSchema>

// ─── Resources ───────────────────────────────────────────────────────────────

export const encounterVitalSchema = z.object({
  id: z.number(),
  temperature: z.string().nullable(),
  pulse: z.number().nullable(),
  respiratory_rate: z.number().nullable(),
  systolic_bp: z.number().nullable(),
  diastolic_bp: z.number().nullable(),
  spo2: z.number().nullable(),
  weight: z.string().nullable(),
  height: z.string().nullable(),
  bmi: z.string().nullable(),
  pain_score: z.number().nullable(),
  recorded_at: z.string(),
  recorded_by: z.string().nullable(),
  source: z.string(),
})

export const encounterDiagnosisSchema = z.object({
  id: z.number(),
  code: z.string().nullable(),
  coding_system: z.string().nullable(),
  description: z.string(),
  type: DiagnosisTypeSchema,
  is_primary: z.boolean(),
  diagnosed_at: z.string().nullable(),
  diagnosed_by: z.string().nullable(),
})

export const encounterProcedureSchema = z.object({
  id: z.number(),
  code: z.string().nullable(),
  coding_system: z.string().nullable(),
  name: z.string(),
  description: z.string().nullable(),
  performed_at: z.string().nullable(),
  performed_by: z.string().nullable(),
  status: ProcedureStatusSchema,
})

export const encounterSchema = z.object({
  uuid: z.string().uuid(),
  encounter_number: z.string(),
  patient_uuid: z.string().uuid().nullable(),
  patient_name: z.string().nullable(),
  doctor_uuid: z.string().uuid().nullable(),
  doctor_name: z.string().nullable(),
  appointment_uuid: z.string().uuid().nullable(),
  admission_uuid: z.string().uuid().nullable(),
  amended_from_uuid: z.string().uuid().nullable(),
  type: EncounterTypeSchema,
  status: EncounterStatusSchema,
  chief_complaint: z.string().nullable(),
  history_of_present_illness: z.string().nullable(),
  examination_summary: z.string().nullable(),
  assessment: z.string().nullable(),
  plan: z.string().nullable(),
  started_at: z.string().nullable(),
  ended_at: z.string().nullable(),
  signed_at: z.string().nullable(),
  signed_by: z.string().nullable(),
  version: z.number(),
  created_at: z.string().nullable(),
  updated_at: z.string().nullable(),
  vitals: z.array(encounterVitalSchema).optional(),
  diagnoses: z.array(encounterDiagnosisSchema).optional(),
  procedures: z.array(encounterProcedureSchema).optional(),
})

export const patientAllergySchema = z.object({
  id: z.number(),
  patient_uuid: z.string().uuid().nullable(),
  substance: z.string(),
  reaction: z.string().nullable(),
  severity: AllergySeveritySchema,
  status: AllergyStatusSchema,
  onset_date: z.string().nullable(),
  recorded_by: z.string().nullable(),
  created_at: z.string().nullable(),
  updated_at: z.string().nullable(),
})

export const patientChronicConditionSchema = z.object({
  id: z.number(),
  patient_uuid: z.string().uuid().nullable(),
  code: z.string().nullable(),
  coding_system: z.string().nullable(),
  name: z.string(),
  diagnosed_on: z.string().nullable(),
  status: ChronicConditionStatusSchema,
  notes: z.string().nullable(),
  recorded_by: z.string().nullable(),
  created_at: z.string().nullable(),
  updated_at: z.string().nullable(),
})

export const timelineItemSchema = z.object({
  id: z.string(),
  type: TimelineTypeSchema,
  timestamp: z.string(),
  title: z.string(),
  subtitle: z.string().nullable(),
  metadata: z.record(z.string(), z.unknown()),
})

export type EncounterVital = z.infer<typeof encounterVitalSchema>
export type EncounterDiagnosis = z.infer<typeof encounterDiagnosisSchema>
export type EncounterProcedure = z.infer<typeof encounterProcedureSchema>
export type Encounter = z.infer<typeof encounterSchema>
export type PatientAllergy = z.infer<typeof patientAllergySchema>
export type PatientChronicCondition = z.infer<typeof patientChronicConditionSchema>
export type TimelineItem = z.infer<typeof timelineItemSchema>

// ─── Payloads ────────────────────────────────────────────────────────────────

export interface StoreEncounterPayload {
  patient_uuid: string
  doctor_uuid?: string
  appointment_uuid?: string
  admission_uuid?: string
  type: EncounterType
  chief_complaint?: string
  history_of_present_illness?: string
  examination_summary?: string
  assessment?: string
  plan?: string
  started_at?: string
}

export interface UpdateEncounterPayload {
  type?: EncounterType
  status?: 'draft' | 'in_progress'
  chief_complaint?: string | null
  history_of_present_illness?: string | null
  examination_summary?: string | null
  assessment?: string | null
  plan?: string | null
  started_at?: string | null
  ended_at?: string | null
}

export interface AmendEncounterPayload {
  amendment_reason: string
  doctor_uuid?: string
  type?: EncounterType
  chief_complaint?: string | null
  history_of_present_illness?: string | null
  examination_summary?: string | null
  assessment?: string | null
  plan?: string | null
}

export interface StoreVitalPayload {
  temperature?: number
  pulse?: number
  respiratory_rate?: number
  systolic_bp?: number
  diastolic_bp?: number
  spo2?: number
  weight?: number
  height?: number
  pain_score?: number
  recorded_at?: string
  source?: string
}

export interface StoreDiagnosisPayload {
  code?: string
  coding_system?: string
  description: string
  type?: DiagnosisType
  is_primary?: boolean
  diagnosed_at?: string
}

export interface StoreProcedurePayload {
  code?: string
  coding_system?: string
  name: string
  description?: string
  performed_at?: string
  status?: ProcedureStatus
}

export interface StoreAllergyPayload {
  substance: string
  reaction?: string
  severity?: AllergySeverity
  status?: AllergyStatus
  onset_date?: string
}

export interface UpdateAllergyPayload {
  reaction?: string
  severity?: AllergySeverity
  status?: AllergyStatus
  onset_date?: string
}

export interface StoreConditionPayload {
  code?: string
  coding_system?: string
  name: string
  diagnosed_on?: string
  status?: ChronicConditionStatus
  notes?: string
}

export interface UpdateConditionPayload {
  code?: string
  coding_system?: string
  diagnosed_on?: string
  status?: ChronicConditionStatus
  notes?: string
}
