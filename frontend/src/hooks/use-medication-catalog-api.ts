import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import {
  catalogItemSchema,
  catalogSectorsSchema,
  importErrorSchema,
  importJobSchema,
  importProgressSchema,
  activateResultSchema,
  type CatalogItem,
  type ImportJob,
  type ImportProgress,
} from '@/lib/contracts/medication-catalog'
import {
  medicationCatalogKeys,
  invalidateCatalog,
  invalidateImportJob,
} from '@/lib/query-keys'
import { laravelErrorFrom, extractApiError } from '@/lib/api-error'
import { z } from 'zod'

// ─── Catalog ────────────────────────────────────────────────────────────────

interface CatalogPage {
  items: CatalogItem[]
  total: number
}

export function useCatalogItems(filters: { search?: string | undefined; sector?: string | undefined; status?: string | undefined; controlled?: string | undefined } = {}) {
  return useQuery({
    queryKey: ['pharmacy', 'catalog', 'list', filters],
    queryFn: async () => {
      const params = new URLSearchParams()
      if (filters.search) params.set('search', filters.search)
      if (filters.sector) params.set('sector', filters.sector)
      if (filters.status) params.set('status', filters.status)
      if (filters.controlled) params.set('controlled', filters.controlled)
      const res = await fetch(`/api/pharmacy/catalog${params.toString() ? `?${params}` : ''}`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      const envelope = LaravelEnvelopeSchema(z.array(catalogItemSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new Error(extractApiError(json) ?? 'Invalid catalog response')
      }
      const meta = json?.meta as { pagination?: { total?: number } } | undefined
      return { items: parsed.data.data, total: meta?.pagination?.total ?? parsed.data.data.length } satisfies CatalogPage
    },
    staleTime: 15 * 1000,
  })
}

export function useCatalogSectors() {
  return useQuery({
    queryKey: medicationCatalogKeys.sectors,
    queryFn: async () => {
      const res = await fetch('/api/pharmacy/catalog/sectors')
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      const envelope = LaravelEnvelopeSchema(catalogSectorsSchema)
      const parsed = envelope.safeParse(json)
      if (!parsed.success) throw new Error('Invalid sectors response')
      return parsed.data.data
    },
    staleTime: 30 * 1000,
  })
}

export function useActivateCatalogItems() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { catalog_ids: number[]; sectors?: string[]; status?: string; reorder_level?: number }) => {
      const res = await fetch('/api/pharmacy/catalog', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      const envelope = LaravelEnvelopeSchema(activateResultSchema)
      const parsed = envelope.safeParse(json)
      if (!parsed.success) throw new Error('Invalid activation response')
      return parsed.data.data
    },
    onSuccess: (data) => {
      invalidateCatalog(qc)
      toast.success(`Activated ${data.activated} medication(s)`)
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useUpdateCatalogSectors(itemId: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (sectors: string[]) => {
      const res = await fetch(`/api/pharmacy/catalog/${itemId}/sectors`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ sectors }),
      })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return json
    },
    onSuccess: () => {
      invalidateCatalog(qc)
      toast.success('Sectors updated')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

// ─── Imports ────────────────────────────────────────────────────────────────

function decodeImportJob(json: unknown): ImportJob {
  const envelope = LaravelEnvelopeSchema(importJobSchema)
  const parsed = envelope.safeParse(json)
  if (!parsed.success) {
    throw new Error(extractApiError(json) ?? 'Invalid import job response')
  }
  return parsed.data.data
}

export function useImportJobs() {
  return useQuery({
    queryKey: medicationCatalogKeys.imports,
    queryFn: async () => {
      const res = await fetch('/api/pharmacy/medication-imports')
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      const envelope = LaravelEnvelopeSchema(z.array(importJobSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) throw new Error('Invalid import jobs response')
      return parsed.data.data
    },
    staleTime: 10 * 1000,
    refetchInterval: 5000,
  })
}

export function useImportJob(uuid: string | null, pollMs = 2000) {
  return useQuery({
    queryKey: medicationCatalogKeys.importDetail(uuid ?? ''),
    queryFn: async () => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return decodeImportJob(json)
    },
    enabled: uuid !== null,
    refetchInterval: (query) => {
      const job = query.state.data
      const active = job !== undefined && ['uploaded', 'validating', 'queued', 'processing'].includes(job.status)
      return active ? pollMs : false
    },
  })
}

export function useImportProgress(uuid: string | null, pollMs = 2000) {
  return useQuery({
    queryKey: medicationCatalogKeys.importProgress(uuid ?? ''),
    queryFn: async (): Promise<ImportProgress> => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/progress`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      const envelope = LaravelEnvelopeSchema(importProgressSchema)
      const parsed = envelope.safeParse(json)
      if (!parsed.success) throw new Error('Invalid progress response')
      return parsed.data.data
    },
    enabled: uuid !== null,
    refetchInterval: (query) => {
      const progress = query.state.data
      const active = progress !== undefined && ['queued', 'processing', 'validating'].includes(progress.status)
      return active ? pollMs : false
    },
  })
}

export function useImportErrors(uuid: string | null) {
  return useQuery({
    queryKey: medicationCatalogKeys.importErrors(uuid ?? ''),
    queryFn: async () => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/errors?per_page=500`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      const envelope = LaravelEnvelopeSchema(z.array(importErrorSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) throw new Error('Invalid errors response')
      return parsed.data.data
    },
    enabled: uuid !== null,
  })
}

export function useUploadImportFile() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (file: File): Promise<ImportJob> => {
      const formData = new FormData()
      formData.append('file', file)
      const res = await fetch('/api/pharmacy/medication-imports', {
        method: 'POST',
        body: formData,
      })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return decodeImportJob(json)
    },
    onSuccess: (job) => {
      invalidateImportJob(qc, job.uuid)
      toast.success('File uploaded — validation started')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export interface ImportMappingPayload {
  mapping: Record<string, string>
  mode: 'insert' | 'update' | 'upsert'
  duplicate_policy: 'skip' | 'update' | 'reject'
  sectors?: string[]
  row_start?: number
  delimiter?: string
  encoding?: string
  defaults?: Record<string, string | number | boolean>
}

export function useSaveImportMapping(uuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: ImportMappingPayload) => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/mapping`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return decodeImportJob(json)
    },
    onSuccess: (job) => invalidateImportJob(qc, job.uuid),
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useDryRunImport(uuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/dry-run`, { method: 'POST' })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return json
    },
    onSuccess: () => invalidateImportJob(qc, uuid),
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useConfirmImport(uuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/confirm`, { method: 'POST' })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return json
    },
    onSuccess: () => {
      invalidateImportJob(qc, uuid)
      invalidateCatalog(qc)
      toast.success('Import confirmed')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function usePauseImport(uuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/pause`, { method: 'POST' })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return json
    },
    onSuccess: () => invalidateImportJob(qc, uuid),
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useResumeImport(uuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/resume`, { method: 'POST' })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return json
    },
    onSuccess: () => invalidateImportJob(qc, uuid),
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useCancelImport(uuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () => {
      const res = await fetch(`/api/pharmacy/medication-imports/${uuid}/cancel`, { method: 'POST' })
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return json
    },
    onSuccess: () => {
      invalidateImportJob(qc, uuid)
      toast.success('Import cancelled')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function downloadImportErrors(uuid: string): void {
  const url = `/api/pharmacy/medication-imports/${uuid}/errors/download`
  const anchor = document.createElement('a')
  anchor.href = url
  anchor.download = `medication-import-errors-${uuid}.csv`
  document.body.appendChild(anchor)
  anchor.click()
  anchor.remove()
}
