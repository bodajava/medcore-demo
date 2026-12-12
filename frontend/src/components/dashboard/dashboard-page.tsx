'use client'

import { useState } from 'react'
import { useAppStore } from '@/store/app-store'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { ScrollArea } from '@/components/ui/scroll-area'
import { Button } from '@/components/ui/button'
import {
  Users, CalendarDays, DollarSign, TrendingUp, AlertTriangle,
  Activity, BedDouble, TestTubes, FileText, ArrowUpRight, ArrowDownRight,
  Clock, Stethoscope, Pill, CreditCard, Shield, Heart, Zap, FlaskConical, CalendarCheck,
  CheckCircle2, Circle, Receipt, Package, ClipboardCheck, UserCheck, HeartPulse, ChevronRight, BarChart3, PieChart as PieChartIcon,
  UserPlus, AlertCircle, CalendarPlus, Wrench, Loader2, RefreshCw,
} from 'lucide-react'
import {
  AreaChart, Area, BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip,
  ResponsiveContainer, PieChart, Pie, Cell, Legend, LineChart, Line,
} from 'recharts'
import type { DashboardActivity } from '@/lib/contracts/dashboard'
import { useHomeDashboard } from '@/hooks/use-dashboard-api'
import { motion } from 'framer-motion'
import { useT, fmtNumber, fmtClock, fmtMonthShort, toDate, type TranslationKey, type Language } from '@/lib/i18n'

interface LiveActivity {
  id: number
  type: 'appointment' | 'lab' | 'billing' | 'emergency' | 'prescription' | 'room'
  messageKey: TranslationKey
  name?: string
  test?: string
  amount?: string
  reason?: string
  rxId?: string
  room?: string
  departmentKey?: TranslationKey
  timeKey: TranslationKey
  timeMinutes?: number
  timeHours?: number
  icon: string
}

const EMPTY_DASH = {
  kpis: {
    today_patients: 0, today_appointments: 0, today_revenue: 0, outstanding_bills: 0,
    bed_occupancy: 0, avg_wait_time: 0, insurance_claims: 0, lab_tests_today: 0, monthly_growth: 0,
  },
  kpi_trends: {
    today_patients: [], today_appointments: [], today_revenue: [], outstanding_bills: [],
    bed_occupancy: [], lab_tests: [], insurance_claims: [], avg_wait_time: [],
  },
  appointments: [],
  critical_patients: [],
  staff_on_duty: { list: [], counts: { available: 0, busy: 0, offline: 0 } },
  weekly_revenue_expenses: [],
  monthly_revenue: [],
  department_distribution: [],
  bed_grid: [],
  alerts: [],
  live_activities: [],
  weekly_visits: [],
  demographics: { male: 0, female: 0, pediatric: 0, senior: 0, total: 0 },
  patient_flow: { checkin: 0, triage: 0, consultation: 0, lab: 0, treatment: 0, discharge: 0 },
  pending_tasks: { review_results: 0, pending_prescriptions: 0, today_pending: 0, maintenance: 0 },
  quick_stats: { active_users: 0, open_invoices: 0, pending_lab_orders: 0, maintenance_requests: 0 },
}

const deptKnown: Record<string, TranslationKey> = {
  cardiology: 'dashboard.dept.cardiology',
  orthopedics: 'dashboard.dept.orthopedics',
  pediatrics: 'dashboard.dept.pediatrics',
  dermatology: 'dashboard.dept.dermatology',
  'ob-gyn': 'dashboard.dept.obgyn',
  obstetrics: 'dashboard.dept.obgyn',
  gynecology: 'dashboard.dept.obgyn',
  neurology: 'dashboard.dept.neurology',
  emergency: 'dashboard.dept.emergency',
}

function deptName(dept: string): { key?: TranslationKey; raw: string } {
  const key = deptKnown[dept.trim().toLowerCase()]
  return key ? { key, raw: dept } : { raw: dept }
}

const specialtyRoleMap: Record<string, TranslationKey> = {
  cardiology: 'dashboard.role.cardiologist',
  orthopedics: 'dashboard.role.orthopedist',
  pediatrics: 'dashboard.role.pediatrician',
  dermatology: 'dashboard.role.dermatologist',
  neurology: 'dashboard.role.neurologist',
}

function roleKeyFor(specialty: string): TranslationKey | null {
  return specialtyRoleMap[specialty.trim().toLowerCase()] ?? null
}

const staffColors = ['#038387', '#f97316', '#8b5cf6', '#059669', '#e11d48', '#0ea5e9', '#d97706', '#6b7280']

function staffColorFor(specialty: string): string {
  let hash = 0
  for (let i = 0; i < specialty.length; i++) {
    hash = (hash * 31 + specialty.charCodeAt(i)) >>> 0
  }
  return staffColors[hash % staffColors.length]
}

function kpiChange(trend: number[]): { pct: number; up: boolean } | null {
  if (!trend || trend.length < 2) return null
  const first = trend[0] ?? 0
  const last = trend[trend.length - 1] ?? 0
  if (first === 0) return null
  const pct = Math.round(((last - first) / first) * 1000) / 10
  return { pct, up: pct >= 0 }
}

function formatChange(c: { pct: number; up: boolean } | null, downIsGood = false): { change: string; up: boolean } | null {
  if (!c) return null
  const up = downIsGood ? !c.up : c.up
  return { change: `${c.up ? '+' : '-'}${Math.abs(c.pct)}%`, up }
}

function relativeTime(timestamp: string): { key: TranslationKey; params: Record<string, number> } {
  const dt = toDate(timestamp)
  if (!dt) return { key: 'time.agoHours', params: { n: 1 } }
  const mins = Math.max(Math.round((Date.now() - dt.getTime()) / 60000), 0)
  if (mins < 60) return { key: 'time.agoMinutes', params: { n: mins } }
  if (mins < 1440) return { key: 'time.agoHours', params: { n: Math.round(mins / 60) } }
  return { key: 'time.agoDays', params: { n: Math.round(mins / 1440) } }
}

function activityTime(timestamp: string): { timeKey: TranslationKey; timeMinutes?: number; timeHours?: number } {
  const rel = relativeTime(timestamp)
  if (rel.key === 'time.agoMinutes') return { timeKey: rel.key, timeMinutes: rel.params.n }
  const hours = rel.key === 'time.agoHours' ? rel.params.n : rel.params.n * 24
  return { timeKey: 'time.agoHours', timeHours: hours }
}

function fmtCurrency(value: number, lang: Language): string {
  return fmtNumber(value, lang, { style: 'currency', currency: 'USD', maximumFractionDigits: 0 })
}

type CriticalAlertSeverity = 'critical' | 'warning'

interface CriticalAlert {
  id: string
  severity: CriticalAlertSeverity
  messageKey: TranslationKey
  messageParams?: Record<string, string | number>
  timeKey: TranslationKey
  timeParams?: Record<string, string | number>
  actionKey: TranslationKey
}

function mapAlert(alert: DashboardActivity & { kind: string; severity: string; item?: string; units?: number | null; months?: number | null; date?: string | null }, idx: number): CriticalAlert {
  const time = relativeTime(alert.created_at)
  switch (alert.kind) {
    case 'out_of_stock':
      return { id: `ca${idx}`, severity: 'critical', messageKey: 'dashboard.alert.outOfStock', messageParams: { item: alert.item ?? '' }, timeKey: time.key, timeParams: time.params, actionKey: 'dashboard.action.reorder' }
    case 'critical_result':
      return { id: `ca${idx}`, severity: 'critical', messageKey: 'dashboard.alert.criticalResult', messageParams: { name: alert.name ?? '', test: alert.test ?? '' }, timeKey: time.key, timeParams: time.params, actionKey: 'dashboard.action.review' }
    case 'below_min':
      return { id: `ca${idx}`, severity: 'warning', messageKey: 'dashboard.alert.belowMin', messageParams: { item: alert.item ?? '', units: alert.units ?? 0 }, timeKey: time.key, timeParams: time.params, actionKey: 'dashboard.action.reorder' }
    case 'expiring':
      return { id: `ca${idx}`, severity: 'warning', messageKey: 'dashboard.alert.expiring', messageParams: { item: alert.item ?? '', months: alert.months ?? 0, date: alert.date ?? '' }, timeKey: time.key, timeParams: time.params, actionKey: 'dashboard.action.details' }
    default:
      return { id: `ca${idx}`, severity: alert.severity === 'critical' ? 'critical' : 'warning', messageKey: 'dashboard.alert.belowMin', messageParams: { item: alert.item ?? '' }, timeKey: time.key, timeParams: time.params, actionKey: 'dashboard.action.details' }
  }
}

