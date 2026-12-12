import { useQuery, useMutation } from '@tanstack/react-query'
import { LaravelEnvelopeSchema, ApiContractError } from '@/lib/contracts/shared'
import {
  WardSchema,
  RoomSchema,
  BedSchema,
  AdmissionSchema,
  NursingVitalSchema,
  NursingNoteSchema,
  CarePlanSchema,
  RoomMaintenanceRequestSchema,
} from '@/lib/contracts/rooms-nursing'
import {
  admitPatientRequest,
  assignBedRequest,
  transferPatientRequest,
  dischargePatientRequest,
  recordVitalsRequest,
  createNursingNoteRequest,
  createCarePlanRequest,
  completeCarePlanRequest,
  createMaintenanceRequest,
  startMaintenanceRequest,
  completeMaintenanceRequest,
  type AssignBedVariables,
  type DischargeVariables,
  type RecordVitalsVariables,
  type CreateNursingNoteVariables,
  type CreateCarePlanVariables,
  type CompleteCarePlanVariables,
  type CompleteMaintenanceVariables,
  type MaintenanceUuidVariables,
} from '@/lib/rooms-nursing-api'
import {
  invalidateAdmissionWorkflow,
  invalidateVitals,
  invalidateNursingNotes,
  invalidateCarePlans,
  invalidateMaintenance,
} from '@/lib/query-keys'
import { z } from 'zod'
import { useQueryClient } from '@tanstack/react-query'

export function useWards(params?: { status?: string }) {
  return useQuery({
    queryKey: ['wards', params],
    queryFn: async () => {
      const sp = new URLSearchParams()
      if (params?.status) sp.set('status', params.status)
      const res = await fetch(`/api/wards?${sp.toString()}`)
      if (!res.ok) throw new Error('Failed to fetch wards')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(WardSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid wards response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useRooms(params?: { ward_id?: number; status?: string; room_type?: string }) {
  return useQuery({
    queryKey: ['rooms', params],
    queryFn: async () => {
      const sp = new URLSearchParams()
      if (params?.ward_id) sp.set('ward_id', String(params.ward_id))
      if (params?.status) sp.set('status', params.status)
      if (params?.room_type) sp.set('room_type', params.room_type)
      const res = await fetch(`/api/rooms?${sp.toString()}`)
      if (!res.ok) throw new Error('Failed to fetch rooms')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(RoomSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid rooms response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useBeds(params?: { room_id?: number; status?: string }) {
  return useQuery({
    queryKey: ['beds', params],
    queryFn: async () => {
      const sp = new URLSearchParams()
      if (params?.room_id) sp.set('room_id', String(params.room_id))
      if (params?.status) sp.set('status', params.status)
      const res = await fetch(`/api/beds?${sp.toString()}`)
      if (!res.ok) throw new Error('Failed to fetch beds')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(BedSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid beds response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useAdmissions(params?: { status?: string; patient_id?: number }) {
  return useQuery({
    queryKey: ['admissions', params],
    queryFn: async () => {
      const sp = new URLSearchParams()
      if (params?.status) sp.set('status', params.status)
      if (params?.patient_id) sp.set('patient_id', String(params.patient_id))
      const res = await fetch(`/api/admissions?${sp.toString()}`)
      if (!res.ok) throw new Error('Failed to fetch admissions')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(AdmissionSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid admissions response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useAdmitPatient() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: admitPatientRequest,
    onSuccess: () => {
      invalidateAdmissionWorkflow(queryClient)
    },
  })
}

export function useAssignBed() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: AssignBedVariables) => assignBedRequest(variables),
    onSuccess: () => {
      invalidateAdmissionWorkflow(queryClient)
    },
  })
}

export function useTransferPatient() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: AssignBedVariables) => transferPatientRequest(variables),
    onSuccess: () => {
      invalidateAdmissionWorkflow(queryClient)
    },
  })
}

export function useDischargePatient() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: DischargeVariables) => dischargePatientRequest(variables),
    onSuccess: () => {
      invalidateAdmissionWorkflow(queryClient)
    },
  })
}

export function useVitals(admissionUuid?: string) {
  return useQuery({
    queryKey: ['vitals', admissionUuid],
    enabled: !!admissionUuid,
    queryFn: async () => {
      const res = await fetch(`/api/admissions/${admissionUuid}/vitals`)
      if (!res.ok) throw new Error('Failed to fetch vitals')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(NursingVitalSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid vitals response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useRecordVitals() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: RecordVitalsVariables) => recordVitalsRequest(variables),
    onSuccess: (_data, variables) => {
      invalidateVitals(queryClient, variables.admissionUuid)
    },
  })
}

export function useNursingNotes(admissionUuid?: string) {
  return useQuery({
    queryKey: ['nursing-notes', admissionUuid],
    enabled: !!admissionUuid,
    queryFn: async () => {
      const res = await fetch(`/api/admissions/${admissionUuid}/nursing-notes`)
      if (!res.ok) throw new Error('Failed to fetch nursing notes')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(NursingNoteSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid notes response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useCreateNursingNote() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: CreateNursingNoteVariables) => createNursingNoteRequest(variables),
    onSuccess: (_data, variables) => {
      invalidateNursingNotes(queryClient, variables.admissionUuid)
    },
  })
}

export function useCarePlans(admissionUuid?: string) {
  return useQuery({
    queryKey: ['care-plans', admissionUuid],
    enabled: !!admissionUuid,
    queryFn: async () => {
      const res = await fetch(`/api/admissions/${admissionUuid}/care-plans`)
      if (!res.ok) throw new Error('Failed to fetch care plans')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(CarePlanSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid care plans response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useCreateCarePlan() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: CreateCarePlanVariables) => createCarePlanRequest(variables),
    onSuccess: (_data, variables) => {
      invalidateCarePlans(queryClient, variables.admissionUuid)
    },
  })
}

export function useCompleteCarePlan() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: CompleteCarePlanVariables) => completeCarePlanRequest(variables),
    onSuccess: () => {
      invalidateCarePlans(queryClient)
    },
  })
}

export function useMaintenanceRequests(params?: { status?: string }) {
  return useQuery({
    queryKey: ['maintenance-requests', params],
    queryFn: async () => {
      const sp = new URLSearchParams()
      if (params?.status) sp.set('status', params.status)
      const res = await fetch(`/api/maintenance-requests?${sp.toString()}`)
      if (!res.ok) throw new Error('Failed to fetch maintenance requests')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(z.array(RoomMaintenanceRequestSchema))
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid maintenance requests response', parsed.error.issues)
      }
      return parsed.data.data
    },
  })
}

export function useCreateMaintenanceRequest() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: createMaintenanceRequest,
    onSuccess: () => {
      invalidateMaintenance(queryClient)
    },
  })
}

export function useStartMaintenance() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: MaintenanceUuidVariables) => startMaintenanceRequest(variables),
    onSuccess: () => {
      invalidateMaintenance(queryClient)
    },
  })
}

export function useCompleteMaintenance() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: CompleteMaintenanceVariables) => completeMaintenanceRequest(variables),
    onSuccess: () => {
      invalidateMaintenance(queryClient)
    },
  })
}
