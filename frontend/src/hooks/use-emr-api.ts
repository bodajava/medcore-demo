import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { z } from 'zod'
import { LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import {
  encounterSchema,
  encounterDiagnosisSchema,
  encounterProcedureSchema,
  encounterVitalSchema,
  patientAllergySchema,
  patientChronicConditionSchema,
  timelineItemSchema,
  type AmendEncounterPayload,
  type Encounter,
  type EncounterDiagnosis,
  type EncounterProcedure,
  type EncounterVital,
  type PatientAllergy,
  type PatientChronicCondition,
  type StoreAllergyPayload,
  type StoreConditionPayload,
  type StoreDiagnosisPayload,
  type StoreEncounterPayload,
  type StoreProcedurePayload,
  type StoreVitalPayload,
  type TimelineItem,
  type UpdateAllergyPayload,
  type UpdateConditionPayload,
  type UpdateEncounterPayload,
} from '@/lib/contracts/emr'
import { laravelErrorFrom, extractApiError } from '@/lib/api-error'
import { invalidateQuery } from '@/lib/query-keys'

export const emrKeys = {
  encounters: ['emr', 'encounters'] as const,
  encounterDetail: (uuid: string) => ['emr', 'encounters', uuid] as const,
  allergies: (patientUuid: string) => ['emr', 'allergies', patientUuid] as const,
  conditions: (patientUuid: string) => ['emr', 'conditions', patientUuid] as const,
  timeline: (patientUuid: string) => ['emr', 'timeline', patientUuid] as const,
}

function decodeEnvelope<T>(json: unknown, schema: z.ZodType<{ data: T }>, fallback: string): T {
  const parsed = schema.safeParse(json)
  if (!parsed.success) {
    throw new Error(extractApiError(json) ?? fallback)
  }
  return parsed.data.data
}

async function request<T>(
  url: string,
  schema: z.ZodType<{ data: T }>,
  fallback: string,
  init?: RequestInit,
): Promise<T> {
  const res = await fetch(url, init)
  const json = await res.json()
  if (!res.ok) throw laravelErrorFrom(json, res.status)
  return decodeEnvelope(json, schema, fallback)
}

function jsonInit(method: string, body: unknown): RequestInit {
  return {
    method,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  }
}

function invalidateEmr(qc: ReturnType<typeof useQueryClient>, patientUuid?: string, encounterUuid?: string): void {
  invalidateQuery(qc, emrKeys.encounters)
  if (encounterUuid !== undefined) invalidateQuery(qc, emrKeys.encounterDetail(encounterUuid))
  if (patientUuid !== undefined) {
    invalidateQuery(qc, emrKeys.allergies(patientUuid))
    invalidateQuery(qc, emrKeys.conditions(patientUuid))
    invalidateQuery(qc, emrKeys.timeline(patientUuid))
  }
}

// ─── Encounters ──────────────────────────────────────────────────────────────

export interface EncounterPage {
  items: Encounter[]
  total: number
}

export function useEncounters(filters: { patient_uuid?: string; status?: string; type?: string } = {}) {
  return useQuery({
    queryKey: ['emr', 'encounters', 'list', filters],
    queryFn: async () => {
      const params = new URLSearchParams()
      if (filters.patient_uuid) params.set('patient_uuid', filters.patient_uuid)
      if (filters.status) params.set('status', filters.status)
      if (filters.type) params.set('type', filters.type)
      const res = await fetch(`/api/encounters${params.toString() ? `?${params}` : ''}`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      const envelope = LaravelEnvelopeSchema(encounterSchema.array())
      const parsed = envelope.safeParse(json)
      if (!parsed.success) throw new Error(extractApiError(json) ?? 'Invalid encounters response')
      const meta = json?.meta as { pagination?: { total?: number } } | undefined
      return { items: parsed.data.data, total: meta?.pagination?.total ?? parsed.data.data.length } satisfies EncounterPage
    },
    staleTime: 15 * 1000,
  })
}

export function useEncounter(uuid: string | null) {
  return useQuery({
    queryKey: emrKeys.encounterDetail(uuid ?? ''),
    queryFn: async () => {
      const res = await fetch(`/api/encounters/${uuid}`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return decodeEnvelope(json, LaravelEnvelopeSchema(encounterSchema), 'Invalid encounter response')
    },
    enabled: uuid !== null,
  })
}

export function useCreateEncounter(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (payload: StoreEncounterPayload) =>
      request('/api/encounters', LaravelEnvelopeSchema(encounterSchema), 'Invalid encounter response', jsonInit('POST', payload)),
    onSuccess: () => {
      invalidateEmr(qc, patientUuid)
      toast.success('Encounter created')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useUpdateEncounter(uuid: string, patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (payload: UpdateEncounterPayload) =>
      request(`/api/encounters/${uuid}`, LaravelEnvelopeSchema(encounterSchema), 'Invalid encounter response', jsonInit('PUT', payload)),
    onSuccess: () => {
      invalidateEmr(qc, patientUuid, uuid)
      toast.success('Encounter updated')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useSignEncounter(uuid: string, patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: () => request(`/api/encounters/${uuid}/sign`, LaravelEnvelopeSchema(encounterSchema), 'Invalid encounter response', { method: 'POST' }),
    onSuccess: () => {
      invalidateEmr(qc, patientUuid, uuid)
      toast.success('Encounter signed')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useAmendEncounter(uuid: string, patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (payload: AmendEncounterPayload) =>
      request(`/api/encounters/${uuid}/amend`, LaravelEnvelopeSchema(encounterSchema), 'Invalid amendment response', jsonInit('POST', payload)),
    onSuccess: () => {
      invalidateEmr(qc, patientUuid)
      toast.success('Amendment created')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useCancelEncounter(uuid: string, patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (reason: string) =>
      request(`/api/encounters/${uuid}/cancel`, LaravelEnvelopeSchema(encounterSchema), 'Invalid cancel response', jsonInit('POST', { reason })),
    onSuccess: () => {
      invalidateEmr(qc, patientUuid, uuid)
      toast.success('Encounter cancelled')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useRecordVitals(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ uuid, ...payload }: StoreVitalPayload & { uuid: string }) =>
      request(`/api/encounters/${uuid}/vitals`, LaravelEnvelopeSchema(encounterVitalSchema), 'Invalid vital response', jsonInit('POST', payload)),
    onSuccess: (_data, variables) => {
      invalidateEmr(qc, patientUuid, variables.uuid)
      toast.success('Vitals recorded')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useRecordDiagnoses(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ uuid, diagnoses }: { uuid: string; diagnoses: StoreDiagnosisPayload[] }) =>
      request(
        `/api/encounters/${uuid}/diagnoses`,
        LaravelEnvelopeSchema(encounterDiagnosisSchema.array()),
        'Invalid diagnoses response',
        jsonInit('POST', { diagnoses }),
      ),
    onSuccess: (_data, variables) => {
      invalidateEmr(qc, patientUuid, variables.uuid)
      toast.success('Diagnoses saved')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useRecordProcedures(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ uuid, procedures }: { uuid: string; procedures: StoreProcedurePayload[] }) =>
      request(
        `/api/encounters/${uuid}/procedures`,
        LaravelEnvelopeSchema(encounterProcedureSchema.array()),
        'Invalid procedures response',
        jsonInit('POST', { procedures }),
      ),
    onSuccess: (_data, variables) => {
      invalidateEmr(qc, patientUuid, variables.uuid)
      toast.success('Procedures saved')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

// ─── Allergies ───────────────────────────────────────────────────────────────

export function usePatientAllergies(patientUuid: string) {
  return useQuery({
    queryKey: emrKeys.allergies(patientUuid),
    queryFn: async () => {
      const res = await fetch(`/api/patients/${patientUuid}/allergies`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return decodeEnvelope(json, LaravelEnvelopeSchema(patientAllergySchema.array()), 'Invalid allergies response')
    },
    staleTime: 15 * 1000,
  })
}

export function useRecordAllergy(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (payload: StoreAllergyPayload) =>
      request(
        `/api/patients/${patientUuid}/allergies`,
        LaravelEnvelopeSchema(patientAllergySchema),
        'Invalid allergy response',
        jsonInit('POST', payload),
      ),
    onSuccess: () => {
      invalidateQuery(qc, emrKeys.allergies(patientUuid))
      invalidateQuery(qc, emrKeys.timeline(patientUuid))
      toast.success('Allergy recorded')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useUpdateAllergy(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ id, ...payload }: UpdateAllergyPayload & { id: number }) =>
      request(
        `/api/patients/${patientUuid}/allergies/${id}`,
        LaravelEnvelopeSchema(patientAllergySchema),
        'Invalid allergy response',
        jsonInit('PUT', payload),
      ),
    onSuccess: () => {
      invalidateQuery(qc, emrKeys.allergies(patientUuid))
      invalidateQuery(qc, emrKeys.timeline(patientUuid))
      toast.success('Allergy updated')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

// ─── Chronic conditions ──────────────────────────────────────────────────────

export function usePatientConditions(patientUuid: string) {
  return useQuery({
    queryKey: emrKeys.conditions(patientUuid),
    queryFn: async () => {
      const res = await fetch(`/api/patients/${patientUuid}/conditions`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return decodeEnvelope(json, LaravelEnvelopeSchema(patientChronicConditionSchema.array()), 'Invalid conditions response')
    },
    staleTime: 15 * 1000,
  })
}

export function useRecordCondition(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (payload: StoreConditionPayload) =>
      request(
        `/api/patients/${patientUuid}/conditions`,
        LaravelEnvelopeSchema(patientChronicConditionSchema),
        'Invalid condition response',
        jsonInit('POST', payload),
      ),
    onSuccess: () => {
      invalidateQuery(qc, emrKeys.conditions(patientUuid))
      invalidateQuery(qc, emrKeys.timeline(patientUuid))
      toast.success('Condition recorded')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

export function useUpdateCondition(patientUuid: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ id, ...payload }: UpdateConditionPayload & { id: number }) =>
      request(
        `/api/patients/${patientUuid}/conditions/${id}`,
        LaravelEnvelopeSchema(patientChronicConditionSchema),
        'Invalid condition response',
        jsonInit('PUT', payload),
      ),
    onSuccess: () => {
      invalidateQuery(qc, emrKeys.conditions(patientUuid))
      invalidateQuery(qc, emrKeys.timeline(patientUuid))
      toast.success('Condition updated')
    },
    onError: (err: Error) => toast.error(err.message),
  })
}

// ─── Timeline ────────────────────────────────────────────────────────────────

export function usePatientTimeline(patientUuid: string) {
  return useQuery({
    queryKey: emrKeys.timeline(patientUuid),
    queryFn: async () => {
      const res = await fetch(`/api/patients/${patientUuid}/timeline?limit=100`)
      const json = await res.json()
      if (!res.ok) throw laravelErrorFrom(json, res.status)
      return decodeEnvelope(json, LaravelEnvelopeSchema(timelineItemSchema.array()), 'Invalid timeline response')
    },
    staleTime: 15 * 1000,
  })
}

export type { Encounter, EncounterVital, EncounterDiagnosis, EncounterProcedure, PatientAllergy, PatientChronicCondition, TimelineItem }
