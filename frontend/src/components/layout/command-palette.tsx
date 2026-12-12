'use client'

import React, { useState, useEffect, useCallback, useMemo, useRef } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { useAppStore, type PageKey } from '@/store/app-store'
import { useT, translate } from '@/lib/i18n'
import { usePatients, useDoctors, useAppointments } from '@/hooks/use-api'
import {
  Dialog,
  DialogContent,
  DialogTitle,
} from '@/components/ui/dialog'
import { Badge } from '@/components/ui/badge'
import { Separator } from '@/components/ui/separator'
import {
  Search,
  UserPlus,
  CalendarPlus,
  Pill,
  FlaskConical,
  Users,
  Stethoscope,
  CalendarDays,
  LayoutDashboard,
  FileText,
  Receipt, ShieldCheck,
  BedDouble,
  HeartPulse,
  UserCog,
  Megaphone,
  Calculator,
  BarChart3,
  Brain,
  Settings,
  Bell,
  Clock,
  ArrowRight,
  Command,
  Sparkles,
  Phone,
  CreditCard,
  Building2,
  type LucideIcon,
} from 'lucide-react'

// ── Types ──────────────────────────────────────────────────────────────────

interface CommandPaletteProps {
  open: boolean
  onOpenChange: (open: boolean) => void
}

interface SearchResult {
  id: string
  category: 'patient' | 'doctor' | 'appointment' | 'module' | 'action'
  title: string
  subtitle: string
  icon: LucideIcon
  action: () => void
}

type RecentCategory = 'patient' | 'doctor' | 'appointment' | 'module'

interface RecentItem {
  id: string
  title: string
  subtitle: string
  category: RecentCategory
  timestamp: number
  payload: { patientId?: string; doctorId?: string; page?: string }
}

// ── Constants ────────────────────────────────────────────────────────────────

const RECENT_ITEMS_KEY = 'medcore-recent-items'
const MAX_RECENT_ITEMS = 4

const NAV_MODULES: { id: PageKey; icon: LucideIcon }[] = [
  { id: 'dashboard', icon: LayoutDashboard },
  { id: 'patients', icon: Users },
  { id: 'appointments', icon: CalendarDays },
  { id: 'doctors', icon: Stethoscope },
  { id: 'prescriptions', icon: FileText },
  { id: 'laboratory', icon: FlaskConical },
  { id: 'pharmacy', icon: Pill },
  { id: 'billing', icon: Receipt },
  { id: 'insurance', icon: ShieldCheck },
  { id: 'rooms', icon: BedDouble },
  { id: 'nursing', icon: HeartPulse },
  { id: 'hr', icon: UserCog },
  { id: 'crm', icon: Megaphone },
  { id: 'accounting', icon: Calculator },
  { id: 'reports', icon: BarChart3 },
  { id: 'ai-assistant', icon: Brain },
  { id: 'notifications', icon: Bell },
  { id: 'settings', icon: Settings },
]

// ── Helpers ─────────────────────────────────────────────────────────────────

function fuzzyMatch(text: string, query: string): boolean {
  const lowerText = text.toLowerCase()
  const lowerQuery = query.toLowerCase()
  if (lowerText.includes(lowerQuery)) return true

  let qi = 0
  for (let ti = 0; ti < lowerText.length && qi < lowerQuery.length; ti++) {
    if (lowerText[ti] === lowerQuery[qi]) qi++
  }
  return qi === lowerQuery.length
}

function getRecentItems(): RecentItem[] {
  if (typeof window === 'undefined') return []
  try {
    const raw = localStorage.getItem(RECENT_ITEMS_KEY)
    if (!raw) return []
    return JSON.parse(raw)
  } catch {
    return []
  }
}

