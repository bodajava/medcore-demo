import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { z } from 'zod'
import { extractApiError } from '@/lib/api-error'
import { ApiContractError, LaravelEnvelopeSchema } from '@/lib/contracts/shared'
import {
  consultationMessageSchema,
  consultationNotesSchema,
  consultationSchema,
  consultationSignalSchema,
  waitingRoomEntrySchema,
  type Consultation,
  type ConsultationMessage,
  type ConsultationNotes,
  type ConsultationSignal,
} from '@/lib/contracts/telemedicine'

async function readEnvelope<T>(url: string, schema: z.ZodType<T>): Promise<T> {
  const response = await fetch(url)
  const json: unknown = await response.json().catch(() => null)
  if (!response.ok) throw new Error(extractApiError(json) ?? 'Request failed')
  const parsed = LaravelEnvelopeSchema(schema).safeParse(json)
  if (!parsed.success) throw new ApiContractError(`Invalid API response: ${url}`, parsed.error.issues)
  return parsed.data.data
}

async function postEnvelope<T>(url: string, schema: z.ZodType<T>, body?: unknown): Promise<T> {
  const response = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body ?? {}) })
  const json: unknown = await response.json().catch(() => null)
  if (!response.ok) throw new Error(extractApiError(json) ?? 'Request failed')
  const parsed = LaravelEnvelopeSchema(schema).safeParse(json)
  if (!parsed.success) throw new ApiContractError(`Invalid API response: ${url}`, parsed.error.issues)
  return parsed.data.data
}

async function putEnvelope<T>(url: string, schema: z.ZodType<T>, body?: unknown): Promise<T> {
  const response = await fetch(url, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body ?? {}) })
  const json: unknown = await response.json().catch(() => null)
  if (!response.ok) throw new Error(extractApiError(json) ?? 'Request failed')
  const parsed = LaravelEnvelopeSchema(schema).safeParse(json)
  if (!parsed.success) throw new ApiContractError(`Invalid API response: ${url}`, parsed.error.issues)
  return parsed.data.data
}

const telemedicineKeys = {
  waitingRoom: ['telemedicine', 'waiting-room'] as const,
  consultation: (uuid: string) => ['telemedicine', 'consultation', uuid] as const,
  patientConsultation: (appointmentUuid: string) => ['telemedicine', 'patient-consultation', appointmentUuid] as const,
  messages: (uuid: string) => ['telemedicine', 'messages', uuid] as const,
  signals: (uuid: string) => ['telemedicine', 'signals', uuid] as const,
  notes: (uuid: string) => ['telemedicine', 'notes', uuid] as const,
}

// ─── Doctor / staff side ────────────────────────────────────────────────────

export const useWaitingRoom = () => useQuery({
  queryKey: telemedicineKeys.waitingRoom,
  queryFn: () => readEnvelope('/api/telemedicine/consultations', z.array(waitingRoomEntrySchema)),
  refetchInterval: 15_000,
})

export function useStartConsultation() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (appointmentUuid: string) => postEnvelope(`/api/telemedicine/consultations/${appointmentUuid}/start`, consultationSchema),
    onSuccess: async () => client.invalidateQueries({ queryKey: telemedicineKeys.waitingRoom }),
  })
}

export function useEndConsultation() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (uuid: string) => postEnvelope(`/api/telemedicine/consultations/${uuid}/end`, consultationSchema),
    onSuccess: async () => client.invalidateQueries({ queryKey: telemedicineKeys.waitingRoom }),
  })
}

// ─── Shared polling primitives (messages / signals) ────────────────────────

function useMessages(basePath: string, uuid: string | null, enabled: boolean) {
  return useQuery({
    queryKey: telemedicineKeys.messages(uuid ?? 'none'),
    queryFn: () => readEnvelope(`${basePath}/${uuid}/messages`, z.array(consultationMessageSchema)),
    enabled: enabled && uuid !== null,
    refetchInterval: 3_000,
  })
}

