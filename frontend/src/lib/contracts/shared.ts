import { z } from 'zod'

export class ApiContractError extends Error {
  constructor(
    message: string,
    public issues: z.ZodIssue[],
    public requestId?: string,
  ) {
    super(message)
    this.name = 'ApiContractError'
  }
}

export const ErrorDetailsSchema: z.ZodType<Record<string, string[]>> = z.record(
  z.string(),
  z.array(z.string()),
)

export const LaravelErrorSchema = z.object({
  code: z.string(),
  message: z.string(),
  details: ErrorDetailsSchema.nullable(),
})

export const LaravelEnvelopeSchema = <T extends z.ZodTypeAny>(dataSchema: T) =>
  z.object({
    success: z.literal(true),
    data: dataSchema,
    error: z.null(),
    meta: z.object({
      timestamp: z.string(),
      requestId: z.string(),
      pagination: z.object({
        total: z.number(),
        per_page: z.number(),
        current_page: z.number(),
        last_page: z.number(),
      }).optional(),
    }),
  })
