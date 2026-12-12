'use client'

import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Activity, ArrowLeft, CalendarDays, CreditCard, FileText, FlaskConical, Languages, LogOut, UserRound, Video } from 'lucide-react'
import { useAppStore } from '@/store/app-store'
import { useT } from '@/lib/i18n'
import { IS_DEMO_MODE, DEMO_BANNER_TEXT, DEMO_BANNER_TEXT_AR } from '@/lib/demo-mode'
import { patientPortalResponseSchema } from '@/lib/contracts/patient-portal'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { PatientTelemedicineCall } from './patient-telemedicine-call'

async function loadPortal() {
  const response = await fetch('/api/patient-portal/dashboard', { cache: 'no-store' })
  const json: unknown = await response.json().catch(() => null)
  if (!response.ok) throw new Error('PATIENT_PORTAL_LOAD_FAILED')
  return patientPortalResponseSchema.parse(json).data
}

export function PatientPortalPage() {
  const { language, setLanguage, logout, switchDemoPortal } = useAppStore()
  const t = useT()
  const { data, isLoading, error } = useQuery({ queryKey: ['patient-portal'], queryFn: loadPortal })
  const [activeCallAppointment, setActiveCallAppointment] = useState<string | null>(null)

  if (isLoading) return <div className="min-h-screen grid place-items-center text-muted-foreground">{t('common.loading')}</div>
  if (error || !data) return <div className="min-h-screen grid place-items-center text-destructive">{t('patientPortal.loadError')}</div>

  if (activeCallAppointment) {
    return <PatientTelemedicineCall appointmentUuid={activeCallAppointment} isAr={language === 'ar'} onClose={() => setActiveCallAppointment(null)} />
  }

  const patientName = language === 'ar' && data.patient.name_ar ? data.patient.name_ar : data.patient.name
  const summaries = [
    [CalendarDays, 'patientPortal.appointments', data.appointments.length],
    [FileText, 'patientPortal.prescriptions', data.prescriptions.length],
    [FlaskConical, 'patientPortal.labResults', data.lab_orders.length],
    [CreditCard, 'patientPortal.invoices', data.invoices.length],
  ] as const

  return (
    <div className="min-h-screen bg-muted/20" dir={language === 'ar' ? 'rtl' : 'ltr'}>
      {IS_DEMO_MODE && (
        <div className="border-b border-[#038387]/20 bg-[#038387]/10 px-4 py-1.5 text-xs text-foreground">
          <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
            <div className="flex items-center gap-2">
              <span className="inline-block h-2 w-2 rounded-full bg-[#038387]" />
              <span className="font-medium">
                {language === 'ar' ? DEMO_BANNER_TEXT_AR : DEMO_BANNER_TEXT}
              </span>
            </div>
            <button
              type="button"
              onClick={() => {
                switchDemoPortal('admin')
                if (typeof window !== 'undefined' && window.location.pathname.startsWith('/patient-portal')) {
                  window.location.assign('/')
                }
              }}
              className="inline-flex items-center gap-1.5 rounded-md border border-[#038387]/30 bg-background/80 px-2.5 py-0.5 text-[11px] font-medium text-[#038387] hover:bg-[#038387]/10 transition-colors cursor-pointer"
            >
              <ArrowLeft className="size-3" />
              {language === 'ar' ? 'العودة للوحة الإدارة' : 'Back to Admin ERP'}
            </button>
          </div>
        </div>
      )}
      <header className="sticky top-0 z-20 border-b bg-background/95 backdrop-blur">
        <div className="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
          <div className="flex min-w-0 items-center gap-3"><div className="grid size-10 shrink-0 place-items-center rounded-xl bg-[#038387] text-white"><Activity className="size-5" /></div><div className="min-w-0"><p className="truncate font-bold">MedCore</p><p className="truncate text-xs text-muted-foreground">{t('patientPortal.title')}</p></div></div>
          <div className="flex items-center gap-2">
            <Button variant="outline" size="sm" onClick={() => setLanguage(language === 'ar' ? 'en' : 'ar')}><Languages className="size-4" /><span className="hidden sm:inline">{language === 'ar' ? 'English' : 'العربية'}</span></Button>
            {!IS_DEMO_MODE && (
              <Button variant="outline" size="sm" onClick={() => void logout()}><LogOut className="size-4" /><span className="hidden sm:inline">{t('header.signOut')}</span></Button>
            )}
          </div>
        </div>
      </header>

      <main className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
        <section className="rounded-2xl bg-gradient-to-r from-[#038387] to-[#0aa6a6] p-5 text-white shadow-sm sm:p-7">
          <p className="text-sm text-white/80">{t('patientPortal.welcome')}</p><h1 className="mt-1 text-2xl font-bold sm:text-3xl">{patientName}</h1>
          <div className="mt-4 flex flex-wrap gap-2 text-xs"><Badge className="bg-white/15 text-white hover:bg-white/20">{t('patientPortal.mrn')}: {data.patient.medical_record_number}</Badge>{data.patient.blood_type && <Badge className="bg-white/15 text-white hover:bg-white/20">{t('patientPortal.bloodType')}: {data.patient.blood_type}</Badge>}</div>
        </section>

        <section className="grid grid-cols-2 gap-3 lg:grid-cols-4">{summaries.map(([Icon, key, count]) => <Card key={key}><CardContent className="flex items-center gap-3 p-4"><div className="grid size-10 place-items-center rounded-xl bg-[#038387]/10 text-[#038387]"><Icon className="size-5" /></div><div><p className="text-2xl font-bold">{count}</p><p className="text-xs text-muted-foreground">{t(key)}</p></div></CardContent></Card>)}</section>

        <section className="grid gap-4 lg:grid-cols-2">
          <PortalList title={t('patientPortal.upcomingAppointments')} icon={CalendarDays} empty={t('patientPortal.noAppointments')} rows={data.appointments.map((item) => ({
            title: `${item.date} · ${item.start_at}`,
            subtitle: item.doctor ?? item.specialty ?? '—',
            badge: item.status,
            action: item.type === 'telemedicine' && item.status !== 'completed' && item.status !== 'cancelled'
              ? { label: language === 'ar' ? 'انضمام' : 'Join', icon: Video, onClick: () => setActiveCallAppointment(item.uuid) }
              : undefined,
          }))} />
          <PortalList title={t('patientPortal.prescriptions')} icon={FileText} empty={t('patientPortal.noPrescriptions')} rows={data.prescriptions.map((item) => ({ title: item.number, subtitle: item.medications.map((medicine) => medicine.name).filter(Boolean).join(', ') || '—', badge: item.status }))} />
          <PortalList title={t('patientPortal.labResults')} icon={FlaskConical} empty={t('patientPortal.noLabResults')} rows={data.lab_orders.map((item) => ({ title: item.number, subtitle: item.tests.join(', ') || '—', badge: item.status }))} />
          <PortalList title={t('patientPortal.invoices')} icon={CreditCard} empty={t('patientPortal.noInvoices')} rows={data.invoices.map((item) => ({ title: item.number, subtitle: `${item.balance_amount} ${item.currency}`, badge: item.status }))} />
        </section>

        <Card><CardHeader><CardTitle className="flex items-center gap-2"><UserRound className="size-5 text-[#038387]" />{t('patientPortal.myProfile')}</CardTitle></CardHeader><CardContent className="grid gap-3 text-sm sm:grid-cols-2"><p><span className="text-muted-foreground">{t('login.email')}:</span> {data.patient.email ?? '—'}</p><p><span className="text-muted-foreground">{t('login.phone')}:</span> {data.patient.phone}</p><p><span className="text-muted-foreground">{t('login.dateOfBirth')}:</span> {data.patient.date_of_birth ?? '—'}</p><p><span className="text-muted-foreground">{t('login.gender')}:</span> {t(data.patient.gender === 'male' ? 'login.genderMale' : 'login.genderFemale')}</p></CardContent></Card>
      </main>
    </div>
  )
}

