import {
  createAppointmentSchema,
  createInvoiceSchema,
  createLabOrderSchema,
  createPrescriptionSchema,
  summarizeIssues,
  type CreateAppointmentInput,
  type CreateInvoicePayload,
  type CreateLabOrderPayload,
  type CreatePrescriptionPayload,
  type ValidationResult,
} from '@/lib/contracts/requests'

export interface InvoiceItemUI {
  name: string
  quantity: number
  unitPrice: number | string
}

export function buildInvoicePayload(input: {
  patientId: string
  items: InvoiceItemUI[]
  notes: string
}): ValidationResult<CreateInvoicePayload> {
  const parsed = createInvoiceSchema.safeParse({
    patient_uuid: input.patientId,
    ...(input.notes ? { notes: input.notes } : {}),
    items: input.items.map((item) => ({
      description: item.name,
      item_type: 'other',
      quantity: item.quantity,
      unit_price: item.unitPrice,
      discount_amount: 0,
      tax_rate: 15,
    })),
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export function buildLabOrderPayload(input: {
  patientId: string
  doctorId?: string
  testUuid: string
  priority: string
  notes: string
}): ValidationResult<CreateLabOrderPayload> {
  const parsed = createLabOrderSchema.safeParse({
    patient_uuid: input.patientId,
    ...(input.doctorId ? { doctor_uuid: input.doctorId } : {}),
    ...(input.priority ? { priority: input.priority } : {}),
    ...(input.notes ? { clinical_notes: input.notes } : {}),
    items: [{ lab_test_uuid: input.testUuid }],
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export interface MedicationEntryUI {
  name: string
  medicationUuid?: string
  dosage: string
  frequency: string
  duration: string
  quantity: number
  instructions: string
}

export function buildPrescriptionPayload(input: {
  patientId: string
  doctorId: string
  medications: MedicationEntryUI[]
  prescribedAt: string
  notes: string
}): ValidationResult<CreatePrescriptionPayload> {
  const parsed = createPrescriptionSchema.safeParse({
    patient_uuid: input.patientId,
    doctor_uuid: input.doctorId,
    prescribed_at: input.prescribedAt,
    ...(input.notes ? { notes: input.notes } : {}),
    items: input.medications.map((entry) => ({
      medication_uuid: entry.medicationUuid,
      dose: entry.dosage,
      frequency: entry.frequency,
      duration: entry.duration,
      quantity: entry.quantity,
      instructions: entry.instructions,
    })),
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}

export function computeEndTime(startAt: string, durationMin: number): string {
  const parts = startAt.split(':').map(Number)
  const hours = parts[0] ?? 0
  const minutes = parts[1] ?? 0
  const total = hours * 60 + minutes + durationMin
  const endHour = Math.floor(total / 60) % 24
  const endMinute = total % 60
  return `${String(endHour).padStart(2, '0')}:${String(endMinute).padStart(2, '0')}`
}

export function buildAppointmentPayload(input: {
  patientId: string
  doctorId: string
  branchUuid: string
  date: string
  time: string
  duration: number
  type: string
  notes: string
}): ValidationResult<CreateAppointmentInput> {
  const parsed = createAppointmentSchema.safeParse({
    patient_uuid: input.patientId,
    doctor_uuid: input.doctorId,
    branch_uuid: input.branchUuid,
    appointment_date: input.date,
    start_at: input.time,
    end_at: computeEndTime(input.time, input.duration),
    type: input.type,
    ...(input.notes ? { notes: input.notes } : {}),
  })
  if (!parsed.success) {
    return { success: false, message: summarizeIssues(parsed.error.issues) }
  }
  return { success: true, data: parsed.data }
}
