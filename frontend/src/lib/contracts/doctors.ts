import { z } from 'zod'

export const doctorStatusSchema = z.enum(['available', 'busy', 'off-duty', 'on-leave'])
export type DoctorStatus = z.infer<typeof doctorStatusSchema>

export const doctorScheduleEntrySchema = z.object({
  day: z.string(),
  start: z.string(),
  end: z.string(),
})
export type DoctorScheduleEntry = z.infer<typeof doctorScheduleEntrySchema>

// Raw Schema matching Laravel API response
export const rawDoctorReadSchema = z.object({
  uuid: z.string(),
  employee_number: z.string().nullable().optional(),
  name: z.string(),
  name_ar: z.string().nullable().optional(),
  email: z.string().nullable().optional(),
  phone: z.string(),
  specialty: z.string(),
  department: z.string().nullable().optional(),
  license_number: z.string().nullable().optional(),
  license_expiry_date: z.string().nullable().optional(),
  education: z.string().nullable().optional(),
  experience_years: z.number().nullable().optional(),
  consultation_fee: z.number().nullable().optional(),
  status: doctorStatusSchema.optional(),
  rating: z.number().nullable().optional(),
  avatar: z.string().nullable().optional(),
  schedule: z.union([z.string(), z.array(doctorScheduleEntrySchema)]).nullable().optional(),
  branches: z.array(z.object({
    uuid: z.string(),
    name: z.string().optional(),
    is_primary: z.boolean().optional(),
  })).nullable().optional(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
})

export type RawDoctorReadDto = z.infer<typeof rawDoctorReadSchema>

export const rawDoctorsListResponseSchema = z.object({
  success: z.boolean().optional(),
  data: z.array(rawDoctorReadSchema),
  meta: z.object({
    pagination: z.object({
      total: z.number(),
      per_page: z.number(),
      current_page: z.number(),
      last_page: z.number(),
    }).optional(),
  }).optional(),
})

export interface DoctorReadDto {
  id: string
  name: string
  nameAr?: string
  email: string
  phone: string
  specialty: string
  department: string
  licenseNo?: string
  education?: string
  fee: number
  status: DoctorStatus
  rating: number
  experience: number
  avatar?: string
  patientsToday: number
  totalPatients?: number
  schedule: DoctorScheduleEntry[]
}

// Mutation input types
export interface CreateDoctorInput {
  name: string
  name_ar?: string
  email?: string
  phone: string
  specialty: string
  department?: string
  license_number?: string
  license_expiry_date?: string
  education?: string
  experience_years?: number
  consultation_fee?: number
  avatar?: string
  schedule?: string | { day: string; start: string; end: string }[]
  branch_uuids?: string[]
}

export interface UpdateDoctorInput extends Partial<CreateDoctorInput> {
  uuid: string
  status?: string
}

export function mapRawDoctorToDto(raw: RawDoctorReadDto): DoctorReadDto {
  let parsedSchedule: DoctorScheduleEntry[] = []
  if (Array.isArray(raw.schedule)) {
    const valid = z.array(doctorScheduleEntrySchema).safeParse(raw.schedule)
    if (valid.success) {
      parsedSchedule = valid.data
    }
  } else if (typeof raw.schedule === 'string' && raw.schedule.trim().length > 0) {
    try {
      const json = JSON.parse(raw.schedule)
      const valid = z.array(doctorScheduleEntrySchema).safeParse(json)
      if (valid.success) {
        parsedSchedule = valid.data
      }
    } catch {
      parsedSchedule = []
    }
  }

  const dto: DoctorReadDto = {
    id: raw.uuid,
    name: raw.name,
    email: raw.email ?? '',
    phone: raw.phone,
    specialty: raw.specialty,
    department: raw.department ?? '',
    fee: raw.consultation_fee ?? 0,
    status: raw.status ?? 'available',
    rating: raw.rating ?? 0,
    experience: raw.experience_years ?? 0,
    patientsToday: 0,
    schedule: parsedSchedule,
  }

  if (raw.name_ar !== null && raw.name_ar !== undefined) {
    dto.nameAr = raw.name_ar
  }
  if (raw.license_number !== null && raw.license_number !== undefined) {
    dto.licenseNo = raw.license_number
  }
  if (raw.education !== null && raw.education !== undefined) {
    dto.education = raw.education
  }
  if (raw.avatar !== null && raw.avatar !== undefined) {
    dto.avatar = raw.avatar
  }

  return dto
}
