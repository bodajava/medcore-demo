import { z } from 'zod'
import { LaravelEnvelopeSchema, ApiContractError } from '@/lib/contracts/shared'
import {
  AdmissionSchema,
  BedAssignmentSchema,
  NursingVitalSchema,
  NursingNoteSchema,
  CarePlanSchema,
  RoomMaintenanceRequestSchema,
  type Admission,
  type BedAssignment,
  type NursingVital,
  type NursingNote,
  type CarePlan,
  type RoomMaintenanceRequest,
  type AdmitPatientInput,
  type CreateMaintenanceRequestInput,
} from '@/lib/contracts/rooms-nursing'
import { laravelErrorFrom } from '@/lib/api-error'

async function postLaravel<T>(url: string, body: Record<string, unknown> | undefined, schema: z.ZodType<T>): Promise<T> {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    ...(body === undefined ? {} : { body: JSON.stringify(body) }),
  })
  const json = await res.json().catch(() => undefined)
  const requestId = res.headers.get('X-Request-Id') ?? undefined
  if (!res.ok) {
    throw laravelErrorFrom(json, res.status, requestId)
  }
  const envelope = LaravelEnvelopeSchema(schema)
  const parsed = envelope.safeParse(json)
  if (!parsed.success) {
    throw new ApiContractError('Invalid API response', parsed.error.issues, requestId)
  }
  return parsed.data.data
}

export function admitPatientRequest(payload: AdmitPatientInput): Promise<Admission> {
  return postLaravel('/api/admissions', payload, AdmissionSchema)
}

export interface AssignBedVariables {
  admissionUuid: string
  bedId: number
  reason?: string | undefined
}

export function assignBedRequest({ admissionUuid, bedId, reason }: AssignBedVariables): Promise<BedAssignment> {
  return postLaravel(
    `/api/admissions/${admissionUuid}/assign-bed`,
    { bed_id: bedId, ...(reason ? { reason } : {}) },
    BedAssignmentSchema,
  )
}

export function transferPatientRequest({ admissionUuid, bedId, reason }: AssignBedVariables): Promise<BedAssignment> {
  return postLaravel(
    `/api/admissions/${admissionUuid}/transfer`,
    { bed_id: bedId, ...(reason ? { reason } : {}) },
    BedAssignmentSchema,
  )
}

export interface DischargeVariables {
  admissionUuid: string
  notes?: string | undefined
}

export function dischargePatientRequest({ admissionUuid, notes }: DischargeVariables): Promise<Admission> {
  return postLaravel(`/api/admissions/${admissionUuid}/discharge`, notes ? { notes } : {}, AdmissionSchema)
}

export interface RecordVitalsVariables {
  admissionUuid: string
  vitals: {
    temperature?: number | undefined
    pulse?: number | undefined
    respiratory_rate?: number | undefined
    systolic_bp?: number | undefined
    diastolic_bp?: number | undefined
    oxygen_saturation?: number | undefined
    blood_glucose?: number | undefined
    pain_score?: number | undefined
    notes?: string | undefined
  }
}

export function recordVitalsRequest({ admissionUuid, vitals }: RecordVitalsVariables): Promise<NursingVital> {
  return postLaravel(`/api/admissions/${admissionUuid}/vitals`, vitals, NursingVitalSchema)
}

export interface CreateNursingNoteVariables {
  admissionUuid: string
  note_type: string
  content: string
}

export function createNursingNoteRequest({ admissionUuid, note_type, content }: CreateNursingNoteVariables): Promise<NursingNote> {
  return postLaravel(`/api/admissions/${admissionUuid}/nursing-notes`, { note_type, content }, NursingNoteSchema)
}

export interface CreateCarePlanVariables {
  admissionUuid: string
  title: string
  diagnosis_or_problem: string
  goal: string
  interventions: string
}

export function createCarePlanRequest(variables: CreateCarePlanVariables): Promise<CarePlan> {
  const { admissionUuid, ...body } = variables
  return postLaravel(`/api/admissions/${admissionUuid}/care-plans`, body, CarePlanSchema)
}

export interface CompleteCarePlanVariables {
  carePlanUuid: string
}

export function completeCarePlanRequest({ carePlanUuid }: CompleteCarePlanVariables): Promise<CarePlan> {
  return postLaravel(`/api/care-plans/${carePlanUuid}/complete`, {}, CarePlanSchema)
}

export function createMaintenanceRequest(payload: CreateMaintenanceRequestInput): Promise<RoomMaintenanceRequest> {
  return postLaravel('/api/maintenance-requests', payload, RoomMaintenanceRequestSchema)
}

export interface MaintenanceUuidVariables {
  uuid: string
}

export function startMaintenanceRequest({ uuid }: MaintenanceUuidVariables): Promise<RoomMaintenanceRequest> {
  return postLaravel(`/api/maintenance-requests/${uuid}/start`, {}, RoomMaintenanceRequestSchema)
}

export interface CompleteMaintenanceVariables extends MaintenanceUuidVariables {
  completion_notes?: string | undefined
}

export function completeMaintenanceRequest({ uuid, completion_notes }: CompleteMaintenanceVariables): Promise<RoomMaintenanceRequest> {
  return postLaravel(
    `/api/maintenance-requests/${uuid}/complete`,
    completion_notes ? { completion_notes } : {},
    RoomMaintenanceRequestSchema,
  )
}
