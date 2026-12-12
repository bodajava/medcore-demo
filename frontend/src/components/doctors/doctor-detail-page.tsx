'use client'

import { useState } from 'react'
import { motion } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import { useT, fmtDate, fmtDateTime, fmtNumber, fmtCurrency, type TranslationKey } from '@/lib/i18n'
import { useDoctor, useAppointments } from '@/hooks/use-api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Separator } from '@/components/ui/separator'
import { Textarea } from '@/components/ui/textarea'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import {
  ArrowLeft, Star, Users, Clock, Phone, Mail, GraduationCap,
  Calendar, FileText, Activity, Award, Stethoscope, UserCircle, ClipboardList,
  type LucideIcon,
} from 'lucide-react'

import { usePrescriptions } from '@/hooks/use-financial-clinical-api'
import type { Prescription } from '@/lib/contracts/financial-clinical'
import { type DoctorStatus } from '@/lib/contracts/doctors'

const statusColors: Record<DoctorStatus, string> = {
  available: 'bg-green-500',
  busy: 'bg-amber-500',
  'off-duty': 'bg-gray-400',
  'on-leave': 'bg-blue-500',
}

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'busy': return 'dashboard.busy'
    case 'off-duty': return 'status.offDuty'
    case 'on-leave': return 'status.onLeave'
    case 'in-progress': return 'status.inProgress'
    case 'no-show': return 'status.noShow'
    default: return `status.${raw}` as TranslationKey
  }
}

function typeKey(raw: string): TranslationKey {
  return `apptType.${raw}` as TranslationKey
}

const DEPT_KEYS: Record<string, TranslationKey> = {
  Cardiology: 'dashboard.dept.cardiology',
  Orthopedics: 'dashboard.dept.orthopedics',
  Pediatrics: 'dashboard.dept.pediatrics',
  Dermatology: 'dashboard.dept.dermatology',
  Gynecology: 'dashboard.dept.obgyn',
  'OB-GYN': 'dashboard.dept.obgyn',
  Neurology: 'dashboard.dept.neurology',
  Emergency: 'dashboard.dept.emergency',
}

function deptLabel(raw: string, t: (key: TranslationKey) => string): string {
  const key = DEPT_KEYS[raw]
  return key ? t(key) : raw
}

const DAY_KEYS: Record<string, TranslationKey> = {
  Mon: 'time.day.mon',
  Tue: 'time.day.tue',
  Wed: 'time.day.wed',
  Thu: 'time.day.thu',
  Fri: 'time.day.fri',
  Sat: 'time.day.sat',
  Sun: 'time.day.sun',
}

function dayLabel(raw: string, t: (key: TranslationKey) => string): string {
  const key = DAY_KEYS[raw]
  return key ? t(key) : raw
}

interface StatCard {
  labelKey: TranslationKey
  value: string
  icon: LucideIcon
  color: string
}

function formatScheduleDuration(start: string, end: string): string {
  const startParts = start.split(':')
  const endParts = end.split(':')

  const sh = Number(startParts[0])
  const sm = Number(startParts[1])
  const eh = Number(endParts[0])
  const em = Number(endParts[1])

  if (
    !Number.isFinite(sh) ||
    !Number.isFinite(sm) ||
    !Number.isFinite(eh) ||
    !Number.isFinite(em)
  ) {
    return '—'
  }

  const durationHours = (eh * 60 + em - (sh * 60 + sm)) / 60
  if (!Number.isFinite(durationHours) || durationHours <= 0) {
    return '—'
  }

  return `${durationHours}h`
}

