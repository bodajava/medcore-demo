'use client'

import { useAppStore } from '@/store/app-store'
import { useT, fmtDate, fmtNumber, fmtCurrency, type TranslationKey } from '@/lib/i18n'
import { usePatient, useAppointments } from '@/hooks/use-api'
import { usePrescriptions, useLabOrders } from '@/hooks/use-financial-clinical-api'
import type { Prescription, LabOrder } from '@/lib/contracts/financial-clinical'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { Separator } from '@/components/ui/separator'
import {
  ArrowLeft, Phone, Mail, MapPin, Calendar, Droplets,
  Heart, AlertTriangle, FileText, Pill, TestTubes, Clock, Stethoscope,
  Activity, CreditCard, UserCircle, Shield, AlertCircle, CheckCircle2,
  Timer, CircleDot, Thermometer, Radio, TrendingDown,
  type LucideIcon,
} from 'lucide-react'
import {
  LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer,
} from 'recharts'
import { motion } from 'framer-motion'
import { IdCard } from 'lucide-react'
import { generatePatientCardPdf } from '@/lib/pdf-utils'
import { toast } from 'sonner'
import { EncountersTab } from '@/components/emr/encounters-tab'
import { TimelineTab } from '@/components/emr/timeline-tab'
import { ScrollText } from 'lucide-react'

const vitalsData = [
  { date: 'Jan 1', systolic: 128, diastolic: 82, heartRate: 76, weight: 72, spo2: 97, temp: 36.5 },
  { date: 'Jan 5', systolic: 132, diastolic: 85, heartRate: 78, weight: 71.5, spo2: 98, temp: 36.7 },
  { date: 'Jan 8', systolic: 125, diastolic: 80, heartRate: 74, weight: 71.8, spo2: 97, temp: 36.6 },
  { date: 'Jan 10', systolic: 130, diastolic: 84, heartRate: 80, weight: 72.2, spo2: 98, temp: 36.8 },
  { date: 'Jan 12', systolic: 122, diastolic: 78, heartRate: 72, weight: 71, spo2: 99, temp: 36.5 },
  { date: 'Jan 15', systolic: 118, diastolic: 76, heartRate: 70, weight: 70.5, spo2: 98, temp: 36.7 },
]

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'in-progress': return 'status.inProgress'
    case 'no-show': return 'status.noShow'
    case 'checked-in': return 'status.checkedIn'
    default: return `status.${raw}` as TranslationKey
  }
}

interface VitalKpi {
  labelKey: TranslationKey
  value: string
  statusKey: TranslationKey | null
  statusText: string | null
  icon: LucideIcon
  color: string
  bg: string
  trend: 'up' | 'down'
}

const vitalsKpis: VitalKpi[] = [
  { labelKey: 'patientDetail.vitals.heartRate', value: '70 bpm', statusKey: 'patientDetail.vitals.normal', statusText: null, icon: Heart, color: 'text-rose-500', bg: 'bg-rose-500/10', trend: 'down' },
  { labelKey: 'patientDetail.vitals.bloodPressure', value: '118/76', statusKey: 'patientDetail.vitals.normal', statusText: null, icon: Activity, color: 'text-[#038387]', bg: 'bg-[#038387]/10', trend: 'down' },
  { labelKey: 'patientDetail.vitals.spo2', value: '98%', statusKey: 'patientDetail.vitals.normal', statusText: null, icon: Radio, color: 'text-emerald-500', bg: 'bg-emerald-500/10', trend: 'up' },
  { labelKey: 'patientDetail.vitals.temperature', value: '36.7°C', statusKey: 'patientDetail.vitals.normal', statusText: null, icon: Thermometer, color: 'text-amber-500', bg: 'bg-amber-500/10', trend: 'down' },
  { labelKey: 'patientDetail.vitals.weight', value: '70.5 kg', statusKey: null, statusText: '↓ 1.5 kg', icon: TrendingDown, color: 'text-violet-500', bg: 'bg-violet-500/10', trend: 'down' },
]

