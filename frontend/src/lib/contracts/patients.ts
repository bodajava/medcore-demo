import { z } from 'zod'

export const patientGenderSchema = z.enum(['male', 'female'])
export type PatientGender = z.infer<typeof patientGenderSchema>

export const patientStatusSchema = z.enum(['active', 'inactive', 'critical', 'deceased'])
export type PatientStatus = z.infer<typeof patientStatusSchema>

export const patientAddressSchema = z.object({
  street: z.string().optional(),
  city: z.string().optional(),
  state: z.string().optional(),
  postal_code: z.string().optional(),
  country: z.string().optional(),
})
export type PatientAddress = z.infer<typeof patientAddressSchema>

export const patientContactSchema = z.object({
  name: z.string().optional(),
  relationship: z.string().optional(),
  phone: z.string().optional(),
})
export type PatientContact = z.infer<typeof patientContactSchema>

// Raw Schema matching Laravel API response
export const rawPatientReadSchema = z.object({
  id: z.number().optional(),
  uuid: z.string(),
  medical_record_number: z.string().nullable().optional(),
  name: z.string(),
  name_ar: z.string().nullable().optional(),
  national_id: z.string().nullable().optional(),
  date_of_birth: z.string().nullable().optional(),
  gender: patientGenderSchema.optional(),
  phone: z.string(),
  email: z.string().nullable().optional(),
  blood_type: z.string().nullable().optional(),
  marital_status: z.string().nullable().optional(),
  nationality: z.string().nullable().optional(),
  address: z.union([z.string(), patientAddressSchema, z.null()]).optional(),
  emergency_contact: z.union([z.string(), patientContactSchema, z.null()]).optional(),
  insurance_provider: z.string().nullable().optional(),
  insurance_policy_number: z.string().nullable().optional(),
  insurance_expiry_date: z.string().nullable().optional(),
  allergies: z.union([z.string(), z.array(z.string()), z.null()]).optional(),
  chronic_diseases: z.union([z.string(), z.array(z.string()), z.null()]).optional(),
  status: patientStatusSchema.optional(),
  created_at: z.string().nullable().optional(),
  updated_at: z.string().nullable().optional(),
})

export type RawPatientReadDto = z.infer<typeof rawPatientReadSchema>

export const rawPatientsListResponseSchema = z.object({
  success: z.boolean().optional(),
  data: z.array(rawPatientReadSchema),
  meta: z.object({
    pagination: z.object({
      total: z.number(),
      per_page: z.number(),
      current_page: z.number(),
      last_page: z.number(),
    }).optional(),
  }).optional(),
})

export interface PatientReadDto {
  id: string
  rawId?: number | undefined
  mrn?: string | undefined
  name: string
  nameAr?: string
  nationalId: string
  phone: string
  email: string
  gender: PatientGender
  dob: string
  bloodType: string
  insurance: string
  status: PatientStatus
  lastVisit: string
  nextAppointment: string | null
  avatar?: string
  allergies: string[]
  chronicDiseases: string[]
  emergencyContact: string
  address: string
  balance: number
}

type RawStringArrayValue = string | string[] | null | undefined

function parseStringArray(input: RawStringArrayValue): string[] {
  if (Array.isArray(input)) {
    const valid = z.array(z.string()).safeParse(input)
    if (valid.success) return valid.data
  } else if (typeof input === 'string' && input.trim().length > 0) {
    try {
      const json = JSON.parse(input)
      const valid = z.array(z.string()).safeParse(json)
      if (valid.success) return valid.data
    } catch {
      return []
    }
  }
  return []
}

function tryParseJson(input: string): unknown {
  try {
    return JSON.parse(input)
  } catch {
    return null
  }
}

type AddressValue = string | PatientAddress | null | undefined
type ContactValue = string | PatientContact | null | undefined

function formatAddressObject(address: PatientAddress): string {
  return [address.street, address.city, address.state, address.postal_code, address.country]
    .filter((part): part is string => typeof part === 'string' && part.trim() !== '')
    .join(', ')
}

function formatContactObject(contact: PatientContact): string {
  return [contact.name, contact.relationship, contact.phone]
    .filter((part): part is string => typeof part === 'string' && part.trim() !== '')
    .join(' · ')
}

export function formatPatientAddress(value: AddressValue): string {
  if (typeof value === 'string') {
    const trimmed = value.trim()
    if (trimmed === '') return ''
    const parsed = tryParseJson(trimmed)
    if (parsed !== null) {
      const result = patientAddressSchema.safeParse(parsed)
      if (result.success) return formatAddressObject(result.data)
      if (typeof parsed === 'string') return parsed
      return ''
    }
    return trimmed
  }
  if (value !== null && value !== undefined) {
    const result = patientAddressSchema.safeParse(value)
    if (result.success) return formatAddressObject(result.data)
  }
  return ''
}

export function formatPatientContact(value: ContactValue): string {
  if (typeof value === 'string') {
    const trimmed = value.trim()
    if (trimmed === '') return ''
    const parsed = tryParseJson(trimmed)
    if (parsed !== null) {
      const result = patientContactSchema.safeParse(parsed)
      if (result.success) return formatContactObject(result.data)
      if (typeof parsed === 'string') return parsed
      return ''
    }
    return trimmed
  }
  if (value !== null && value !== undefined) {
    const result = patientContactSchema.safeParse(value)
    if (result.success) return formatContactObject(result.data)
  }
  return ''
}

// Mutation input types
export interface CreatePatientInput {
  name: string
  name_ar?: string
  national_id?: string
  date_of_birth?: string
  gender?: string
  phone: string
  email?: string
  blood_type?: string
  marital_status?: string
  nationality?: string
  address?: string
  emergency_contact?: string
  insurance_provider?: string
  insurance_policy_number?: string
  allergies?: string | string[]
  chronic_diseases?: string | string[]
}

export interface UpdatePatientInput extends Partial<CreatePatientInput> {
  uuid: string
}

export function mapRawPatientToDto(raw: RawPatientReadDto): PatientReadDto {
  const dto: PatientReadDto = {
    id: raw.uuid,
    rawId: raw.id,
    mrn: raw.medical_record_number ?? undefined,
    name: raw.name,
    nationalId: raw.national_id ?? '',
    phone: raw.phone,
    email: raw.email ?? '',
    gender: raw.gender ?? 'male',
    dob: raw.date_of_birth ?? '',
    bloodType: raw.blood_type ?? '',
    insurance: raw.insurance_provider ?? raw.insurance_policy_number ?? '',
    status: raw.status ?? 'active',
    lastVisit: raw.created_at ?? '',
    nextAppointment: null,
    allergies: parseStringArray(raw.allergies),
    chronicDiseases: parseStringArray(raw.chronic_diseases),
    emergencyContact: formatPatientContact(raw.emergency_contact),
    address: formatPatientAddress(raw.address),
    balance: 0,
  }

  if (raw.name_ar !== null && raw.name_ar !== undefined) {
    dto.nameAr = raw.name_ar
  }

  return dto
}
