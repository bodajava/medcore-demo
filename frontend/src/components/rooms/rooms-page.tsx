'use client'

import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, fmtCurrency, fmtDate, type TranslationKey } from '@/lib/i18n'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area'
import { Progress } from '@/components/ui/progress'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import {
  Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter, DialogDescription
} from '@/components/ui/dialog'
import {
  BedDouble, DoorOpen, Wrench, Sparkles, Building2, Plus, Search, LayoutGrid, List,
  ChevronRight, Activity, ThermometerSun, Users, Clock, CheckCircle2, AlertTriangle,
  CalendarDays, Stethoscope, ArrowRight, ArrowLeft, Filter, MapPin, BedSingle,
  Hammer, Droplets, Eye, ArrowRightLeft, LogOut, type LucideIcon
} from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'
import { useState, useMemo } from 'react'

import {
  useWards, useRooms, useBeds, useAdmissions, useMaintenanceRequests,
  useAdmitPatient, useAssignBed, useTransferPatient, useDischargePatient,
  useCreateMaintenanceRequest, useStartMaintenance, useCompleteMaintenance
} from '@/hooks/use-rooms-nursing-api'
import { usePatients } from '@/hooks/use-api'
import {
  buildAdmitPayload,
  buildAssignBedPayload,
  buildTransferPayload,
  buildDischargePayload,
  buildMaintenancePayload,
} from '@/lib/rooms-nursing-forms'
import { toast } from 'sonner'

type BedStatus = 'available' | 'occupied' | 'maintenance' | 'cleaning' | 'blocked'
type RoomType = 'ipd' | 'icu' | 'operation' | 'recovery' | 'emergency' | 'consultation'
type MaintStatus = 'completed' | 'in-progress' | 'scheduled' | 'requested'

interface Bed {
  id: string
  rawId: number
  bedNumber: string
  status: BedStatus
  patientName?: string | undefined
  patientInitials?: string | undefined
  admissionDate?: string | undefined
  admissionUuid?: string | undefined
  roomName?: string | undefined
}

interface RoomData {
  id: string
  rawId: number
  name: string
  type: RoomType
  floor: number
  rate: number
  beds: Bed[]
}

interface AdmittedPatient {
  id: string
  admissionUuid: string
  name: string
  initials: string
  roomName: string
  bedNumber: string
  bedRawId?: number | undefined
  doctor: string
  admitDate: string
  expectedDischarge: string
  condition: 'stable' | 'critical' | 'improving'
}

interface MaintenanceEntry {
  id: string
  uuid: string
  roomName: string
  description: string
  status: MaintStatus
  requestedBy: string
  date: string
  completedDate?: string | undefined
}

// ─── Helper Functions ────────────────────────────────────────────────────────

function getBedStatusColor(status: BedStatus): string {
  switch (status) {
    case 'available': return 'bg-emerald-500'
    case 'occupied': return 'bg-amber-500'
    case 'maintenance': return 'bg-rose-500'
    case 'cleaning': return 'bg-blue-500'
    default: return 'bg-gray-400'
  }
}

function getBedStatusBg(status: BedStatus): string {
  switch (status) {
    case 'available': return 'bg-emerald-50 border-emerald-200 hover:border-emerald-400 dark:bg-emerald-950/30 dark:border-emerald-800'
    case 'occupied': return 'bg-amber-50 border-amber-200 hover:border-amber-400 dark:bg-amber-950/30 dark:border-amber-800'
    case 'maintenance': return 'bg-rose-50 border-rose-200 hover:border-rose-400 dark:bg-rose-950/30 dark:border-rose-800'
    case 'cleaning': return 'bg-blue-50 border-blue-200 hover:border-blue-400 dark:bg-blue-950/30 dark:border-blue-800'
    default: return 'bg-gray-50 border-gray-200 dark:bg-gray-900'
  }
}

function getBedStatusTextColor(status: BedStatus): string {
  switch (status) {
    case 'available': return 'text-emerald-700 dark:text-emerald-400'
    case 'occupied': return 'text-amber-700 dark:text-amber-400'
    case 'maintenance': return 'text-rose-700 dark:text-rose-400'
    case 'cleaning': return 'text-blue-700 dark:text-blue-400'
    default: return 'text-gray-600'
  }
}

function statusKey(raw: string): TranslationKey {
  const map: Record<string, TranslationKey> = {
    available: 'dashboard.bedStatus.available',
    occupied: 'dashboard.bedStatus.occupied',
    maintenance: 'dashboard.bedStatus.maintenance',
    cleaning: 'rooms.bedStatus.cleaning',
    blocked: 'rooms.bedStatus.blocked',
    completed: 'status.completed',
    'in-progress': 'status.inProgress',
    scheduled: 'status.scheduled',
    requested: 'rooms.maintStatus.requested',
    stable: 'rooms.condition.stable',
    critical: 'status.critical',
    improving: 'rooms.condition.improving',
    active: 'status.active',
    overdue: 'status.overdue',
  }
  return map[raw] || 'common.status'
}

function getTypeLabel(type: RoomType): { labelKey: TranslationKey; color: string } {
  const map: Record<RoomType, { labelKey: TranslationKey; color: string }> = {
    ipd: { labelKey: 'rooms.type.ipd', color: 'bg-[#038387]/10 text-[#038387] border-[#038387]/20' },
    icu: { labelKey: 'rooms.type.icu', color: 'bg-rose-500/10 text-rose-600 border-rose-200' },
    operation: { labelKey: 'rooms.type.operation', color: 'bg-violet-500/10 text-violet-600 border-violet-200' },
    recovery: { labelKey: 'rooms.type.recovery', color: 'bg-cyan-500/10 text-cyan-600 border-cyan-200' },
    consultation: { labelKey: 'rooms.type.consultation', color: 'bg-emerald-500/10 text-emerald-600 border-emerald-200' },
    emergency: { labelKey: 'rooms.type.emergency', color: 'bg-amber-500/10 text-amber-600 border-amber-200' },
  }
  return map[type] || { labelKey: 'common.status', color: 'bg-gray-100 text-gray-600' }
}

function getConditionColor(condition: string) {
  switch (condition) {
    case 'stable': return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400'
    case 'critical': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400'
    case 'improving': return 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-400'
    default: return 'bg-gray-100 text-gray-600'
  }
}

