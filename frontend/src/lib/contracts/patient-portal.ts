import { z } from 'zod'

const nullableString = z.string().nullable()

export const patientPortalResponseSchema = z.object({
  success: z.literal(true),
  data: z.object({
    patient: z.object({
      uuid: z.string(), medical_record_number: z.string(), name: z.string(), name_ar: nullableString,
      date_of_birth: nullableString, gender: z.enum(['male', 'female']), phone: z.string(),
      email: nullableString, blood_type: nullableString,
    }),
    appointments: z.array(z.object({ uuid: z.string(), number: z.string(), date: z.string(), start_at: z.string(), status: z.string(), type: z.string(), doctor: nullableString, specialty: nullableString })),
    prescriptions: z.array(z.object({ uuid: z.string(), number: z.string(), status: z.string(), prescribed_at: nullableString, doctor: nullableString, medications: z.array(z.object({ name: nullableString, quantity: z.union([z.string(), z.number()]) })) })),
    lab_orders: z.array(z.object({ uuid: z.string(), number: z.string(), status: z.string(), ordered_at: nullableString, tests: z.array(z.string()) })),
    invoices: z.array(z.object({ uuid: z.string(), number: z.string(), status: z.string(), total_amount: z.union([z.string(), z.number()]), paid_amount: z.union([z.string(), z.number()]), balance_amount: z.union([z.string(), z.number()]), currency: z.string(), due_date: nullableString })),
  }),
})

export type PatientPortalData = z.infer<typeof patientPortalResponseSchema>['data']
