import { z } from 'zod'

export const catalogItemSchema = z.object({
  id: z.number(),
  uuid: z.string(),
  source_name: z.string().nullable(),
  source_code: z.string().nullable(),
  registration_number: z.string().nullable(),
  gtin: z.string().nullable(),
  barcode: z.string().nullable(),
  sku: z.string().nullable(),
  generic_name: z.string(),
  brand_name: z.string().nullable(),
  name_ar: z.string().nullable(),
  scientific_name: z.string().nullable(),
  active_ingredient: z.string().nullable(),
  dosage_form: z.string().nullable(),
  strength_value: z.string().nullable(),
  strength_unit: z.string().nullable(),
  route: z.string().nullable(),
  package_size: z.string().nullable(),
  package_unit: z.string().nullable(),
  manufacturer: z.string().nullable(),
  country_of_origin: z.string().nullable(),
  atc_code: z.string().nullable(),
  controlled_substance: z.boolean(),
  requires_prescription: z.boolean(),
  cold_chain: z.boolean(),
  status: z.string(),
  sectors: z.array(z.string()),
  created_at: z.string(),
  updated_at: z.string(),
})
export type CatalogItem = z.infer<typeof catalogItemSchema>

export const catalogSectorsSchema = z.object({
  pharmacy: z.number(),
  clinic: z.number(),
  hospital: z.number(),
  total: z.number(),
})
export type CatalogSectors = z.infer<typeof catalogSectorsSchema>

export const dryRunSummarySchema = z.object({
  total_rows: z.number(),
  valid_rows: z.number(),
  invalid_rows: z.number(),
  new_rows: z.number(),
  update_rows: z.number(),
  skipped_rows: z.number(),
  duplicate_rows: z.number(),
  conflict_rows: z.number(),
  error_rows: z.number(),
  chunks: z.number(),
  duration_ms: z.number().nullable(),
})
export type DryRunSummary = z.infer<typeof dryRunSummarySchema>

const nullableCounter = z.number().nullable().transform((v) => v ?? 0)

export const importJobSchema = z.object({
  uuid: z.string(),
  status: z.string(),
  original_filename: z.string(),
  file_type: z.string(),
  file_size: z.number(),
  file_checksum: z.string(),
  import_mode: z.string().nullable(),
  duplicate_policy: z.string().nullable(),
  total_rows: z.number().nullable(),
  processed_rows: nullableCounter,
  inserted_rows: nullableCounter,
  updated_rows: nullableCounter,
  skipped_rows: nullableCounter,
  duplicate_rows: nullableCounter,
  failed_rows: nullableCounter,
  error_count: nullableCounter,
  chunk_count: nullableCounter,
  current_chunk: nullableCounter,
  last_processed_row: nullableCounter,
  started_at: z.string().nullable(),
  last_progress_at: z.string().nullable(),
  completed_at: z.string().nullable(),
  cancelled_at: z.string().nullable(),
  failure_code: z.string().nullable(),
  failure_reason: z.string().nullable(),
  requested_by: z.object({ id: z.number().nullable(), name: z.string().nullable() }),
  headers: z.array(z.string()).nullable(),
  sample: z.array(z.array(z.string())).nullable(),
  detected_columns: z.record(z.string(), z.string()).nullable(),
  mapping: z.record(z.string(), z.string()).nullable(),
  options: z.record(z.string(), z.unknown()).nullable(),
  dry_run: dryRunSummarySchema.nullable(),
  created_at: z.string(),
})
export type ImportJob = z.infer<typeof importJobSchema>

export const importProgressSchema = z.object({
  status: z.string(),
  percent: z.number(),
  processed_rows: z.number(),
  total_rows: z.number(),
  inserted_rows: z.number(),
  updated_rows: z.number(),
  skipped_rows: z.number(),
  error_rows: z.number(),
  current_chunk: z.number(),
  total_chunks: z.number(),
  rows_per_second: z.number().nullable(),
  started_at: z.string().nullable(),
  last_progress_at: z.string().nullable(),
  dry_run: dryRunSummarySchema.nullable(),
})
export type ImportProgress = z.infer<typeof importProgressSchema>

export const importErrorSchema = z.object({
  id: z.number(),
  import_job_id: z.number(),
  row_number: z.number(),
  column_name: z.string().nullable(),
  error_code: z.string(),
  error_message: z.string(),
  row_fingerprint: z.string().nullable(),
  raw_value_preview: z.string().nullable(),
  created_at: z.string(),
  updated_at: z.string(),
})
export type ImportError = z.infer<typeof importErrorSchema>

export const activateResultSchema = z.object({
  activated: z.number(),
  updated: z.number(),
  total: z.number(),
})
export type ActivateResult = z.infer<typeof activateResultSchema>

export const mappedFieldSchema = z.object({
  field: z.string(),
  label: z.string(),
  labelAr: z.string(),
  required: z.boolean(),
})
export type MappedField = z.infer<typeof mappedFieldSchema>

export const IMPORT_MODE_LABELS: Record<string, { en: string; ar: string }> = {
  insert: { en: 'Insert only (skip existing)', ar: 'إدراج فقط (تخطي الموجود)' },
  update: { en: 'Update only (skip new)', ar: 'تحديث فقط (تخطي الجديد)' },
  upsert: { en: 'Insert + update', ar: 'إدراج وتحديث' },
}

export const DUPLICATE_POLICY_LABELS: Record<string, { en: string; ar: string }> = {
  skip: { en: 'Skip duplicates', ar: 'تخطي المكرر' },
  update: { en: 'Update duplicates', ar: 'تحديث المكرر' },
  reject: { en: 'Reject duplicates', ar: 'رفض المكرر' },
}

export const SECTOR_LABELS: Record<string, { en: string; ar: string }> = {
  pharmacy: { en: 'Pharmacy', ar: 'صيدلية' },
  clinic: { en: 'Clinic', ar: 'عيادة' },
  hospital: { en: 'Hospital', ar: 'مستشفى' },
}

export const IMPORT_STATUS_LABELS: Record<string, { en: string; ar: string }> = {
  uploaded: { en: 'Uploaded', ar: 'تم الرفع' },
  validating: { en: 'Validating', ar: 'جارِ التحقق' },
  ready: { en: 'Ready to import', ar: 'جاهز للاستيراد' },
  queued: { en: 'Queued', ar: 'في الطابور' },
  processing: { en: 'Processing', ar: 'جارِ المعالجة' },
  paused: { en: 'Paused', ar: 'متوقف مؤقتاً' },
  completed: { en: 'Completed', ar: 'اكتمل' },
  completed_with_errors: { en: 'Completed with errors', ar: 'اكتمل مع أخطاء' },
  cancelled: { en: 'Cancelled', ar: 'ملغي' },
  failed: { en: 'Failed', ar: 'فشل' },
}
