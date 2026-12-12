import { z } from 'zod'

export const appointmentStatusSchema = z.enum(['scheduled', 'checked-in', 'waiting', 'in-progress', 'completed', 'cancelled', 'no-show'])
export type AppointmentStatus = z.infer<typeof appointmentStatusSchema>

export const appointmentTypeSchema = z.enum(['consultation', 'follow-up', 'emergency', 'telemedicine', 'lab', 'imaging'])
export type AppointmentType = z.infer<typeof appointmentTypeSchema>

// Raw Schema matching Laravel API response
export const rawAppointmentReadSchema = z.object({
  uuid: z.string(),
  appointment_number: z.string().nullable().optional(),
  appointment_date: z.string().nullable().optional(),
  start_at: z.string().nullable().optional(),
  end_at: z.string().nullable().optional(),
  status: appointmentStatusSchema.optional(),
  type: appointmentTypeSchema.optional(),
  reason: z.string().nullable().optional(),
  notes: z.string().nullable().optional(),
  cancellation_reason: z.string().nullable().optional(),
  cancelled_at: z.string().nullable().optional(),
  checked_in_at: z.string().nullable().optional(),
  completed_at: z.string().nullable().optional(),
  patient: z.object({
    uuid: z.string(),
    name: z.string(),
    phone: z.string().optional(),
  }).nullable().optional(),
  doctor: z.object({
    uuid: z.string(),
    name: z.string(),
    specialty: z.string().optional(),
  }).nullable().optional(),
  branch: z.object({
    uuid: z.string(),
    name: z.string().optional(),
  }).nullable().optional(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
})

export type RawAppointmentReadDto = z.infer<typeof rawAppointmentReadSchema>

export const rawAppointmentsListResponseSchema = z.object({
  success: z.boolean().optional(),
  data: z.array(rawAppointmentReadSchema),
  meta: z.object({
    pagination: z.object({
      total: z.number(),
      per_page: z.number(),
      current_page: z.number(),
      last_page: z.number(),
    }).optional(),
  }).optional(),
})

// Normalized UI DTO for application consumption
export interface AppointmentReadDto {
  id: string
  patientId: string
  patientName: string
  doctorId: string
  doctorName: string
  doctorSpecialty: string
  date: string
  time: string
  duration: number
  status: AppointmentStatus
  type: AppointmentType
  notes: string
  room: string
}

/**
 * Explicit Mapper function converting Raw API Appointment DTO to Normalized UI DTO.
 */
// Mutation input types (schema-driven in @/lib/contracts/requests)
import type { CreateAppointmentInput } from '@/lib/contracts/requests'
export type { CreateAppointmentInput }

export interface UpdateAppointmentInput extends Partial<CreateAppointmentInput> {
  uuid: string
  status?: string
  cancellation_reason?: string
}

export function mapRawAppointmentToDto(raw: RawAppointmentReadDto): AppointmentReadDto {
  return {
    id: raw.uuid,
    patientId: raw.patient?.uuid ?? '',
    patientName: raw.patient?.name ?? '',
    doctorId: raw.doctor?.uuid ?? '',
    doctorName: raw.doctor?.name ?? '',
    doctorSpecialty: raw.doctor?.specialty ?? '',
    date: raw.appointment_date ?? '',
    time: raw.start_at ?? '',
    duration: calculateDuration(raw.start_at, raw.end_at),
    status: raw.status ?? 'scheduled',
    type: raw.type ?? 'consultation',
    notes: raw.notes ?? '',
    room: raw.branch?.name ?? '',
  }
}

function calculateDuration(startAt?: string | null, endAt?: string | null): number {
  if (!startAt || !endAt) return 30
  const startParts = startAt.split(':')
  const endParts = endAt.split(':')
  const startHour = startParts[0] !== undefined ? Number(startParts[0]) : NaN
  const startMin = startParts[1] !== undefined ? Number(startParts[1]) : NaN
  const endHour = endParts[0] !== undefined ? Number(endParts[0]) : NaN
  const endMin = endParts[1] !== undefined ? Number(endParts[1]) : NaN
  if (Number.isNaN(startHour) || Number.isNaN(startMin) || Number.isNaN(endHour) || Number.isNaN(endMin)) return 30
  return (endHour * 60 + endMin) - (startHour * 60 + startMin)
}
