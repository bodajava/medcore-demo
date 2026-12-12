'use client'

import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, fmtTime, fmtClock, type TranslationKey } from '@/lib/i18n'
import {
  useAdmissions, useVitals, useRecordVitals, useNursingNotes,
  useCreateNursingNote, useCarePlans, useCreateCarePlan, useCompleteCarePlan
} from '@/hooks/use-rooms-nursing-api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area'
import { Separator } from '@/components/ui/separator'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import {
  Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter, DialogDescription
} from '@/components/ui/dialog'
import {
  HeartPulse, Clock, Pill, Thermometer, Activity, AlertCircle,
  CheckCircle2, Timer, ClipboardList, UserRound, Flame, Sun, Moon,
  Phone, FileText, Syringe, AlertTriangle, Eye, BedDouble, Stethoscope as StethoscopeIcon,
  Handshake, XCircle, Circle, Plus, type LucideIcon
} from 'lucide-react'
import { motion } from 'framer-motion'
import { useState, useMemo } from 'react'
import {
  buildVitalsPayload,
  buildNursingNotePayload,
  buildCarePlanPayload,
} from '@/lib/rooms-nursing-forms'
import { toast } from 'sonner'

const kanbanColumns = [
  { id: 'todo' as const, name: 'To Do', nameAr: 'للتنفيذ', color: 'bg-slate-500', headerBg: 'bg-slate-50 dark:bg-slate-900/50', borderColor: 'border-slate-200 dark:border-slate-700' },
  { id: 'in-progress' as const, name: 'In Progress', nameAr: 'قيد التنفيذ', color: 'bg-[#038387]', headerBg: 'bg-[#038387]/5 dark:bg-[#038387]/10', borderColor: 'border-[#038387]/20' },
  { id: 'completed' as const, name: 'Completed', nameAr: 'مكتمل', color: 'bg-emerald-500', headerBg: 'bg-emerald-50 dark:bg-emerald-900/50', borderColor: 'border-emerald-200 dark:border-emerald-700' },
  { id: 'overdue' as const, name: 'Overdue', nameAr: 'متأخر', color: 'bg-rose-500', headerBg: 'bg-rose-50 dark:bg-rose-900/50', borderColor: 'border-rose-200 dark:border-rose-700' },
]

function getPriorityColor(priority: string) {
  switch (priority) {
    case 'high': return 'text-rose-600 bg-rose-500/10'
    case 'medium': return 'text-amber-600 bg-amber-500/10'
    case 'low': return 'text-blue-600 bg-blue-500/10'
    case 'urgent': return 'text-rose-600 bg-rose-500/10'
    case 'routine': return 'text-emerald-600 bg-emerald-500/10'
    default: return 'text-gray-600 bg-gray-100'
  }
}

function getPriorityBorderColor(priority: string) {
  switch (priority) {
    case 'high': return 'border-l-rose-500'
    case 'medium': return 'border-l-amber-500'
    case 'low': return 'border-l-blue-500'
    default: return 'border-l-gray-300'
  }
}

function statusKey(raw: string): TranslationKey {
  const map: Record<string, TranslationKey> = {
    active: 'status.active',
    completed: 'status.completed',
  }
  return map[raw] || 'common.status'
}

// ─── Sub-Components ─────────────────────────────────────────────────────────

