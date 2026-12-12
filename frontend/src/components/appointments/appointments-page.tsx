'use client'

import { useState, useMemo } from 'react'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, fmtClock, type TranslationKey } from '@/lib/i18n'
import { useAppointments, useDoctors } from '@/hooks/use-api'
import type { AppointmentReadDto } from '@/lib/contracts/appointments'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import {
  Calendar, CalendarDays, Clock, Plus, Search,
  CheckCircle2, CircleDot, Timer, AlertCircle,
  Stethoscope, MapPin, FileText, LayoutList,
  type LucideIcon,
} from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'
import { AppointmentCalendar } from './appointment-calendar'

type AppointmentStatus = 'all' | 'scheduled' | 'waiting' | 'in-progress' | 'completed' | 'cancelled' | 'no-show'

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'in-progress': return 'status.inProgress'
    case 'no-show': return 'status.noShow'
    default: return `status.${raw}` as TranslationKey
  }
}

function typeKey(raw: string): TranslationKey {
  return `apptType.${raw}` as TranslationKey
}

interface KpiCard {
  labelKey: TranslationKey
  value: number
  icon: LucideIcon
  color: string
  bg: string
}

export function AppointmentsPage() {
  const { language, setCurrentPage, setSelectedPatientId, openAppointmentDialog } = useAppStore()
  const t = useT()

  const { data: appointments = [], isLoading, isError, refetch } = useAppointments()
  const { data: doctors = [] } = useDoctors()

  const [viewMode, setViewMode] = useState<'list' | 'calendar'>('list')
  const [searchQuery, setSearchQuery] = useState('')
  const [statusTab, setStatusTab] = useState<AppointmentStatus>('all')
  const [dateFilter, setDateFilter] = useState<string>('all')
  const [doctorFilter, setDoctorFilter] = useState<string>('all')

  const filteredAppointments = useMemo(() => {
    return appointments.filter((apt: AppointmentReadDto) => {
      const matchesSearch =
        searchQuery === '' ||
        (apt.patientName as string).toLowerCase().includes(searchQuery.toLowerCase()) ||
        (apt.doctorName as string).toLowerCase().includes(searchQuery.toLowerCase()) ||
        (apt.notes as string).toLowerCase().includes(searchQuery.toLowerCase())

      const matchesStatus = statusTab === 'all' || apt.status === statusTab
      const matchesDate = dateFilter === 'all' || apt.date === dateFilter
      const matchesDoctor = doctorFilter === 'all' || apt.doctorId === doctorFilter

      return matchesSearch && matchesStatus && matchesDate && matchesDoctor
    })
  }, [searchQuery, statusTab, dateFilter, doctorFilter, appointments])

  const uniqueDates: string[] = Array.from(new Set<string>(appointments.map((a) => a.date))).sort().reverse()

  const statusCounts = useMemo(() => {
    const counts: Record<string, number> = { all: appointments.length }
    appointments.forEach((a: AppointmentReadDto) => {
      counts[a.status as string] = (counts[a.status as string] || 0) + 1
    })
    return counts
  }, [appointments])

  const kpiCards: KpiCard[] = [
    {
      labelKey: 'appointments.kpi.total',
      value: appointments.length,
      icon: CalendarDays,
      color: 'text-[#038387]',
      bg: 'bg-[#038387]/10',
    },
    {
      labelKey: 'appointments.kpi.today',
      value: appointments.filter((a: AppointmentReadDto) => a.date === new Date().toISOString().slice(0, 10)).length,
      icon: Calendar,
      color: 'text-blue-600',
      bg: 'bg-blue-500/10',
    },
    {
      labelKey: 'status.inProgress',
      value: appointments.filter((a: AppointmentReadDto) => a.status === 'in-progress').length,
      icon: CircleDot,
      color: 'text-amber-600',
      bg: 'bg-amber-500/10',
    },
    {
      labelKey: 'status.completed',
      value: appointments.filter((a: AppointmentReadDto) => a.status === 'completed').length,
      icon: CheckCircle2,
      color: 'text-emerald-600',
      bg: 'bg-emerald-500/10',
    },
    {
      labelKey: 'status.waiting',
      value: appointments.filter((a: AppointmentReadDto) => a.status === 'waiting').length,
      icon: Timer,
      color: 'text-cyan-600',
      bg: 'bg-cyan-500/10',
    },
    {
      labelKey: 'appointments.kpi.cancelledNoShow',
      value:
        appointments.filter((a) => a.status === 'cancelled' || a.status === 'no-show')
          .length,
      icon: AlertCircle,
      color: 'text-rose-600',
      bg: 'bg-rose-500/10',
    },
  ]

  type StatusConfig = { color: string; icon: React.ComponentType<{ className?: string }>; bgColor: string }

  const DEFAULT_STATUS_CONFIG: StatusConfig = {
    color: 'text-[#038387]',
    icon: Clock,
    bgColor: 'bg-[#038387]/10',
  }

  function getStatusConfig(status: string): StatusConfig {
    const configs: Record<string, StatusConfig> = {
      scheduled: DEFAULT_STATUS_CONFIG,
      waiting: {
        color: 'text-cyan-600',
        icon: Timer,
        bgColor: 'bg-cyan-500/10',
      },
      'in-progress': {
        color: 'text-amber-600',
        icon: CircleDot,
        bgColor: 'bg-amber-500/10',
      },
      completed: {
        color: 'text-emerald-600',
        icon: CheckCircle2,
        bgColor: 'bg-emerald-500/10',
      },
      cancelled: {
        color: 'text-rose-600',
        icon: AlertCircle,
        bgColor: 'bg-rose-500/10',
      },
      'no-show': {
        color: 'text-gray-500',
        icon: AlertCircle,
        bgColor: 'bg-gray-500/10',
      },
    }
    return configs[status] ?? DEFAULT_STATUS_CONFIG
  }

  function getStatusBadge(status: string) {
    const config = getStatusConfig(status)
    const Icon = config.icon
    return (
      <Badge variant="outline" className={`text-[10px] px-2 py-0 gap-1 ${config.color} border-current/20`}>
        <Icon className="w-3 h-3" />
        {t(statusKey(status))}
      </Badge>
    )
  }

  function getTypeBadge(type: string) {
    const typeColors: Record<string, string> = {
      consultation: 'bg-[#038387]/10 text-[#038387]',
      'follow-up': 'bg-blue-500/10 text-blue-600',
      emergency: 'bg-rose-500/10 text-rose-600',
      telemedicine: 'bg-violet-500/10 text-violet-600',
      lab: 'bg-cyan-500/10 text-cyan-600',
      imaging: 'bg-amber-500/10 text-amber-600',
    }
    return (
      <Badge className={`border-0 text-[10px] ${typeColors[type] || ''}`}>
        {t(typeKey(type))}
      </Badge>
    )
  }

  function formatDate(dateStr: string) {
    return fmtClock(dateStr, language, { weekday: 'short', month: 'short', day: 'numeric' })
  }

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-3xl font-extrabold tracking-tight">
            {t('appointments.title')}
          </h1>
          <p className="text-muted-foreground text-sm mt-1">
            {t('appointments.subtitle')}
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <div className="flex items-center bg-muted/60 rounded-lg p-0.5">
            <button
              onClick={() => setViewMode('list')}
              className={`flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition-all ${
                viewMode === 'list'
                  ? 'bg-white text-foreground shadow-sm'
                  : 'text-muted-foreground hover:text-foreground'
              }`}
            >
              <LayoutList className="w-3.5 h-3.5" />
              {t('appointments.view.list')}
            </button>
            <button
              onClick={() => setViewMode('calendar')}
              className={`flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition-all ${
                viewMode === 'calendar'
                  ? 'bg-white text-foreground shadow-sm'
                  : 'text-muted-foreground hover:text-foreground'
              }`}
            >
              <CalendarDays className="w-3.5 h-3.5" />
              {t('appointments.view.calendar')}
            </button>
          </div>
          <Button
            size="sm"
            className="h-8 text-xs gap-1.5 bg-[#038387] hover:bg-[#038387]/90 text-white"
            onClick={openAppointmentDialog}
          >
            <Plus className="w-3.5 h-3.5" />
            {t('appointments.newAppointment')}
          </Button>
        </div>
      </div>

      <AnimatePresence mode="wait">
        {viewMode === 'calendar' ? (
          <motion.div
            key="calendar"
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -10 }}
            transition={{ duration: 0.2 }}
          >
            <AppointmentCalendar />
          </motion.div>
        ) : (
          <motion.div
            key="list"
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -10 }}
            transition={{ duration: 0.2 }}
            className="space-y-6"
          >
            {/* KPI Cards */}
            <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
              {kpiCards.map((kpi, index) => {
                const Icon = kpi.icon
                return (
                  <motion.div
                    key={kpi.labelKey}
                    initial={{ opacity: 0, y: 20 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ delay: index * 0.04 }}
                  >
                    <Card className="medical-card">
                      <CardContent className="p-3">
                        <div className="flex items-center justify-between">
                          <div>
                            <p className="text-[10px] text-muted-foreground font-medium leading-tight">
                              {t(kpi.labelKey)}
                            </p>
                            <p className="text-xl font-bold tracking-tight mt-1">{kpi.value}</p>
                          </div>
                          <div
                            className={`w-8 h-8 rounded-lg ${kpi.bg} flex items-center justify-center`}
                          >
                            <Icon className={`w-4 h-4 ${kpi.color}`} />
                          </div>
                        </div>
                      </CardContent>
                    </Card>
                  </motion.div>
                )
              })}
            </div>

            {/* Filters */}
            <Card>
              <CardContent className="p-4">
                <div className="flex flex-col md:flex-row gap-3">
                  <div className="relative flex-1">
                    <Search className="absolute start-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
                    <Input
                      placeholder={t('appointments.searchPlaceholder')}
                      className="ps-9 h-9 text-sm"
                      value={searchQuery}
                      onChange={(e) => setSearchQuery(e.target.value)}
                    />
                  </div>
                  <div className="flex items-center gap-2 flex-wrap">
                    <div className="flex items-center gap-1.5">
                      <Calendar className="w-4 h-4 text-muted-foreground" />
                      <Select value={dateFilter} onValueChange={setDateFilter}>
                        <SelectTrigger className="h-9 text-xs w-[140px]">
                          <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value="all">
                            {t('appointments.filter.allDates')}
                          </SelectItem>
                          {uniqueDates.map((date) => (
                            <SelectItem key={date} value={date}>
                              {formatDate(date)}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>
                    <div className="flex items-center gap-1.5">
                      <Stethoscope className="w-4 h-4 text-muted-foreground" />
                      <Select value={doctorFilter} onValueChange={setDoctorFilter}>
                        <SelectTrigger className="h-9 text-xs w-[160px]">
                          <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value="all">
                            {t('appointments.filter.allDoctors')}
                          </SelectItem>
                          {doctors.map((doc) => (
                            <SelectItem key={doc.id} value={doc.id}>
                              {doc.name}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>
                  </div>
                </div>
              </CardContent>
            </Card>

            {/* Status Tabs + Appointments List */}
            <Card>
              <CardHeader className="pb-3">
                <div className="flex items-center justify-between">
                  <div>
                    <CardTitle className="text-base font-semibold">
                      {t('appointments.listTitle')}
                    </CardTitle>
                    <CardDescription className="text-xs mt-0.5">
                      {t('appointments.count', { n: fmtNumber(filteredAppointments.length, language) })}
                    </CardDescription>
                  </div>
                </div>
              </CardHeader>
              <CardContent className="p-0">
                {/* Status Tabs */}
                <Tabs value={statusTab} onValueChange={(v) => setStatusTab(v as AppointmentStatus)} className="px-4 pt-0">
                  <div className="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                  <TabsList className="mb-4 flex-wrap h-auto gap-1 p-1 min-w-max">
                    <TabsTrigger value="all" className="text-[11px] h-7 px-2.5 gap-1">
                      {t('common.all')} ({fmtNumber(statusCounts.all || 0, language)})
                    </TabsTrigger>
                    <TabsTrigger value="scheduled" className="text-[11px] h-7 px-2.5 gap-1">
                      <Clock className="w-3 h-3" />
                      {t('status.scheduled')} ({fmtNumber(statusCounts.scheduled || 0, language)})
                    </TabsTrigger>
                    <TabsTrigger value="waiting" className="text-[11px] h-7 px-2.5 gap-1">
                      <Timer className="w-3 h-3" />
                      {t('status.waiting')} ({fmtNumber(statusCounts.waiting || 0, language)})
                    </TabsTrigger>
                    <TabsTrigger value="in-progress" className="text-[11px] h-7 px-2.5 gap-1">
                      <CircleDot className="w-3 h-3" />
                      {t('status.inProgress')} ({fmtNumber(statusCounts['in-progress'] || 0, language)})
                    </TabsTrigger>
                    <TabsTrigger value="completed" className="text-[11px] h-7 px-2.5 gap-1">
                      <CheckCircle2 className="w-3 h-3" />
                      {t('status.completed')} ({fmtNumber(statusCounts.completed || 0, language)})
                    </TabsTrigger>
                    <TabsTrigger value="cancelled" className="text-[11px] h-7 px-2.5 gap-1">
                      <AlertCircle className="w-3 h-3" />
                      {t('status.cancelled')} ({fmtNumber(statusCounts.cancelled || 0, language)})
                    </TabsTrigger>
                  </TabsList>
                  </div>
                </Tabs>

                {/* Appointments List */}
                <div className="max-h-[500px] overflow-y-auto">
                  {filteredAppointments.length === 0 ? (
                    <div className="flex flex-col items-center justify-center py-16 gap-3 text-muted-foreground">
                      <Calendar className="w-10 h-10" />
                      <p className="text-sm font-medium">{t('appointments.empty.title')}</p>
                      <p className="text-xs">{t('appointments.empty.subtitle')}</p>
                    </div>
                  ) : (
                    <div className="divide-y">
                      {filteredAppointments.map((apt, index) => {
                        const statusConfig = getStatusConfig(apt.status)
                        const StatusIcon = statusConfig.icon
                        return (
                          <motion.div
                            key={apt.id}
                            initial={{ opacity: 0, x: -10 }}
                            animate={{ opacity: 1, x: 0 }}
                            transition={{ delay: index * 0.03 }}
                            className={`flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 px-4 py-3 hover:bg-muted/30 transition-colors cursor-pointer ${
                              apt.status === 'in-progress' ? 'bg-amber-50/50 dark:bg-amber-950/10' : ''
                            }`}
                            onClick={() => {
                              setSelectedPatientId(apt.patientId)
                              setCurrentPage('patient-detail')
                            }}
                          >
                            {/* Time Block */}
                            <div className="flex items-center gap-3 sm:gap-0 sm:text-center sm:min-w-[52px]">
                              <p className="text-sm font-bold">{apt.time}</p>
                              <p className="text-[10px] text-muted-foreground sm:hidden">· {apt.duration}m</p>
                              <p className="text-[10px] text-muted-foreground hidden sm:block">{apt.duration}m</p>
                            </div>
                            <div className="w-px h-12 bg-border hidden sm:block" />

                            {/* Status Indicator */}
                            <div className={`w-9 h-9 rounded-full ${statusConfig.bgColor} flex items-center justify-center shrink-0`}>
                              <StatusIcon className={`w-4 h-4 ${statusConfig.color}`} />
                            </div>

                            {/* Patient Info */}
                            <div className="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                              <span className="text-xs font-bold text-primary">
                                {apt.patientName.split(' ').map((n) => n[0]).join('').slice(0, 2)}
                              </span>
                            </div>
                            <div className="flex-1 min-w-0">
                              <p className="text-sm font-medium truncate">{apt.patientName}</p>
                              <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                <Stethoscope className="w-3 h-3" />
                                <span className="truncate">{apt.doctorName}</span>
                                <span className="text-muted-foreground/50">·</span>
                                <span className="truncate">{apt.doctorSpecialty}</span>
                              </div>
                            </div>

                            {/* Room & Notes (hidden on mobile) */}
                            <div className="hidden lg:flex flex-col items-end gap-1 shrink-0">
                              <div className="flex items-center gap-1 text-xs text-muted-foreground">
                                <MapPin className="w-3 h-3" />
                                {apt.room}
                              </div>
                              <div className="flex items-center gap-1 text-[11px] text-muted-foreground">
                                <FileText className="w-3 h-3" />
                                <span className="truncate max-w-[150px]">{apt.notes}</span>
                              </div>
                            </div>

                            {/* Date + Badges */}
                            <div className="flex flex-col items-end gap-1.5 shrink-0">
                              <p className="text-[11px] text-muted-foreground font-medium">
                                {formatDate(apt.date)}
                              </p>
                              <div className="flex items-center gap-1.5">
                                {getTypeBadge(apt.type)}
                                {getStatusBadge(apt.status)}
                              </div>
                            </div>
                          </motion.div>
                        )
                      })}
                    </div>
                  )}
                </div>
              </CardContent>
            </Card>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  )
}
