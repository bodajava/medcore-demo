import { describe, it, expect } from 'vitest'
import { z } from 'zod'
import { LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import {
  catalogItemSchema,
  catalogSectorsSchema,
  dryRunSummarySchema,
  importJobSchema,
  importProgressSchema,
  importErrorSchema,
  activateResultSchema,
  IMPORT_MODE_LABELS,
  DUPLICATE_POLICY_LABELS,
  SECTOR_LABELS,
  IMPORT_STATUS_LABELS,
} from '@/lib/contracts/medication-catalog'

const validCatalogItem = {
  id: 1,
  uuid: 'a5f66e40-76e9-4c39-9e83-03b5c7f9d012',
  source_name: null,
  source_code: 'SRC-001',
  registration_number: 'REG-2024-001',
  gtin: '06290000738876',
  barcode: null,
  sku: 'SKU-1',
  generic_name: 'Amoxicillin',
  brand_name: 'Amoxil',
  name_ar: 'أموكسيسيلين',
  scientific_name: null,
  active_ingredient: null,
  dosage_form: 'Capsule',
  strength_value: '500.000000',
  strength_unit: 'mg',
  route: 'Oral',
  package_size: '20',
  package_unit: 'Capsule',
  manufacturer: 'GSK',
  country_of_origin: null,
  atc_code: 'J01CA04',
  controlled_substance: false,
  requires_prescription: true,
  cold_chain: false,
  status: 'active',
  sectors: ['pharmacy', 'hospital'],
  created_at: '2026-08-02T10:00:00Z',
  updated_at: '2026-08-02T10:00:00Z',
}

describe('Medication Catalog contracts', () => {
  it('parses a valid catalog item envelope', () => {
    const json = {
      success: true,
      data: [validCatalogItem],
      error: null,
      meta: { requestId: 'req-1', timestamp: '2026-08-02T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(z.array(catalogItemSchema))
    expect(schema.safeParse(json).success).toBe(true)
  })

  it('rejects a catalog item missing required fields', () => {
    const json = {
      success: true,
      data: [{ id: 1, uuid: 'x' }],
      error: null,
      meta: {},
    }
    const schema = LaravelEnvelopeSchema(z.array(catalogItemSchema))
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(false)
  })

  it('rejects a catalog item with non-boolean controlled_substance', () => {
    const schema = catalogItemSchema.safeParse({ ...validCatalogItem, controlled_substance: 'yes' })
    expect(schema.success).toBe(false)
  })

  it('parses catalog sectors stats', () => {
    const schema = LaravelEnvelopeSchema(catalogSectorsSchema)
    const parsed = schema.safeParse({
      success: true,
      data: { pharmacy: 120, clinic: 34, hospital: 88, total: 242 },
      error: null,
      meta: { requestId: 'req-s', timestamp: '2026-08-02T12:00:00Z' },
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) expect(parsed.data.data.total).toBe(242)
  })

  it('parses a dry-run summary', () => {
    const parsed = dryRunSummarySchema.safeParse({
      total_rows: 1000,
      valid_rows: 980,
      invalid_rows: 20,
      new_rows: 800,
      update_rows: 150,
      skipped_rows: 10,
      duplicate_rows: 10,
      conflict_rows: 5,
      error_rows: 20,
      chunks: 5,
      duration_ms: 1234,
    })
    expect(parsed.success).toBe(true)
  })

  it('parses an import job envelope with dry-run summary', () => {
    const json = {
      success: true,
      data: {
        uuid: 'c92d0e42-9f9a-4a1c-a3d5-9c1e0d3a7b21',
        status: 'ready',
        original_filename: 'meds.csv',
        file_type: 'csv',
        file_size: 102400,
        file_checksum: 'abc123',
        import_mode: 'upsert',
        duplicate_policy: 'skip',
        total_rows: 100,
        processed_rows: 0,
        inserted_rows: 0,
        updated_rows: 0,
        skipped_rows: 0,
        duplicate_rows: 0,
        failed_rows: 0,
        error_count: 0,
        chunk_count: 1,
        current_chunk: 0,
        last_processed_row: 0,
        started_at: null,
        last_progress_at: null,
        completed_at: null,
        cancelled_at: null,
        failure_code: null,
        failure_reason: null,
        requested_by: { id: 1, name: 'Admin' },
        headers: ['generic_name', 'brand_name'],
        sample: [['Amoxicillin', 'Amoxil']],
        detected_columns: { generic_name: 'generic_name' },
        mapping: { generic_name: 'generic_name' },
        options: { mode: 'upsert' },
        dry_run: {
          total_rows: 100,
          valid_rows: 100,
          invalid_rows: 0,
          new_rows: 90,
          update_rows: 10,
          skipped_rows: 0,
          duplicate_rows: 0,
          conflict_rows: 0,
          error_rows: 0,
          chunks: 1,
          duration_ms: 200,
        },
        created_at: '2026-08-02T10:00:00Z',
      },
      error: null,
      meta: { requestId: 'req-2', timestamp: '2026-08-02T12:00:00Z' },
    }
    const schema = LaravelEnvelopeSchema(importJobSchema)
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      expect(parsed.data.data.dry_run?.new_rows).toBe(90)
      expect(parsed.data.data.requested_by.name).toBe('Admin')
    }
  })

  it('normalizes null counters on a fresh upload job', () => {
    const json = {
      success: true,
      data: {
        uuid: '405b0deb-4144-483d-8180-3cc4dd6a3e09',
        status: 'uploaded',
        original_filename: 'smoke-meds.csv',
        file_type: 'csv',
        file_size: 431,
        file_checksum: 'f34400ad',
        import_mode: null,
        duplicate_policy: null,
        total_rows: null,
        processed_rows: null,
        inserted_rows: null,
        updated_rows: null,
        skipped_rows: null,
        duplicate_rows: null,
        failed_rows: null,
        error_count: null,
        chunk_count: null,
        current_chunk: null,
        last_processed_row: null,
        started_at: null,
        last_progress_at: null,
        completed_at: null,
        cancelled_at: null,
        failure_code: null,
        failure_reason: null,
        requested_by: { id: 193, name: 'Local Admin' },
        headers: null,
        sample: null,
        detected_columns: null,
        mapping: null,
        options: null,
        dry_run: null,
        created_at: '2026-08-02T00:05:31+00:00',
      },
      error: null,
      meta: { requestId: 'req-u', timestamp: '2026-08-02T00:05:31Z' },
    }
    const schema = LaravelEnvelopeSchema(importJobSchema)
    const parsed = schema.safeParse(json)
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      expect(parsed.data.data.processed_rows).toBe(0)
      expect(parsed.data.data.inserted_rows).toBe(0)
      expect(parsed.data.data.error_count).toBe(0)
      expect(parsed.data.data.total_rows).toBeNull()
    }
  })

  it('rejects an import job with numeric error_count as string', () => {
    const schema = importJobSchema.safeParse({
      uuid: 'x',
      status: 'ready',
      original_filename: 'meds.csv',
      file_type: 'csv',
      file_size: 1,
      file_checksum: 'x',
      import_mode: null,
      duplicate_policy: null,
      total_rows: null,
      processed_rows: 0,
      inserted_rows: 0,
      updated_rows: 0,
      skipped_rows: 0,
      duplicate_rows: 0,
      failed_rows: 0,
      error_count: '5',
      chunk_count: 0,
      current_chunk: 0,
      last_processed_row: 0,
      started_at: null,
      last_progress_at: null,
      completed_at: null,
      cancelled_at: null,
      failure_code: null,
      failure_reason: null,
      requested_by: { id: null, name: null },
      headers: null,
      sample: null,
      detected_columns: null,
      mapping: null,
      options: null,
      dry_run: null,
      created_at: '2026-08-02T10:00:00Z',
    })
    expect(schema.success).toBe(false)
  })

  it('parses an import progress payload', () => {
    const parsed = importProgressSchema.safeParse({
      status: 'processing',
      percent: 42.5,
      processed_rows: 4200,
      total_rows: 10000,
      inserted_rows: 3900,
      updated_rows: 300,
      skipped_rows: 0,
      error_rows: 5,
      current_chunk: 3,
      total_chunks: 8,
      rows_per_second: 1500,
      started_at: '2026-08-02T10:00:00Z',
      last_progress_at: '2026-08-02T10:05:00Z',
      dry_run: null,
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) expect(parsed.data.percent).toBe(42.5)
  })

  it('parses an import error row', () => {
    const schema = LaravelEnvelopeSchema(z.array(importErrorSchema))
    const parsed = schema.safeParse({
      success: true,
      data: [
        {
          id: 1,
          import_job_id: 1,
          row_number: 42,
          column_name: 'gtin',
          error_code: 'INVALID_GTIN',
          error_message: 'GTIN failed checksum validation',
          row_fingerprint: 'sha256:abc',
          raw_value_preview: '1234',
          created_at: '2026-08-02T10:00:00Z',
          updated_at: '2026-08-02T10:00:00Z',
        },
      ],
      error: null,
      meta: { requestId: 'req-e', timestamp: '2026-08-02T12:00:00Z' },
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) expect(parsed.data.data[0]!.error_code).toBe('INVALID_GTIN')
  })

  it('parses an activation result', () => {
    const schema = LaravelEnvelopeSchema(activateResultSchema)
    const parsed = schema.safeParse({
      success: true,
      data: { activated: 3, updated: 1, total: 4 },
      error: null,
      meta: { requestId: 'req-a', timestamp: '2026-08-02T12:00:00Z' },
    })
    expect(parsed.success).toBe(true)
    if (parsed.success) {
      expect(parsed.data.data.activated).toBe(3)
      expect(parsed.data.data.total).toBe(4)
    }
  })

  it('label maps cover every expected key with bilingual values', () => {
    expect(IMPORT_MODE_LABELS.insert!.en).toBe('Insert only (skip existing)')
    expect(IMPORT_MODE_LABELS.update!.en).toBe('Update only (skip new)')
    expect(IMPORT_MODE_LABELS.upsert!.en).toBe('Insert + update')
    expect(Object.values(IMPORT_MODE_LABELS).every((v) => v.en && v.ar)).toBe(true)

    expect(DUPLICATE_POLICY_LABELS.skip!.en).toBe('Skip duplicates')
    expect(DUPLICATE_POLICY_LABELS.update!.en).toBe('Update duplicates')
    expect(DUPLICATE_POLICY_LABELS.reject!.en).toBe('Reject duplicates')
    expect(Object.values(DUPLICATE_POLICY_LABELS).every((v) => v.en && v.ar)).toBe(true)

    expect(SECTOR_LABELS.pharmacy!.en).toBe('Pharmacy')
    expect(SECTOR_LABELS.clinic!.en).toBe('Clinic')
    expect(SECTOR_LABELS.hospital!.en).toBe('Hospital')
    expect(Object.values(SECTOR_LABELS).every((v) => v.en && v.ar)).toBe(true)

    expect(IMPORT_STATUS_LABELS.processing!.en).toBe('Processing')
    expect(IMPORT_STATUS_LABELS.completed_with_errors!.en).toBe('Completed with errors')
    expect(Object.values(IMPORT_STATUS_LABELS).every((v) => v.en && v.ar)).toBe(true)
  })
})