function PatientAssignmentCards({
  activeUuid, onSelect, onOpenVitals, onOpenNote, onOpenCarePlan
}: {
  activeUuid: string | null
  onSelect: (uuid: string) => void
  onOpenVitals: (uuid: string) => void
  onOpenNote: (uuid: string) => void
  onOpenCarePlan: (uuid: string) => void
}) {
  const t = useT()
  const { language } = useAppStore()
  const { data: apiAdmissions = [] } = useAdmissions({ status: 'admitted' })

  const patientsList = apiAdmissions.map(a => ({
    uuid: a.uuid,
    name: a.patient_name || t('patients.col.patient'),
    initials: (a.patient_name || t('patients.col.patient')).split(' ').map(n => n[0]).join('').slice(0, 2),
    room: a.active_bed_assignment?.bed?.room_name || t('rooms.bedRoom'),
    bed: a.active_bed_assignment?.bed?.code || t('rooms.bedShort'),
    doctor: a.doctor_name || t('patientDetail.doctor'),
    status: 'stable',
    condition: a.reason || t('rooms.condition'),
  }))

  return (
    <Card className="medical-card">
      <CardHeader className="pb-3">
        <div className="flex items-center justify-between">
          <div className="flex items-center gap-2">
            <BedDouble className="w-5 h-5 text-[#038387]" />
            <CardTitle className="text-base font-semibold">{t('nursing.assignedPatients')}</CardTitle>
          </div>
          <Badge variant="secondary" className="text-xs">
            {t('patients.recordCount', { n: fmtNumber(patientsList.length, language) })}
          </Badge>
        </div>
      </CardHeader>
      <CardContent className="p-0">
        <ScrollArea className="w-full">
          <div className="flex gap-3 p-4 pb-3 min-w-max">
            {patientsList.map((patient, idx) => {
              const isSelected = activeUuid === patient.uuid
              return (
                <motion.div
                  key={patient.uuid}
                  initial={{ opacity: 0, x: -20 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ delay: idx * 0.04 }}
                >
                  <div
                    onClick={() => onSelect(patient.uuid)}
                    className={`w-[220px] rounded-xl border bg-card hover:shadow-md transition-all duration-200 cursor-pointer group relative ${isSelected ? 'ring-2 ring-[#038387] border-[#038387]' : 'hover:border-[#038387]/20'}`}
                  >
                    <div className="p-3 pb-2">
                      <div className="flex items-start gap-2.5">
                        <div className="relative flex-shrink-0">
                          <div className="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold text-white bg-[#038387]">
                            {patient.initials}
                          </div>
                          <div className="absolute -top-0.5 -end-0.5 w-3.5 h-3.5 rounded-full border-2 border-card bg-emerald-500" />
                        </div>

                        <div className="flex-1 min-w-0">
                          <p className="text-sm font-semibold truncate group-hover:text-[#038387] transition-colors">{patient.name}</p>
                          <p className="text-[11px] text-muted-foreground">{t('nursing.roomShort', { room: patient.room, bed: patient.bed })}</p>
                          <p className="text-[10px] text-muted-foreground truncate mt-0.5">
                            <StethoscopeIcon className="w-2.5 h-2.5 inline me-0.5" />
                            {patient.doctor}
                          </p>
                        </div>
                      </div>
                    </div>

                    <Separator className="opacity-50" />

                    <div className="p-2.5 pt-2">
                      <div className="grid grid-cols-3 gap-1">
                        <Tooltip>
                          <TooltipTrigger asChild>
                            <Button
                              variant="ghost"
                              size="sm"
                              className="h-8 w-full p-0 flex flex-col items-center gap-0.5 hover:bg-[#038387]/5"
                              onClick={(e) => { e.stopPropagation(); onOpenVitals(patient.uuid); }}
                            >
                              <Thermometer className="w-3 h-3 text-[#038387]" />
                              <span className="text-[8px] text-muted-foreground leading-none">{t('nursing.vitalsShort')}</span>
                            </Button>
                          </TooltipTrigger>
                          <TooltipContent>{t('nursing.recordVitals')}</TooltipContent>
                        </Tooltip>
                        <Tooltip>
                          <TooltipTrigger asChild>
                            <Button
                              variant="ghost"
                              size="sm"
                              className="h-8 w-full p-0 flex flex-col items-center gap-0.5 hover:bg-amber-500/5"
                              onClick={(e) => { e.stopPropagation(); onOpenNote(patient.uuid); }}
                            >
                              <FileText className="w-3 h-3 text-amber-600" />
                              <span className="text-[8px] text-muted-foreground leading-none">{t('nursing.noteShort')}</span>
                            </Button>
                          </TooltipTrigger>
                          <TooltipContent>{t('nursing.addNote')}</TooltipContent>
                        </Tooltip>
                        <Tooltip>
                          <TooltipTrigger asChild>
                            <Button
                              variant="ghost"
                              size="sm"
                              className="h-8 w-full p-0 flex flex-col items-center gap-0.5 hover:bg-violet-500/5"
                              onClick={(e) => { e.stopPropagation(); onOpenCarePlan(patient.uuid); }}
                            >
                              <ClipboardList className="w-3 h-3 text-violet-600" />
                              <span className="text-[8px] text-muted-foreground leading-none">{t('nursing.planShort')}</span>
                            </Button>
                          </TooltipTrigger>
                          <TooltipContent>{t('nursing.carePlan')}</TooltipContent>
                        </Tooltip>
                      </div>
                    </div>
                  </div>
                </motion.div>
              )
            })}
          </div>
          <ScrollBar orientation="horizontal" />
        </ScrollArea>
      </CardContent>
    </Card>
  )
}