function getMaintStatusInfo(status: MaintStatus): { color: string; icon: typeof CheckCircle2 } {
  const map: Record<MaintStatus, { color: string; icon: typeof CheckCircle2 }> = {
    completed: { color: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400', icon: CheckCircle2 },
    'in-progress': { color: 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400', icon: Clock },
    scheduled: { color: 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-400', icon: CalendarDays },
    requested: { color: 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-400', icon: Clock },
  }
  return map[status] || { color: 'bg-gray-100 text-gray-600', icon: AlertTriangle }
}

function getHeatColor(percent: number): string {
  if (percent >= 90) return 'bg-rose-500 text-white'
  if (percent >= 75) return 'bg-amber-500 text-white'
  if (percent >= 50) return 'bg-[#038387] text-white'
  if (percent >= 25) return 'bg-[#038387]/40 text-[#038387] dark:text-emerald-300'
  return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400'
}

function calcFloorOccupancy(rooms: RoomData[], floor: number) {
  const floorRooms = rooms.filter(r => r.floor === floor)
  const totalBeds = floorRooms.reduce((sum, r) => sum + r.beds.length, 0)
  const occupiedBeds = floorRooms.reduce((sum, r) => sum + r.beds.filter(b => b.status === 'occupied').length, 0)
  return totalBeds > 0 ? Math.round((occupiedBeds / totalBeds) * 100) : 0
}

// ─── Occupied Bed Actions Component ──────────────────────────────────────────
function OccupiedBedActions({ admissionUuid, onTransfer, onDischarge }: {
  admissionUuid: string
  onTransfer: (uuid: string) => void
  onDischarge: (uuid: string) => void
}) {
  const t = useT()
  return (
    <>
      <Button variant="outline" className="w-full" onClick={() => onTransfer(admissionUuid)}>
        <ArrowRightLeft className="w-4 h-4 me-1" />
        {t('rooms.transfer')}
      </Button>
      <Button variant="destructive" className="w-full" onClick={() => onDischarge(admissionUuid)}>
        <LogOut className="w-4 h-4 me-1" />
        {t('rooms.discharge')}
      </Button>
    </>
  )
}

// ─── Bed Cell Component ──────────────────────────────────────────────────────
function BedCell({ bed, typeInfo, index, onSelect }: {
  bed: Bed
  typeInfo: ReturnType<typeof getTypeLabel>
  index: number
  onSelect: (bed: Bed) => void
}) {  const [hovered, setHovered] = useState(false)
  const t = useT()
  return (
    <motion.div
      initial={{ opacity: 0, scale: 0.9 }}
      animate={{ opacity: 1, scale: 1 }}
      transition={{ delay: index * 0.02, duration: 0.2 }}
      onMouseEnter={() => setHovered(true)}
      onMouseLeave={() => setHovered(false)}
      onClick={() => onSelect(bed)}
      className={`relative rounded-xl border-2 p-3 cursor-pointer transition-all duration-200 min-h-[110px] flex flex-col justify-between ${getBedStatusBg(bed.status)} ${hovered ? 'shadow-md ring-2 ring-offset-1 ring-[#038387]/20 dark:ring-offset-gray-900' : ''}`}
    >
      <div className="flex items-center justify-between">
        <span className={`w-2.5 h-2.5 rounded-full ${getBedStatusColor(bed.status)}`} />
        <span className={`text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full border ${typeInfo.color}`}>
          {t(typeInfo.labelKey)}
        </span>
      </div>

      <div className="mt-1.5">
        <p className={`text-xs font-bold ${getBedStatusTextColor(bed.status)}`}>
          {t('rooms.bedShort')} {bed.bedNumber}
        </p>
      </div>

      <AnimatePresence>
        {bed.status === 'occupied' && bed.patientName && (
          <motion.div
            initial={{ opacity: 0, height: 0 }}
            animate={{ opacity: 1, height: 'auto' }}
            className="mt-1.5 pt-1.5 border-t border-current/10"
          >
            <div className="flex items-center gap-1.5">
              <div className={`w-6 h-6 rounded-full ${getBedStatusColor(bed.status)} flex items-center justify-center text-[9px] font-bold text-white shrink-0`}>
                {bed.patientInitials}
              </div>
              <p className="text-[10px] font-medium truncate text-foreground/80">{bed.patientName}</p>
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      <p className={`text-[9px] font-medium mt-1 ${getBedStatusTextColor(bed.status)}`}>
        {t(statusKey(bed.status))}
      </p>

      {bed.status === 'occupied' && (
        <span className="absolute top-1.5 end-1.5 flex h-2 w-2">
          <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75" />
          <span className="relative inline-flex rounded-full h-2 w-2 bg-amber-500" />
        </span>
      )}
    </motion.div>
  )
}

// ─── Main Component ────────────────────────────────────────────────────────
export function RoomsPage() {
  const { language } = useAppStore()
  const t = useT()
  const isAr = language === 'ar'
  const [selectedFloor, setSelectedFloor] = useState<number | 'all'>('all')
  const [selectedType, setSelectedType] = useState<RoomType | 'all'>('all')
  const [searchQuery, setSearchQuery] = useState('')
  const [activeSection, setActiveSection] = useState<'grid' | 'heatmap' | 'patients' | 'maintenance'>('grid')
  const [selectedBed, setSelectedBed] = useState<Bed | null>(null)

  // Dialog States
  const [isAdmitOpen, setIsAdmitOpen] = useState(false)
  const [isAssignOpen, setIsAssignOpen] = useState(false)
  const [isTransferOpen, setIsTransferOpen] = useState(false)
  const [isDischargeOpen, setIsDischargeOpen] = useState(false)
  const [isMaintCreateOpen, setIsMaintCreateOpen] = useState(false)

  // Form States
  const [admitForm, setAdmitForm] = useState({ patient_id: 0, bed_id: 0, reason: '', diagnosis: '', priority: 'routine' })
  const [assignForm, setAssignForm] = useState({ admissionUuid: '', bedId: 0, reason: '' })
  const [transferForm, setTransferForm] = useState({ admissionUuid: '', bedId: 0, reason: '' })
  const [dischargeForm, setDischargeForm] = useState({ admissionUuid: '', notes: '' })
  const [maintCreateForm, setMaintCreateForm] = useState({ bed_id: 0, description: '', priority: 'medium' as const })

  // Hooks
  const { data: apiRooms = [], isLoading: isLoadingRooms, isError: isErrorRooms } = useRooms()
  const { data: apiAdmissions = [], isLoading: isLoadingAdmitted } = useAdmissions()
  const { data: apiMaintenance = [], isLoading: isLoadingMaint } = useMaintenanceRequests()
  const { data: apiPatients = [] } = usePatients()

  const admitPatient = useAdmitPatient()
  const assignBed = useAssignBed()
  const transferPatient = useTransferPatient()
  const dischargePatient = useDischargePatient()
  const createMaintenance = useCreateMaintenanceRequest()
  const startMaintenance = useStartMaintenance()
  const completeMaintenance = useCompleteMaintenance()

  const roomsData: RoomData[] = useMemo(() => {
    if (apiRooms.length === 0) return []
    return apiRooms.map((r) => ({
      id: r.uuid,
      rawId: r.id,
      name: r.name,
      type: r.room_type,
      floor: r.floor,
      rate: r.daily_rate,
      beds: (r.beds || []).map((b) => {
        const admission = apiAdmissions.find(a => a.active_bed_assignment?.bed_id === b.id && (a.status === 'admitted' || a.status === 'transferred'))
        const patientName = admission?.patient_name || b.notes || undefined
        return {
          id: b.uuid,
          rawId: b.id,
          bedNumber: b.code,
          status: b.status,
          admissionUuid: admission?.uuid,
          roomName: r.name,
          ...(patientName ? { patientName } : {}),
          ...(patientName ? { patientInitials: patientName.split(' ').map((n: string) => n[0]).join('').slice(0, 2) } : {}),
        }
      }),
    }))
  }, [apiRooms, apiAdmissions])

  const availableBedsList = useMemo(() => {
    return roomsData.flatMap(r => r.beds).filter(b => b.status === 'available')
  }, [roomsData])

  const admittedPatients: AdmittedPatient[] = useMemo(() => {
    return apiAdmissions
      .filter((a) => a.status === 'admitted' || a.status === 'transferred')
      .map((a) => ({
        id: a.uuid,
        admissionUuid: a.uuid,
        name: a.patient_name || t('patients.col.patient'),
        initials: (a.patient_name || t('patients.col.patient')).split(' ').map((n: string) => n[0]).join('').slice(0, 2),
        roomName: a.active_bed_assignment?.bed?.room_name || t('rooms.bedRoom'),
        bedNumber: a.active_bed_assignment?.bed?.code || t('rooms.bedShort'),
        bedRawId: a.active_bed_assignment?.bed_id,
        doctor: a.doctor_name || t('patientDetail.doctor'),
        admitDate: a.admitted_at ? a.admitted_at.split('T')[0] || '' : '',
        expectedDischarge: a.expected_discharge_at ? a.expected_discharge_at.split('T')[0] || '' : '',
        condition: 'stable' as const,
      }))
  }, [apiAdmissions])

  const maintenanceLog: MaintenanceEntry[] = useMemo(() => {
    return apiMaintenance.map((m) => {
      const entry: MaintenanceEntry = {
        id: m.uuid,
        uuid: m.uuid,
        roomName: m.room_name || m.bed_code || t('app.org'),
        description: m.description,
        status: m.status === 'in_progress' ? 'in-progress' : (m.status as MaintStatus),
        requestedBy: m.requester_name || t('header.anonymousUser'),
        date: m.requested_at ? m.requested_at.split('T')[0] || '' : '',
        completedDate: m.completed_at ? m.completed_at.split('T')[0] || undefined : undefined,
      }
      return entry
    })
  }, [apiMaintenance])

  const allBeds = useMemo(() => roomsData.flatMap(r => r.beds), [roomsData])
  const totalRooms = roomsData.length
  const totalBeds = allBeds.length
  const totalOccupiedBeds = allBeds.filter(b => b.status === 'occupied').length
  const availableBeds = allBeds.filter(b => b.status === 'available').length
  const maintenanceBeds = allBeds.filter(b => b.status === 'maintenance').length
  const cleaningBeds = allBeds.filter(b => b.status === 'cleaning').length
  const occupancyRate = totalBeds > 0 ? Math.round((totalOccupiedBeds / totalBeds) * 100) : 0

  const floors = useMemo(() => [...new Set(roomsData.map(r => r.floor))].sort((a, b) => a - b), [roomsData])
  const floorOccupancy = useMemo(() =>
    floors.map(f => ({ floor: f, occupancy: calcFloorOccupancy(roomsData, f) })), [floors, roomsData])

  const filteredRooms = useMemo(() => {
    return roomsData.filter(r => {
      if (selectedFloor !== 'all' && r.floor !== selectedFloor) return false
      if (selectedType !== 'all' && r.type !== selectedType) return false
      if (searchQuery) {
        const q = searchQuery.toLowerCase()
        return r.name.toLowerCase().includes(q) || r.beds.some(b =>
          (b.patientName || '').toLowerCase().includes(q) || b.bedNumber.toLowerCase().includes(q)
        )
      }
      return true
    })
  }, [selectedFloor, selectedType, searchQuery, roomsData])

  const roomTypeCounts = useMemo(() => {
    const counts: Record<string, number> = {}
    roomsData.forEach(r => { counts[r.type] = (counts[r.type] || 0) + 1 })
    return counts
  }, [roomsData])

  interface KpiCard {
    labelKey: TranslationKey
    value: number
    subKey: TranslationKey
    subParams: Record<string, string | number>
    icon: LucideIcon
    color: string
    bg: string
  }

  const kpiCards: KpiCard[] = [
    { labelKey: 'rooms.kpi.totalRooms', value: totalRooms, icon: Building2, color: 'text-[#038387]', bg: 'bg-[#038387]/10', subKey: 'rooms.kpi.beds', subParams: { count: fmtNumber(totalBeds, language) } },
    { labelKey: 'rooms.kpi.availableBeds', value: availableBeds, icon: DoorOpen, color: 'text-emerald-600', bg: 'bg-emerald-500/10', subKey: 'rooms.kpi.availableSub', subParams: { rate: fmtNumber(totalBeds > 0 ? Math.round((availableBeds / totalBeds) * 100) : 0, language) } },
    { labelKey: 'rooms.kpi.occupiedBeds', value: totalOccupiedBeds, icon: BedDouble, color: 'text-amber-600', bg: 'bg-amber-500/10', subKey: 'rooms.kpi.occupiedSub', subParams: { rate: fmtNumber(occupancyRate, language) } },
    { labelKey: 'rooms.kpi.maintCleaning', value: maintenanceBeds + cleaningBeds, icon: Wrench, color: 'text-rose-600', bg: 'bg-rose-500/10', subKey: 'rooms.kpi.maintSub', subParams: { maint: fmtNumber(maintenanceBeds, language), clean: fmtNumber(cleaningBeds, language) } },
  ]

  interface RoomTypeOption {
    value: RoomType | 'all'
    labelKey: TranslationKey
  }

  const roomTypes: RoomTypeOption[] = [
    { value: 'all', labelKey: 'rooms.allTypes' },
    { value: 'ipd', labelKey: 'rooms.type.ipd' },
    { value: 'icu', labelKey: 'rooms.type.icu' },
    { value: 'operation', labelKey: 'rooms.type.operation' },
    { value: 'recovery', labelKey: 'rooms.type.recovery' },
    { value: 'emergency', labelKey: 'rooms.type.emergency' },
    { value: 'consultation', labelKey: 'rooms.type.consultation' },
  ]

  // Handlers with Zod Client Validation
  const handleAdmitSubmit = () => {
    const result = buildAdmitPayload({
      patientId: admitForm.patient_id,
      bedId: admitForm.bed_id,
      reason: admitForm.reason,
      diagnosis: admitForm.diagnosis,
      priority: admitForm.priority,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    admitPatient.mutate(result.data, {
      onSuccess: () => {
        setIsAdmitOpen(false)
        setAdmitForm({ patient_id: 0, bed_id: 0, reason: '', diagnosis: '', priority: 'routine' })
        toast.success(t('rooms.admittedSuccess'))
      }
    })
  }

  const handleAssignBedSubmit = () => {
    const result = buildAssignBedPayload({
      admissionUuid: assignForm.admissionUuid,
      bedId: assignForm.bedId,
      reason: assignForm.reason,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    assignBed.mutate(result.data, {
      onSuccess: () => {
        setIsAssignOpen(false)
        setAssignForm({ admissionUuid: '', bedId: 0, reason: '' })
        toast.success(t('rooms.bedAssignedSuccess'))
      }
    })
  }

  const handleTransferSubmit = () => {
    const result = buildTransferPayload({
      admissionUuid: transferForm.admissionUuid,
      bedId: transferForm.bedId,
      reason: transferForm.reason,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    transferPatient.mutate(result.data, {
      onSuccess: () => {
        setIsTransferOpen(false)
        setTransferForm({ admissionUuid: '', bedId: 0, reason: '' })
        toast.success(t('rooms.transferredSuccess'))
      }
    })
  }

  const handleDischargeSubmit = () => {
    const result = buildDischargePayload({
      admissionUuid: dischargeForm.admissionUuid,
      notes: dischargeForm.notes,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    dischargePatient.mutate(result.data, {
      onSuccess: () => {
        setIsDischargeOpen(false)
        setDischargeForm({ admissionUuid: '', notes: '' })
        toast.success(t('rooms.dischargedSuccess'))
      }
    })
  }

  const handleMaintCreateSubmit = () => {
    const result = buildMaintenancePayload({
      bedId: maintCreateForm.bed_id,
      description: maintCreateForm.description,
      priority: maintCreateForm.priority,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    createMaintenance.mutate(result.data, {
      onSuccess: () => {
        setIsMaintCreateOpen(false)
        setMaintCreateForm({ bed_id: 0, description: '', priority: 'medium' })
        toast.success(t('rooms.maintCreatedSuccess'))
      }
    })
  }

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <motion.div
        className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
        initial={{ opacity: 0, y: -10 }}
        animate={{ opacity: 1, y: 0 }}
      >
        <div>
          <h1 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
            {t('rooms.title')}
          </h1>
          <p className="text-muted-foreground text-sm mt-1">
            {t('rooms.subtitle')}
          </p>
        </div>
        <div className="flex items-center gap-2">
          <Button size="sm" className="bg-[#038387] hover:bg-[#038387]/90 text-white" onClick={() => setIsAdmitOpen(true)}>
            <Plus className="w-4 h-4 me-2" />
            {t('rooms.admitPatient')}
          </Button>
          <Button size="sm" variant="outline" onClick={() => setIsMaintCreateOpen(true)}>
            <Hammer className="w-4 h-4 me-2 text-amber-600" />
            {t('rooms.requestMaintenance')}
          </Button>
        </div>
      </motion.div>

      {/* KPI Cards */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        {kpiCards.map((kpi, index) => {
          const Icon = kpi.icon
          return (
            <motion.div key={kpi.labelKey} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: index * 0.06 }}>
              <Card className="kpi-card cursor-pointer hover-elevate">
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div className="space-y-1.5">
                      <p className="text-xs text-muted-foreground font-medium">{t(kpi.labelKey)}</p>
                      <p className="text-3xl font-extrabold tracking-tight">{fmtNumber(kpi.value, language)}</p>
                      <p className="text-[10px] text-muted-foreground">{t(kpi.subKey, kpi.subParams)}</p>
                    </div>
                    <div className={`w-12 h-12 rounded-2xl ${kpi.bg} flex items-center justify-center`}>
                      <Icon className={`w-5 h-5 ${kpi.color}`} />
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* Overall Occupancy */}
      <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.25 }}>
        <Card>
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <CardTitle className="text-base font-semibold flex items-center gap-2">
                <Activity className="w-4 h-4 text-[#038387]" />
                {t('rooms.overallOccupancy')}
              </CardTitle>
              <Badge variant="outline" className="text-xs font-bold">{fmtNumber(occupancyRate, language)}%</Badge>
            </div>
          </CardHeader>
          <CardContent>
            <div className="space-y-3">
              <div className="flex items-center justify-between text-sm">
                <span className="text-muted-foreground">{t('rooms.kpi.occupiedBeds')}</span>
                <span className="font-semibold">{fmtNumber(totalOccupiedBeds, language)} / {fmtNumber(totalBeds, language)}</span>
              </div>
              <Progress value={occupancyRate} className="h-3" />
              <div className="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-muted-foreground">
                <div className="flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" />
                  {t(statusKey('available'))} ({fmtNumber(availableBeds, language)})
                </div>
                <div className="flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-full bg-amber-500" />
                  {t(statusKey('occupied'))} ({fmtNumber(totalOccupiedBeds, language)})
                </div>
                <div className="flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-full bg-rose-500" />
                  {t(statusKey('maintenance'))} ({fmtNumber(maintenanceBeds, language)})
                </div>
                <div className="flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-full bg-blue-500" />
                  {t(statusKey('cleaning'))} ({fmtNumber(cleaningBeds, language)})
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </motion.div>

      {/* Section Navigation Tabs */}
      <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: 0.3 }}>
        <Tabs value={activeSection} onValueChange={(v) => setActiveSection(v as typeof activeSection)}>
          <TabsList className="grid w-full grid-cols-4 h-auto gap-1 p-1 bg-muted/50">
            <TabsTrigger value="grid" className="text-xs sm:text-sm py-2 gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
              <LayoutGrid className="w-3.5 h-3.5 hidden sm:block" />
              {t('rooms.tab.bedGrid')}
            </TabsTrigger>
            <TabsTrigger value="heatmap" className="text-xs sm:text-sm py-2 gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
              <ThermometerSun className="w-3.5 h-3.5 hidden sm:block" />
              {t('rooms.tab.heatMap')}
            </TabsTrigger>
            <TabsTrigger value="patients" className="text-xs sm:text-sm py-2 gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
              <Users className="w-3.5 h-3.5 hidden sm:block" />
              {t('rooms.tab.admitted')}
            </TabsTrigger>
            <TabsTrigger value="maintenance" className="text-xs sm:text-sm py-2 gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
              <Hammer className="w-3.5 h-3.5 hidden sm:block" />
              {t('rooms.tab.maintLog')}
            </TabsTrigger>
          </TabsList>

          {/* ═══════════════ BED GRID VIEW ═══════════════ */}
          <div className="mt-4">
            <AnimatePresence mode="wait">
              {activeSection === 'grid' && (
                <motion.div key="grid" initial={{ opacity: 0, x: isAr ? 20 : -20 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: isAr ? -20 : 20 }} className="space-y-4">
                  {/* Filters Bar */}
                  <Card>
                    <CardContent className="p-3">
                      <div className="flex flex-col sm:flex-row gap-3">
                        <div className="relative flex-1">
                          <Search className="absolute top-1/2 -translate-y-1/2 start-3 w-4 h-4 text-muted-foreground" />
                          <input
                            type="text"
                            placeholder={t('rooms.searchPlaceholder')}
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="w-full h-9 rounded-lg border border-border bg-background px-9 ps-9 text-sm focus:outline-none focus:ring-2 focus:ring-[#038387]/30 focus:border-[#038387]"
                          />
                        </div>

                        <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
                          <Building2 className="w-4 h-4 text-muted-foreground shrink-0" />
                          {(['all', ...floors] as const).map(f => (
                            <Button
                              key={String(f)}
                              variant={selectedFloor === f ? 'default' : 'outline'}
                              size="sm"
                              className={`h-8 text-xs shrink-0 ${selectedFloor === f ? 'bg-[#038387] hover:bg-[#038387]/90 text-white' : ''}`}
                              onClick={() => setSelectedFloor(f === 'all' ? 'all' : f)}
                            >
                              {f === 'all' ? t('common.all') : t('rooms.floorShort', { floor: fmtNumber(f, language) })}
                            </Button>
                          ))}
                        </div>

                        <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
                          <Filter className="w-4 h-4 text-muted-foreground shrink-0" />
                          <ScrollArea className="w-auto">
                            <div className="flex gap-1">
                              {roomTypes.map(option => (
                                <Button
                                  key={option.value}
                                  variant={selectedType === option.value ? 'default' : 'outline'}
                                  size="sm"
                                  className={`h-8 text-xs shrink-0 whitespace-nowrap ${selectedType === option.value ? 'bg-[#038387] hover:bg-[#038387]/90 text-white' : ''}`}
                                  onClick={() => setSelectedType(option.value)}
                                >
                                  {t(option.labelKey)}
                                  {option.value !== 'all' && roomTypeCounts[option.value] != null && (
                                    <Badge variant="secondary" className="ms-1.5 h-4 px-1.5 text-[9px] bg-white/20 text-current">{fmtNumber(roomTypeCounts[option.value], language)}</Badge>
                                  )}
                                </Button>
                              ))}
                            </div>
                          </ScrollArea>
                        </div>
                      </div>
                    </CardContent>
                  </Card>

                  {/* Beds Grid for each floor */}
                  {isLoadingRooms ? (
                    <Card><CardContent className="p-8 text-center text-sm text-muted-foreground">{t('rooms.loadingRooms')}</CardContent></Card>
                  ) : isErrorRooms ? (
                    <Card><CardContent className="p-8 text-center text-sm text-rose-500">{t('rooms.loadError')}</CardContent></Card>
                  ) : filteredRooms.length === 0 ? (
                    <Card className="medical-card">
                      <CardContent className="p-8 text-center">
                        <Search className="w-8 h-8 mx-auto text-muted-foreground/50 mb-2" />
                        <p className="text-sm text-muted-foreground">{t('rooms.noRoomsMatch')}</p>
                      </CardContent>
                    </Card>
                  ) : (
                    floors.map(floor => {
                      const floorRooms = filteredRooms.filter(r => r.floor === floor)
                      if (floorRooms.length === 0) return null
                      const floorOcc = calcFloorOccupancy(roomsData, floor)
                      return (
                        <motion.div key={floor} initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: floor * 0.1 }}>
                          <div className="flex items-center justify-between mb-3">
                            <div className="flex items-center gap-2">
                              <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                                <MapPin className="w-4 h-4 text-[#038387]" />
                              </div>
                              <div>
                                <h3 className="text-sm font-bold">
                                  {t('rooms.floor', { floor: fmtNumber(floor, language) })}
                                </h3>
                                <p className="text-[10px] text-muted-foreground">
                                  {t('rooms.roomsAndBeds', { rooms: fmtNumber(floorRooms.length, language), beds: fmtNumber(floorRooms.reduce((s, r) => s + r.beds.length, 0), language) })}
                                </p>
                              </div>
                            </div>
                            <Badge className={`text-xs font-bold px-2.5 py-1 ${getHeatColor(floorOcc)}`}>
                              {fmtNumber(floorOcc, language)}% {t('rooms.occupancyShort')}
                            </Badge>
                          </div>

                          <div className="space-y-3">
                            {floorRooms.map(room => {
                              const typeInfo = getTypeLabel(room.type)
                              return (
                                <Card key={room.id} className="medical-card">
                                  <CardContent className="p-3 sm:p-4">
                                    <div className="flex items-center gap-2 mb-3">
                                      <DoorOpen className="w-4 h-4 text-[#038387]" />
                                      <span className="text-sm font-bold">{room.name}</span>
                                      <Badge variant="secondary" className={`text-[10px] px-2 py-0 border ${typeInfo.color}`}>
                                        {t(typeInfo.labelKey)}
                                      </Badge>
                                      {room.rate > 0 && (
                                        <span className="text-[10px] text-muted-foreground ms-auto">
                                          {fmtCurrency(room.rate, language, 'USD')}/{t('rooms.perNight')}
                                        </span>
                                      )}
                                    </div>
                                    <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2">
                                      {room.beds.map((bed, bedIdx) => (
                                        <BedCell
                                          key={bed.id}
                                          bed={bed}
                                          typeInfo={typeInfo}
                                          index={bedIdx}
                                          onSelect={(b) => setSelectedBed(b)}
                                        />
                                      ))}
                                    </div>
                                  </CardContent>
                                </Card>
                              )
                            })}
                          </div>
                        </motion.div>
                      )
                    })
                  )}
                </motion.div>
              )}

              {/* ═══════════════ HEATMAP VIEW ═══════════════ */}
              {activeSection === 'heatmap' && (
                <motion.div key="heatmap" initial={{ opacity: 0, x: isAr ? 20 : -20 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: isAr ? -20 : 20 }} className="space-y-4">
                  <Card>
                    <CardHeader className="pb-3">
                      <CardTitle className="text-base font-semibold flex items-center gap-2">
                        <ThermometerSun className="w-4 h-4 text-[#038387]" />
                        {t('rooms.heatmapTitle')}
                      </CardTitle>
                    </CardHeader>
                    <CardContent>
                      <div className="space-y-4">
                        {floorOccupancy.map(({ floor, occupancy }) => {
                          const floorRooms = roomsData.filter(r => r.floor === floor)
                          const totalBedsF = floorRooms.reduce((s, r) => s + r.beds.length, 0)
                          const occBedsF = floorRooms.reduce((s, r) => s + r.beds.filter(b => b.status === 'occupied').length, 0)
                          return (
                            <div key={floor} className="p-4 rounded-xl border bg-card space-y-2">
                              <div className="flex items-center justify-between">
                                <div className="flex items-center gap-2">
                                  <Building2 className="w-4 h-4 text-[#038387]" />
                                  <span className="text-sm font-bold">{t('rooms.floor', { floor: fmtNumber(floor, language) })}</span>
                                  <span className="text-xs text-muted-foreground">({t('rooms.kpi.beds', { count: fmtNumber(occBedsF, language) })}/{fmtNumber(totalBedsF, language)})</span>
                                </div>
                                <Badge className={`text-xs font-bold px-2.5 py-0.5 ${getHeatColor(occupancy)}`}>
                                  {fmtNumber(occupancy, language)}%
                                </Badge>
                              </div>
                              <Progress value={occupancy} className="h-2.5" />
                            </div>
                          )
                        })}
                      </div>
                    </CardContent>
                  </Card>
                </motion.div>
              )}

              {/* ═══════════════ ADMITTED PATIENTS ═══════════════ */}
              {activeSection === 'patients' && (
                <motion.div key="patients" initial={{ opacity: 0, x: isAr ? 20 : -20 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: isAr ? -20 : 20 }} className="space-y-4">
                  <Card>
                    <CardHeader className="pb-3">
                      <div className="flex items-center justify-between">
                        <CardTitle className="text-base font-semibold flex items-center gap-2">
                          <Users className="w-4 h-4 text-[#038387]" />
                          {t('rooms.admittedTitle')}
                        </CardTitle>
                        <Badge variant="outline" className="text-xs font-bold">{t('patients.recordCount', { n: fmtNumber(admittedPatients.length, language) })}</Badge>
                      </div>
                    </CardHeader>
                    <CardContent className="p-0">
                      <div className="max-h-[520px] overflow-y-auto custom-scrollbar">
                        <table className="w-full text-sm">
                          <thead className="sticky top-0 bg-background z-10">
                            <tr className="border-b text-xs text-muted-foreground">
                              <th className="text-start p-3 font-medium">{t('patients.col.patient')}</th>
                              <th className="text-start p-3 font-medium">{t('rooms.roomBed')}</th>
                              <th className="text-start p-3 font-medium hidden md:table-cell">{t('patientDetail.doctor')}</th>
                              <th className="text-start p-3 font-medium hidden sm:table-cell">{t('rooms.condition')}</th>
                              <th className="text-start p-3 font-medium hidden lg:table-cell">{t('rooms.admitDate')}</th>
                              <th className="text-end p-3 font-medium">{t('common.actions')}</th>
                            </tr>
                          </thead>
                          <tbody>
                            {admittedPatients.map((p, i) => (
                              <motion.tr key={p.id} initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: i * 0.03 }} className="border-b last:border-0 hover:bg-muted/30 transition-colors">
                                <td className="p-3">
                                  <div className="flex items-center gap-2.5">
                                    <div className="w-8 h-8 rounded-full bg-[#038387] text-white flex items-center justify-center text-xs font-bold shrink-0">
                                      {p.initials}
                                    </div>
                                    <span className="font-medium text-sm">{p.name}</span>
                                  </div>
                                </td>
                                <td className="p-3">
                                  <div className="flex items-center gap-1.5">
                                    <BedSingle className="w-3.5 h-3.5 text-muted-foreground" />
                                    <span className="text-xs">{p.bedNumber}</span>
                                    <span className="text-[10px] text-muted-foreground">· {p.roomName}</span>
                                  </div>
                                </td>
                                <td className="p-3 hidden md:table-cell">
                                  <span className="text-xs">{p.doctor}</span>
                                </td>
                                <td className="p-3 hidden sm:table-cell">
                                  <Badge className={`text-[10px] px-2 py-0.5 border-0 ${getConditionColor(p.condition)}`}>
                                    {t(statusKey(p.condition))}
                                  </Badge>
                                </td>
                                <td className="p-3 hidden lg:table-cell">
                                  <span className="text-xs text-muted-foreground">{fmtDate(p.admitDate, language)}</span>
                                </td>
                                <td className="p-3 text-end">
                                  <div className="flex items-center justify-end gap-1.5">
                                    <Button size="sm" variant="outline" className="h-7 text-xs gap-1" onClick={() => { setTransferForm({ admissionUuid: p.admissionUuid, bedId: 0, reason: '' }); setIsTransferOpen(true); }}>
                                      <ArrowRightLeft className="w-3 h-3" />
                                      {t('rooms.transferShort')}
                                    </Button>
                                    <Button size="sm" variant="destructive" className="h-7 text-xs gap-1" onClick={() => { setDischargeForm({ admissionUuid: p.admissionUuid, notes: '' }); setIsDischargeOpen(true); }}>
                                      <LogOut className="w-3 h-3" />
                                      {t('rooms.dischargeShort')}
                                    </Button>
                                  </div>
                                </td>
                              </motion.tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </CardContent>
                  </Card>
                </motion.div>
              )}

              {/* ═══════════════ MAINTENANCE LOG ═══════════════ */}
              {activeSection === 'maintenance' && (
                <motion.div key="maintenance" initial={{ opacity: 0, x: isAr ? 20 : -20 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: isAr ? -20 : 20 }} className="space-y-4">
                  <Card>
                    <CardHeader className="pb-3">
                      <div className="flex items-center justify-between">
                        <CardTitle className="text-base font-semibold flex items-center gap-2">
                          <Hammer className="w-4 h-4 text-[#038387]" />
                          {t('rooms.maintLogTitle')}
                        </CardTitle>
                        <Badge variant="outline" className="text-xs font-bold">
                          {t('rooms.maintActive', { n: fmtNumber(maintenanceLog.filter(m => m.status === 'in-progress' || m.status === 'requested').length, language) })}
                        </Badge>
                      </div>
                    </CardHeader>
                    <CardContent className="p-0">
                      <div className="max-h-[520px] overflow-y-auto custom-scrollbar">
                        <div className="divide-y">
                          {maintenanceLog.map((entry, i) => {
                            const statusInfo = getMaintStatusInfo(entry.status)
                            const StatusIcon = statusInfo.icon
                            return (
                              <motion.div key={entry.id} initial={{ opacity: 0, x: -10 }} animate={{ opacity: 1, x: 0 }} transition={{ delay: i * 0.05 }} className="p-4 hover:bg-muted/30 transition-colors">
                                <div className="flex items-start gap-3">
                                  <div className={`w-9 h-9 rounded-xl flex items-center justify-center shrink-0 ${statusInfo.color}`}>
                                    <StatusIcon className="w-4 h-4" />
                                  </div>
                                  <div className="flex-1 min-w-0 space-y-1.5">
                                    <div className="flex items-start justify-between gap-2">
                                      <div>
                                        <p className="text-sm font-medium">{entry.description}</p>
                                        <div className="flex items-center gap-2 mt-1 text-xs text-muted-foreground">
                                          <span className="flex items-center gap-1"><DoorOpen className="w-3 h-3" />{entry.roomName}</span>
                                          <span>·</span>
                                          <span>{entry.requestedBy}</span>
                                        </div>
                                      </div>
                                      <div className="flex items-center gap-2 shrink-0">
                                        <Badge className={`text-[10px] px-2 py-0.5 border-0 ${statusInfo.color}`}>
                                          {t(statusKey(entry.status))}
                                        </Badge>
                                        {entry.status === 'requested' && (
                                          <Button size="sm" variant="outline" className="h-7 text-xs" onClick={() => startMaintenance.mutate({ uuid: entry.uuid })}>
                                            {t('rooms.start')}
                                          </Button>
                                        )}
                                        {entry.status === 'in-progress' && (
                                          <Button size="sm" className="h-7 text-xs bg-emerald-600 hover:bg-emerald-700 text-white" onClick={() => completeMaintenance.mutate({ uuid: entry.uuid })}>
                                            {t('rooms.complete')}
                                          </Button>
                                        )}
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </motion.div>
                            )
                          })}
                        </div>
                      </div>
                    </CardContent>
                  </Card>
                </motion.div>
              )}
            </AnimatePresence>
          </div>
        </Tabs>
      </motion.div>

      {/* ═══════════════ ADMIT PATIENT DIALOG ═══════════════ */}
      <Dialog open={isAdmitOpen} onOpenChange={setIsAdmitOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('rooms.admitDialogTitle')}</DialogTitle>
            <DialogDescription>{t('rooms.admitDialogDesc')}</DialogDescription>
          </DialogHeader>
          <div className="space-y-4 py-2">
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('patients.col.patient')}</label>
              <select
                className="w-full h-9 rounded-md border border-input bg-background px-3 text-sm"
                value={admitForm.patient_id}
                onChange={(e) => setAdmitForm({ ...admitForm, patient_id: Number(e.target.value) })}
              >
                <option value={0}>{t('rooms.selectPatient')}</option>
                {apiPatients.map(p => (
                  <option key={p.id} value={p.rawId || p.id}>{p.name} ({p.mrn || p.nationalId})</option>
                ))}
              </select>
            </div>
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.availableBedOptional')}</label>
              <select
                className="w-full h-9 rounded-md border border-input bg-background px-3 text-sm"
                value={admitForm.bed_id}
                onChange={(e) => setAdmitForm({ ...admitForm, bed_id: Number(e.target.value) })}
              >
                <option value={0}>{t('rooms.noBedYet')}</option>
                {availableBedsList.map(b => (
                  <option key={b.id} value={b.rawId}>{b.roomName} - {b.bedNumber}</option>
                ))}
              </select>
            </div>
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.admissionReason')}</label>
              <textarea
                className="w-full h-20 rounded-md border border-input bg-background p-2 text-sm"
                placeholder={t('rooms.admissionReasonPlaceholder')}
                value={admitForm.reason}
                onChange={(e) => setAdmitForm({ ...admitForm, reason: e.target.value })}
              />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsAdmitOpen(false)}>{t('common.cancel')}</Button>
            <Button className="bg-[#038387] hover:bg-[#038387]/90 text-white" disabled={admitPatient.isPending} onClick={handleAdmitSubmit}>
              {admitPatient.isPending ? t('rooms.admitting') : t('rooms.confirmAdmission')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* ═══════════════ ASSIGN BED DIALOG ═══════════════ */}
      <Dialog open={isAssignOpen} onOpenChange={setIsAssignOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('rooms.assignTitle')}</DialogTitle>
          </DialogHeader>
          <div className="space-y-4 py-2">
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.selectBed')}</label>
              <select
                className="w-full h-9 rounded-md border border-input bg-background px-3 text-sm"
                value={assignForm.bedId}
                onChange={(e) => setAssignForm({ ...assignForm, bedId: Number(e.target.value) })}
              >
                <option value={0}>{t('rooms.selectAvailableBed')}</option>
                {availableBedsList.map(b => (
                  <option key={b.id} value={b.rawId}>{b.roomName} - {b.bedNumber}</option>
                ))}
              </select>
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsAssignOpen(false)}>{t('common.cancel')}</Button>
            <Button className="bg-[#038387] text-white" disabled={assignBed.isPending} onClick={handleAssignBedSubmit}>
              {assignBed.isPending ? t('rooms.assigning') : t('rooms.assign')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* ═══════════════ TRANSFER PATIENT DIALOG ═══════════════ */}
      <Dialog open={isTransferOpen} onOpenChange={setIsTransferOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('rooms.transferTitle')}</DialogTitle>
          </DialogHeader>
          <div className="space-y-4 py-2">
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.newBed')}</label>
              <select
                className="w-full h-9 rounded-md border border-input bg-background px-3 text-sm"
                value={transferForm.bedId}
                onChange={(e) => setTransferForm({ ...transferForm, bedId: Number(e.target.value) })}
              >
                <option value={0}>{t('rooms.selectTargetBed')}</option>
                {availableBedsList.map(b => (
                  <option key={b.id} value={b.rawId}>{b.roomName} - {b.bedNumber}</option>
                ))}
              </select>
            </div>
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.transferReason')}</label>
              <input
                type="text"
                className="w-full h-9 rounded-md border border-input bg-background px-3 text-sm"
                placeholder={t('rooms.transferReasonPlaceholder')}
                value={transferForm.reason}
                onChange={(e) => setTransferForm({ ...transferForm, reason: e.target.value })}
              />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsTransferOpen(false)}>{t('common.cancel')}</Button>
            <Button className="bg-[#038387] text-white" disabled={transferPatient.isPending} onClick={handleTransferSubmit}>
              {transferPatient.isPending ? t('rooms.transferring') : t('rooms.confirmTransfer')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* ═══════════════ DISCHARGE PATIENT DIALOG ═══════════════ */}
      <Dialog open={isDischargeOpen} onOpenChange={setIsDischargeOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('rooms.dischargeTitle')}</DialogTitle>
          </DialogHeader>
          <div className="space-y-4 py-2">
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.dischargeNotes')}</label>
              <textarea
                className="w-full h-20 rounded-md border border-input bg-background p-2 text-sm"
                placeholder={t('rooms.dischargeNotesPlaceholder')}
                value={dischargeForm.notes}
                onChange={(e) => setDischargeForm({ ...dischargeForm, notes: e.target.value })}
              />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsDischargeOpen(false)}>{t('common.cancel')}</Button>
            <Button variant="destructive" disabled={dischargePatient.isPending} onClick={handleDischargeSubmit}>
              {dischargePatient.isPending ? t('rooms.discharging') : t('rooms.confirmDischarge')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* ═══════════════ CREATE MAINTENANCE DIALOG ═══════════════ */}
      <Dialog open={isMaintCreateOpen} onOpenChange={setIsMaintCreateOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('rooms.maintDialogTitle')}</DialogTitle>
          </DialogHeader>
          <div className="space-y-4 py-2">
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.bedRoom')}</label>
              <select
                className="w-full h-9 rounded-md border border-input bg-background px-3 text-sm"
                value={maintCreateForm.bed_id}
                onChange={(e) => setMaintCreateForm({ ...maintCreateForm, bed_id: Number(e.target.value) })}
              >
                <option value={0}>{t('rooms.selectBedPlaceholder')}</option>
                {allBeds.map(b => (
                  <option key={b.id} value={b.rawId}>{b.roomName} - {b.bedNumber}</option>
                ))}
              </select>
            </div>
            <div className="space-y-1">
              <label className="text-xs font-semibold">{t('rooms.problemDescription')}</label>
              <textarea
                className="w-full h-20 rounded-md border border-input bg-background p-2 text-sm"
                placeholder={t('rooms.maintIssuePlaceholder')}
                value={maintCreateForm.description}
                onChange={(e) => setMaintCreateForm({ ...maintCreateForm, description: e.target.value })}
              />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsMaintCreateOpen(false)}>{t('common.cancel')}</Button>
            <Button className="bg-[#038387] text-white" disabled={createMaintenance.isPending} onClick={handleMaintCreateSubmit}>
              {createMaintenance.isPending ? t('rooms.submitting') : t('rooms.submitRequest')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* ═══════════════ BED DETAILS MODAL ═══════════════ */}
      {selectedBed && (
        <Dialog open={!!selectedBed} onOpenChange={() => setSelectedBed(null)}>
          <DialogContent className="sm:max-w-md">
            <DialogHeader>
              <DialogTitle className="flex items-center gap-2">
                <BedDouble className="w-5 h-5 text-[#038387]" />
                {t('rooms.bedDetails')} - {selectedBed.bedNumber}
              </DialogTitle>
              <DialogDescription>{selectedBed.roomName}</DialogDescription>
            </DialogHeader>
            <div className="space-y-3 py-2 text-sm">
              <div className="flex justify-between items-center py-1 border-b">
                <span className="text-muted-foreground">{t('common.status')}</span>
                <Badge className={getBedStatusBg(selectedBed.status)}>{t(statusKey(selectedBed.status))}</Badge>
              </div>
              {selectedBed.patientName && (
                <div className="flex justify-between items-center py-1 border-b">
                  <span className="text-muted-foreground">{t('patients.col.patient')}</span>
                  <span className="font-semibold">{selectedBed.patientName}</span>
                </div>
              )}
            </div>
            <DialogFooter className="flex-col sm:flex-row gap-2">
              {selectedBed.status === 'available' && (
                <Button className="bg-[#038387] text-white w-full" onClick={() => { setAdmitForm({ ...admitForm, bed_id: selectedBed.rawId }); setSelectedBed(null); setIsAdmitOpen(true); }}>
                  {t('rooms.admitHere')}
                </Button>
              )}
              {selectedBed.status === 'occupied' && selectedBed.admissionUuid !== undefined && (
                <OccupiedBedActions
                  admissionUuid={selectedBed.admissionUuid}
                  onTransfer={(uuid) => { setTransferForm({ admissionUuid: uuid, bedId: 0, reason: '' }); setSelectedBed(null); setIsTransferOpen(true); }}
                  onDischarge={(uuid) => { setDischargeForm({ admissionUuid: uuid, notes: '' }); setSelectedBed(null); setIsDischargeOpen(true); }}
                />
              )}
            </DialogFooter>
          </DialogContent>
        </Dialog>
      )}
    </div>
  )
}
