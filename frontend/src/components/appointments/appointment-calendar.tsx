'use client'

import { useState, useMemo, useCallback, useEffect, useRef } from 'react'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, fmtMonthShort, type TranslationKey } from '@/lib/i18n'
import { useAppointments, useDoctors } from '@/hooks/use-api'
import type { AppointmentReadDto } from '@/lib/contracts/appointments'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import {
  Tooltip,
  TooltipContent,
  TooltipProvider,
  TooltipTrigger,
} from '@/components/ui/tooltip'
import {
  ChevronLeft,
  ChevronRight,
  Plus,
  CalendarDays,
  Calendar,
  Clock,
  MapPin,
  User,
} from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'

type ViewMode = 'week' | 'day'

type TFunc = (key: TranslationKey, params?: Record<string, string | number>) => string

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

const DAY_KEYS = [
  'time.day.mon', 'time.day.tue', 'time.day.wed', 'time.day.thu',
  'time.day.fri', 'time.day.sat', 'time.day.sun',
] as const satisfies readonly TranslationKey[]

function getDayKey(index: number): TranslationKey {
  const key = DAY_KEYS[index as keyof typeof DAY_KEYS]
  if (typeof key !== 'string') {
    // Fallback to Monday if out of bounds, preventing runtime errors
    return DAY_KEYS[0]
  }
  return key
}

const HOUR_HEIGHT = 64
const SLOT_HEIGHT = HOUR_HEIGHT / 2
const START_HOUR = 8
const END_HOUR = 18
const TOTAL_HOURS = END_HOUR - START_HOUR
const TOTAL_SLOTS = TOTAL_HOURS * 2
const TOTAL_GRID_HEIGHT = TOTAL_SLOTS * SLOT_HEIGHT

const STATUS_COLORS: Record<string, { bg: string; border: string; text: string; light: string }> = {
  scheduled: { bg: 'bg-[#038387]', border: 'border-s-[#038387]', text: 'text-[#038387]', light: 'bg-[#038387]/10' },
  waiting: { bg: 'bg-sky-500', border: 'border-s-sky-500', text: 'text-sky-600', light: 'bg-sky-500/10' },
  'in-progress': { bg: 'bg-amber-500', border: 'border-s-amber-500', text: 'text-amber-600', light: 'bg-amber-500/10' },
  completed: { bg: 'bg-emerald-500', border: 'border-s-emerald-500', text: 'text-emerald-600', light: 'bg-emerald-500/10' },
  cancelled: { bg: 'bg-rose-500', border: 'border-s-rose-500', text: 'text-rose-600', light: 'bg-rose-500/10' },
  'no-show': { bg: 'bg-gray-400', border: 'border-s-gray-400', text: 'text-gray-500', light: 'bg-gray-400/10' },
}

type StatusColors = { bg: string; border: string; text: string; light: string }

const DEFAULT_STATUS_COLORS: StatusColors = {
  bg: 'bg-[#038387]',
  border: 'border-s-[#038387]',
  text: 'text-[#038387]',
  light: 'bg-[#038387]/10',
}

function statusColors(status: string): StatusColors {
  return STATUS_COLORS[status] ?? DEFAULT_STATUS_COLORS
}

function getMonday(d: Date): Date {
  const date = new Date(d)
  const day = date.getDay()
  const diff = date.getDate() - day + (day === 0 ? -6 : 1)
  date.setDate(diff)
  date.setHours(0, 0, 0, 0)
  return date
}