function mapActivity(activity: DashboardActivity, idx: number): LiveActivity {
  const time = activityTime(activity.created_at)
  switch (activity.kind) {
    case 'appointment':
      return { id: idx, type: 'appointment', messageKey: 'dashboard.activity.checkin', name: activity.name, departmentKey: activity.department ? deptName(activity.department).key : undefined, ...time, icon: 'Calendar' }
    case 'lab':
      return { id: idx, type: 'lab', messageKey: 'dashboard.activity.labOrdered', test: activity.test ?? activity.name ?? '', name: activity.name, ...time, icon: 'FlaskConical' }
    case 'billing':
      return { id: idx, type: 'billing', messageKey: 'dashboard.activity.payment', amount: fmtCurrency(activity.amount ?? 0, 'en'), name: activity.name, ...time, icon: 'CreditCard' }
    case 'emergency':
      return { id: idx, type: 'emergency', messageKey: 'dashboard.activity.emergency', name: activity.name, reason: activity.reason ?? '', ...time, icon: 'AlertTriangle' }
    case 'prescription':
      return { id: idx, type: 'prescription', messageKey: 'dashboard.activity.prescription', rxId: activity.rx_id ?? '', name: activity.name, ...time, icon: 'FileText' }
    case 'room':
      return { id: idx, type: 'room', messageKey: 'dashboard.activity.roomReady', room: activity.room ?? '', ...time, icon: 'BedDouble' }
    default:
      return { id: idx, type: 'appointment', messageKey: 'dashboard.activity.checkin', name: activity.name, ...time, icon: 'Activity' }
  }
}

function getStatusColor(status: string) {
  switch (status) {
    case 'in-progress': return 'bg-amber-500'
    case 'waiting': return 'bg-cyan-500'
    case 'scheduled': return 'bg-[#038387]'
    case 'completed': return 'bg-emerald-500'
    case 'cancelled': return 'bg-rose-500'
    case 'no-show': return 'bg-gray-400'
    default: return 'bg-gray-400'
  }
}

function statusKey(status: string): TranslationKey {
  switch (status) {
    case 'in-progress': return 'status.inProgress'
    case 'no-show': return 'status.noShow'
    default: return `status.${status}` as TranslationKey
  }
}

function apptTypeKey(type: string): TranslationKey {
  return `apptType.${type}` as TranslationKey
}

function buildActivityMessage(activity: LiveActivity, t: (key: TranslationKey, params?: Record<string, string | number>) => string): string {
  const params: Record<string, string | number> = {}
  if (activity.name) params.name = activity.name
  if (activity.test) params.test = activity.test
  if (activity.amount) params.amount = activity.amount
  if (activity.reason) params.reason = activity.reason
  if (activity.rxId) params.rxId = activity.rxId
  if (activity.room) params.room = activity.room
  if (activity.departmentKey) params.department = t(activity.departmentKey)
  return t(activity.messageKey, params)
}

function buildActivityTime(activity: LiveActivity, t: (key: TranslationKey, params?: Record<string, string | number>) => string): string {
  if (activity.timeHours !== undefined) return t(activity.timeKey, { n: activity.timeHours })
  return t(activity.timeKey, { n: activity.timeMinutes ?? 0 })
}

function getStatusBadgeClass(status: string) {
  switch (status) {
    case 'in-progress': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300'
    case 'waiting': return 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-300'
    case 'scheduled': return 'bg-[#038387]/10 text-[#038387] dark:bg-[#038387]/20'
    case 'completed': return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
    default: return 'bg-gray-100 text-gray-600'
  }
}

function getBedStatusStyle(status: string) {
  switch (status) {
    case 'occupied': return 'bg-teal-500/20 border-teal-500/40 text-teal-700 dark:text-teal-300'
    case 'available': return 'bg-emerald-500/15 border-emerald-500/30 text-emerald-600 dark:text-emerald-400'
    case 'maintenance': return 'bg-amber-500/15 border-amber-500/30 text-amber-600 dark:text-amber-400'
    case 'reserved': return 'bg-violet-500/15 border-violet-500/30 text-violet-600 dark:text-violet-400'
    default: return 'bg-gray-100 border-gray-200 text-gray-500'
  }
}

function getBedDotColor(status: string) {
  switch (status) {
    case 'occupied': return 'bg-teal-500'
    case 'available': return 'bg-emerald-500'
    case 'maintenance': return 'bg-amber-500'
    case 'reserved': return 'bg-violet-500'
    default: return 'bg-gray-400'
  }
}

function getPriorityColor(priority: string) {
  switch (priority) {
    case 'high': return 'bg-rose-500'
    case 'medium': return 'bg-amber-500'
    case 'low': return 'bg-emerald-500'
    default: return 'bg-gray-400'
  }
}

function getUtilBarColor(value: number) {
  if (value >= 85) return 'bg-rose-500'
  if (value >= 70) return 'bg-amber-500'
  if (value >= 50) return 'bg-[#038387]'
  return 'bg-emerald-500'
}

function getUtilTextColor(value: number) {
  if (value >= 85) return 'text-rose-600 dark:text-rose-400'
  if (value >= 70) return 'text-amber-600 dark:text-amber-400'
  if (value >= 50) return 'text-[#038387]'
  return 'text-emerald-600 dark:text-emerald-400'
}

type AreaTooltipProps = { active?: boolean; payload?: Array<{ name: string; value: number; color: string }>; label?: string }

function RevenueTooltip({ active, payload, label }: AreaTooltipProps) {
  if (active && payload && payload.length) {
    return (
      <div className="rounded-lg border border-[#038387]/20 bg-background p-3 shadow-lg">
        <p className="text-xs font-semibold text-[#038387] mb-1.5">{label}</p>
        {payload.map((entry, index) => (
          <div key={index} className="flex items-center justify-between gap-4 text-xs">
            <span className="flex items-center gap-1.5">
              <span className="w-2 h-2 rounded-full" style={{ backgroundColor: entry.color }} />
              <span className="text-muted-foreground">{entry.name}</span>
            </span>
            <span className="font-semibold">${(entry.value / 1000).toFixed(0)}k</span>
          </div>
        ))}
      </div>
    )
  }
  return null
}

type PieTooltipProps = { active?: boolean; payload?: Array<{ name: string; value: number; payload: { color: string } }> }

function PieTooltip({ active, payload }: PieTooltipProps) {
  const item = payload?.[0]
  const t = useT()
  if (!active || !item) return null

  return (
    <div className="rounded-lg border border-[#038387]/20 bg-background p-3 shadow-lg">
      <p className="text-xs font-semibold text-[#038387] mb-1">{item.name}</p>
      <p className="text-lg font-bold" style={{ color: item.payload.color }}>{item.value}</p>
      <p className="text-[10px] text-muted-foreground">{t('dashboard.patients')}</p>
    </div>
  )
}

const fadeInUp = {
  initial: { opacity: 0, y: 20 },
  animate: { opacity: 1, y: 0 },
}

interface PendingTask {
  id: string
  labelKey: TranslationKey
  params?: Record<string, string | number>
  priority: 'high' | 'medium' | 'low'
  time: string
  timeAr: string
}