export function DoctorDetailPage() {
  const { language, selectedDoctorId, setCurrentPage } = useAppStore()
  const t = useT()
  const [consultationNote, setConsultationNote] = useState('')

  const { data: doctor, isLoading: doctorLoading } = useDoctor(selectedDoctorId || '')
  const { data: allAppointments = [] } = useAppointments()
  const { data: allPrescriptions = [] } = usePrescriptions()

  if (doctorLoading) {
    return <div className="p-8 text-center text-gray-500">{t('common.loading')}</div>
  }

  if (!doctor) {
    return (
      <div className="p-8 text-center">
        <p className="text-gray-500 mb-4">{t('doctorDetail.notFound')}</p>
        <Button onClick={() => setCurrentPage('doctors')}>
          {t('doctorDetail.backToDoctors')}
        </Button>
      </div>
    )
  }

  const doctorAppointments = allAppointments.filter((a) => a.doctorId === doctor.id)
  const doctorPrescriptions: Prescription[] = allPrescriptions.filter(
    (p) => p.doctor?.uuid === doctor.id || p.doctor?.name === doctor.name
  )
  const todayDateStr = new Date().toISOString().slice(0, 10)
  const todayAppointments = doctorAppointments.filter((a) => a.date === todayDateStr)
  const completedToday = todayAppointments.filter((a) => a.status === 'completed').length

  const stats: StatCard[] = [
    { labelKey: 'doctors.patientsToday', value: fmtNumber(doctor.patientsToday, language), icon: Users, color: 'text-[#038387]' },
    { labelKey: 'doctorDetail.totalPatients', value: fmtNumber(doctor.totalPatients ?? 0, language), icon: UserCircle, color: 'text-blue-600' },
    { labelKey: 'doctorDetail.completedToday', value: fmtNumber(completedToday, language), icon: Activity, color: 'text-green-600' },
    { labelKey: 'doctorDetail.consultationFee', value: fmtCurrency(doctor.fee, language, 'USD'), icon: FileText, color: 'text-purple-600' },
  ]

  const container = { hidden: { opacity: 0 }, show: { opacity: 1, transition: { staggerChildren: 0.08 } } }
  const item = { hidden: { opacity: 0, y: 20 }, show: { opacity: 1, y: 0 } }

  return (
    <motion.div variants={container} initial="hidden" animate="show" className="space-y-6">
      {/* Back Button */}
      <motion.div variants={item}>
        <Button variant="ghost" className="text-[#038387] hover:text-[#038387]/80 hover:bg-[#038387]/5" onClick={() => setCurrentPage('doctors')}>
          <ArrowLeft className="me-2 h-4 w-4 rtl:rotate-180" />
          {t('doctorDetail.backToDoctors')}
        </Button>
      </motion.div>

      {/* Profile Header */}
      <motion.div variants={item}>
        <Card>
          <CardContent className="p-6">
            <div className="flex flex-col gap-6 md:flex-row md:items-center">
              <div className="relative">
                <Avatar className="h-24 w-24">
                  <AvatarFallback className="bg-[#038387]/10 text-[#038387] font-bold text-2xl">
                    {doctor.name.split(' ').slice(-2).map((n) => n[0]).join('')}
                  </AvatarFallback>
                </Avatar>
                <span className={`absolute -bottom-1 -end-1 h-5 w-5 rounded-full border-3 border-white ${statusColors[doctor.status]}`} />
              </div>
              <div className="flex-1">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <h1 className="text-2xl font-bold text-gray-900">{doctor.nameAr && language === 'ar' ? doctor.nameAr : doctor.name}</h1>
                    <p className="text-[#038387] font-semibold text-lg">{deptLabel(doctor.specialty, t)}</p>
                    <p className="text-sm text-gray-500">{deptLabel(doctor.department, t)}</p>
                  </div>
                  <Badge variant="secondary" className={`${statusColors[doctor.status]}/15 text-gray-700 self-start`}>
                    <span className={`me-1.5 inline-block h-2.5 w-2.5 rounded-full ${statusColors[doctor.status]}`} />
                    {t(statusKey(doctor.status))}
                  </Badge>
                </div>
                <div className="mt-3 flex flex-wrap gap-4 text-sm text-gray-500">
                  <span className="flex items-center gap-1.5"><Mail className="h-4 w-4" />{doctor.email}</span>
                  <span className="flex items-center gap-1.5"><Phone className="h-4 w-4" />{doctor.phone}</span>
                </div>
                <div className="mt-3 flex flex-wrap gap-4 text-sm text-gray-500">
                  <span className="flex items-center gap-1.5"><GraduationCap className="h-4 w-4" />{doctor.education}</span>
                  <span className="flex items-center gap-1.5"><Award className="h-4 w-4" />{t('doctorDetail.experience', { n: fmtNumber(doctor.experience, language) })}</span>
                  <span className="flex items-center gap-1.5"><Star className="h-4 w-4 text-amber-500 fill-amber-500" />{fmtNumber(doctor.rating, language)}/5.0</span>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </motion.div>

      {/* Stats */}
      <motion.div variants={item} className="grid gap-4 grid-cols-2 lg:grid-cols-4">
        {stats.map((stat) => (
          <Card key={stat.labelKey} className="medical-card">
            <CardContent className="p-4 flex items-center gap-4">
              <div className={`${stat.color} p-2.5 rounded-lg bg-gray-50`}>
                <stat.icon className="h-5 w-5" />
              </div>
              <div>
                <p className="text-2xl font-bold text-gray-900">{stat.value}</p>
                <p className="text-xs text-gray-500">{t(stat.labelKey)}</p>
              </div>
            </CardContent>
          </Card>
        ))}
      </motion.div>

      {/* Tabs */}
      <motion.div variants={item}>
        <Tabs defaultValue="schedule" className="space-y-4">
          <TabsList className="bg-gray-100">
            <TabsTrigger value="schedule" className="data-[state=active]:bg-[#038387] data-[state=active]:text-white"><Calendar className="me-2 h-4 w-4" />{t('doctorDetail.tabs.schedule')}</TabsTrigger>
            <TabsTrigger value="patients" className="data-[state=active]:bg-[#038387] data-[state=active]:text-white"><Users className="me-2 h-4 w-4" />{t('patients.title')}</TabsTrigger>
            <TabsTrigger value="prescriptions" className="data-[state=active]:bg-[#038387] data-[state=active]:text-white"><ClipboardList className="me-2 h-4 w-4" />{t('doctorDetail.tabs.rx')}</TabsTrigger>
            <TabsTrigger value="notes" className="data-[state=active]:bg-[#038387] data-[state=active]:text-white"><FileText className="me-2 h-4 w-4" />{t('common.notes')}</TabsTrigger>
          </TabsList>

          <TabsContent value="schedule">
            <Card>
              <CardHeader><CardTitle>{t('doctorDetail.weeklySchedule')}</CardTitle></CardHeader>
              <CardContent>
                <div className="space-y-3">
                  {doctor.schedule.map((s) => (
                    <div key={s.day} className="flex items-center justify-between rounded-lg border p-3 hover:bg-gray-50">
                      <div className="flex items-center gap-3">
                        <div className="flex h-10 w-10 items-center justify-center rounded-full bg-[#038387]/10 text-[#038387] font-semibold text-sm">{dayLabel(s.day, t)}</div>
                        <div><p className="font-medium">{t('doctorDetail.workingHours')}</p><p className="text-sm text-gray-500">{s.start} \u2014 {s.end}</p></div>
                      </div>
                      <Badge variant="outline" className="text-[#038387] border-[#038387]/30">
                        {formatScheduleDuration(s.start, s.end)}
                      </Badge>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          </TabsContent>

          <TabsContent value="patients">
            <Card>
              <CardHeader><CardTitle>{t('doctorDetail.todayAppointments')} ({fmtNumber(todayAppointments.length, language)})</CardTitle></CardHeader>
              <CardContent>
                {todayAppointments.length === 0 ? (
                  <div className="text-center py-8 text-gray-400"><Users className="h-10 w-10 mx-auto mb-2" /><p>{t('doctorDetail.noAppointmentsToday')}</p></div>
                ) : (
                  <div className="space-y-3">
                    {todayAppointments.map((appt) => (
                      <div key={appt.id} className="flex items-center justify-between rounded-lg border p-3 hover:bg-gray-50">
                        <div className="flex items-center gap-3">
                          <Avatar className="h-9 w-9"><AvatarFallback className="bg-gray-100 text-gray-600 text-xs font-medium">{appt.patientName.split(' ').map((n) => n[0]).join('')}</AvatarFallback></Avatar>
                          <div><p className="font-medium text-sm">{appt.patientName}</p><p className="text-xs text-gray-500">{t(typeKey(appt.type))} \u2022 {appt.room}</p></div>
                        </div>
                        <div className="text-end"><p className="text-sm font-medium">{appt.time}</p><Badge variant="secondary" className={`text-[10px] ${appt.status==='completed'?'bg-green-100 text-green-700':appt.status==='in-progress'?'bg-amber-100 text-amber-700':'bg-gray-100 text-gray-600'}`}>{t(statusKey(appt.status))}</Badge></div>
                      </div>
                    ))}
                  </div>
                )}
              </CardContent>
            </Card>
          </TabsContent>

          <TabsContent value="prescriptions">
            <Card>
              <CardHeader><CardTitle>{t('patientDetail.section.prescriptions')} ({fmtNumber(doctorPrescriptions.length, language)})</CardTitle></CardHeader>
              <CardContent>
                {doctorPrescriptions.length === 0 ? (
                  <div className="text-center py-8 text-gray-400"><ClipboardList className="h-10 w-10 mx-auto mb-2" /><p>{t('patientDetail.noPrescriptions')}</p></div>
                ) : (
                  <div className="space-y-3">
                    {doctorPrescriptions.map((rx) => (
                      <div key={rx.uuid} className="rounded-lg border p-4 hover:bg-gray-50">
                        <div className="flex items-center justify-between mb-2">
                          <div><p className="font-medium text-sm">{rx.patient?.name || t('doctorDetail.patient')}</p><p className="text-xs text-gray-500">{rx.prescription_number} \u2022 {fmtDateTime(rx.prescribed_at, language)}</p></div>
                          <Badge variant="outline" className={rx.status==='active'?'text-green-600 border-green-300':'text-gray-500 border-gray-300'}>{t(statusKey(rx.status))}</Badge>
                        </div>
                        <div className="flex flex-wrap gap-1.5">{(rx.items || []).map((med, i: number) => (<Badge key={i} variant="secondary" className="text-[10px]">{med.medication?.generic_name || t('patientDetail.medication')} \u2014 {med.dosage || '500mg'}</Badge>))}</div>
                        {rx.notes && <p className="mt-2 text-xs text-gray-500 italic">{rx.notes}</p>}
                      </div>
                    ))}
                  </div>
                )}
              </CardContent>
            </Card>
          </TabsContent>

          <TabsContent value="notes">
            <Card>
              <CardHeader><CardTitle>{t('doctorDetail.consultationNotes')}</CardTitle></CardHeader>
              <CardContent className="space-y-4">
                <Textarea placeholder={t('doctorDetail.addNotesPlaceholder')} value={consultationNote} onChange={(e) => setConsultationNote(e.target.value)} rows={6} className="resize-none" />
                <div className="flex justify-end"><Button className="bg-[#038387] hover:bg-[#038387]/90">{t('doctorDetail.saveNotes')}</Button></div>
                <Separator />
                <div className="space-y-3">
                  <h4 className="text-sm font-medium text-gray-700">{t('doctorDetail.previousNotes')}</h4>
                  <div className="rounded-lg border bg-gray-50 p-4">
                    <div className="flex items-center justify-between mb-2"><p className="text-xs font-medium text-[#038387]">Cardiac Evaluation</p><p className="text-[10px] text-gray-400">{fmtDate(todayDateStr, language)}</p></div>
                    <p className="text-sm text-gray-600">Patient presenting with chest pain. Echocardiogram and blood work ordered. Continuous monitoring required.</p>
                  </div>
                  <div className="rounded-lg border bg-gray-50 p-4">
                    <div className="flex items-center justify-between mb-2"><p className="text-xs font-medium text-[#038387]">Blood Sugar Follow-up</p><p className="text-[10px] text-gray-400">{fmtDate(new Date(Date.now() - 86_400_000).toISOString().slice(0, 10), language)}</p></div>
                    <p className="text-sm text-gray-600">HbA1c elevated (7.8%). Metformin dosage adjusted. Follow-up in one month.</p>
                  </div>
                </div>
              </CardContent>
            </Card>
          </TabsContent>
        </Tabs>
      </motion.div>
    </motion.div>
  )
}
