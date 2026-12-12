import { z } from "zod";

export const auditLogItemSchema = z.object({
  id: z.string(),
  action: z.string(),
  entity: z.string(),
  details: z.string().nullable(),
  createdAt: z.string(),
  user: z
    .object({
      name: z.string(),
      nameAr: z.string().nullable(),
    })
    .nullable(),
});

export type AuditLogItem = z.infer<typeof auditLogItemSchema>;

export const auditResponseSchema = z.object({
  logs: z.array(auditLogItemSchema).default([]),
  error: z.string().optional(),
});

export type AuditApiResponse = z.infer<typeof auditResponseSchema>;

export const apiErrorSchema = z.object({
  error: z.string().optional(),
  message: z.string().optional(),
});

export type ApiErrorResponse = z.infer<typeof apiErrorSchema>;
