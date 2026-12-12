import { z } from 'zod'

export const WardSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  code: z.string(),
  name: z.string(),
  name_ar: z.string().nullable().optional(),
  type: z.string(),
  floor: z.number(),
  gender_restriction: z.string().nullable().optional(),
  capacity: z.number(),
  status: z.string(),
  rooms_count: z.number().optional(),
})
export type Ward = z.infer<typeof WardSchema>

export const BedSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  code: z.string(),
  label: z.string(),
  bed_type: z.string(),
  status: z.enum(['available', 'occupied', 'maintenance', 'cleaning', 'blocked']),
  room_id: z.number(),
  ward_id: z.number(),
  room_name: z.string().optional(),
  ward_name: z.string().optional(),
  notes: z.string().nullable().optional(),
})
export type Bed = z.infer<typeof BedSchema>

export const RoomSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  code: z.string(),
  name: z.string(),
  name_ar: z.string().nullable().optional(),
  room_type: z.enum(['ipd', 'icu', 'operation', 'recovery', 'emergency', 'consultation']),
  floor: z.number(),
  capacity: z.number(),
  status: z.enum(['available', 'occupied', 'maintenance', 'cleaning', 'blocked']),
  daily_rate: z.number(),
  ward_id: z.number(),
  ward: WardSchema.optional(),
  beds: z.array(BedSchema).optional(),
  notes: z.string().nullable().optional(),
})
export type Room = z.infer<typeof RoomSchema>

export const BedAssignmentSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  admission_id: z.number(),
  bed_id: z.number(),
  bed: BedSchema.optional(),
  assigned_at: z.string(),
  released_at: z.string().nullable().optional(),
  assignment_type: z.string(),
  reason: z.string().nullable().optional(),
})
export type BedAssignment = z.infer<typeof BedAssignmentSchema>

export const AdmissionSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  admission_number: z.string(),
  patient_id: z.number(),
  patient_name: z.string().optional(),
  patient_name_ar: z.string().nullable().optional(),
  patient_mrn: z.string().optional(),
  attending_doctor_id: z.number().nullable().optional(),
  doctor_name: z.string().nullable().optional(),
  source: z.string(),
  admission_type: z.string(),
  priority: z.string(),
  status: z.enum(['admitted', 'transferred', 'discharged', 'cancelled']),
  admitted_at: z.string(),
  expected_discharge_at: z.string().nullable().optional(),
  discharged_at: z.string().nullable().optional(),
  reason: z.string(),
  diagnosis: z.string().nullable().optional(),
  notes: z.string().nullable().optional(),
  active_bed_assignment: BedAssignmentSchema.nullable().optional(),
})
export type Admission = z.infer<typeof AdmissionSchema>

export const NursingVitalSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  admission_id: z.number(),
  patient_id: z.number(),
  recorded_by: z.number(),
  recorder_name: z.string().optional(),
  recorded_at: z.string(),
  temperature: z.number().nullable().optional(),
  pulse: z.number().nullable().optional(),
  respiratory_rate: z.number().nullable().optional(),
  systolic_bp: z.number().nullable().optional(),
  diastolic_bp: z.number().nullable().optional(),
  oxygen_saturation: z.number().nullable().optional(),
  blood_glucose: z.number().nullable().optional(),
  weight: z.number().nullable().optional(),
  height: z.number().nullable().optional(),
  pain_score: z.number().nullable().optional(),
  notes: z.string().nullable().optional(),
})
export type NursingVital = z.infer<typeof NursingVitalSchema>

export const NursingNoteSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  admission_id: z.number(),
  patient_id: z.number(),
  author_id: z.number(),
  author_name: z.string().optional(),
  note_type: z.string(),
  content: z.string(),
  recorded_at: z.string(),
})
export type NursingNote = z.infer<typeof NursingNoteSchema>

export const CarePlanSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  admission_id: z.number(),
  patient_id: z.number(),
  title: z.string(),
  diagnosis_or_problem: z.string(),
  goal: z.string(),
  interventions: z.string(),
  status: z.enum(['active', 'completed', 'cancelled']),
  started_at: z.string(),
  completed_at: z.string().nullable().optional(),
  creator_name: z.string().optional(),
})
export type CarePlan = z.infer<typeof CarePlanSchema>