function useSendMessage(basePath: string, uuid: string | null) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (body: string) => postEnvelope(`${basePath}/${uuid}/messages`, consultationMessageSchema, { body }),
    onSuccess: async (message: ConsultationMessage) => {
      client.setQueryData<ConsultationMessage[]>(telemedicineKeys.messages(uuid ?? 'none'), (current) =>
        current?.some((m) => m.id === message.id) ? current : [...(current ?? []), message])
    },
  })
}

function useSignals(basePath: string, uuid: string | null, enabled: boolean) {
  return useQuery({
    queryKey: telemedicineKeys.signals(uuid ?? 'none'),
    queryFn: () => readEnvelope(`${basePath}/${uuid}/signals`, z.array(consultationSignalSchema)),
    enabled: enabled && uuid !== null,
    refetchInterval: 1_500,
  })
}

function useSendSignal(basePath: string, uuid: string | null) {
  return useMutation({
    mutationFn: (payload: { type: ConsultationSignal['type']; payload: Record<string, unknown> }) =>
      postEnvelope(`${basePath}/${uuid}/signals`, consultationSignalSchema, payload),
  })
}

export const useConsultationMessages = (uuid: string | null, enabled: boolean) => useMessages('/api/telemedicine/consultations', uuid, enabled)
export const useSendConsultationMessage = (uuid: string | null) => useSendMessage('/api/telemedicine/consultations', uuid)
export const useConsultationSignals = (uuid: string | null, enabled: boolean) => useSignals('/api/telemedicine/consultations', uuid, enabled)
export const useSendConsultationSignal = (uuid: string | null) => useSendSignal('/api/telemedicine/consultations', uuid)

// ─── Clinical notes (SOAP) ──────────────────────────────────────────────────

export function useConsultationNotes(uuid: string | null, enabled: boolean) {
  return useQuery({
    queryKey: telemedicineKeys.notes(uuid ?? 'none'),
    queryFn: () => readEnvelope(`/api/telemedicine/consultations/${uuid}/notes`, consultationNotesSchema),
    enabled: enabled && uuid !== null,
  })
}

export function useSaveConsultationNotes(uuid: string | null) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (notes: Partial<ConsultationNotes>) =>
      putEnvelope(`/api/telemedicine/consultations/${uuid}/notes`, consultationNotesSchema, notes),
    onSuccess: async (saved) => {
      client.setQueryData<ConsultationNotes>(telemedicineKeys.notes(uuid ?? 'none'), saved)
      await client.invalidateQueries({ queryKey: telemedicineKeys.notes(uuid ?? 'none') })
    },
  })
}

// ─── Patient portal side ────────────────────────────────────────────────────

export const usePatientConsultation = (appointmentUuid: string | null, enabled: boolean) => useQuery({
  queryKey: telemedicineKeys.patientConsultation(appointmentUuid ?? 'none'),
  queryFn: () => readEnvelope(`/api/patient-portal/telemedicine/${appointmentUuid}`, consultationSchema),
  enabled: enabled && appointmentUuid !== null,
  refetchInterval: (query) => (query.state.data ? false : 5_000),
  retry: false,
})

export const usePatientConsultationMessages = (uuid: string | null, enabled: boolean) => useMessages('/api/patient-portal/telemedicine', uuid, enabled)
export const useSendPatientConsultationMessage = (uuid: string | null) => useSendMessage('/api/patient-portal/telemedicine', uuid)
export const usePatientConsultationSignals = (uuid: string | null, enabled: boolean) => useSignals('/api/patient-portal/telemedicine', uuid, enabled)
export const useSendPatientConsultationSignal = (uuid: string | null) => useSendSignal('/api/patient-portal/telemedicine', uuid)

export type { Consultation, ConsultationMessage, ConsultationNotes, ConsultationSignal }