export function DashboardPage() {
  const { language, currentUser, setCurrentPage, setSelectedPatientId, openPatientDialog, openAppointmentDialog, openLabOrderDialog, openPrescriptionDialog, openInvoiceDialog, openReorderDialog } = useAppStore()
  const isAr = language === 'ar'
  const t = useT()
  const [completedTasks, setCompletedTasks] = useState<Set<string>>(new Set())
  const [timeRange, setTimeRange] = useState<'7days' | '30days' | '12months'>('12months')

  const { data, isLoading, isError, refetch } = useHomeDashboard()
  const dash = data ?? EMPTY_DASH

  const todayAppointments = dash.appointments.map((a) => ({
    id: a.uuid,
    patientId: a.patient_uuid ?? a.uuid,
    patientName: a.patient_name,
    patientNameAr: a.patient_name_ar,
    doctorName: a.doctor_name,
    doctorSpecialty: a.doctor_specialty,
    date: '',
    time: a.start_at,
    duration: a.duration_minutes,
    status: a.status,
    type: a.type,
  }))

  const criticalPatients = dash.critical_patients.map((p) => ({
    id: p.uuid ?? '',
    uuid: p.uuid ?? '',
    name: p.name,
    nameAr: p.name_ar ?? undefined,
    room: p.room_label,
    status: 'critical' as const,
  }))

  const hour = new Date().getHours()
  const greeting = hour < 12 ? t('dashboard.greeting.morning') : hour < 17 ? t('dashboard.greeting.afternoon') : t('dashboard.greeting.evening')
  const userName = currentUser ? (isAr && currentUser.nameAr ? currentUser.nameAr : currentUser.name) : t('dashboard.greeting.user')
  const today = fmtClock(new Date(), language, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })

  const nextAppointments = todayAppointments.filter(a => a.status !== 'completed').slice(0, 3)

  const weeklyRevenueExpenseData = dash.weekly_revenue_expenses.map((p) => ({
    dayKey: `time.day.${p.day_key}` as TranslationKey,
    revenue: p.revenue,
    expenses: p.expenses,
  }))
  const totalWeeklyRevenue = weeklyRevenueExpenseData.reduce((s, d) => s + d.revenue, 0)
  const totalWeeklyExpenses = weeklyRevenueExpenseData.reduce((s, d) => s + d.expenses, 0)

  const monthlyRevenueData = dash.monthly_revenue.map((p) => ({
    month: p.month,
    revenue: p.revenue,
    expenses: p.expenses,
    profit: p.revenue - p.expenses,
  }))
  const revenueChartData = timeRange === '7days'
    ? weeklyRevenueExpenseData.map((d) => ({ month: d.dayKey, revenue: d.revenue, expenses: d.expenses }))
    : monthlyRevenueData

  const deptPalette = ['#038387', '#0a5e61', '#05a3a8', '#14b8a6', '#2dd4bf', '#5eead4', '#0d9488']
  const deptTotal = dash.department_distribution.reduce((s, d) => s + d.value, 0) || 1
  const deptItems = dash.department_distribution.map((d, i) => ({
    nameKey: deptName(d.department).key,
    raw: d.department,
    value: d.value,
    color: deptPalette[i % deptPalette.length],
  }))
  const deptUtilization = dash.department_distribution.map((d, i) => ({
    nameKey: deptName(d.department).key,
    raw: d.department,
    value: Math.round((d.value / deptTotal) * 100),
    color: deptPalette[i % deptPalette.length],
  }))

  const bedGrid = dash.bed_grid.map((b) => ({ id: b.uuid, room: b.room_label, status: b.status, patient: b.patient_name ?? null }))
  const occupiedBeds = bedGrid.filter(b => b.status === 'occupied').length
  const totalBeds = bedGrid.length
  const occupancyPct = totalBeds > 0 ? Math.round((occupiedBeds / totalBeds) * 100) : 0

  const alerts = dash.alerts.map(mapAlert)
  const liveActivities = dash.live_activities.map(mapActivity)

  const weeklyVisitsData = dash.weekly_visits.map((p) => ({
    dayKey: `time.day.${p.day_key}` as TranslationKey,
    patients: p.patients,
    emergency: p.emergency,
  }))

  const flow = dash.patient_flow
  const patientFlowStages: Array<{ key: string; labelKey: TranslationKey; count: number; icon: React.ComponentType<{ className?: string }>; threshold: number }> = [
    { key: 'checkin', labelKey: 'dashboard.stage.checkin', count: flow.checkin, icon: ClipboardCheck, threshold: 3 },
    { key: 'triage', labelKey: 'dashboard.stage.triage', count: flow.triage, icon: HeartPulse, threshold: 3 },
    { key: 'consultation', labelKey: 'dashboard.stage.consultation', count: flow.consultation, icon: Stethoscope, threshold: 3 },
    { key: 'lab', labelKey: 'dashboard.stage.lab', count: flow.lab, icon: TestTubes, threshold: 3 },
    { key: 'treatment', labelKey: 'dashboard.stage.treatment', count: flow.treatment, icon: Pill, threshold: 3 },
    { key: 'discharge', labelKey: 'dashboard.stage.discharge', count: flow.discharge, icon: UserCheck, threshold: 3 },
  ]

  const pendingTasks: PendingTask[] = [
    ...(dash.pending_tasks.review_results > 0 ? [{ id: 't-review', labelKey: 'dashboard.task.reviewResults' as TranslationKey, params: { n: dash.pending_tasks.review_results }, priority: 'high' as const, time: '', timeAr: '' }] : []),
    ...(dash.pending_tasks.pending_prescriptions > 0 ? [{ id: 't-rx', labelKey: 'dashboard.task.approveRx' as TranslationKey, params: { n: dash.pending_tasks.pending_prescriptions }, priority: 'high' as const, time: '', timeAr: '' }] : []),
    ...(dash.pending_tasks.today_pending > 0 ? [{ id: 't-upcoming', labelKey: 'dashboard.task.upcomingAppointments' as TranslationKey, params: { n: dash.pending_tasks.today_pending }, priority: 'medium' as const, time: '', timeAr: '' }] : []),
    ...(dash.pending_tasks.maintenance > 0 ? [{ id: 't-main', labelKey: 'dashboard.task.maintenanceRequests' as TranslationKey, params: { n: dash.pending_tasks.maintenance }, priority: 'medium' as const, time: '', timeAr: '' }] : []),
  ]

  const staffOnDuty = dash.staff_on_duty.list.map((s) => ({
    name: s.name,
    nameAr: s.name_ar ?? undefined,
    roleKey: roleKeyFor(s.specialty),
    specialty: s.specialty,
    status: (s.status === 'available' || s.status === 'busy' ? s.status : 'offline') as 'available' | 'busy' | 'offline',
    color: staffColorFor(s.specialty),
  }))

  const kpiTrends = dash.kpi_trends
  const kpiCards: Array<{
    labelKey: TranslationKey
    value: string
    icon: React.ComponentType<{ className?: string }>
    color: string
    bg: string
    change: string | null
    up: boolean
    live: boolean
    spark: number[]
  }> = [
    { labelKey: 'dashboard.kpi.todayPatients', value: fmtNumber(dash.kpis.today_patients, language), icon: Users, color: 'text-[#038387]', bg: 'bg-[#038387]/10', ...formatChange(kpiChange(kpiTrends.today_patients), false) ?? { change: null, up: true }, live: true, spark: kpiTrends.today_patients },
    { labelKey: 'dashboard.kpi.appointments', value: fmtNumber(dash.kpis.today_appointments, language), icon: CalendarDays, color: 'text-emerald-600', bg: 'bg-emerald-500/10', ...formatChange(kpiChange(kpiTrends.today_appointments), false) ?? { change: null, up: true }, live: true, spark: kpiTrends.today_appointments },
    { labelKey: 'dashboard.kpi.todayRevenue', value: fmtCurrency(dash.kpis.today_revenue, language), icon: DollarSign, color: 'text-amber-600', bg: 'bg-amber-500/10', ...formatChange(kpiChange(kpiTrends.today_revenue), false) ?? { change: null, up: true }, live: true, spark: kpiTrends.today_revenue },
    { labelKey: 'dashboard.kpi.outstandingBills', value: fmtCurrency(dash.kpis.outstanding_bills, language), icon: CreditCard, color: 'text-rose-600', bg: 'bg-rose-500/10', ...formatChange(kpiChange(kpiTrends.outstanding_bills), true) ?? { change: null, up: false }, live: false, spark: kpiTrends.outstanding_bills },
    { labelKey: 'dashboard.kpi.bedOccupancy', value: `${dash.kpis.bed_occupancy}%`, icon: BedDouble, color: 'text-violet-600', bg: 'bg-violet-500/10', ...formatChange(kpiChange(kpiTrends.bed_occupancy), false) ?? { change: null, up: true }, live: true, spark: kpiTrends.bed_occupancy },
    { labelKey: 'dashboard.kpi.labTests', value: fmtNumber(dash.kpis.lab_tests_today, language), icon: TestTubes, color: 'text-cyan-600', bg: 'bg-cyan-500/10', ...formatChange(kpiChange(kpiTrends.lab_tests), false) ?? { change: null, up: true }, live: false, spark: kpiTrends.lab_tests },
    { labelKey: 'dashboard.kpi.insuranceClaims', value: fmtNumber(dash.kpis.insurance_claims, language), icon: Shield, color: 'text-teal-600', bg: 'bg-teal-500/10', ...formatChange(kpiChange(kpiTrends.insurance_claims), false) ?? { change: null, up: true }, live: false, spark: kpiTrends.insurance_claims },
    { labelKey: 'dashboard.kpi.avgWaitTime', value: `${dash.kpis.avg_wait_time} ${t('dashboard.minutesShort')}`, icon: Clock, color: 'text-orange-600', bg: 'bg-orange-500/10', ...formatChange(kpiChange(kpiTrends.avg_wait_time), true) ?? { change: null, up: false }, live: true, spark: kpiTrends.avg_wait_time },
  ]

  const quickStats = dash.quick_stats
  const criticalAlertCount = alerts.filter(a => a.severity === 'critical').length
  const lowStockCount = dash.alerts.filter(a => a.kind === 'below_min' || a.kind === 'out_of_stock').length
  const followUpCount = dash.pending_tasks.today_pending

  const toggleTask = (taskId: string) => {
    setCompletedTasks(prev => {
      const next = new Set(prev)
      if (next.has(taskId)) next.delete(taskId)
      else next.add(taskId)
      return next
    })
  }

  const timeRangeOptions = [
    { key: '7days' as const, labelKey: 'dashboard.range.7days' },
    { key: '30days' as const, labelKey: 'dashboard.range.30days' },
    { key: '12months' as const, labelKey: 'dashboard.range.12months' },
  ] as const

  if (isLoading) {
    return (
      <div className="flex flex-col items-center justify-center py-32 gap-4">
        <Loader2 className="w-8 h-8 animate-spin text-[#038387]" />
        <p className="text-sm text-muted-foreground">{t('dashboard.loading')}</p>
      </div>
    )
  }

  if (isError && !data) {
    return (
      <div className="flex flex-col items-center justify-center py-32 gap-4">
        <AlertCircle className="w-10 h-10 text-rose-500" />
        <p className="text-sm font-medium text-muted-foreground">{t('dashboard.loadError')}</p>
        <Button variant="outline" size="sm" onClick={() => refetch()}>
          <RefreshCw className="w-4 h-4 mr-1.5" />
          {t('common.retry')}
        </Button>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* ===== Welcome Banner ===== */}
      <motion.div
        {...fadeInUp}
        className="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#038387] to-[#026a6e] text-white p-6 md:p-8"
      >
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/4" />
        <div className="absolute bottom-0 left-0 w-48 h-48 bg-white/5 rounded-full translate-y-1/2 -translate-x-1/4" />
        <div className="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
          <div>
            <h1 className="text-2xl md:text-3xl font-bold tracking-tight">{greeting}, {userName}</h1>
            <p className="text-white/80 text-sm mt-1 font-medium">{today}</p>
          </div>
          <div className="flex flex-col items-start md:items-end gap-1">
            <p className="text-white/90 text-sm">
              {t('dashboard.welcomeSummary', {
                appointments: fmtNumber(dash.kpis.today_appointments, language),
                tasks: fmtNumber(pendingTasks.length - completedTasks.size, language),
              })}
            </p>
            <div className="flex items-center gap-1.5">
              <span className="w-2 h-2 rounded-full bg-emerald-400 animate-medical-pulse" />
              <span className="text-white/70 text-xs">{t('dashboard.systemsOperational')}</span>
            </div>
          </div>
        </div>
      </motion.div>

      {/* ===== Critical Patient Alert Banner ===== */}
      {criticalPatients.length > 0 && (
        <motion.div
          initial={{ opacity: 0, y: -10 }}
          animate={{ opacity: 1, y: 0 }}
          className="flex items-center gap-3 px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50"
        >
          <div className="w-10 h-10 rounded-lg bg-rose-100 dark:bg-rose-900/50 flex items-center justify-center shrink-0">
            <Heart className="w-5 h-5 text-rose-600 dark:text-rose-400" />
          </div>
          <div className="flex-1 min-w-0">
            <p className="text-sm font-semibold text-rose-800 dark:text-rose-200">{t('dashboard.criticalAlertTitle')}</p>
            <p className="text-xs text-rose-600 dark:text-rose-300 truncate">
              {t('dashboard.criticalAlertMsg', { name: criticalPatients[0].name, room: criticalPatients[0].room || '—' })}
            </p>
          </div>
          <Button size="sm" className="shrink-0 bg-rose-600 hover:bg-rose-700 text-white shadow-lg shadow-rose-600/20 h-8 text-xs font-medium"
            onClick={() => { setSelectedPatientId(criticalPatients[0].uuid); setCurrentPage('patient-detail') }}>
            {t('dashboard.viewDetails')}
          </Button>
        </motion.div>
      )}

      {/* ===== Quick Stats Bar ===== */}
      <motion.div {...fadeInUp} transition={{ delay: 0.05 }}>
        <div className="flex gap-2 overflow-x-auto pb-2 scrollbar-none">
          {([
            { icon: Users, labelKey: 'dashboard.stat.activeUsers', value: fmtNumber(quickStats.active_users, language), color: 'text-[#038387]' },
            { icon: Receipt, labelKey: 'dashboard.stat.openInvoices', value: fmtNumber(quickStats.open_invoices, language), color: 'text-amber-500' },
            { icon: TestTubes, labelKey: 'dashboard.stat.pendingLabOrders', value: fmtNumber(quickStats.pending_lab_orders, language), color: 'text-cyan-500' },
            { icon: Wrench, labelKey: 'dashboard.stat.maintenanceRequests', value: fmtNumber(quickStats.maintenance_requests, language), color: 'text-violet-500' },
          ] as const).map((stat) => {
            const Icon = stat.icon
            return (
              <div key={stat.labelKey} className="bg-muted/40 backdrop-blur rounded-full px-3 py-1.5 text-xs flex items-center gap-1.5 whitespace-nowrap shrink-0 border border-border/50">
                <Icon className={`w-3.5 h-3.5 ${stat.color}`} />
                <span className="text-muted-foreground">{t(stat.labelKey)}:</span>
                <span className="font-semibold">{stat.value}</span>
              </div>
            )
          })}
        </div>
      </motion.div>

      {/* ===== KPI Cards (Enhanced with Sparklines + Hover + Live Indicator) ===== */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
        {kpiCards.map((kpi, index) => {
          const Icon = kpi.icon
          const sparkData = kpi.spark?.map((v, i) => ({ v, i })) || []
          return (
            <motion.div
              key={kpi.labelKey}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.05 }}
              whileHover={{ scale: 1.03, boxShadow: '0 8px 30px rgba(3,131,135,0.12)' }}
              className="transition-all duration-200"
            >
              <Card className="medical-card kpi-card glow-card overflow-hidden relative">
                {kpi.live && (
                  <span className="absolute top-3 right-3 w-2 h-2 rounded-full bg-emerald-500 animate-medical-pulse" />
                )}
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div className="space-y-1.5">
                      <p className="text-[11px] text-muted-foreground font-medium uppercase tracking-wide">{t(kpi.labelKey)}</p>
                      <p className="text-3xl font-extrabold tracking-tight font-mono tabular-nums">{kpi.value}</p>
                      {kpi.change && (
                        <div className="flex items-center gap-1 pt-0.5">
                          {kpi.up ? (
                            <div className="flex items-center gap-0.5 bg-emerald-50 dark:bg-emerald-950/40 px-1.5 py-0.5 rounded-full">
                              <ArrowUpRight className="w-3 h-3 text-emerald-500" />
                              <span className="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">{kpi.change}</span>
                            </div>
                          ) : (
                            <div className="flex items-center gap-0.5 bg-rose-50 dark:bg-rose-950/40 px-1.5 py-0.5 rounded-full">
                              <ArrowDownRight className="w-3 h-3 text-rose-500" />
                              <span className="text-[10px] font-semibold text-rose-600 dark:text-rose-400">{kpi.change}</span>
                            </div>
                          )}
                        </div>
                      )}
                    </div>
                    <div className="flex flex-col items-end gap-2">
                      <div className={`w-12 h-12 rounded-2xl ${kpi.bg} flex items-center justify-center shadow-sm`}>
                        <Icon className={`w-6 h-6 ${kpi.color}`} />
                      </div>
                      {sparkData.length > 0 && (
                        <div className="w-16 h-6 opacity-60">
                          <ResponsiveContainer width="100%" height="100%">
                            <LineChart data={sparkData} margin={{ top: 2, right: 2, bottom: 0, left: 2 }}>
                              <Line type="monotone" dataKey="v" stroke={kpi.up ? '#10b981' : '#f43f5e'} strokeWidth={1.5} dot={false} />
                            </LineChart>
                          </ResponsiveContainer>
                        </div>
                      )}
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* ===== New Widgets Row: Appointment Quick View + Revenue vs Expenses + Critical Alerts ===== */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {/* Appointment Quick View */}
        <motion.div {...fadeInUp} transition={{ delay: 0.1 }}>
          <Card className="medical-card h-full">
            <CardHeader className="pb-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <CalendarDays className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">{t('dashboard.upcoming')}</CardTitle>
                    <CardDescription className="text-[10px]">{t('dashboard.upcomingSub')}</CardDescription>
                  </div>
                </div>
              </div>
            </CardHeader>
            <CardContent className="space-y-3">
              {nextAppointments.length === 0 && (
                <p className="text-xs text-muted-foreground text-center py-4">{t('dashboard.noAppointments')}</p>
              )}
              {nextAppointments.map((apt) => (
                <div
                  key={apt.id}
                  className="flex items-center gap-3 p-2.5 rounded-lg bg-muted/30 hover:bg-muted/50 transition-colors cursor-pointer"
                  onClick={() => { setSelectedPatientId(apt.patientId); setCurrentPage('patient-detail') }}
                >
                  <div className="text-center min-w-[42px]">
                    <p className="text-xs font-bold">{apt.time}</p>
                  </div>
                  <div className="w-px h-8 bg-border" />
                  <div className="flex-1 min-w-0">
                    <p className="text-xs font-medium truncate">{isAr && apt.patientNameAr ? apt.patientNameAr : apt.patientName}</p>
                    <p className="text-[10px] text-muted-foreground truncate">{apt.doctorName}</p>
                  </div>
                  <Badge variant="secondary" className={`text-[9px] px-1.5 py-0 ${getStatusBadgeClass(apt.status)}`}>
                    {t(statusKey(apt.status))}
                  </Badge>
                </div>
              ))}
              {nextAppointments.length > 0 && (
                <Button
                  variant="ghost"
                  size="sm"
                  className="w-full text-xs text-[#038387] hover:text-[#038387]/80 mt-1"
                  onClick={() => setCurrentPage('appointments')}
                >
                  {t('dashboard.viewAllAppointments')} →
                </Button>
              )}
            </CardContent>
          </Card>
        </motion.div>

        {/* Revenue vs Expenses Comparison */}
        <motion.div {...fadeInUp} transition={{ delay: 0.15 }}>
          <Card className="medical-card h-full">
            <CardHeader className="pb-2">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-amber-500/10 flex items-center justify-center">
                    <BarChart3 className="w-4 h-4 text-amber-600" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">{t('dashboard.revenueVsExpenses')}</CardTitle>
                    <CardDescription className="text-[10px]">{t('dashboard.last7Days')}</CardDescription>
                  </div>
                </div>
                <div className="flex items-center gap-1 bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 rounded-full">
                  <ArrowUpRight className="w-3 h-3 text-emerald-500" />
                  <span className="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                    +${((totalWeeklyRevenue - totalWeeklyExpenses) / 1000).toFixed(1)}k {t('dashboard.net')}
                  </span>
                </div>
              </div>
              <div className="flex items-center gap-4 mt-2">
                <div>
                  <p className="text-lg font-bold tabular-nums">${(totalWeeklyRevenue / 1000).toFixed(1)}k</p>
                  <p className="text-[10px] text-muted-foreground">{t('dashboard.revenue')}</p>
                </div>
                <div>
                  <p className="text-lg font-bold tabular-nums text-rose-500">${(totalWeeklyExpenses / 1000).toFixed(1)}k</p>
                  <p className="text-[10px] text-muted-foreground">{t('dashboard.expenses')}</p>
                </div>
              </div>
            </CardHeader>
            <CardContent className="pt-0 chart-container">
              <div className="h-[130px]">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={weeklyRevenueExpenseData.map(d => ({ ...d, day: t(d.dayKey) }))} margin={{ top: 5, right: 5, left: -20, bottom: 0 }}>
                    <CartesianGrid strokeDasharray="3 3" className="stroke-muted/30" vertical={false} />
                    <XAxis dataKey="day" tick={{ fontSize: 10 }} className="text-muted-foreground" />
                    <YAxis tick={{ fontSize: 9 }} className="text-muted-foreground" />
                    <Tooltip content={<RevenueTooltip />} />
                    <Bar dataKey="revenue" fill="#038387" radius={[3, 3, 0, 0]} name={t('dashboard.revenue')} barSize={12} />
                    <Bar dataKey="expenses" fill="#f97316" radius={[3, 3, 0, 0]} name={t('dashboard.expenses')} barSize={12} />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </CardContent>
          </Card>
        </motion.div>

        {/* Critical Alerts Widget */}
        <motion.div {...fadeInUp} transition={{ delay: 0.2 }}>
          <Card className="medical-card h-full border-amber-200/60 dark:border-amber-800/30">
            <CardHeader className="pb-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-rose-500/10 flex items-center justify-center">
                    <AlertCircle className="w-4 h-4 text-rose-600" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">{t('dashboard.criticalAlerts')}</CardTitle>
                    <CardDescription className="text-[10px]">{t('dashboard.criticalAlertsSub')}</CardDescription>
                  </div>
                </div>
                <Badge variant="destructive" className="text-[10px] px-2">
                  {alerts.filter(a => a.severity === 'critical').length} {t('dashboard.severity.critical')}
                </Badge>
              </div>
            </CardHeader>
            <CardContent className="space-y-2">
              {alerts.length === 0 && (
                <p className="text-xs text-muted-foreground text-center py-4">{t('dashboard.noAlerts')}</p>
              )}
              {alerts.map((alert) => (
                <div
                  key={alert.id}
                  className={`flex items-start gap-2.5 p-2.5 rounded-lg ${
                    alert.severity === 'critical'
                      ? 'bg-rose-50 dark:bg-rose-950/20 border border-rose-200/50 dark:border-rose-800/30'
                      : 'bg-amber-50 dark:bg-amber-950/20 border border-amber-200/50 dark:border-amber-800/30'
                  }`}
                >
                  <AlertTriangle className={`w-4 h-4 mt-0.5 shrink-0 ${alert.severity === 'critical' ? 'text-rose-500' : 'text-amber-500'}`} />
                  <div className="flex-1 min-w-0">
                    <p className="text-xs font-medium leading-relaxed">{t(alert.messageKey, alert.messageParams)}</p>
                    <p className="text-[10px] text-muted-foreground mt-0.5">{t(alert.timeKey, alert.timeParams)}</p>
                  </div>
                  <Button
                    size="sm"
                    variant={alert.severity === 'critical' ? 'destructive' : 'outline'}
                    className="h-6 text-[9px] px-2 shrink-0"
                  >
                    {t(alert.actionKey)}
                  </Button>
                </div>
              ))}
            </CardContent>
          </Card>
        </motion.div>
      </div>

      {/* ===== Staff On Duty Widget ===== */}
      <motion.div {...fadeInUp} transition={{ delay: 0.12 }}>
        <Card className="medical-card">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                  <UserCheck className="w-4 h-4 text-[#038387]" />
                </div>
                <div>
                  <CardTitle className="text-sm font-semibold">{t('dashboard.staffOnDuty')}</CardTitle>
                  <CardDescription className="text-[10px]">{t('dashboard.staffOnDutySub')}</CardDescription>
                </div>
              </div>
              <div className="flex items-center gap-3">
                {([
                  { color: 'bg-emerald-500', labelKey: 'dashboard.available' },
                  { color: 'bg-amber-500', labelKey: 'dashboard.busy' },
                  { color: 'bg-gray-400', labelKey: 'dashboard.offline' },
                ] as const).map((s) => (
                  <div key={s.labelKey} className="flex items-center gap-1">
                    <span className={`w-2 h-2 rounded-full ${s.color}`} />
                    <span className="text-[10px] text-muted-foreground">{t(s.labelKey)}</span>
                  </div>
                ))}
              </div>
            </div>
          </CardHeader>
          <CardContent>
            {staffOnDuty.length === 0 ? (
              <p className="text-xs text-muted-foreground text-center py-6">{t('dashboard.noStaff')}</p>
            ) : (
              <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-4">
                {staffOnDuty.map((staff, idx) => (
                  <motion.div
                    key={staff.name}
                    initial={{ opacity: 0, scale: 0.8 }}
                    animate={{ opacity: 1, scale: 1 }}
                    transition={{ delay: 0.2 + idx * 0.05 }}
                    className="flex flex-col items-center gap-2 group cursor-default"
                  >
                    <div className="relative">
                      <div
                        className="w-12 h-12 rounded-full flex items-center justify-center text-white text-sm font-bold shadow-md transition-transform group-hover:scale-110"
                        style={{ backgroundColor: staff.color }}
                      >
                        {staff.name.split(' ').filter(n => n.length > 1).map(n => n[0]).join('').slice(0, 2)}
                      </div>
                      <span className={`absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full border-2 border-background ${
                        staff.status === 'available' ? 'bg-emerald-500' : staff.status === 'busy' ? 'bg-amber-500' : 'bg-gray-400'
                      }`} />
                    </div>
                    <div className="text-center">
                      <p className="text-[11px] font-medium truncate max-w-[80px]">{isAr && staff.nameAr ? staff.nameAr : staff.name.replace('Dr. ', '')}</p>
                      <p className="text-[9px] text-muted-foreground">{staff.roleKey ? t(staff.roleKey) : staff.specialty}</p>
                    </div>
                  </motion.div>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </motion.div>

      {/* ===== Department Utilization Quick Row ===== */}
      {deptUtilization.length > 0 && (
        <Card className="medical-card">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <div>
                <CardTitle className="text-sm font-semibold">{t('dashboard.deptUtilization')}</CardTitle>
                <CardDescription className="text-xs mt-0.5">{t('dashboard.deptUtilizationSub')}</CardDescription>
              </div>
              <Activity className="w-4 h-4 text-muted-foreground" />
            </div>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-4">
              {deptUtilization.map((dept) => (
                <div key={dept.raw} className="space-y-1.5">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-medium text-muted-foreground truncate">{dept.nameKey ? t(dept.nameKey) : dept.raw}</span>
                    <span className={`text-xs font-bold ${getUtilTextColor(dept.value)}`}>{dept.value}%</span>
                  </div>
                  <div className="h-2 rounded-full bg-muted overflow-hidden">
                    <motion.div
                      initial={{ width: 0 }}
                      animate={{ width: `${dept.value}%` }}
                      transition={{ duration: 0.8, ease: 'easeOut' }}
                      className={`h-full rounded-full ${getUtilBarColor(dept.value)}`}
                    />
                  </div>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      )}

      {/* ===== Weekly Patient Visits Bar Chart ===== */}
      {weeklyVisitsData.length > 0 && (
        <Card className="medical-card">
          <CardHeader className="pb-2">
            <div className="flex items-center justify-between">
              <div>
                <CardTitle className="text-sm font-semibold">{t('dashboard.weeklyVisits')}</CardTitle>
                <CardDescription className="text-xs mt-0.5">{t('dashboard.weeklyVisitsSub')}</CardDescription>
              </div>
              <div className="flex items-center gap-3">
                <div className="flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-[#038387]" />
                  <span className="text-[10px] text-muted-foreground">{t('dashboard.scheduled')}</span>
                </div>
                <div className="flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-rose-500" />
                  <span className="text-[10px] text-muted-foreground">{t('dashboard.emergency')}</span>
                </div>
              </div>
            </div>
          </CardHeader>
          <CardContent className="pt-2 chart-container">
            <div className="h-[140px] chart-container rounded-xl">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={weeklyVisitsData.map(d => ({ ...d, day: t(d.dayKey) }))} margin={{ top: 5, right: 5, left: -20, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" className="stroke-muted/30" vertical={false} />
                  <XAxis dataKey="day" tick={{ fontSize: 10 }} className="text-muted-foreground" />
                  <YAxis tick={{ fontSize: 10 }} className="text-muted-foreground" />
                  <Tooltip content={<RevenueTooltip />} />
                  <Bar dataKey="patients" fill="#038387" radius={[4, 4, 0, 0]} name={t('dashboard.scheduled')} />
                  <Bar dataKey="emergency" fill="#f43f5e" radius={[4, 4, 0, 0]} name={t('dashboard.emergency')} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </CardContent>
        </Card>
      )}

      {/* ===== Charts Row ===== */}
      {revenueChartData.length > 0 && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Revenue Chart - Enhanced */}
          <Card className="lg:col-span-2 medical-card" style={{
            backgroundImage: 'radial-gradient(circle, hsl(var(--muted-foreground) / 0.05) 1px, transparent 1px)',
            backgroundSize: '20px 20px',
          }}>
            <CardHeader className="pb-2">
              <div className="flex items-center justify-between">
                <div>
                  <CardTitle className="text-base font-semibold">{t('dashboard.revenueExpenses')}</CardTitle>
                  <CardDescription className="text-xs mt-0.5">{t('dashboard.monthlyOverview')}</CardDescription>
                </div>
                <Badge variant="secondary" className="text-xs">
                  <TrendingUp className="w-3 h-3 mr-1" />
                  +{dash.kpis.monthly_growth}%
                </Badge>
              </div>
              <div className="flex items-center gap-1 mt-2">
                {timeRangeOptions.map((opt) => (
                  <Button
                    key={opt.key}
                    variant={timeRange === opt.key ? 'default' : 'ghost'}
                    size="sm"
                    className={`h-7 text-[10px] px-2.5 ${timeRange === opt.key ? 'bg-[#038387] hover:bg-[#038387]/90 text-white' : 'text-muted-foreground'}`}
                    onClick={() => setTimeRange(opt.key)}
                  >
                    {t(opt.labelKey)}
                  </Button>
                ))}
              </div>
            </CardHeader>
            <CardContent className="pt-2 chart-container">
              <div className="h-[280px]">
                <ResponsiveContainer width="100%" height="100%">
                  <AreaChart data={revenueChartData.map(d => ({ ...d, month: timeRange === '7days' ? t(d.month as TranslationKey) : fmtMonthShort(d.month, language) }))} margin={{ top: 5, right: 5, left: -20, bottom: 0 }}>
                    <defs>
                      <linearGradient id="colorRevenue" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stopColor="#038387" stopOpacity={0.3} />
                        <stop offset="95%" stopColor="#038387" stopOpacity={0} />
                      </linearGradient>
                      <linearGradient id="colorExpenses" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stopColor="#f97316" stopOpacity={0.3} />
                        <stop offset="95%" stopColor="#f97316" stopOpacity={0} />
                      </linearGradient>
                    </defs>
                    <CartesianGrid strokeDasharray="3 3" className="stroke-muted/50" />
                    <XAxis dataKey="month" tick={{ fontSize: 11 }} className="text-muted-foreground" />
                    <YAxis tick={{ fontSize: 11 }} className="text-muted-foreground" />
                    <Tooltip content={<RevenueTooltip />} />
                    <Area type="monotone" dataKey="revenue" stroke="#038387" fillOpacity={1} fill="url(#colorRevenue)" strokeWidth={2} name={t('dashboard.revenue')} />
                    <Area type="monotone" dataKey="expenses" stroke="#f97316" fillOpacity={1} fill="url(#colorExpenses)" strokeWidth={2} name={t('dashboard.expenses')} />
                  </AreaChart>
                </ResponsiveContainer>
              </div>
            </CardContent>
          </Card>

          {/* Department Distribution - Enhanced */}
          <Card className="medical-card" style={{
            backgroundImage: 'radial-gradient(circle, hsl(var(--muted-foreground) / 0.05) 1px, transparent 1px)',
            backgroundSize: '20px 20px',
          }}>
            <CardHeader className="pb-2">
              <CardTitle className="text-base font-semibold">{t('dashboard.deptDistribution')}</CardTitle>
              <CardDescription className="text-xs mt-0.5">{t('dashboard.deptDistributionSub')}</CardDescription>
            </CardHeader>
            <CardContent className="pt-2 chart-container">
              {deptItems.length === 0 ? (
                <p className="text-xs text-muted-foreground text-center py-24">{t('dashboard.noData')}</p>
              ) : (
                <div className="h-[280px]">
                  <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                      <Pie
                        data={deptItems.map(d => ({ ...d, name: d.nameKey ? t(d.nameKey) : d.raw }))}
                        cx="50%"
                        cy="45%"
                        innerRadius={55}
                        outerRadius={85}
                        paddingAngle={2}
                        dataKey="value"
                      >
                        {deptItems.map((entry, index) => (
                          <Cell key={`cell-${index}`} fill={entry.color} />
                        ))}
                      </Pie>
                      <Tooltip content={<PieTooltip />} />
                      <Legend
                        iconSize={8}
                        iconType="circle"
                        wrapperStyle={{ fontSize: '11px' }}
                      />
                    </PieChart>
                  </ResponsiveContainer>
                </div>
              )}
            </CardContent>
          </Card>
        </div>
      )}

      {/* ===== Patient Flow Tracker ===== */}
      <Card className="medical-card stat-card-gradient overflow-visible">
        <CardHeader className="pb-3">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-xl bg-[#038387]/10 flex items-center justify-center">
                <Activity className="w-5 h-5 text-[#038387]" />
              </div>
              <div>
                <CardTitle className="text-base font-semibold">{t('dashboard.patientFlow')}</CardTitle>
                <CardDescription className="text-xs">{t('dashboard.patientFlowSub')}</CardDescription>
              </div>
            </div>
            <Badge variant="outline" className="gap-1.5 px-3 py-1 text-xs">
              <Users className="w-3 h-3" />
              {patientFlowStages.reduce((sum, s) => sum + s.count, 0)} {t('dashboard.total')}
            </Badge>
          </div>
        </CardHeader>
        <CardContent>
          <div className="flex flex-wrap items-center justify-center gap-2 md:gap-0">
            {patientFlowStages.map((stage, index) => {
              const Icon = stage.icon
              const isHigh = stage.count > stage.threshold
              const isEmpty = stage.count === 0
              return (
                <div key={stage.key} className="flex items-center gap-2 md:gap-0">
                  <motion.div
                    initial={{ opacity: 0, scale: 0.8 }}
                    animate={{ opacity: 1, scale: 1 }}
                    transition={{ delay: index * 0.1, type: 'spring', stiffness: 200 }}
                    className={`flex flex-col items-center gap-1.5 p-3 rounded-xl min-w-[90px] transition-all cursor-default ${
                      isEmpty
                        ? 'bg-muted/30 opacity-50'
                        : isHigh
                          ? 'bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40'
                          : 'bg-[#038387]/5 dark:bg-[#038387]/10 border border-[#038387]/15'
                    }`}
                  >
                    <div className={`w-10 h-10 rounded-full flex items-center justify-center ${
                      isEmpty
                        ? 'bg-muted'
                        : isHigh
                          ? 'bg-amber-100 dark:bg-amber-900/40'
                          : 'bg-[#038387]/10'
                    }`}>
                      <Icon className={`w-4 h-4 ${isEmpty ? 'text-muted-foreground/40' : isHigh ? 'text-amber-600 dark:text-amber-400' : 'text-[#038387]'}`} />
                    </div>
                    <span className={`text-xl font-bold tabular-nums ${isEmpty ? 'text-muted-foreground/40' : isHigh ? 'text-amber-600 dark:text-amber-400' : 'text-[#038387]'}`}>{stage.count}</span>
                    <span className="text-[10px] text-muted-foreground font-medium">{t(stage.labelKey)}</span>
                  </motion.div>
                  {index < patientFlowStages.length - 1 && (
                    <div className="hidden md:flex items-center mx-1">
                      <ChevronRight className={`w-4 h-4 text-muted-foreground/30 rtl:rotate-180`} />
                    </div>
                  )}
                </div>
              )
            })}
          </div>
        </CardContent>
      </Card>

      {/* ===== Patient Demographics & Department Utilization ===== */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <Card className="col-span-1">
          <CardHeader className="pb-2">
            <CardTitle className="text-sm font-semibold flex items-center gap-2">
              <PieChartIcon className="w-4 h-4 text-[#038387]" />
              {t('dashboard.demographics')}
            </CardTitle>
          </CardHeader>
          <CardContent className="p-4">
            {dash.demographics.total === 0 ? (
              <p className="text-xs text-muted-foreground text-center py-16">{t('dashboard.noData')}</p>
            ) : (
              <>
                <div className="flex items-center justify-center mb-4">
                  <ResponsiveContainer width="100%" height={180}>
                    <PieChart>
                      <Pie data={[
                        { name: t('dashboard.gender.male'), value: dash.demographics.male, fill: 'oklch(0.495 0.09 195)' },
                        { name: t('dashboard.gender.female'), value: dash.demographics.female, fill: 'oklch(0.65 0.15 310)' },
                        { name: t('dashboard.age.pediatric'), value: dash.demographics.pediatric, fill: 'oklch(0.75 0.12 85)' },
                        { name: t('dashboard.age.senior'), value: dash.demographics.senior, fill: 'oklch(0.65 0.15 140)' },
                      ]} innerRadius={50} outerRadius={70} paddingAngle={3} dataKey="value" cx="50%" cy="50%">
                      </Pie>
                      <Tooltip contentStyle={{ fontSize: '12px', borderRadius: '8px' }} />
                    </PieChart>
                  </ResponsiveContainer>
                </div>
                <div className="grid grid-cols-2 gap-2 text-xs">
                  {([
                    { labelKey: 'dashboard.gender.male', value: fmtNumber(dash.demographics.male, language), color: 'oklch(0.495 0.09 195)' },
                    { labelKey: 'dashboard.gender.female', value: fmtNumber(dash.demographics.female, language), color: 'oklch(0.65 0.15 310)' },
                    { labelKey: 'dashboard.age.pediatric', value: fmtNumber(dash.demographics.pediatric, language), color: 'oklch(0.75 0.12 85)' },
                    { labelKey: 'dashboard.age.senior', value: fmtNumber(dash.demographics.senior, language), color: 'oklch(0.65 0.15 140)' },
                  ] as const).map(item => (
                    <div key={item.labelKey} className="flex items-center gap-2 p-1.5 rounded-md bg-muted/50">
                      <div className="w-2.5 h-2.5 rounded-full shrink-0" style={{ backgroundColor: item.color }} />
                      <span className="text-muted-foreground">{t(item.labelKey)}</span>
                      <span className="ml-auto font-semibold">{item.value}</span>
                    </div>
                  ))}
                </div>
              </>
            )}
          </CardContent>
        </Card>

        <Card className="col-span-1">
          <CardHeader className="pb-2">
            <CardTitle className="text-sm font-semibold flex items-center gap-2">
              <BarChart3 className="w-4 h-4 text-[#038387]" />
              {t('dashboard.deptUtilization')}
            </CardTitle>
          </CardHeader>
          <CardContent className="p-4">
            {deptUtilization.length === 0 ? (
              <p className="text-xs text-muted-foreground text-center py-16">{t('dashboard.noData')}</p>
            ) : (
              <div className="space-y-3">
                {deptUtilization.map(dept => (
                  <div key={dept.raw} className="space-y-1">
                    <div className="flex items-center justify-between text-xs">
                      <span>{dept.nameKey ? t(dept.nameKey) : dept.raw}</span>
                      <span className="font-semibold tabular-nums">{dept.value}%</span>
                    </div>
                    <div className="h-2 rounded-full bg-muted overflow-hidden">
                      <div
                        className="h-full rounded-full transition-all duration-700 ease-out"
                        style={{
                          width: `${dept.value}%`,
                          backgroundColor: dept.value > 80 ? 'oklch(0.577 0.245 27.325)' : dept.value > 60 ? 'oklch(0.75 0.12 85)' : 'oklch(0.495 0.09 195)',
                        }}
                      />
                    </div>
                  </div>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      {/* ===== Bottom Row - Appointments + Live Activity + Bed Management ===== */}
      <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
        {/* Today's Appointments */}
        <Card className="lg:col-span-2 medical-card">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <div>
                <CardTitle className="text-base font-semibold">{t('dashboard.todayAppointments')}</CardTitle>
                <CardDescription className="text-xs mt-0.5">{t('dashboard.appointmentCount', { n: fmtNumber(todayAppointments.length, language) })}</CardDescription>
              </div>
              <Button variant="outline" size="sm" className="h-8 text-xs" onClick={() => setCurrentPage('appointments')}>
                {t('dashboard.viewAll')}
              </Button>
            </div>
          </CardHeader>
          <CardContent className="p-0">
            {todayAppointments.length === 0 ? (
              <p className="text-xs text-muted-foreground text-center py-10">{t('dashboard.noAppointments')}</p>
            ) : (
              <div className="divide-y">
                {todayAppointments.slice(0, 6).map((apt) => (
                  <div
                    key={apt.id}
                    className="flex items-center gap-4 px-4 py-3 hover:bg-muted/30 transition-colors cursor-pointer"
                    onClick={() => { setSelectedPatientId(apt.patientId); setCurrentPage('patient-detail') }}
                  >
                    <div className="text-center min-w-[50px]">
                      <p className="text-sm font-bold">{apt.time}</p>
                      <p className="text-[10px] text-muted-foreground">{apt.duration} {t('dashboard.minutesShort')}</p>
                    </div>
                    <div className="w-px h-10 bg-border" />
                    <div className="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                      <span className="text-xs font-bold text-primary">{apt.patientName.split(' ').map(n => n[0]).join('').slice(0, 2)}</span>
                    </div>
                    <div className="flex-1 min-w-0">
                      <p className="text-sm font-medium truncate">{isAr && apt.patientNameAr ? apt.patientNameAr : apt.patientName}</p>
                      <p className="text-xs text-muted-foreground truncate">{apt.doctorName} · {apt.doctorSpecialty}</p>
                    </div>
                    <div className="flex items-center gap-2 shrink-0">
                      <Badge variant="secondary" className="text-[10px] px-2 py-0.5 capitalize">
                        {t(apptTypeKey(apt.type))}
                      </Badge>
                      <span className={`w-2.5 h-2.5 rounded-full ${getStatusColor(apt.status)}`} />
                    </div>
                  </div>
                ))}
              </div>
            )}
          </CardContent>
        </Card>

        {/* Live Activity Feed */}
        <Card className="medical-card">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <CardTitle className="text-base font-semibold">{t('dashboard.liveActivity')}</CardTitle>
              <div className="flex items-center gap-1.5">
                <span className="w-2 h-2 rounded-full bg-emerald-500 animate-medical-pulse" />
                <span className="text-[10px] text-muted-foreground">{t('dashboard.live')}</span>
              </div>
            </div>
          </CardHeader>
          <CardContent className="p-0">
            <ScrollArea className="h-[340px]">
              {liveActivities.length === 0 ? (
                <p className="text-xs text-muted-foreground text-center py-16">{t('dashboard.noActivity')}</p>
              ) : (
                <div className="px-4 space-y-1">
                  {liveActivities.map((activity) => {
                    const actTypeColors: Record<string, string> = {
                      appointment: 'bg-[#038387]/10 text-[#038387]',
                      lab: 'bg-cyan-500/10 text-cyan-600',
                      billing: 'bg-emerald-500/10 text-emerald-600',
                      emergency: 'bg-rose-500/10 text-rose-600',
                      prescription: 'bg-violet-500/10 text-violet-600',
                      room: 'bg-amber-500/10 text-amber-600',
                    }
                    const actIcons: Record<string, React.ComponentType<{ className?: string }>> = {
                      CalendarDays, FlaskConical, CreditCard, AlertTriangle, FileText, BedDouble, CalendarCheck, TestTubes,
                    }
                    const Icon = actIcons[activity.icon] || Activity
                    return (
                      <div key={activity.id} className="flex items-start gap-3 py-2.5 border-b border-border/50 last:border-0">
                        <div className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${actTypeColors[activity.type] || 'bg-gray-100'}`}>
                          <Icon className="w-3.5 h-3.5" />
                        </div>
                        <div className="flex-1 min-w-0">
                          <p className="text-xs leading-relaxed">{buildActivityMessage(activity, t)}</p>
                          <p className="text-[10px] text-muted-foreground mt-0.5">{buildActivityTime(activity, t)}</p>
                        </div>
                      </div>
                    )
                  })}
                </div>
              )}
            </ScrollArea>
          </CardContent>
        </Card>

        {/* Bed Management Overview */}
        <Card className="medical-card">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <div>
                <CardTitle className="text-base font-semibold">{t('dashboard.bedManagement')}</CardTitle>
                <CardDescription className="text-xs mt-0.5">
                  {t('dashboard.bedsOccupied', { occupied: occupiedBeds, total: totalBeds, pct: occupancyPct })}
                </CardDescription>
              </div>
              <BedDouble className="w-4 h-4 text-muted-foreground" />
            </div>
          </CardHeader>
          <CardContent>
            {bedGrid.length === 0 ? (
              <p className="text-xs text-muted-foreground text-center py-16">{t('dashboard.noBeds')}</p>
            ) : (
              <>
                <div className="grid grid-cols-4 gap-1.5">
                  {bedGrid.map((bed) => (
                    <div
                      key={bed.id}
                      className={`rounded-md border px-1 py-1.5 text-center transition-colors ${getBedStatusStyle(bed.status)}`}
                      title={bed.patient || t('dashboard.bedStatus.available')}
                    >
                      <p className="text-[9px] font-semibold leading-tight">{bed.room}</p>
                      <p className={`w-1.5 h-1.5 rounded-full mx-auto mt-1 ${getBedDotColor(bed.status)}`} />
                      {bed.patient && (
                        <p className="text-[7px] mt-0.5 truncate leading-tight opacity-70">{bed.patient}</p>
                      )}
                    </div>
                  ))}
                </div>
                <div className="flex items-center flex-wrap gap-x-3 gap-y-1 mt-3 pt-2 border-t border-border/50">
                  {([
                    { color: 'bg-teal-500', labelKey: 'dashboard.bedStatus.occupied' },
                    { color: 'bg-emerald-500', labelKey: 'dashboard.bedStatus.available' },
                    { color: 'bg-amber-500', labelKey: 'dashboard.bedStatus.maintenance' },
                    { color: 'bg-violet-500', labelKey: 'dashboard.bedStatus.reserved' },
                  ] as const).map((item) => (
                    <div key={item.labelKey} className="flex items-center gap-1">
                      <span className={`w-2 h-2 rounded-full ${item.color}`} />
                      <span className="text-[9px] text-muted-foreground">{t(item.labelKey)}</span>
                    </div>
                  ))}
                </div>
              </>
            )}
          </CardContent>
        </Card>
      </div>

      {/* ===== Quick Actions Row - Enhanced ===== */}
      <div className="grid grid-cols-3 md:grid-cols-3 lg:grid-cols-6 gap-4">
        {([
          { labelKey: 'dashboard.quick.newPatient', icon: Users, color: 'bg-gradient-to-br from-[#038387] to-[#04a0a5]', onClick: openPatientDialog },
          { labelKey: 'dashboard.quick.newAppointment', icon: CalendarDays, color: 'bg-gradient-to-br from-emerald-500 to-emerald-600', onClick: openAppointmentDialog },
          { labelKey: 'dashboard.quick.prescription', icon: FileText, color: 'bg-gradient-to-br from-violet-500 to-violet-600', onClick: openPrescriptionDialog },
          { labelKey: 'dashboard.quick.labOrder', icon: TestTubes, color: 'bg-gradient-to-br from-cyan-500 to-cyan-600', onClick: openLabOrderDialog },
          { labelKey: 'dashboard.quick.newInvoice', icon: Receipt, color: 'bg-gradient-to-br from-amber-500 to-amber-600', onClick: openInvoiceDialog },
          { labelKey: 'dashboard.quick.reorderPharmacy', icon: Package, color: 'bg-gradient-to-br from-rose-500 to-rose-600', onClick: openReorderDialog },
        ] as const).map((action) => {
          const Icon = action.icon
          return (
            <Button
              key={action.labelKey}
              onClick={action.onClick}
              className={`${action.color} text-white h-auto py-4 flex flex-col items-center gap-2 rounded-xl transition-all duration-200 hover:shadow-lg hover:-translate-y-1 active:translate-y-0 shadow-md`}
            >
              <Icon className="w-5 h-5" />
              <span className="text-xs font-medium">{t(action.labelKey)}</span>
            </Button>
          )
        })}
      </div>

      {/* ===== AI Insights Card ===== */}
      <Card className="medical-card-premium border-[#038387]/20 bg-gradient-to-br from-[#038387]/5 to-transparent breathing-glow">
        <CardHeader className="pb-3">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#038387]/10 flex items-center justify-center">
              <Zap className="w-5 h-5 text-[#038387]" />
            </div>
            <div>
              <CardTitle className="text-base font-semibold">{t('dashboard.aiInsights')}</CardTitle>
              <CardDescription className="text-xs">{t('dashboard.aiInsightsSub')}</CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            {([
              {
                titleKey: 'dashboard.insight.critical',
                descKey: 'dashboard.insight.criticalDesc',
                count: criticalAlertCount, color: 'text-rose-600',
              },
              {
                titleKey: 'dashboard.insight.followUp',
                descKey: 'dashboard.insight.followUpDesc',
                count: followUpCount, color: 'text-amber-600',
              },
              {
                titleKey: 'dashboard.insight.lowStock',
                descKey: 'dashboard.insight.lowStockDesc',
                count: lowStockCount, color: 'text-orange-600',
              },
            ] as const).map((insight) => (
              <div key={insight.titleKey} className="flex items-start gap-3 p-3 rounded-lg bg-card/50">
                <span className={`text-2xl font-bold ${insight.color}`}>{insight.count}</span>
                <div>
                  <p className="text-sm font-medium">{t(insight.titleKey)}</p>
                  <p className="text-xs text-muted-foreground mt-0.5 leading-relaxed">{t(insight.descKey, { n: insight.count })}</p>
                </div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>

      {/* ===== Pending Tasks Widget ===== */}
      <Card className="medical-card stat-card-gradient">
        <CardHeader className="pb-3">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-xl bg-amber-500/10 flex items-center justify-center">
                <Clock className="w-5 h-5 text-amber-600" />
              </div>
              <div>
                <CardTitle className="text-base font-semibold">
                  {t('dashboard.pendingTasks')}
                </CardTitle>
                <CardDescription className="text-xs">
                  {t('dashboard.pendingTasksSub')}
                </CardDescription>
              </div>
            </div>
            <Badge variant="secondary" className="text-xs font-semibold">
              {fmtNumber(pendingTasks.length - completedTasks.size, language)} {t('dashboard.remaining')}
            </Badge>
          </div>
        </CardHeader>
        <CardContent>
          {pendingTasks.length === 0 ? (
            <p className="text-xs text-muted-foreground text-center py-6">{t('dashboard.noTasks')}</p>
          ) : (
            <div className="space-y-2">
              {pendingTasks.map((task) => {
                const isCompleted = completedTasks.has(task.id)
                return (
                  <div
                    key={task.id}
                    className={`flex items-center gap-3 p-3 rounded-lg transition-all cursor-pointer ${isCompleted ? 'bg-muted/30 opacity-60' : 'hover:bg-muted/50'}`}
                    onClick={() => toggleTask(task.id)}
                  >
                    <button className="shrink-0 focus:outline-none" onClick={(e) => { e.stopPropagation(); toggleTask(task.id) }}>
                      {isCompleted ? (
                        <CheckCircle2 className="w-5 h-5 text-[#038387]" />
                      ) : (
                        <Circle className="w-5 h-5 text-muted-foreground/40 hover:text-[#038387]/60 transition-colors" />
                      )}
                    </button>
                    <span className={`w-2 h-2 rounded-full shrink-0 ${getPriorityColor(task.priority)}`} />
                    <div className="flex-1 min-w-0">
                      <p className={`text-sm ${isCompleted ? 'line-through text-muted-foreground' : 'font-medium'}`}>
                        {t(task.labelKey, task.params)}
                      </p>
                    </div>
                    {task.time !== '' && (
                      <div className="flex items-center gap-1 shrink-0 text-muted-foreground">
                        <Clock className="w-3 h-3" />
                        <span className="text-[10px]">{isAr ? task.timeAr : task.time}</span>
                      </div>
                    )}
                  </div>
                )
              })}
            </div>
          )}
        </CardContent>
      </Card>

      {/* ===== Bottom CTA Section ===== */}
      <motion.div {...fadeInUp} transition={{ delay: 0.1 }}>
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
          {([
            { labelKey: 'dashboard.cta.newPatient', labelDescKey: 'dashboard.cta.newPatientDesc', icon: UserPlus, gradient: 'from-[#038387] to-[#026a6e]', onClick: openPatientDialog },
            { labelKey: 'dashboard.cta.bookAppointment', labelDescKey: 'dashboard.cta.bookAppointmentDesc', icon: CalendarPlus, gradient: 'from-emerald-500 to-emerald-600', onClick: openAppointmentDialog },
            { labelKey: 'dashboard.cta.orderLabTest', labelDescKey: 'dashboard.cta.orderLabTestDesc', icon: TestTubes, gradient: 'from-cyan-500 to-cyan-600', onClick: openLabOrderDialog },
            { labelKey: 'dashboard.cta.createInvoice', labelDescKey: 'dashboard.cta.createInvoiceDesc', icon: Receipt, gradient: 'from-amber-500 to-amber-600', onClick: openInvoiceDialog },
          ] as const).map((cta) => {
            const Icon = cta.icon
            return (
              <motion.div
                key={cta.labelKey}
                whileHover={{ scale: 1.03, y: -2 }}
                whileTap={{ scale: 0.98 }}
                onClick={cta.onClick}
                className={`relative overflow-hidden rounded-xl bg-gradient-to-br ${cta.gradient} text-white p-5 cursor-pointer shadow-lg hover:shadow-xl transition-shadow duration-300`}
              >
                <div className="absolute top-0 right-0 w-20 h-20 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/2" />
                <div className="relative z-10">
                  <Icon className="w-8 h-8 mb-3 opacity-90" />
                  <p className="text-sm font-bold">{t(cta.labelKey)}</p>
                  <p className="text-[10px] text-white/70 mt-0.5">{t(cta.labelDescKey)}</p>
                </div>
              </motion.div>
            )
          })}
        </div>
      </motion.div>
    </div>
  )
}