function ActiveVitalsPanel({ admissionUuid }: { admissionUuid: string | null }) {
  const t = useT()
  const { language } = useAppStore()
  const { data: vitals = [], isLoading } = useVitals(admissionUuid || '')
  if (!admissionUuid) {
    return (
      <Card className="medical-card">
        <CardContent className="p-8 text-center text-sm text-muted-foreground">
          {t('nursing.selectPatientHint')}
        </CardContent>
      </Card>
    )
  }

  return (
    <Card className="medical-card">
      <CardHeader className="pb-3">
        <div className="flex items-center justify-between">
          <div className="flex items-center gap-2">
            <Thermometer className="w-5 h-5 text-[#038387]" />
            <CardTitle className="text-base font-semibold">{t('nursing.vitalsTitle')}</CardTitle>
          </div>
          <Badge variant="secondary" className="text-xs">{t('nursing.readings', { n: fmtNumber(vitals.length, language) })}</Badge>
        </div>
      </CardHeader>
      <CardContent className="p-0">
        <ScrollArea className="h-[300px]">
          {isLoading ? (
            <p className="p-4 text-center text-sm text-muted-foreground">{t('nursing.loadingVitals')}</p>
          ) : vitals.length === 0 ? (
            <p className="p-4 text-center text-sm text-muted-foreground">{t('nursing.noVitals')}</p>
          ) : (
            <div className="divide-y">
              {vitals.map((v) => (
                <div key={v.uuid} className="px-4 py-3 hover:bg-muted/30 transition-colors">
                  <div className="flex items-center justify-between mb-2">
                    <span className="text-xs font-semibold">{fmtTime(v.recorded_at, language)}</span>
                    <span className="text-[10px] text-muted-foreground">{v.recorder_name || t('header.anonymousUser')}</span>
                  </div>
                  <div className="grid grid-cols-5 gap-2">
                    <div className="text-center p-1.5 rounded-md bg-muted/50">
                      <Activity className="w-3 h-3 text-rose-500 mx-auto mb-0.5" />
                      <p className="text-xs font-semibold">{v.systolic_bp && v.diastolic_bp ? `${v.systolic_bp}/${v.diastolic_bp}` : '--'}</p>
                      <p className="text-[9px] text-muted-foreground">BP</p>
                    </div>
                    <div className="text-center p-1.5 rounded-md bg-muted/50">
                      <HeartPulse className="w-3 h-3 text-rose-500 mx-auto mb-0.5" />
                      <p className="text-xs font-semibold">{v.pulse ?? '--'}</p>
                      <p className="text-[9px] text-muted-foreground">HR</p>
                    </div>
                    <div className="text-center p-1.5 rounded-md bg-muted/50">
                      <Thermometer className="w-3 h-3 text-amber-500 mx-auto mb-0.5" />
                      <p className="text-xs font-semibold">{v.temperature ? `${v.temperature}°` : '--'}</p>
                      <p className="text-[9px] text-muted-foreground">Temp</p>
                    </div>
                    <div className="text-center p-1.5 rounded-md bg-muted/50">
                      <Flame className="w-3 h-3 text-blue-500 mx-auto mb-0.5" />
                      <p className="text-xs font-semibold">{v.oxygen_saturation ? `${v.oxygen_saturation}%` : '--'}</p>
                      <p className="text-[9px] text-muted-foreground">SpO2</p>
                    </div>
                    <div className="text-center p-1.5 rounded-md bg-muted/50">
                      <Activity className="w-3 h-3 text-violet-500 mx-auto mb-0.5" />
                      <p className="text-xs font-semibold">{v.respiratory_rate ?? '--'}</p>
                      <p className="text-[9px] text-muted-foreground">RR</p>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </ScrollArea>
      </CardContent>
    </Card>
  )
}

function ActiveNotesAndCarePlansPanel({ admissionUuid }: { admissionUuid: string | null }) {
  const t = useT()
  const { data: notes = [], isLoading: isLoadingNotes } = useNursingNotes(admissionUuid || '')
  const { data: carePlans = [], isLoading: isLoadingPlans } = useCarePlans(admissionUuid || '')
  const completeCarePlan = useCompleteCarePlan()

  if (!admissionUuid) return null

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
      {/* Nursing Notes */}
      <Card className="medical-card">
        <CardHeader className="pb-3">
          <CardTitle className="text-base font-semibold flex items-center gap-2">
            <FileText className="w-4 h-4 text-amber-600" />
            {t('nursing.notesTitle')}
          </CardTitle>
        </CardHeader>
        <CardContent className="p-0">
          <ScrollArea className="h-[240px] p-4 pt-0">
            {isLoadingNotes ? (
              <p className="text-xs text-muted-foreground text-center py-4">{t('nursing.loadingNotes')}</p>
            ) : notes.length === 0 ? (
              <p className="text-xs text-muted-foreground text-center py-4">{t('nursing.noNotes')}</p>
            ) : (
              <div className="space-y-3">
                {notes.map(n => (
                  <div key={n.uuid} className="p-2.5 rounded-lg border bg-muted/20 space-y-1">
                    <div className="flex items-center justify-between">
                      <Badge variant="outline" className="text-[9px]">{n.note_type}</Badge>
                      <span className="text-[9px] text-muted-foreground">{n.author_name || t('header.anonymousUser')}</span>
                    </div>
                    <p className="text-xs">{n.content}</p>
                  </div>
                ))}
              </div>
            )}
          </ScrollArea>
        </CardContent>
      </Card>

      {/* Care Plans */}
      <Card className="medical-card">
        <CardHeader className="pb-3">
          <CardTitle className="text-base font-semibold flex items-center gap-2">
            <ClipboardList className="w-4 h-4 text-violet-600" />
            {t('nursing.carePlansTitle')}
          </CardTitle>
        </CardHeader>
        <CardContent className="p-0">
          <ScrollArea className="h-[240px] p-4 pt-0">
            {isLoadingPlans ? (
              <p className="text-xs text-muted-foreground text-center py-4">{t('nursing.loadingPlans')}</p>
            ) : carePlans.length === 0 ? (
              <p className="text-xs text-muted-foreground text-center py-4">{t('nursing.noCarePlans')}</p>
            ) : (
              <div className="space-y-3">
                {carePlans.map(cp => (
                  <div key={cp.uuid} className="p-2.5 rounded-lg border bg-muted/20 space-y-1">
                    <div className="flex items-center justify-between">
                      <span className="text-xs font-bold">{cp.title}</span>
                      <Badge className={cp.status === 'completed' ? 'bg-emerald-500 text-white text-[9px]' : 'bg-blue-500 text-white text-[9px]'}>
                        {t(statusKey(cp.status))}
                      </Badge>
                    </div>
                    <p className="text-[11px] text-muted-foreground"><span className="font-semibold">{t('nursing.goalLabel')}</span> {cp.goal}</p>
                    <p className="text-[11px] text-muted-foreground"><span className="font-semibold">{t('nursing.interventionsLabel')}</span> {cp.interventions}</p>
                    {cp.status === 'active' && (
                      <Button size="sm" variant="outline" className="h-6 text-[10px] mt-1" onClick={() => completeCarePlan.mutate({ carePlanUuid: cp.uuid })}>
                        {t('nursing.markCompleted')}
                      </Button>
                    )}
                  </div>
                ))}
              </div>
            )}
          </ScrollArea>
        </CardContent>
      </Card>
    </div>
  )
}

// ─── Main Nursing Page Component ──────────────────────────────────────────────

export function NursingPage() {
  const { language } = useAppStore()
  const t = useT()

  const { data: apiAdmissions = [] } = useAdmissions({ status: 'admitted' })
  const [selectedAdmissionUuid, setSelectedAdmissionUuid] = useState<string | null>(null)

  // Dialog States
  const [isVitalsOpen, setIsVitalsOpen] = useState(false)
  const [isNoteOpen, setIsNoteOpen] = useState(false)
  const [isCarePlanOpen, setIsCarePlanOpen] = useState(false)

  // Forms
  const [vitalsForm, setVitalsForm] = useState({ temperature: '', pulse: '', systolic_bp: '', diastolic_bp: '', oxygen_saturation: '', respiratory_rate: '' })
  const [noteForm, setNoteForm] = useState({ note_type: 'routine', content: '' })
  const [carePlanForm, setCarePlanForm] = useState({ title: '', diagnosis_or_problem: '', goal: '', interventions: '' })

  const recordVitals = useRecordVitals()
  const createNote = useCreateNursingNote()
  const createCarePlan = useCreateCarePlan()

  // Select first admission by default if available and none selected
  const activeUuid = selectedAdmissionUuid || (apiAdmissions[0]?.uuid ?? null)

  const handleRecordVitalsSubmit = () => {
    if (!activeUuid) return
    const result = buildVitalsPayload({
      admissionUuid: activeUuid,
      temperature: vitalsForm.temperature,
      pulse: vitalsForm.pulse,
      systolic_bp: vitalsForm.systolic_bp,
      diastolic_bp: vitalsForm.diastolic_bp,
      oxygen_saturation: vitalsForm.oxygen_saturation,
      respiratory_rate: vitalsForm.respiratory_rate,
      blood_glucose: '',
      pain_score: '',
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    const { admissionUuid, ...vitals } = result.data
    recordVitals.mutate({ admissionUuid, vitals }, {
      onSuccess: () => {
        setIsVitalsOpen(false)
        setVitalsForm({ temperature: '', pulse: '', systolic_bp: '', diastolic_bp: '', oxygen_saturation: '', respiratory_rate: '' })
        toast.success(t('nursing.vitalsSaved'))
      }
    })
  }

  const handleCreateNoteSubmit = () => {
    if (!activeUuid) return
    const result = buildNursingNotePayload({
      admissionUuid: activeUuid,
      note_type: noteForm.note_type,
      content: noteForm.content,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    createNote.mutate(result.data, {
      onSuccess: () => {
        setIsNoteOpen(false)
        setNoteForm({ note_type: 'routine', content: '' })
        toast.success(t('nursing.noteSaved'))
      }
    })
  }

  const handleCreateCarePlanSubmit = () => {
    if (!activeUuid) return
    const result = buildCarePlanPayload({
      admissionUuid: activeUuid,
      title: carePlanForm.title,
      diagnosis_or_problem: carePlanForm.diagnosis_or_problem,
      goal: carePlanForm.goal,
      interventions: carePlanForm.interventions,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    createCarePlan.mutate(result.data, {
      onSuccess: () => {
        setIsCarePlanOpen(false)
        setCarePlanForm({ title: '', diagnosis_or_problem: '', goal: '', interventions: '' })
        toast.success(t('nursing.carePlanCreated'))
      }
    })
  }

  const criticalPatients = apiAdmissions.filter(a => a.priority === 'urgent').length
  const warningPatients = apiAdmissions.filter(a => a.priority === 'routine').length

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
    { labelKey: 'nursing.kpi.activeAdmissions', value: apiAdmissions.length, icon: BedDouble, color: 'text-[#038387]', bg: 'bg-[#038387]/10', subKey: 'nursing.kpi.activeAdmissionsSub', subParams: {} },
    { labelKey: 'nursing.kpi.criticalPatients', value: criticalPatients, icon: AlertCircle, color: 'text-rose-600', bg: 'bg-rose-500/10', subKey: 'nursing.kpi.criticalPatientsSub', subParams: { n: fmtNumber(warningPatients, language) } },
    { labelKey: 'nursing.kpi.activeNurses', value: 6, icon: UserRound, color: 'text-violet-600', bg: 'bg-violet-500/10', subKey: 'nursing.kpi.activeNursesSub', subParams: {} },
  ]

  return (
    <motion.div className="space-y-6" initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-3xl font-extrabold tracking-tight">{t('nursing.title')}</h1>
          <p className="text-muted-foreground text-sm mt-1">
            {t('nursing.subtitle')}
          </p>
        </div>
        <div className="flex items-center gap-2">
          <Badge variant="outline" className="gap-1.5 px-3 py-1.5 text-xs">
            <HeartPulse className="w-3 h-3 text-[#038387]" />
            {t('nursing.morningShiftActive')}
          </Badge>
          <Badge variant="secondary" className="gap-1.5 px-3 py-1.5 text-xs">
            <Clock className="w-3 h-3" />
            {fmtClock(new Date(), language, { hour: '2-digit', minute: '2-digit' })}
          </Badge>
        </div>
      </div>

      {/* KPI Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        {kpiCards.map((kpi) => {
          const Icon = kpi.icon
          return (
            <Card key={kpi.labelKey} className="medical-card">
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
          )
        })}
      </div>

      {/* Patient Assignment Cards */}
      <PatientAssignmentCards
        activeUuid={activeUuid}
        onSelect={(uuid) => setSelectedAdmissionUuid(uuid)}
        onOpenVitals={(uuid) => { setSelectedAdmissionUuid(uuid); setIsVitalsOpen(true); }}
        onOpenNote={(uuid) => { setSelectedAdmissionUuid(uuid); setIsNoteOpen(true); }}
        onOpenCarePlan={(uuid) => { setSelectedAdmissionUuid(uuid); setIsCarePlanOpen(true); }}
      />

      {/* Vitals Tracking Panel */}
      <ActiveVitalsPanel admissionUuid={activeUuid} />

      {/* Notes and Care Plans */}
      <ActiveNotesAndCarePlansPanel admissionUuid={activeUuid} />

      {/* ═══════════════ RECORD VITALS DIALOG ═══════════════ */}
      <Dialog open={isVitalsOpen} onOpenChange={setIsVitalsOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('nursing.vitalsDialogTitle')}</DialogTitle>
          </DialogHeader>
          <div className="grid grid-cols-2 gap-3 py-2">
            <div>
              <label className="text-xs font-semibold">{t('nursing.temp')}</label>
              <input type="number" step="0.1" className="w-full h-9 rounded-md border p-2 text-sm" value={vitalsForm.temperature} onChange={(e) => setVitalsForm({ ...vitalsForm, temperature: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.pulse')}</label>
              <input type="number" className="w-full h-9 rounded-md border p-2 text-sm" value={vitalsForm.pulse} onChange={(e) => setVitalsForm({ ...vitalsForm, pulse: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.systolic')}</label>
              <input type="number" className="w-full h-9 rounded-md border p-2 text-sm" value={vitalsForm.systolic_bp} onChange={(e) => setVitalsForm({ ...vitalsForm, systolic_bp: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.diastolic')}</label>
              <input type="number" className="w-full h-9 rounded-md border p-2 text-sm" value={vitalsForm.diastolic_bp} onChange={(e) => setVitalsForm({ ...vitalsForm, diastolic_bp: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.spo2')}</label>
              <input type="number" className="w-full h-9 rounded-md border p-2 text-sm" value={vitalsForm.oxygen_saturation} onChange={(e) => setVitalsForm({ ...vitalsForm, oxygen_saturation: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.respRate')}</label>
              <input type="number" className="w-full h-9 rounded-md border p-2 text-sm" value={vitalsForm.respiratory_rate} onChange={(e) => setVitalsForm({ ...vitalsForm, respiratory_rate: e.target.value })} />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsVitalsOpen(false)}>{t('common.cancel')}</Button>
            <Button className="bg-[#038387] text-white" disabled={recordVitals.isPending} onClick={handleRecordVitalsSubmit}>
              {recordVitals.isPending ? t('common.saving') : t('nursing.saveVitals')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* ═══════════════ RECORD NOTE DIALOG ═══════════════ */}
      <Dialog open={isNoteOpen} onOpenChange={setIsNoteOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('nursing.noteDialogTitle')}</DialogTitle>
          </DialogHeader>
          <div className="space-y-3 py-2">
            <div>
              <label className="text-xs font-semibold">{t('nursing.noteType')}</label>
              <select className="w-full h-9 rounded-md border p-2 text-sm" value={noteForm.note_type} onChange={(e) => setNoteForm({ ...noteForm, note_type: e.target.value })}>
                <option value="routine">{t('status.routine')}</option>
                <option value="shift_change">{t('nursing.noteType.shiftChange')}</option>
                <option value="incident">{t('nursing.noteType.incident')}</option>
                <option value="doctor_order">{t('nursing.noteType.doctorOrder')}</option>
              </select>
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.noteContent')}</label>
              <textarea className="w-full h-24 rounded-md border p-2 text-sm" placeholder={t('nursing.notePlaceholder')} value={noteForm.content} onChange={(e) => setNoteForm({ ...noteForm, content: e.target.value })} />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsNoteOpen(false)}>{t('common.cancel')}</Button>
            <Button className="bg-[#038387] text-white" disabled={createNote.isPending} onClick={handleCreateNoteSubmit}>
              {createNote.isPending ? t('common.saving') : t('nursing.saveNote')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* ═══════════════ CREATE CARE PLAN DIALOG ═══════════════ */}
      <Dialog open={isCarePlanOpen} onOpenChange={setIsCarePlanOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{t('nursing.carePlanDialogTitle')}</DialogTitle>
          </DialogHeader>
          <div className="space-y-3 py-2">
            <div>
              <label className="text-xs font-semibold">{t('nursing.carePlanTitle')}</label>
              <input type="text" className="w-full h-9 rounded-md border p-2 text-sm" value={carePlanForm.title} onChange={(e) => setCarePlanForm({ ...carePlanForm, title: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.diagnosis')}</label>
              <input type="text" className="w-full h-9 rounded-md border p-2 text-sm" value={carePlanForm.diagnosis_or_problem} onChange={(e) => setCarePlanForm({ ...carePlanForm, diagnosis_or_problem: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.goal')}</label>
              <input type="text" className="w-full h-9 rounded-md border p-2 text-sm" value={carePlanForm.goal} onChange={(e) => setCarePlanForm({ ...carePlanForm, goal: e.target.value })} />
            </div>
            <div>
              <label className="text-xs font-semibold">{t('nursing.interventions')}</label>
              <textarea className="w-full h-20 rounded-md border p-2 text-sm" value={carePlanForm.interventions} onChange={(e) => setCarePlanForm({ ...carePlanForm, interventions: e.target.value })} />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" onClick={() => setIsCarePlanOpen(false)}>{t('common.cancel')}</Button>
            <Button className="bg-[#038387] text-white" disabled={createCarePlan.isPending} onClick={handleCreateCarePlanSubmit}>
              {createCarePlan.isPending ? t('common.saving') : t('nursing.createPlan')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </motion.div>
  )
}