function formatDateKey(d: Date): string {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

function timeToMinutes(time: string): number {
  const parts = time.split(':')
  const hour = parts[0] !== undefined ? Number(parts[0]) : NaN
  const min = parts[1] !== undefined ? Number(parts[1]) : NaN
  if (Number.isNaN(hour) || Number.isNaN(min)) return 0
  return hour * 60 + min
}

function formatHour(hour: number, t: TFunc): string {
  const h = hour % 12 || 12
  return `${h}:00 ${t(hour < 12 ? 'appointmentCalendar.period.am' : 'appointmentCalendar.period.pm')}`
}

function computeEndTime(time: string, duration: number): string {
  const startMin = timeToMinutes(time)
  const totalMin = startMin + duration
  const endH = Math.floor(totalMin / 60)
  const endM = totalMin % 60
  return `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`
}

function getDefaultWeekStart(): Date {
  return getMonday(new Date())
}

function checkIsToday(day: Date): boolean {
  const today = new Date()
  return day.getDate() === today.getDate() && day.getMonth() === today.getMonth() && day.getFullYear() === today.getFullYear()
}

function getDayIndex(day: Date): number {
  return (day.getDay() + 6) % 7
}

export function AppointmentCalendar() {
  const { language, setCurrentPage, setSelectedPatientId, openAppointmentDialog, dir } = useAppStore()
  const t = useT()

  const { data: allAppointments = [] } = useAppointments()
  const { data: doctors = [] } = useDoctors()

  const [viewMode, setViewMode] = useState<ViewMode>('week')
  const [weekStart, setWeekStart] = useState<Date>(getDefaultWeekStart)
  const [selectedDay, setSelectedDay] = useState<Date>(() => new Date(getDefaultWeekStart()))
  const [currentTime, setCurrentTime] = useState(new Date())
  const [doctorFilter, setDoctorFilter] = useState<string>('all')
  const scrollRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    const interval = setInterval(() => setCurrentTime(new Date()), 60000)
    return () => clearInterval(interval)
  }, [])

  useEffect(() => {
    const handleResize = () => {
      if (window.innerWidth < 768 && viewMode === 'week') setViewMode('day')
    }
    handleResize()
    window.addEventListener('resize', handleResize)
    return () => window.removeEventListener('resize', handleResize)
  }, [viewMode])

  useEffect(() => {
    if (!scrollRef.current) return
    const now = new Date()
    const currentMin = now.getHours() * 60 + now.getMinutes()
    const startMin = START_HOUR * 60
    if (currentMin >= startMin && currentMin <= END_HOUR * 60) {
      scrollRef.current.scrollTop = ((currentMin - startMin) / 30) * SLOT_HEIGHT - 100
    } else {
      scrollRef.current.scrollTop = 0
    }
  }, [weekStart, viewMode])

  const weekDays = useMemo(() => {
    return Array.from({ length: 7 }, (_, i) => {
      const d = new Date(weekStart)
      d.setDate(d.getDate() + i)
      return d
    })
  }, [weekStart])

  const appointmentsByDate = useMemo(() => {
    const map: Record<string, AppointmentReadDto[]> = {}
    const filtered = doctorFilter === 'all' ? allAppointments : allAppointments.filter((a) => a.doctorId === doctorFilter)
    filtered.forEach((apt) => {
      const existing = map[apt.date]
      if (existing !== undefined) {
        existing.push(apt)
      } else {
        map[apt.date] = [apt]
      }
    })
    Object.values(map).forEach((apts) => apts.sort((a, b) => timeToMinutes(a.time) - timeToMinutes(b.time)))
    return map
  }, [doctorFilter, allAppointments])

  const currentTimePosition = useMemo(() => {
    const min = currentTime.getHours() * 60 + currentTime.getMinutes()
    const startMin = START_HOUR * 60
    if (min < startMin || min > END_HOUR * 60) return null
    return ((min - startMin) / 30) * SLOT_HEIGHT
  }, [currentTime])

  const weekRangeLabel = useMemo(() => {
    const startDay = weekStart.getDate()
    const endDay = new Date(weekStart)
    endDay.setDate(endDay.getDate() + 6)
    const endDayNum = endDay.getDate()
    const startMonth = fmtMonthShort(weekStart, language)
    const endMonth = fmtMonthShort(endDay, language)
    const year = weekStart.getFullYear()
    const params = {
      startMonth,
      startDay: fmtNumber(startDay, language),
      endMonth,
      endDay: fmtNumber(endDayNum, language),
      year: fmtNumber(year, language),
    }
    if (startMonth === endMonth) {
      return t('appointmentCalendar.weekRange.sameMonth', params)
    }
    return t('appointmentCalendar.weekRange.crossMonth', params)
  }, [weekStart, language, t])

  const goToPrevWeek = useCallback(() => {
    const s = new Date(weekStart)
    s.setDate(s.getDate() - 7)
    setWeekStart(s)
    setSelectedDay(new Date(s))
  }, [weekStart])

  const goToNextWeek = useCallback(() => {
    const s = new Date(weekStart)
    s.setDate(s.getDate() + 7)
    setWeekStart(s)
    setSelectedDay(new Date(s))
  }, [weekStart])

  const goToToday = useCallback(() => {
    const today = new Date()
    setWeekStart(getMonday(today))
    setSelectedDay(new Date(today))
  }, [])

  const isCurrentWeek = useMemo(() => {
    const today = new Date()
    return formatDateKey(getMonday(today)) === formatDateKey(weekStart)
  }, [weekStart])

  const handleAppointmentClick = (apt: AppointmentReadDto) => {
    setSelectedPatientId(apt.patientId)
    setCurrentPage('patient-detail')
  }

  const handleSlotClick = () => {
    openAppointmentDialog()
  }

  const timeLabels = useMemo(() => Array.from({ length: TOTAL_HOURS + 1 }, (_, i) => START_HOUR + i), [])

  const renderAppointmentBlock = (apt: AppointmentReadDto, compact: boolean, idx: number) => {
    const startMin = timeToMinutes(apt.time)
    const top = ((startMin - START_HOUR * 60) / 30) * SLOT_HEIGHT
    const height = (apt.duration / 30) * SLOT_HEIGHT
    const colors = statusColors(apt.status)
    const endTime = computeEndTime(apt.time, apt.duration)

    return (
      <motion.div
        key={apt.id}
        initial={{ opacity: 0, scale: 0.92, y: 4 }}
        animate={{ opacity: 1, scale: 1, y: 0 }}
        exit={{ opacity: 0, scale: 0.92 }}
        transition={{ duration: 0.2, type: 'spring', stiffness: 350, damping: 28, delay: idx * 0.03 }}
        className={`absolute left-0.5 right-0.5 rounded-lg border-s-[3px] ${colors.border} ${colors.light} overflow-hidden cursor-pointer group hover:shadow-md transition-shadow z-10`}
        style={{ top: `${top + 1}px`, height: `${Math.max(height - 2, 18)}px` }}
        onClick={() => handleAppointmentClick(apt)}
      >
        <TooltipProvider delayDuration={150}>
          <Tooltip>
            <TooltipTrigger asChild>
              <div className="p-1.5 h-full flex flex-col justify-start">
                {(!compact || height >= 36) && (
                  <p className={`text-[10px] font-semibold ${colors.text} leading-tight truncate`}>{apt.patientName}</p>
                )}
                {(!compact || height >= 56) && (
                  <p className="text-[9px] text-muted-foreground leading-tight truncate">{apt.doctorName.replace('Dr. ', '')}</p>
                )}
                {(!compact || height >= 72) && (
                  <p className="text-[9px] text-muted-foreground/70 leading-tight truncate mt-0.5">{apt.time} - {endTime}</p>
                )}
                {compact && height < 36 && (
                  <p className={`text-[9px] font-medium ${colors.text} leading-tight truncate`}>{apt.time}</p>
                )}
              </div>
            </TooltipTrigger>
            <TooltipContent side={dir === 'rtl' ? 'left' : 'right'} className="max-w-[240px]">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-3">
                  <p className="font-semibold text-sm">{apt.patientName}</p>
                  <Badge className={`border-0 text-[9px] h-4 px-1.5 ${colors.bg} text-white`}>{t(statusKey(apt.status))}</Badge>
                </div>
                <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                  <User className="w-3 h-3" />{apt.doctorName}
                </div>
                <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                  <Clock className="w-3 h-3" />{apt.time} - {endTime} ({apt.duration}min)
                </div>
                <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                  <MapPin className="w-3 h-3" />{apt.room}
                </div>
                <div className="flex items-center gap-2 mt-1">
                  <Badge className="border-0 text-[9px] h-4 px-1.5 bg-[#038387]/10 text-[#038387]">{t(typeKey(apt.type))}</Badge>
                  <span className="text-[10px] text-muted-foreground">{apt.doctorSpecialty}</span>
                </div>
                {apt.notes && <p className="text-[11px] text-muted-foreground/70 italic pt-1 border-t border-border/40">{apt.notes}</p>}
              </div>
            </TooltipContent>
          </Tooltip>
        </TooltipProvider>
      </motion.div>
    )
  }

  const renderDayColumn = (day: Date, compact: boolean) => {
    const dateKey = formatDateKey(day)
    const appointments = appointmentsByDate[dateKey] || []
    const dayIdx = getDayIndex(day)
    const dayName = t(getDayKey(dayIdx))
    const dayNum = day.getDate()
    const today = checkIsToday(day)
    const showCurrentTimeLine = today && currentTimePosition !== null

    return (
      <div className={`flex flex-col flex-1 min-w-0 border-x border-border/30 ${today ? 'bg-[#038387]/[0.015]' : ''}`}>
        <div className={`flex flex-col items-center py-2 px-1 border-b border-border/50 shrink-0 transition-colors ${today ? 'bg-[#038387]/8' : 'bg-muted/20'}`}>
          <span className={`text-[11px] font-medium uppercase tracking-wider ${today ? 'text-[#038387]' : 'text-muted-foreground'}`}>{dayName}</span>
          <span className={`text-base font-bold leading-tight mt-0.5 rounded-full w-7 h-7 flex items-center justify-center text-sm transition-colors ${today ? 'bg-[#038387] text-white' : 'text-foreground'}`}>{dayNum}</span>
        </div>
        <div className="relative flex-1">
          {Array.from({ length: TOTAL_SLOTS + 1 }, (_, i) => (
            <div key={`half-${i}`} className={`absolute left-0 right-0 ${i % 2 === 0 ? 'border-t border-border/50' : 'border-t border-border/20'}`} style={{ top: i * SLOT_HEIGHT }} />
          ))}
          <AnimatePresence mode="popLayout">
            {appointments.map((apt, idx) => renderAppointmentBlock(apt, compact, idx))}
          </AnimatePresence>
          {showCurrentTimeLine && (
            <div className="absolute left-0 right-0 z-20 pointer-events-none" style={{ top: `${currentTimePosition}px` }}>
              <div className="flex items-center">
                <div className="w-2 h-2 rounded-full bg-rose-500 -ms-1 shrink-0 ring-2 ring-rose-500/30" />
                <div className="flex-1 h-[2px] bg-rose-500" />
              </div>
            </div>
          )}
        </div>
      </div>
    )
  }

  const renderDayView = () => {
    const dateKey = formatDateKey(selectedDay)
    const appointments = appointmentsByDate[dateKey] || []
    const today = checkIsToday(selectedDay)
    const showCurrentTimeLine = today && currentTimePosition !== null
    const dayIdx = getDayIndex(selectedDay)

    return (
      <div className="flex flex-col h-[700px]">
        <div className="border-b border-border/50 bg-muted/20 px-4 py-3 flex items-center justify-between shrink-0">
          <div className="flex items-center gap-3">
            <div className={`w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold shrink-0 ${today ? 'bg-[#038387] text-white' : 'bg-muted text-foreground'}`}>{selectedDay.getDate()}</div>
            <div>
              <p className="text-sm font-semibold">
                {t('appointmentCalendar.dayView.title', {
                  dayName: t(getDayKey(dayIdx)),
                  day: fmtNumber(selectedDay.getDate(), language),
                  month: fmtMonthShort(selectedDay, language),
                  year: fmtNumber(selectedDay.getFullYear(), language),
                })}
              </p>
              <p className="text-xs text-muted-foreground">
                {t('dashboard.appointmentCount', { n: fmtNumber(appointments.length, language) })}
              </p>
            </div>
          </div>
          <div className="hidden sm:flex items-center gap-1">
            {weekDays.map((day) => {
              const isSelected = formatDateKey(day) === dateKey
              const isDayToday = checkIsToday(day)
              const hasApts = (appointmentsByDate[formatDateKey(day)]?.length || 0) > 0
              return (
                <button
                  key={formatDateKey(day)}
                  onClick={() => setSelectedDay(new Date(day))}
                  className={`flex flex-col items-center px-2 py-1.5 rounded-lg text-[10px] font-medium transition-all relative ${isSelected ? 'bg-[#038387] text-white' : isDayToday ? 'text-[#038387] bg-[#038387]/10' : 'text-muted-foreground hover:bg-muted'}`}
                >
                  {t(getDayKey(getDayIndex(day)))}
                  <span className="text-xs font-bold mt-0.5">{day.getDate()}</span>
                  {hasApts && !isSelected && <span className="absolute bottom-0.5 w-1 h-1 rounded-full bg-[#038387]" />}
                </button>
              )
            })}
          </div>
        </div>
        <div className="flex flex-1 min-h-0">
          <div className="w-16 shrink-0 border-e border-border/50 bg-muted/20">
            <div className="overflow-y-auto h-full">
              <div className="relative" style={{ height: `${TOTAL_GRID_HEIGHT}px` }}>
                {timeLabels.map((hour) => (
                  <div key={hour} className="absolute text-[11px] text-muted-foreground font-medium -top-2.5 text-end pe-3" style={{ top: `${(hour - START_HOUR) * HOUR_HEIGHT}px` }}>{formatHour(hour, t)}</div>
                ))}
              </div>
            </div>
          </div>
          <div className="flex-1 min-w-0">
            <div className="overflow-y-auto h-full" ref={scrollRef}>
              <div className="relative" style={{ height: `${TOTAL_GRID_HEIGHT}px` }}>
                {Array.from({ length: TOTAL_SLOTS + 1 }, (_, i) => (
                  <div key={`dhalf-${i}`} className={`absolute left-0 right-0 ${i % 2 === 0 ? 'border-t border-border/50' : 'border-t border-border/20'}`} style={{ top: i * SLOT_HEIGHT }} />
                ))}
                {Array.from({ length: TOTAL_HOURS }, (_, i) => (
                  <div
                    key={`slot-${i}`}
                    className="absolute left-1 right-1 hover:bg-[#038387]/5 transition-colors cursor-pointer rounded-sm"
                    style={{ top: `${i * HOUR_HEIGHT}px`, height: `${HOUR_HEIGHT}px` }}
                    onClick={handleSlotClick}
                  />
                ))}
                <AnimatePresence mode="popLayout">
                  {appointments.map((apt, idx) => {
                    const startMin = timeToMinutes(apt.time)
                    const top = ((startMin - START_HOUR * 60) / 30) * SLOT_HEIGHT
                    const height = (apt.duration / 30) * SLOT_HEIGHT
                    const colors = statusColors(apt.status)
                    const endTime = computeEndTime(apt.time, apt.duration)

                    return (
                      <motion.div
                        key={apt.id}
                        initial={{ opacity: 0, scale: 0.95, y: 5 }}
                        animate={{ opacity: 1, scale: 1, y: 0 }}
                        exit={{ opacity: 0, scale: 0.95, y: -5 }}
                        transition={{ duration: 0.2, type: 'spring', stiffness: 300, damping: 25, delay: idx * 0.04 }}
                        className={`absolute left-1 right-1 rounded-lg border-s-[4px] ${colors.border} ${colors.light} overflow-hidden cursor-pointer group hover:shadow-lg transition-all hover:brightness-105 z-10`}
                        style={{ top: `${top + 1}px`, height: `${Math.max(height - 2, 22)}px` }}
                        onClick={() => handleAppointmentClick(apt)}
                      >
                        <div className="p-2 h-full flex flex-col justify-start">
                          <div className="flex items-start justify-between gap-1">
                            <div className="min-w-0 flex-1">
                              <p className={`text-xs font-semibold ${colors.text} leading-tight truncate`}>{apt.patientName}</p>
                              <p className="text-[11px] text-muted-foreground leading-tight truncate mt-0.5">{apt.doctorName}</p>
                            </div>
                            <Badge className={`border-0 text-[9px] h-4 px-1.5 shrink-0 ${colors.bg} text-white`}>{t(statusKey(apt.status))}</Badge>
                          </div>
                          {height >= 60 && (
                            <div className="flex items-center gap-3 mt-1.5 text-[10px] text-muted-foreground">
                              <span className="flex items-center gap-0.5"><Clock className="w-2.5 h-2.5" />{apt.time} - {endTime}</span>
                              <span className="flex items-center gap-0.5"><MapPin className="w-2.5 h-2.5" />{apt.room}</span>
                            </div>
                          )}
                          {height >= 80 && (
                            <div className="flex items-center gap-2 mt-1">
                              <Badge className="border-0 text-[9px] h-4 px-1.5 bg-[#038387]/10 text-[#038387]">{t(typeKey(apt.type))}</Badge>
                              {apt.notes && <p className="text-[10px] text-muted-foreground/60 truncate">{apt.notes}</p>}
                            </div>
                          )}
                        </div>
                      </motion.div>
                    )
                  })}
                </AnimatePresence>
                {showCurrentTimeLine && (
                  <div className="absolute left-0 right-0 z-20 pointer-events-none" style={{ top: `${currentTimePosition}px` }}>
                    <div className="flex items-center">
                      <div className="w-2.5 h-2.5 rounded-full bg-rose-500 -ms-1 shrink-0 ring-2 ring-rose-500/30" />
                      <div className="flex-1 h-[2px] bg-rose-500" />
                    </div>
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      </div>
    )
  }

  const renderWeekView = () => (
    <div className="flex flex-col h-[700px]">
      <div className="flex flex-1 min-h-0">
        <div className="w-14 shrink-0 border-e border-border/50 bg-muted/20">
          <div className="h-[52px] border-b border-border/50" />
          <div className="relative" style={{ height: `${TOTAL_GRID_HEIGHT}px` }}>
            {timeLabels.map((hour) => (
              <div key={hour} className="absolute text-[10px] text-muted-foreground font-medium -top-2 text-end pe-2" style={{ top: `${(hour - START_HOUR) * HOUR_HEIGHT}px` }}>{formatHour(hour, t)}</div>
            ))}
          </div>
        </div>
        <div className="flex flex-1 min-w-0">
          <div ref={scrollRef} className="flex flex-1 overflow-y-auto overflow-x-hidden">
            <div className="flex flex-1" style={{ minHeight: `${TOTAL_GRID_HEIGHT + 52}px` }}>
              {weekDays.map((day) => renderDayColumn(day, true))}
            </div>
          </div>
        </div>
      </div>
    </div>
  )

  return (
    <div className="space-y-4">
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div className="flex items-center gap-2 flex-wrap">
          <div className="flex items-center bg-muted/60 rounded-lg p-0.5">
            <button
              onClick={() => setViewMode('week')}
              className={`flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition-all ${viewMode === 'week' ? 'bg-white text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'}`}
            >
              <CalendarDays className="w-3.5 h-3.5" />
              {t('appointmentCalendar.view.week')}
            </button>
            <button
              onClick={() => setViewMode('day')}
              className={`flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition-all ${viewMode === 'day' ? 'bg-white text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'}`}
            >
              <Calendar className="w-3.5 h-3.5" />
              {t('appointmentCalendar.view.day')}
            </button>
          </div>
          <div className="w-px h-6 bg-border hidden sm:block" />
          <div className="flex items-center gap-1">
            <Button variant="outline" size="icon" className="h-11 w-11 lg:h-9 lg:w-9" onClick={dir === 'rtl' ? goToNextWeek : goToPrevWeek}>
              <ChevronLeft className="w-4 h-4" />
            </Button>
            <Button
              variant={isCurrentWeek ? 'default' : 'outline'}
              size="sm"
              className={`h-7 text-xs px-2.5 ${isCurrentWeek ? 'bg-[#038387] hover:bg-[#038387]/90 text-white' : ''}`}
              onClick={goToToday}
            >
              {t('common.today')}
            </Button>
            <Button variant="outline" size="icon" className="h-11 w-11 lg:h-9 lg:w-9" onClick={dir === 'rtl' ? goToPrevWeek : goToNextWeek}>
              <ChevronRight className="w-4 h-4" />
            </Button>
          </div>
          <AnimatePresence mode="wait">
            <motion.span
              key={formatDateKey(weekStart)}
              initial={{ opacity: 0, y: -5 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: 5 }}
              transition={{ duration: 0.15 }}
              className="text-sm font-semibold text-foreground min-w-[180px] text-center"
            >
              {weekRangeLabel}
            </motion.span>
          </AnimatePresence>
        </div>
        <div className="flex items-center gap-2">
          <Select value={doctorFilter} onValueChange={setDoctorFilter}>
            <SelectTrigger className="h-7 text-xs w-[160px] border-border/60">
              <SelectValue placeholder={t('appointments.filter.allDoctors')} />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">{t('appointments.filter.allDoctors')}</SelectItem>
              {doctors.map((doc) => (
                <SelectItem key={doc.id} value={doc.id}>{doc.name}</SelectItem>
              ))}
            </SelectContent>
          </Select>
          <Button size="sm" className="h-7 text-xs gap-1.5 bg-[#038387] hover:bg-[#038387]/90 text-white" onClick={openAppointmentDialog}>
            <Plus className="w-3.5 h-3.5" />
            {t('appointments.newAppointment')}
          </Button>
        </div>
      </div>
      <AnimatePresence mode="wait">
        <motion.div
          key={viewMode}
          initial={{ opacity: 0, x: viewMode === 'day' ? (dir === 'rtl' ? 20 : -20) : (dir === 'rtl' ? -20 : 20) }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: viewMode === 'day' ? (dir === 'rtl' ? -20 : 20) : (dir === 'rtl' ? 20 : -20) }}
          transition={{ duration: 0.2, ease: 'easeInOut' }}
          className="border rounded-xl overflow-hidden bg-background shadow-sm"
        >
          {viewMode === 'week' ? renderWeekView() : renderDayView()}
        </motion.div>
      </AnimatePresence>
      <div className="flex items-center gap-4 flex-wrap px-1">
        <span className="text-[11px] text-muted-foreground font-medium">{t('appointmentCalendar.statusLegend')}</span>
        {(Object.keys(STATUS_COLORS) as Array<keyof typeof STATUS_COLORS>).map((status) => {
          const colors = statusColors(status as string)
          return (
            <div key={status} className="flex items-center gap-1.5">
              <div className={`w-2.5 h-2.5 rounded-sm ${colors.bg}`} />
              <span className="text-[11px] text-muted-foreground">{t(statusKey(status))}</span>
            </div>
          )
        })}
      </div>
    </div>
  )
}