interface PortalRow {
  title: string
  subtitle: string
  badge: string
  action?: { label: string; icon: typeof Video; onClick: () => void }
}

function PortalList({ title, icon: Icon, empty, rows }: { title: string; icon: typeof CalendarDays; empty: string; rows: PortalRow[] }) {
  return <Card className="min-w-0"><CardHeader><CardTitle className="flex items-center gap-2 text-base"><Icon className="size-5 text-[#038387]" />{title}</CardTitle></CardHeader><CardContent className="space-y-2">{rows.length === 0 ? <p className="py-5 text-center text-sm text-muted-foreground">{empty}</p> : rows.slice(0, 5).map((row, index) => <div key={`${row.title}-${index}`} className="flex min-w-0 items-center justify-between gap-3 rounded-xl border p-3"><div className="min-w-0"><p className="truncate text-sm font-medium">{row.title}</p><p className="truncate text-xs text-muted-foreground">{row.subtitle}</p></div><div className="flex shrink-0 items-center gap-2">{row.action && <Button size="sm" className="h-7 btn-brand text-xs text-white" onClick={row.action.onClick}><row.action.icon className="me-1 size-3.5" />{row.action.label}</Button>}<Badge variant="outline">{row.badge}</Badge></div></div>)}</CardContent></Card>
}
