import { z } from 'zod'
import {
  AdmitPatientInputSchema,
  AssignBedInputSchema,
  TransferPatientInputSchema,
  DischargePatientInputSchema,
  RecordVitalsInputSchema,
  CreateNursingNoteInputSchema,
  CreateCarePlanInputSchema,
  CreateMaintenanceRequestInputSchema,
  type AdmitPatientInput,
  type AssignBedInput,
  type TransferPatientInput,
  type DischargePatientInput,
  type RecordVitalsInput,
  type CreateNursingNoteInput,
  type CreateCarePlanInput,
  type CreateMaintenanceRequestInput,
} from '@/lib/contracts/rooms-nursing'

export type ValidationResult<T> = { success: true; data: T } | { success: false; message: string }

export function summarizeIssues(issues: z.ZodIssue[]): string {
  return issues[0]?.message ?? 'Invalid input'
}

export interface AdmitFormUI {
  patientId: number
  bedId: number
  reason: string
  diagnosis: string
  priority: string
}

export function buildAdmitPayload(input: AdmitFormUI): ValidationResult<AdmitPatientInput> {
  const parsed = AdmitPatientInputSchema.safeParse({
    patient_id: input.patientId,
    ...(input.bedId > 0 ? { bed_id: input.bedId } : {}),
    ...(input.diagnosis ? { diagnosis: input.diagnosis } : {}),
    reason: input.reason,
    priority: input.priority,
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export interface AssignBedFormUI {
  admissionUuid: string
  bedId: number
  reason: string
}

export function buildAssignBedPayload(input: AssignBedFormUI): ValidationResult<AssignBedInput> {
  const parsed = AssignBedInputSchema.safeParse({
    admissionUuid: input.admissionUuid,
    bedId: input.bedId,
    ...(input.reason ? { reason: input.reason } : {}),
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export function buildTransferPayload(input: AssignBedFormUI): ValidationResult<TransferPatientInput> {
  const parsed = TransferPatientInputSchema.safeParse({
    admissionUuid: input.admissionUuid,
    bedId: input.bedId,
    ...(input.reason ? { reason: input.reason } : {}),
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export interface DischargeFormUI {
  admissionUuid: string
  notes: string
}

export function buildDischargePayload(input: DischargeFormUI): ValidationResult<DischargePatientInput> {
  const parsed = DischargePatientInputSchema.safeParse({
    admissionUuid: input.admissionUuid,
    ...(input.notes ? { notes: input.notes } : {}),
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export interface VitalsFormUI {
  admissionUuid: string
  temperature: string
  pulse: string
  systolic_bp: string
  diastolic_bp: string
  oxygen_saturation: string
  respiratory_rate: string
  blood_glucose: string
  pain_score: string
}

function optionalNumber(value: string): number | undefined {
  if (value === '') return undefined
  return Number(value)
}

export function buildVitalsPayload(input: VitalsFormUI): ValidationResult<RecordVitalsInput> {
  const parsed = RecordVitalsInputSchema.safeParse({
    admissionUuid: input.admissionUuid,
    ...(input.temperature !== '' ? { temperature: optionalNumber(input.temperature) } : {}),
    ...(input.pulse !== '' ? { pulse: optionalNumber(input.pulse) } : {}),
    ...(input.systolic_bp !== '' ? { systolic_bp: optionalNumber(input.systolic_bp) } : {}),
    ...(input.diastolic_bp !== '' ? { diastolic_bp: optionalNumber(input.diastolic_bp) } : {}),
    ...(input.oxygen_saturation !== '' ? { oxygen_saturation: optionalNumber(input.oxygen_saturation) } : {}),
    ...(input.respiratory_rate !== '' ? { respiratory_rate: optionalNumber(input.respiratory_rate) } : {}),
    ...(input.blood_glucose !== '' ? { blood_glucose: optionalNumber(input.blood_glucose) } : {}),
    ...(input.pain_score !== '' ? { pain_score: optionalNumber(input.pain_score) } : {}),
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export interface NursingNoteFormUI {
  admissionUuid: string
  note_type: string
  content: string
}

export function buildNursingNotePayload(input: NursingNoteFormUI): ValidationResult<CreateNursingNoteInput> {
  const parsed = CreateNursingNoteInputSchema.safeParse(input)
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export interface CarePlanFormUI {
  admissionUuid: string
  title: string
  diagnosis_or_problem: string
  goal: string
  interventions: string
}

export function buildCarePlanPayload(input: CarePlanFormUI): ValidationResult<CreateCarePlanInput> {
  const parsed = CreateCarePlanInputSchema.safeParse(input)
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export interface MaintenanceFormUI {
  bedId: number
  description: string
  priority: string
}

export function buildMaintenancePayload(input: MaintenanceFormUI): ValidationResult<CreateMaintenanceRequestInput> {
  const parsed = CreateMaintenanceRequestInputSchema.safeParse({
    ...(input.bedId > 0 ? { bed_id: input.bedId } : {}),
    description: input.description,
    priority: input.priority as CreateMaintenanceRequestInput['priority'],
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}