export function PatientDetailPage() {
  const { language, selectedPatientId, setCurrentPage, setSelectedPatientId } = useAppStore()
  const t = useT()

  const { data: patient } = usePatient(selectedPatientId)
  const { data: allAppointments = [] } = useAppointments()
  const { data: allPrescriptions = [] } = usePrescriptions()
  const { data: allLabOrders = [] } = useLabOrders()

  if (!patient) {
    return (
      <div className="flex flex-col items-center justify-center py-20 gap-4">
        <UserCircle className="w-16 h-16 text-muted-foreground" />
        <p className="text-lg font-medium text-muted-foreground">
          {t('patientDetail.notFound')}
        </p>
        <Button
          variant="outline"
          onClick={() => setCurrentPage('patients')}
          className="gap-2"
        >
          <ArrowLeft className="w-4 h-4 rtl:rotate-180" />
          {t('patientDetail.backToPatients')}
        </Button>
      </div>
    )
  }

  const patientAppointments = allAppointments.filter(
    (a) => a.patientId === patient.id
  )
  const patientPrescriptions: Prescription[] = allPrescriptions.filter(
    (p) => p.patient?.uuid === patient.id || p.patient?.name === patient.name
  )
  const patientLabTests: LabOrder[] = allLabOrders.filter(
    (l) => l.patient?.uuid === patient.id || l.patient?.name === patient.name
  )

  const handlePrintCard = async () => {
    try {
      await generatePatientCardPdf(patient)
      toast.success(t('patientDetail.cardGenerated'))
    } catch {
      toast.error(t('patientDetail.cardFailed'))
    }
  }

  function getStatusBadge(status: string) {
    switch (status) {
      case 'active':
        return (
          <Badge className="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 border-0 text-xs gap-1">
            <CheckCircle2 className="w-3 h-3" />
            {t('status.active')}
          </Badge>
        )
      case 'critical':
        return (
          <Badge className="bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400 border-0 text-xs gap-1">
            <Heart className="w-3 h-3" />
            {t('status.critical')}
          </Badge>
        )
      case 'inactive':
        return (
          <Badge className="bg-gray-100 text-gray-600 dark:bg-gray-800/40 dark:text-gray-400 border-0 text-xs">
            {t('status.inactive')}
          </Badge>
        )
      default:
        return null
    }
  }

interface AppointmentStatusConfig {
  color: string
  icon: React.ComponentType<{ className?: string }>
}

const defaultAppointmentStatusConfig: AppointmentStatusConfig = {
  color: 'bg-[#038387]/10 text-[#038387] border-[#038387]/20',
  icon: Clock,
}

  function getAptStatusBadge(status: string) {
    const config: Record<string, AppointmentStatusConfig> = {
      scheduled: defaultAppointmentStatusConfig,
      waiting: { color: 'bg-cyan-500/10 text-cyan-600 border-cyan-500/20', icon: Timer },
      'in-progress': { color: 'bg-amber-500/10 text-amber-600 border-amber-500/20', icon: CircleDot },
      completed: { color: 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20', icon: CheckCircle2 },
      cancelled: { color: 'bg-rose-500/10 text-rose-600 border-rose-500/20', icon: AlertCircle },
      'no-show': { color: 'bg-gray-500/10 text-gray-600 border-gray-500/20', icon: AlertCircle },
    }
    const selectedConfig = config[status] ?? defaultAppointmentStatusConfig
    const Icon = selectedConfig.icon
    return (
      <Badge variant="outline" className={`text-[10px] px-2 py-0 gap-1 ${selectedConfig.color}`}>
        <Icon className="w-3 h-3" />
        {t(statusKey(status))}
      </Badge>
    )
  }

  function getLabStatusBadge(status: string) {
    const colors: Record<string, string> = {
      ordered: 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400',
      collected: 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-400',
      processing: 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400',
      completed: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400',
      approved: 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-400',
    }
    return (
      <Badge className={`border-0 text-[10px] ${colors[status] || ''}`}>
        {t(statusKey(status))}
      </Badge>
    )
  }

  function getPriorityBadge(priority: string) {
    const colors: Record<string, string> = {
      routine: 'bg-gray-100 text-gray-600',
      urgent: 'bg-amber-100 text-amber-700',
      stat: 'bg-rose-100 text-rose-700',
    }
    return (
      <Badge className={`border-0 text-[10px] ${colors[priority] || ''}`}>
        {t(statusKey(priority))}
      </Badge>
    )
  }

  function getFlagBadge(flag?: string) {
    if (!flag) return null
    const colors: Record<string, string> = {
      high: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400',
      low: 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400',
      critical: 'bg-red-600 text-white',
    }
    return (
      <Badge className={`border-0 text-[9px] px-1.5 py-0 ${colors[flag] || ''}`}>
        {flag === 'high' ? '↑ H' : flag === 'low' ? '↓ L' : '!!'}
      </Badge>
    )
  }

  function calcAge(dob: string) {
    const today = new Date()
    const birthDate = new Date(dob)
    let age = today.getFullYear() - birthDate.getFullYear()
    const m = today.getMonth() - birthDate.getMonth()
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) age--
    return age
  }

  return (
    <div className="space-y-6">
      {/* Back Button & Header */}
      <div className="flex items-center gap-4">
        <Button
          variant="outline"
          size="sm"
          className="h-8 gap-1.5"
          onClick={() => setCurrentPage('patients')}
        >
          <ArrowLeft className="w-4 h-4 rtl:rotate-180" />
          {t('nav.patients')}
        </Button>
        <div className="flex-1" />
        <Badge variant="outline" className="text-xs font-mono">{patient.id}</Badge>
        <Button variant="outline" size="sm" className="h-8 gap-1.5" onClick={handlePrintCard}>
          <IdCard className="w-4 h-4" />
          {t('patientDetail.patientCard')}
        </Button>
      </div>

      {/* Patient Header Card */}
      <motion.div
        initial={{ opacity: 0, y: 20 }}
        animate={{ opacity: 1, y: 0 }}
      >
        <Card className="border-[#038387]/20 overflow-hidden">
          <div className="bg-gradient-to-r from-[#038387]/10 to-transparent px-6 py-5">
            <div className="flex flex-col sm:flex-row items-start sm:items-center gap-4">
              <div className="w-16 h-16 rounded-2xl bg-[#038387] flex items-center justify-center shrink-0 shadow-lg">
                <span className="text-xl font-bold text-white">
                  {patient.name.split(' ').map((n) => n[0]).join('').slice(0, 2)}
                </span>
              </div>
              <div className="flex-1 min-w-0">
                <div className="flex items-center gap-3 flex-wrap">
                  <h1 className="text-xl font-bold tracking-tight">{patient.name}</h1>
                  {getStatusBadge(patient.status)}
                  <Badge variant="outline" className="text-xs gap-1">
                    <Droplets className="w-3 h-3 text-rose-500" />
                    {patient.bloodType}
                  </Badge>
                </div>
                <p className="text-sm text-muted-foreground mt-1">
                  {t(patient.gender === 'male' ? 'patients.gender.male' : 'patients.gender.female')} · {t('patientDetail.ageYears', { n: fmtNumber(calcAge(patient.dob), language) })} · {t('patientDetail.idLabel', { id: patient.nationalId })}
                </p>
              </div>
              <div className="flex flex-col gap-1 text-end shrink-0">
                <p className="text-xs text-muted-foreground">{t('patients.col.insurance')}</p>
                <div className="flex items-center gap-1.5">
                  <Shield className="w-4 h-4 text-[#038387]" />
                  <span className="text-sm font-medium">{patient.insurance}</span>
                </div>
              </div>
            </div>
          </div>
        </Card>
      </motion.div>

      {/* Info Cards Grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        {/* Contact Info */}
        <Card className="medical-card">
          <CardContent className="p-4 space-y-3">
            <div className="flex items-center gap-2 mb-1">
              <Phone className="w-4 h-4 text-[#038387]" />
              <p className="text-xs font-semibold">{t('patientDetail.section.contact')}</p>
            </div>
            <div className="space-y-2">
              <div className="flex items-center gap-2 text-xs">
                <Phone className="w-3.5 h-3.5 text-muted-foreground" />
                <span className="font-mono">{patient.phone}</span>
              </div>
              <div className="flex items-center gap-2 text-xs">
                <Mail className="w-3.5 h-3.5 text-muted-foreground" />
                <span className="truncate">{patient.email}</span>
              </div>
              <div className="flex items-center gap-2 text-xs">
                <MapPin className="w-3.5 h-3.5 text-muted-foreground" />
                <span className="truncate">{patient.address}</span>
              </div>
              <Separator />
              <div className="flex items-center gap-2 text-xs">
                <AlertTriangle className="w-3.5 h-3.5 text-rose-500" />
                <span className="text-muted-foreground">{t('patientDetail.emergencyContact')}:</span>
                <span className="font-mono">{patient.emergencyContact}</span>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Medical History */}
        <Card className="medical-card">
          <CardContent className="p-4 space-y-3">
            <div className="flex items-center gap-2 mb-1">
              <Stethoscope className="w-4 h-4 text-[#038387]" />
              <p className="text-xs font-semibold">{t('patientDetail.section.medicalHistory')}</p>
            </div>
            {patient.chronicDiseases.length > 0 ? (
              <div className="space-y-1.5">
                {patient.chronicDiseases.map((disease) => (
                  <div key={disease} className="flex items-center gap-2">
                    <div className="w-1.5 h-1.5 rounded-full bg-amber-500" />
                    <span className="text-xs">{disease}</span>
                  </div>
                ))}
              </div>
            ) : (
              <p className="text-xs text-muted-foreground">{t('patientDetail.noneRecorded')}</p>
            )}
          </CardContent>
        </Card>

        {/* Allergies */}
        <Card className="medical-card">
          <CardContent className="p-4 space-y-3">
            <div className="flex items-center gap-2 mb-1">
              <AlertTriangle className="w-4 h-4 text-rose-500" />
              <p className="text-xs font-semibold">{t('patientQuickView.allergies')}</p>
            </div>
            {patient.allergies.length > 0 ? (
              <div className="flex flex-wrap gap-1.5">
                {patient.allergies.map((allergy) => (
                  <Badge
                    key={allergy}
                    className="bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400 border-rose-200 dark:border-rose-800/50 text-[10px]"
                  >
                    {allergy}
                  </Badge>
                ))}
              </div>
            ) : (
              <div className="flex items-center gap-1.5">
                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-500" />
                <p className="text-xs text-emerald-600">{t('patientDetail.noAllergies')}</p>
              </div>
            )}
          </CardContent>
        </Card>

        {/* Billing */}
        <Card className="medical-card">
          <CardContent className="p-4 space-y-3">
            <div className="flex items-center gap-2 mb-1">
              <CreditCard className="w-4 h-4 text-[#038387]" />
              <p className="text-xs font-semibold">{t('nav.billing')}</p>
            </div>
            <div className="space-y-2">
              <div className="flex items-center justify-between">
                <span className="text-xs text-muted-foreground">{t('patientDetail.outstanding')}</span>
                <span className={`text-sm font-bold ${patient.balance > 0 ? 'text-amber-600' : 'text-emerald-600'}`}>
                  {fmtCurrency(patient.balance, language, 'USD')}
                </span>
              </div>
              <Separator />
              <div className="flex items-center justify-between">
                <span className="text-xs text-muted-foreground">{t('patients.col.lastVisit')}</span>
                <span className="text-xs font-medium">{fmtDate(patient.lastVisit, language) || '—'}</span>
              </div>
              <div className="flex items-center justify-between">
                <span className="text-xs text-muted-foreground">{t('patientDetail.nextAppointment')}</span>
                <span className="text-xs font-medium">{fmtDate(patient.nextAppointment, language) || '—'}</span>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Tabbed Content */}
      <Tabs defaultValue="vitals" className="space-y-4">
        <TabsList className="flex-wrap">
          <TabsTrigger value="vitals" className="gap-1.5 text-xs">
            <Activity className="w-3.5 h-3.5" />
            {t('patientDetail.tabs.vitals')}
          </TabsTrigger>
          <TabsTrigger value="visits" className="gap-1.5 text-xs">
            <Calendar className="w-3.5 h-3.5" />
            {t('patientDetail.tabs.visits')} ({fmtNumber(patientAppointments.length, language)})
          </TabsTrigger>
          <TabsTrigger value="prescriptions" className="gap-1.5 text-xs">
            <Pill className="w-3.5 h-3.5" />
            {t('nav.prescriptions')} ({fmtNumber(patientPrescriptions.length, language)})
          </TabsTrigger>
          <TabsTrigger value="labs" className="gap-1.5 text-xs">
            <TestTubes className="w-3.5 h-3.5" />
            {t('patientDetail.tabs.labResults')} ({fmtNumber(patientLabTests.length, language)})
          </TabsTrigger>
          <TabsTrigger value="encounters" className="gap-1.5 text-xs">
            <Stethoscope className="w-3.5 h-3.5" />
            {t('patientDetail.tabs.encounters')}
          </TabsTrigger>
          <TabsTrigger value="timeline" className="gap-1.5 text-xs">
            <ScrollText className="w-3.5 h-3.5" />
            {t('patientDetail.tabs.timeline')}
          </TabsTrigger>
        </TabsList>

        {/* Vitals Tab */}
        <TabsContent value="vitals">
          {/* Current Vitals KPI Cards */}
          <div className="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            {vitalsKpis.map((v, i) => {
              const Icon = v.icon
              return (
                <motion.div key={i} initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.05 }}>
                  <Card className="medical-card">
                    <CardContent className="p-3">
                      <div className="flex items-center gap-2 mb-1.5">
                        <div className={`w-7 h-7 rounded-lg ${v.bg} flex items-center justify-center`}>
                          <Icon className={`w-3.5 h-3.5 ${v.color}`} />
                        </div>
                        <span className="text-[10px] text-muted-foreground">{t(v.labelKey)}</span>
                      </div>
                      <p className={`text-lg font-bold ${v.color}`}>{v.value}</p>
                      <div className="flex items-center gap-1 mt-0.5">
                        <div className="w-1.5 h-1.5 rounded-full bg-emerald-500" />
                        <p className="text-[10px] text-emerald-600">{v.statusKey ? t(v.statusKey) : v.statusText}</p>
                      </div>
                    </CardContent>
                  </Card>
                </motion.div>
              )
            })}
          </div>

          {/* Vitals Chart */}
          <Card>
            <CardHeader className="pb-2">
              <CardTitle className="text-base font-semibold">
                {t('patientDetail.vitals.chartTitle')}
              </CardTitle>
              <CardDescription className="text-xs">
                {t('patientDetail.vitals.chartSub')}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="h-[300px]">
                <ResponsiveContainer width="100%" height="100%">
                  <LineChart data={vitalsData} margin={{ top: 5, right: 5, left: -20, bottom: 0 }}>
                    <CartesianGrid strokeDasharray="3 3" className="stroke-muted/50" />
                    <XAxis dataKey="date" tick={{ fontSize: 11 }} className="text-muted-foreground" />
                    <YAxis tick={{ fontSize: 11 }} className="text-muted-foreground" />
                    <Tooltip
                      contentStyle={{
                        borderRadius: '8px',
                        border: '1px solid oklch(0.91 0.005 180)',
                        boxShadow: '0 4px 12px rgba(0,0,0,0.1)',
                        fontSize: '12px',
                      }}
                    />
                    <Line type="monotone" dataKey="systolic" stroke="#038387" strokeWidth={2} dot={{ fill: '#038387', r: 4 }} name="Systolic" />
                    <Line type="monotone" dataKey="diastolic" stroke="#0a5e61" strokeWidth={2} dot={{ fill: '#0a5e61', r: 4 }} name="Diastolic" />
                    <Line type="monotone" dataKey="heartRate" stroke="#f97316" strokeWidth={2} dot={{ fill: '#f97316', r: 4 }} name="Heart Rate" />
                    <Line type="monotone" dataKey="spo2" stroke="#22c55e" strokeWidth={2} dot={{ fill: '#22c55e', r: 3 }} name="SpO2" strokeDasharray="4 4" />
                  </LineChart>
                </ResponsiveContainer>
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        {/* Visits Tab */}
        <TabsContent value="visits">
          <Card>
            <CardHeader className="pb-3">
              <CardTitle className="text-base font-semibold">
                {t('patientDetail.section.visits')}
              </CardTitle>
            </CardHeader>
            <CardContent className="p-0">
              <div className="max-h-96 overflow-y-auto">
                {patientAppointments.length === 0 ? (
                  <div className="flex flex-col items-center justify-center py-12 gap-2 text-muted-foreground">
                    <Calendar className="w-8 h-8" />
                    <p className="text-sm">{t('patientDetail.noVisits')}</p>
                  </div>
                ) : (
                  <div className="divide-y">
                    {patientAppointments.map((apt) => (
                      <div
                        key={apt.id}
                        className="flex items-center gap-4 px-4 py-3 hover:bg-muted/30 transition-colors cursor-pointer"
                        onClick={() => {
                          setSelectedPatientId(apt.doctorId)
                          setCurrentPage('patient-detail')
                        }}
                      >
                        <div className="text-center min-w-[50px]">
                          <p className="text-sm font-bold">{apt.time}</p>
                          <p className="text-[10px] text-muted-foreground">{apt.duration}m</p>
                        </div>
                        <div className="w-px h-10 bg-border" />
                        <div className="w-9 h-9 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                          <Stethoscope className="w-4 h-4 text-[#038387]" />
                        </div>
                        <div className="flex-1 min-w-0">
                          <p className="text-sm font-medium">{apt.doctorName}</p>
                          <p className="text-xs text-muted-foreground truncate">
                            {apt.doctorSpecialty} · {apt.notes}
                          </p>
                        </div>
                        <div className="flex items-center gap-2 shrink-0 flex-col items-end gap-1">
                          <Badge variant="secondary" className="text-[10px] px-2 py-0 capitalize">
                            {t(`apptType.${apt.type}` as TranslationKey)}
                          </Badge>
                          {getAptStatusBadge(apt.status)}
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        {/* Prescriptions Tab */}
        <TabsContent value="prescriptions">
          <Card>
            <CardHeader className="pb-3">
              <CardTitle className="text-base font-semibold">
                {t('patientDetail.section.prescriptions')}
              </CardTitle>
            </CardHeader>
            <CardContent className="p-0">
              <div className="max-h-96 overflow-y-auto">
                {patientPrescriptions.length === 0 ? (
                  <div className="flex flex-col items-center justify-center py-12 gap-2 text-muted-foreground">
                    <FileText className="w-8 h-8" />
                    <p className="text-sm">{t('patientDetail.noPrescriptions')}</p>
                  </div>
                ) : (
                  <div className="divide-y">
                    {patientPrescriptions.map((rx) => (
                      <div key={rx.uuid} className="px-4 py-4">
                        <div className="flex items-center justify-between mb-3">
                          <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-lg bg-violet-500/10 flex items-center justify-center">
                              <Pill className="w-4 h-4 text-violet-600" />
                            </div>
                            <div>
                              <p className="text-sm font-medium">{rx.prescription_number}</p>
                              <p className="text-xs text-muted-foreground">
                                {rx.doctor?.name || t('patientDetail.doctor')} · {rx.prescribed_at}
                              </p>
                            </div>
                          </div>
                          <Badge
                            className={`border-0 text-[10px] ${
                              rx.status === 'active'
                                ? 'bg-emerald-100 text-emerald-700'
                                : rx.status === 'completed'
                                ? 'bg-gray-100 text-gray-600'
                                : 'bg-amber-100 text-amber-700'
                            }`}
                          >
                            {t(statusKey(rx.status))}
                          </Badge>
                        </div>
                        <div className="ml-12 space-y-2">
                          {(rx.items || []).map((med, idx: number) => (
                            <div
                              key={idx}
                              className="flex items-start gap-3 p-2.5 rounded-lg bg-muted/30"
                            >
                              <div className="w-6 h-6 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0 mt-0.5">
                                <span className="text-[10px] font-bold text-[#038387]">
                                  {idx + 1}
                                </span>
                              </div>
                              <div className="flex-1 min-w-0">
                                <p className="text-xs font-medium">{med.medication?.generic_name || t('patientDetail.medication')}</p>
                                <p className="text-[11px] text-muted-foreground">
                                  {med.dosage || '500mg'} · {med.frequency || 'Daily'} · {med.duration || '7 days'}
                                </p>
                              </div>
                            </div>
                          ))}
                          {rx.notes && (
                            <p className="text-[11px] text-muted-foreground italic mt-2 pl-12">
                              📝 {rx.notes}
                            </p>
                          )}
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        {/* Lab Results Tab */}
        <TabsContent value="labs">
          <Card>
            <CardHeader className="pb-3">
              <CardTitle className="text-base font-semibold">
                {t('patientDetail.section.labResults')}
              </CardTitle>
            </CardHeader>
            <CardContent className="p-0">
              <div className="max-h-96 overflow-y-auto">
                {patientLabTests.length === 0 ? (
                  <div className="flex flex-col items-center justify-center py-12 gap-2 text-muted-foreground">
                    <TestTubes className="w-8 h-8" />
                    <p className="text-sm">{t('patientDetail.noLabTests')}</p>
                  </div>
                ) : (
                  <div className="divide-y">
                    {patientLabTests.map((lab) => (
                      <div key={lab.uuid} className="px-4 py-4">
                        <div className="flex items-center justify-between mb-3">
                          <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-lg bg-cyan-500/10 flex items-center justify-center">
                              <TestTubes className="w-4 h-4 text-cyan-600" />
                            </div>
                            <div>
                              <p className="text-sm font-medium">{lab.order_number}</p>
                            </div>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        {/* Encounters Tab */}
        <TabsContent value="encounters">
          <EncountersTab patientUuid={patient.id} patientName={patient.name} />
        </TabsContent>

        {/* Timeline Tab */}
        <TabsContent value="timeline">
          <TimelineTab patientUuid={patient.id} />
        </TabsContent>
      </Tabs>
    </div>
  )
}
