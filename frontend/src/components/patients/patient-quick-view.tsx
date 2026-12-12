'use client'

import { useAppStore } from '@/store/app-store'
import { useT, fmtClock } from '@/lib/i18n'
import { usePatient } from '@/hooks/use-api'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  Popover, PopoverContent, PopoverTrigger,
} from '@/components/ui/popover'
import {
  Heart, Phone, Calendar, Shield, AlertTriangle,
  ChevronRight, UserCircle, FileText, Activity
} from 'lucide-react'

interface PatientQuickViewProps {
  patientId: string
  children: React.ReactNode
}

export function PatientQuickView({ patientId, children }: PatientQuickViewProps) {
  const { language, setCurrentPage, setSelectedPatientId } = useAppStore()
  const t = useT()
  const { data: patient } = usePatient(patientId)

  if (!patient) return <>{children}</>

  function getStatusBadge(status: string) {
    switch (status) {
      case 'active':
        return <Badge className="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 border-0 text-[10px]">{t('status.active')}</Badge>
      case 'critical':
        return <Badge className="bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400 border-0 text-[10px]">{t('status.critical')}</Badge>
      case 'inactive':
        return <Badge className="bg-gray-100 text-gray-600 dark:bg-gray-800/40 dark:text-gray-400 border-0 text-[10px]">{t('status.inactive')}</Badge>
      default:
        return null
    }
  }

  const handleViewFull = () => {
    setSelectedPatientId(patientId)
    setCurrentPage('patient-detail')
  }

  return (
    <Popover>
      <PopoverTrigger asChild>
        {children}
      </PopoverTrigger>
      <PopoverContent className="w-80 p-0" side="right" sideOffset={8}>
        {/* Header */}
        <div className="px-4 py-3 border-b border-border/50 bg-gradient-to-r from-[#038387]/5 to-transparent">
          <div className="flex items-center gap-3">
            <div className="w-11 h-11 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0 ring-2 ring-[#038387]/20">
              <span className="text-sm font-bold text-[#038387]">
                {patient.name.split(' ').map(n => n[0]).join('').slice(0, 2)}
              </span>
            </div>
            <div className="flex-1 min-w-0">
              <p className="text-sm font-semibold truncate">{patient.name}</p>
              <div className="flex items-center gap-2 mt-0.5">
                {getStatusBadge(patient.status)}
                <span className="text-[10px] text-muted-foreground font-mono">{patient.nationalId}</span>
              </div>
            </div>
          </div>
        </div>

        {/* Details */}
        <div className="px-4 py-3 space-y-2.5">
          <div className="grid grid-cols-2 gap-2">
            <div className="flex items-center gap-1.5 text-xs">
              <Phone className="w-3 h-3 text-muted-foreground" />
              <span className="text-muted-foreground">{patient.phone}</span>
            </div>
            <div className="flex items-center gap-1.5 text-xs">
              <Calendar className="w-3 h-3 text-muted-foreground" />
              <span className="text-muted-foreground">
                {fmtClock(patient.lastVisit, language, { month: 'short', day: 'numeric' })}
              </span>
            </div>
          </div>

          <div className="grid grid-cols-3 gap-2">
            <div className="text-center p-2 rounded-lg bg-muted/50">
              <p className="text-[10px] text-muted-foreground">{t('patients.gender')}</p>
              <p className="text-xs font-medium mt-0.5">{patient.gender === 'male' ? t('patientQuickView.gender.male') : t('patientQuickView.gender.female')}</p>
            </div>
            <div className="text-center p-2 rounded-lg bg-muted/50">
              <p className="text-[10px] text-muted-foreground">{t('patientQuickView.blood')}</p>
              <p className="text-xs font-medium mt-0.5">{patient.bloodType}</p>
            </div>
            <div className="text-center p-2 rounded-lg bg-muted/50">
              <p className="text-[10px] text-muted-foreground">{t('patients.col.insurance')}</p>
              <p className="text-xs font-medium mt-0.5 truncate">{patient.insurance}</p>
            </div>
          </div>

          {/* Allergies */}
          {patient.allergies.length > 0 && (
            <div className="flex items-start gap-2 p-2 rounded-lg bg-rose-50 dark:bg-rose-950/30 border border-rose-100 dark:border-rose-900/50">
              <AlertTriangle className="w-3.5 h-3.5 text-rose-500 shrink-0 mt-0.5" />
              <div>
                <p className="text-[10px] font-semibold text-rose-600 dark:text-rose-400">{t('patientQuickView.allergies')}</p>
                <div className="flex flex-wrap gap-1 mt-1">
                  {patient.allergies.map(a => (
                    <Badge key={a} variant="outline" className="text-[9px] px-1.5 py-0 h-4 border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400">{a}</Badge>
                  ))}
                </div>
              </div>
            </div>
          )}

          {/* Vitals Quick */}
          <div className="flex items-center gap-2">
            <Activity className="w-3.5 h-3.5 text-[#038387]" />
            <span className="text-xs text-muted-foreground">{t('patientQuickView.vitals')}</span>
          </div>
        </div>

        {/* Actions */}
        <div className="px-4 py-2.5 border-t border-border/50 flex gap-2">
          <Button size="sm" className="flex-1 h-8 text-xs bg-[#038387] hover:bg-[#038387]/90 gap-1" onClick={handleViewFull}>
            <FileText className="w-3 h-3" />
            {t('patientQuickView.viewRecord')}
          </Button>
          <Button size="sm" variant="outline" className="flex-1 h-8 text-xs gap-1">
            <UserCircle className="w-3 h-3" />
            {t('patientQuickView.summary')}
          </Button>
        </div>
      </PopoverContent>
    </Popover>
  )
}