export const RoomMaintenanceRequestSchema = z.object({
  id: z.number(),
  uuid: z.string().uuid(),
  room_id: z.number().nullable().optional(),
  room_name: z.string().nullable().optional(),
  bed_id: z.number().nullable().optional(),
  bed_code: z.string().nullable().optional(),
  description: z.string(),
  priority: z.enum(['low', 'medium', 'high', 'urgent']),
  status: z.enum(['requested', 'in_progress', 'completed', 'cancelled']),
  requested_by: z.number(),
  requester_name: z.string().optional(),
  assigned_to: z.number().nullable().optional(),
  assignee_name: z.string().nullable().optional(),
  requested_at: z.string(),
  scheduled_at: z.string().nullable().optional(),
  completed_at: z.string().nullable().optional(),
  completion_notes: z.string().nullable().optional(),
})
export type RoomMaintenanceRequest = z.infer<typeof RoomMaintenanceRequestSchema>

export const LaravelEnvelopeSchema = z.object({
  success: z.boolean(),
  data: z.unknown().optional(),
  error: z.object({
    code: z.string().optional(),
    message: z.string().optional(),
  }).optional(),
})

// ─── Input Validation Schemas for UI Dialogs ─────────────────────────────

export const AdmitPatientInputSchema = z.object({
  patient_id: z.number().min(1, 'Patient is required'),
  bed_id: z.number().optional(),
  attending_doctor_id: z.number().optional(),
  source: z.string().default('direct'),
  admission_type: z.string().default('inpatient'),
  priority: z.string().default('routine'),
  reason: z.string().min(1, 'Reason for admission is required'),
  diagnosis: z.string().optional(),
  notes: z.string().optional(),
})
export type AdmitPatientInput = z.infer<typeof AdmitPatientInputSchema>

export const AssignBedInputSchema = z.object({
  admissionUuid: z.string().uuid('Invalid admission'),
  bedId: z.number().min(1, 'Bed selection is required'),
  reason: z.string().optional(),
})
export type AssignBedInput = z.infer<typeof AssignBedInputSchema>

export const TransferPatientInputSchema = z.object({
  admissionUuid: z.string().uuid('Invalid admission'),
  bedId: z.number().min(1, 'Target bed selection is required'),
  reason: z.string().optional(),
})
export type TransferPatientInput = z.infer<typeof TransferPatientInputSchema>

export const DischargePatientInputSchema = z.object({
  admissionUuid: z.string().uuid('Invalid admission'),
  notes: z.string().optional(),
})
export type DischargePatientInput = z.infer<typeof DischargePatientInputSchema>

export const RecordVitalsInputSchema = z.object({
  admissionUuid: z.string().uuid('Invalid admission'),
  temperature: z.number().min(30).max(45).optional(),
  pulse: z.number().min(20).max(250).optional(),
  respiratory_rate: z.number().min(5).max(60).optional(),
  systolic_bp: z.number().min(40).max(250).optional(),
  diastolic_bp: z.number().min(20).max(150).optional(),
  oxygen_saturation: z.number().min(50).max(100).optional(),
  blood_glucose: z.number().min(20).max(800).optional(),
  pain_score: z.number().min(0).max(10).optional(),
  notes: z.string().optional(),
})
export type RecordVitalsInput = z.infer<typeof RecordVitalsInputSchema>

export const CreateNursingNoteInputSchema = z.object({
  admissionUuid: z.string().uuid('Invalid admission'),
  note_type: z.string().min(1, 'Note type is required'),
  content: z.string().min(1, 'Note content is required'),
})
export type CreateNursingNoteInput = z.infer<typeof CreateNursingNoteInputSchema>

export const CreateCarePlanInputSchema = z.object({
  admissionUuid: z.string().uuid('Invalid admission'),
  title: z.string().min(1, 'Title is required'),
  diagnosis_or_problem: z.string().min(1, 'Diagnosis/Problem is required'),
  goal: z.string().min(1, 'Goal is required'),
  interventions: z.string().min(1, 'Interventions are required'),
})
export type CreateCarePlanInput = z.infer<typeof CreateCarePlanInputSchema>

export const CreateMaintenanceRequestInputSchema = z.object({
  room_id: z.number().nullable().optional(),
  bed_id: z.number().nullable().optional(),
  description: z.string().min(1, 'Description is required'),
  priority: z.enum(['low', 'medium', 'high', 'urgent']).default('medium'),
})
export type CreateMaintenanceRequestInput = z.infer<typeof CreateMaintenanceRequestInputSchema>