function addRecentItem(item: Omit<RecentItem, 'timestamp'>) {
  if (typeof window === 'undefined') return
  try {
    const existing = getRecentItems().filter(
      (r) => r.id !== item.id || r.category !== item.category
    )
    existing.unshift({ ...item, timestamp: Date.now() })
    localStorage.setItem(
      RECENT_ITEMS_KEY,
      JSON.stringify(existing.slice(0, MAX_RECENT_ITEMS))
    )
  } catch {
    // ignore
  }
}

// ── Component ──────────────────────────────────────────────────────────────

const emptySubscribe = () => () => {}
const getMountedSnapshot = () => true
const getMountedServerSnapshot = () => false

export function CommandPalette({ open, onOpenChange }: CommandPaletteProps) {
  const {
    language,
    setCurrentPage,
    setSelectedPatientId,
    setSelectedDoctorId,
    openPatientDialog,
    openAppointmentDialog,
    openPrescriptionDialog,
    openLabOrderDialog,
  } = useAppStore()

  const t = useT()
  const isAr = language === 'ar'
  const [query, setQuery] = useState('')
  const [selectedIndex, setSelectedIndex] = useState(0)
  const mounted = React.useSyncExternalStore(emptySubscribe, getMountedSnapshot, getMountedServerSnapshot)
  const inputRef = useRef<HTMLInputElement>(null)
  const listRef = useRef<HTMLDivElement>(null)

  const { data: patients = [] } = usePatients(open)
  const { data: doctors = [] } = useDoctors(open)
  const { data: appointments = [] } = useAppointments(open)

  // ── Reset on open ───────────────────────────────────────────────────────
  const prevOpenRef = useRef(open)
  useEffect(() => {
    if (open && !prevOpenRef.current) {
      // Just opened — focus the input
      setTimeout(() => inputRef.current?.focus(), 50)
    }
    prevOpenRef.current = open
  }, [open])

  // Reset query via the onOpenChange wrapper instead of an effect
  const handleOpenChange = useCallback(
    (nextOpen: boolean) => {
      if (nextOpen) {
        setQuery('')
        setSelectedIndex(0)
      }
      onOpenChange(nextOpen)
    },
    [onOpenChange]
  )

  // ── Keyboard shortcut ────────────────────────────────────────────────────
  useEffect(() => {
    if (!mounted) return
    const handleKeyDown = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault()
        if (open) {
          handleOpenChange(false)
        } else {
          handleOpenChange(true)
        }
      }
    }
    document.addEventListener('keydown', handleKeyDown)
    return () => document.removeEventListener('keydown', handleKeyDown)
  }, [open, handleOpenChange, mounted])

  // ── Results ─────────────────────────────────────────────────────────────
  const results = useMemo<SearchResult[]>(() => {
    if (!query.trim()) return []

    const q = query.trim()
    const out: SearchResult[] = []

    // Patients
    for (const p of patients) {
      const haystack = `${p.name} ${p.nameAr || ''} ${p.nationalId} ${p.phone} ${p.email}`.toLowerCase()
      if (fuzzyMatch(haystack, q)) {
        out.push({
          id: `patient-${p.id}`,
          category: 'patient',
          title: isAr && p.nameAr ? p.nameAr : p.name,
          subtitle: t('palette.idLabel', { id: p.nationalId }),
          icon: Users,
          action: () => {
            setSelectedPatientId(p.id)
            setCurrentPage('patient-detail')
            addRecentItem({
              id: `patient-${p.id}`,
              title: isAr && p.nameAr ? p.nameAr : p.name,
              subtitle: t('palette.idLabel', { id: p.nationalId }),
              category: 'patient',
              payload: { patientId: p.id },
            })
          },
        })
      }
    }

    // Doctors
    for (const d of doctors) {
      const haystack = `${d.name} ${d.nameAr || ''} ${d.specialty} ${d.department} ${d.phone}`.toLowerCase()
      if (fuzzyMatch(haystack, q)) {
        out.push({
          id: `doctor-${d.id}`,
          category: 'doctor',
          title: isAr && d.nameAr ? d.nameAr : d.name,
          subtitle: `${d.specialty} · ${d.department}`,
          icon: Stethoscope,
          action: () => {
            setSelectedDoctorId(d.id)
            setCurrentPage('doctor-detail')
            addRecentItem({
              id: `doctor-${d.id}`,
              title: isAr && d.nameAr ? d.nameAr : d.name,
              subtitle: d.specialty,
              category: 'doctor',
              payload: { doctorId: d.id },
            })
          },
        })
      }
    }

    // Appointments
    for (const a of appointments) {
      const haystack = `${a.patientName} ${a.doctorName} ${a.date} ${a.time} ${a.type} ${a.status}`.toLowerCase()
      if (fuzzyMatch(haystack, q)) {
        out.push({
          id: `appt-${a.id}`,
          category: 'appointment',
          title: `${a.patientName}`,
          subtitle: isAr
            ? `${a.doctorName} · ${a.date}`
            : `${a.doctorName} · ${a.date} ${a.time}`,
          icon: CalendarDays,
          action: () => {
            setSelectedPatientId(a.patientId)
            setCurrentPage('patient-detail')
            addRecentItem({
              id: `appt-${a.id}`,
              title: a.patientName,
              subtitle: a.doctorName,
              category: 'appointment',
              payload: { patientId: a.patientId },
            })
          },
        })
      }
    }

    // Modules
    for (const m of NAV_MODULES) {
      const label = t(`nav.${m.id}`)
      const labelAr = translate(`nav.${m.id}`, 'ar')
      const haystack = `${label} ${labelAr}`.toLowerCase()
      if (fuzzyMatch(haystack, q)) {
        out.push({
          id: `module-${m.id}`,
          category: 'module',
          title: label,
          subtitle: t('palette.navigateToModule'),
          icon: m.icon,
          action: () => {
            setCurrentPage(m.id)
            addRecentItem({
              id: `module-${m.id}`,
              title: label,
              subtitle: t('palette.module'),
              category: 'module',
              payload: { page: m.id },
            })
          },
        })
      }
    }

    return out.slice(0, 20)
  }, [query, isAr, setSelectedPatientId, setSelectedDoctorId, setCurrentPage, t, patients, doctors, appointments])

  // ── Quick Actions ─────────────────────────────────────────────────────────
  const quickActions = useMemo(
    () => [
      {
        id: 'action-register-patient',
        title: t('palette.action.registerPatient'),
        subtitle: t('palette.action.registerPatient.sub'),
        icon: UserPlus,
        shortcut: '⌘1',
        action: () => openPatientDialog(),
      },
      {
        id: 'action-new-appointment',
        title: t('palette.action.newAppointment'),
        subtitle: t('palette.action.newAppointment.sub'),
        icon: CalendarPlus,
        shortcut: '⌘2',
        action: () => openAppointmentDialog(),
      },
      {
        id: 'action-create-prescription',
        title: t('palette.action.createPrescription'),
        subtitle: t('palette.action.createPrescription.sub'),
        icon: Pill,
        shortcut: '⌘3',
        action: () => openPrescriptionDialog(),
      },
      {
        id: 'action-order-lab',
        title: t('palette.action.orderLab'),
        subtitle: t('palette.action.orderLab.sub'),
        icon: FlaskConical,
        shortcut: '⌘4',
        action: () => openLabOrderDialog(),
      },
    ],
    [t, openPatientDialog, openAppointmentDialog, openPrescriptionDialog, openLabOrderDialog]
  )

  // ── Recent items (rebuilt from serializable payload) ─────────────────────
  const recentItems = useMemo<SearchResult[]>(() => {
    if (typeof window === 'undefined') return []
    const stored = getRecentItems().filter(
      (r) => r.payload && Object.keys(r.payload).length > 0
    )
    return stored.map((r) => {
      const base = {
        id: r.id,
        category: r.category,
        title: r.title,
        subtitle: r.subtitle,
      }
      switch (r.category) {
        case 'patient':
          return {
            ...base,
            icon: Users,
            action: r.payload.patientId
              ? () => {
                  setSelectedPatientId(r.payload.patientId as string)
                  setCurrentPage('patient-detail')
                }
              : () => {},
          }
        case 'doctor':
          return {
            ...base,
            icon: Stethoscope,
            action: r.payload.doctorId
              ? () => {
                  setSelectedDoctorId(r.payload.doctorId as string)
                  setCurrentPage('doctor-detail')
                }
              : () => {},
          }
        case 'appointment':
          return {
            ...base,
            icon: CalendarDays,
            action: r.payload.patientId
              ? () => {
                  setSelectedPatientId(r.payload.patientId as string)
                  setCurrentPage('patient-detail')
                }
              : () => {},
          }
        default:
          return {
            ...base,
            icon: LayoutDashboard,
            action: r.payload.page
              ? () => setCurrentPage(r.payload.page as PageKey)
              : () => {},
          }
      }
    })
  }, [open, setSelectedPatientId, setSelectedDoctorId, setCurrentPage])

  // ── Keyboard navigation inside dialog ─────────────────────────────────────
  const handleKeyDown = useCallback(
    (e: React.KeyboardEvent) => {
      const isSearching = query.trim().length > 0
      const totalItems = isSearching
        ? results.length
        : quickActions.length + recentItems.length

      switch (e.key) {
        case 'ArrowDown':
          e.preventDefault()
          setSelectedIndex((prev) => (prev + 1) % Math.max(totalItems, 1))
          break
        case 'ArrowUp':
          e.preventDefault()
          setSelectedIndex((prev) => (prev - 1 + Math.max(totalItems, 1)) % Math.max(totalItems, 1))
          break
        case 'Enter':
          e.preventDefault()
          if (isSearching && results[selectedIndex]) {
            results[selectedIndex].action()
            onOpenChange(false)
          } else if (!isSearching) {
            const actionIdx = selectedIndex
            const selectedAction = quickActions[actionIdx]
            if (selectedAction) {
              selectedAction.action()
              onOpenChange(false)
            } else {
              const recentIdx = actionIdx - quickActions.length
              const selectedRecent = recentItems[recentIdx]
              if (selectedRecent) {
                selectedRecent.action()
                onOpenChange(false)
              }
            }
          }
          break
        case 'Escape':
          e.preventDefault()
          onOpenChange(false)
          break
      }
    },
    [query, results, quickActions, recentItems, selectedIndex, onOpenChange]
  )

  // ── Scroll selected item into view ───────────────────────────────────────
  useEffect(() => {
    if (!listRef.current) return
    const selected = listRef.current.querySelector('[data-selected="true"]')
    if (selected) {
      selected.scrollIntoView({ block: 'nearest' })
    }
  }, [selectedIndex])

  // ── Group results by category ────────────────────────────────────────────
  const groupedResults = useMemo(() => {
    const groups: { key: string; label: string; items: SearchResult[] }[] = [
      { key: 'patient', label: t('nav.patients'), items: [] },
      { key: 'doctor', label: t('nav.doctors'), items: [] },
      { key: 'appointment', label: t('nav.appointments'), items: [] },
      { key: 'module', label: t('palette.modules'), items: [] },
    ]
    for (const r of results) {
      const g = groups.find((g) => g.key === r.category)
      if (g) g.items.push(r)
    }
    return groups.filter((g) => g.items.length > 0)
  }, [results, t])

  // ── Category icons map ────────────────────────────────────────────────────
  const categoryIcons: Record<string, LucideIcon> = {
    patient: Users,
    doctor: Stethoscope,
    appointment: CalendarDays,
    module: LayoutDashboard,
  }

  // ── Category color map ──────────────────────────────────────────────────
  const categoryColors: Record<string, string> = {
    patient: 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
    doctor: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
    appointment: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
    module: 'bg-[#038387]/10 text-[#038387] dark:text-teal-300',
  }

  // ── Action colors ─────────────────────────────────────────────────────────
  const actionColors: Record<string, string> = {
    'action-register-patient': 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
    'action-new-appointment': 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
    'action-create-prescription': 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
    'action-order-lab': 'bg-purple-500/10 text-purple-600 dark:text-purple-400',
  }

  if (!mounted) return null

  // ── Render ────────────────────────────────────────────────────────────────
  return (
    <Dialog open={open} onOpenChange={handleOpenChange}>
      <DialogContent
        showCloseButton={false}
        className="top-[15%] translate-y-0 max-w-2xl p-0 gap-0 overflow-hidden rounded-xl border-0 shadow-2xl
          bg-white/80 dark:bg-gray-900/80 backdrop-blur-2xl"
        onKeyDown={handleKeyDown}
        onInteractOutside={(e) => e.preventDefault()}
      >
        {/* Accessible title */}
        <DialogTitle className="sr-only">
          {t('palette.title')}
        </DialogTitle>

        {/* Search Input Area */}
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          className="flex items-center gap-3 px-4 py-3 border-b border-border/50"
        >
          <Search className="w-5 h-5 text-[#038387] shrink-0" />
          <input
            ref={inputRef}
            type="text"
            value={query}
            onChange={(e) => {
              setQuery(e.target.value)
              setSelectedIndex(0)
            }}
            placeholder={t('palette.placeholder')}
            className="flex-1 bg-transparent text-base font-medium outline-none placeholder:text-muted-foreground/60"
            dir={isAr ? 'rtl' : 'ltr'}
          />
          {query && (
            <button
              onClick={() => {
                setQuery('')
                inputRef.current?.focus()
              }}
              className="text-muted-foreground hover:text-foreground transition-colors text-xs"
            >
              {t('palette.clear')}
            </button>
          )}
          <kbd className="hidden sm:inline-flex items-center gap-1 rounded-md border border-border/60 bg-muted/50 px-2 py-0.5 font-mono text-[10px] font-medium text-muted-foreground">
            Esc
          </kbd>
        </motion.div>

        {/* Results Area */}
        <div ref={listRef} className="max-h-[420px] overflow-y-auto custom-scrollbar">
          <AnimatePresence mode="wait">
            {query.trim().length === 0 ? (
              /* ── Empty state: Quick Actions + Recent ── */
              <motion.div
                key="empty"
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                className="py-2"
              >
                {/* Quick Actions */}
                <div className="px-4 py-1.5">
                  <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground/70">
                    <Sparkles className="w-3 h-3" />
                    {t('palette.quickActions')}
                  </div>
                </div>
                {quickActions.map((action, idx) => {
                  const IconComp = action.icon
                  const isSelected = selectedIndex === idx
                  return (
                    <motion.button
                      key={action.id}
                      data-selected={isSelected}
                      initial={{ opacity: 0, x: isAr ? 8 : -8 }}
                      animate={{ opacity: 1, x: 0 }}
                      transition={{ delay: idx * 0.03 }}
                      onClick={() => {
                        action.action()
                        onOpenChange(false)
                      }}
                      onMouseEnter={() => setSelectedIndex(idx)}
                      className={`w-full flex items-center gap-3 px-4 py-2.5 text-start transition-colors duration-100 ${
                        isSelected
                          ? 'bg-[#038387]/10 text-[#038387]'
                          : 'text-foreground hover:bg-muted/50'
                      }`}
                    >
                      <div
                        className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          actionColors[action.id] || 'bg-muted text-muted-foreground'
                        }`}
                      >
                        <IconComp className="w-4 h-4" />
                      </div>
                      <div className="flex-1 min-w-0" dir={isAr ? 'rtl' : 'ltr'}>
                        <div className="text-sm font-medium truncate">{action.title}</div>
                        <div className="text-xs text-muted-foreground truncate">{action.subtitle}</div>
                      </div>
                      <kbd className="hidden sm:inline-flex items-center gap-0.5 rounded border border-border/60 bg-muted/60 px-1.5 py-0.5 font-mono text-[10px] text-muted-foreground shrink-0">
                        <Command className="w-2.5 h-2.5" />
                        {idx + 1}
                      </kbd>
                    </motion.button>
                  )
                })}

                {/* Recent Items */}
                {recentItems.length > 0 && (
                  <>
                    <Separator className="my-2 mx-4 w-auto" />
                    <div className="px-4 py-1.5">
                      <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground/70">
                        <Clock className="w-3 h-3" />
                        {t('palette.recent')}
                      </div>
                    </div>
                    {recentItems.map((item, idx) => {
                      const IconComp = item.icon
                      const globalIdx = quickActions.length + idx
                      const isSelected = selectedIndex === globalIdx
                      const catColor =
                        categoryColors[item.category] || 'bg-muted text-muted-foreground'
                      return (
                        <motion.button
                          key={item.id}
                          data-selected={isSelected}
                          initial={{ opacity: 0, x: isAr ? 8 : -8 }}
                          animate={{ opacity: 1, x: 0 }}
                          transition={{ delay: (quickActions.length + idx) * 0.03 }}
                          onClick={() => {
                            item.action()
                            onOpenChange(false)
                          }}
                          onMouseEnter={() => setSelectedIndex(globalIdx)}
                          className={`w-full flex items-center gap-3 px-4 py-2.5 text-start transition-colors duration-100 ${
                            isSelected
                              ? 'bg-[#038387]/10 text-[#038387]'
                              : 'text-foreground hover:bg-muted/50'
                          }`}
                        >
                          <div
                            className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${catColor}`}
                          >
                            <IconComp className="w-4 h-4" />
                          </div>
                          <div className="flex-1 min-w-0" dir={isAr ? 'rtl' : 'ltr'}>
                            <div className="text-sm font-medium truncate">{item.title}</div>
                            <div className="text-xs text-muted-foreground truncate">{item.subtitle}</div>
                          </div>
                          <Badge variant="outline" className="text-[10px] shrink-0">
                            {item.category === 'patient'
                              ? t('palette.patient')
                              : item.category === 'doctor'
                                ? t('palette.doctor')
                                : item.category === 'appointment'
                                  ? t('palette.appointment')
                                  : t('palette.module')}
                          </Badge>
                        </motion.button>
                      )
                    })}
                  </>
                )}

                {/* Empty recent hint */}
                {recentItems.length === 0 && (
                  <div className="px-4 py-6 text-center text-sm text-muted-foreground/50" dir={isAr ? 'rtl' : 'ltr'}>
                    {t('palette.startSearch')}
                  </div>
                )}
              </motion.div>
            ) : results.length > 0 ? (
              /* ── Search Results ── */
              <motion.div
                key="results"
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                className="py-2"
              >
                {groupedResults.map((group, gi) => {
                  const CatIcon = categoryIcons[group.key] || Search
                  let flatIdx = 0
                  // Calculate the starting index offset
                  for (const previousGroup of groupedResults.slice(0, gi)) {
                    flatIdx += previousGroup.items.length
                  }
                  return (
                    <div key={group.key}>
                      {gi > 0 && <Separator className="my-1 mx-4 w-auto" />}
                      <div className="flex items-center gap-2 px-4 py-1.5">
                        <div className={`w-5 h-5 rounded flex items-center justify-center ${categoryColors[group.key] || 'bg-muted text-muted-foreground'}`}>
                          <CatIcon className="w-3 h-3" />
                        </div>
                        <span className="text-xs font-semibold uppercase tracking-wider text-muted-foreground/70">
                          {group.label}
                        </span>
                        <span className="text-xs text-muted-foreground/40">
                          {group.items.length}
                        </span>
                      </div>
                      {group.items.map((item, idx) => {
                        const IconComp = item.icon
                        const globalIdx = flatIdx + idx
                        const isSelected = selectedIndex === globalIdx
                        return (
                          <motion.button
                            key={item.id}
                            data-selected={isSelected}
                            initial={{ opacity: 0, x: isAr ? 8 : -8 }}
                            animate={{ opacity: 1, x: 0 }}
                            transition={{ delay: globalIdx * 0.02 }}
                            onClick={() => {
                              item.action()
                              onOpenChange(false)
                            }}
                            onMouseEnter={() => setSelectedIndex(globalIdx)}
                            className={`w-full flex items-center gap-3 px-4 py-2.5 text-start transition-colors duration-100 ${
                              isSelected
                                ? 'bg-[#038387]/10 text-[#038387]'
                                : 'text-foreground hover:bg-muted/50'
                            }`}
                          >
                            <div
                              className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                                categoryColors[item.category] || 'bg-muted text-muted-foreground'
                              }`}
                            >
                              <IconComp className="w-4 h-4" />
                            </div>
                            <div className="flex-1 min-w-0" dir={isAr ? 'rtl' : 'ltr'}>
                              <div className="text-sm font-medium truncate">{item.title}</div>
                              <div className="text-xs text-muted-foreground truncate">{item.subtitle}</div>
                            </div>
                            {isSelected && (
                              <motion.div
                                layoutId="arrow"
                                className="shrink-0 text-[#038387]"
                                initial={{ opacity: 0, scale: 0.5 }}
                                animate={{ opacity: 1, scale: 1 }}
                                transition={{ duration: 0.15 }}
                              >
                                <ArrowRight className="w-4 h-4 rtl:rotate-180" />
                              </motion.div>
                            )}
                          </motion.button>
                        )
                      })}
                    </div>
                  )
                })}
              </motion.div>
            ) : (
              /* ── No results ── */
              <motion.div
                key="noresults"
                initial={{ opacity: 0, scale: 0.95 }}
                animate={{ opacity: 1, scale: 1 }}
                exit={{ opacity: 0, scale: 0.95 }}
                className="flex flex-col items-center justify-center py-12 px-4 text-center"
              >
                <div className="w-12 h-12 rounded-full bg-muted/50 flex items-center justify-center mb-3">
                  <Search className="w-5 h-5 text-muted-foreground/50" />
                </div>
                <p className="text-sm font-medium text-muted-foreground" dir={isAr ? 'rtl' : 'ltr'}>
                  {t('palette.noResults', { query })}
                </p>
                <p className="text-xs text-muted-foreground/50 mt-1" dir={isAr ? 'rtl' : 'ltr'}>
                  {t('palette.tryDifferent')}
                </p>
              </motion.div>
            )}
          </AnimatePresence>
        </div>

        {/* Footer */}
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          transition={{ delay: 0.1 }}
          className="flex items-center justify-between px-4 py-2 border-t border-border/50 bg-muted/20"
        >
          <div className="flex items-center gap-3 text-[10px] text-muted-foreground/60" dir={isAr ? 'rtl' : 'ltr'}>
            <span className="flex items-center gap-1">
              <kbd className="rounded border border-border/60 bg-muted/50 px-1 py-px font-mono text-[9px]">
                ↑ ↓
              </kbd>
              {t('palette.navigate')}
            </span>
            <span className="flex items-center gap-1">
              <kbd className="rounded border border-border/60 bg-muted/50 px-1.5 py-px font-mono text-[9px]">
                ↵
              </kbd>
              {t('palette.select')}
            </span>
            <span className="flex items-center gap-1">
              <kbd className="rounded border border-border/60 bg-muted/50 px-1 py-px font-mono text-[9px]">
                esc
              </kbd>
              {t('palette.close')}
            </span>
          </div>
          <div className="flex items-center gap-1.5 text-[10px] text-muted-foreground/50">
            <div className="w-4 h-4 rounded bg-[#038387] flex items-center justify-center">
              <span className="text-white text-[7px] font-bold">M</span>
            </div>
            MedCore ERP
          </div>
        </motion.div>
      </DialogContent>
    </Dialog>
  )
}
