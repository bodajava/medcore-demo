'use client'
import { useT } from '@/lib/i18n';

import { useState } from 'react'
import { useAppStore } from '@/store/app-store'
import {
  Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'
import { CalendarPlus, Clock, User, Stethoscope, AlertCircle } from 'lucide-react'
import { toast } from 'sonner'
import { usePatients, useDoctors, useCreateAppointment } from '@/hooks/use-api'
import { buildAppointmentPayload } from '@/lib/payload-builders'

export function NewAppointmentDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
  const { language, activeBranchUuid, branches } = useAppStore()
  const t = useT()
  const isAr = language === 'ar'
  const { data: patients = [] } = usePatients()
  const { data: doctors = [] } = useDoctors()
  const createAppointment = useCreateAppointment()
  const [formData, setFormData] = useState({
    patientId: '',
    doctorId: '',
    date: '',
    time: '',
    duration: '30',
    type: 'consultation',
    notes: '',
    room: '',
  })

  const updateField = (field: string, value: string) => {
    setFormData(prev => ({ ...prev, [field]: value }))
  }

  const handleSubmit = () => {
    if (!formData.patientId || !formData.doctorId || !formData.date || !formData.time) {
      toast.error(t('new-appointment.PleaseFillAllRequire'))
      return
    }
    const branchUuid = activeBranchUuid ?? branches[0]?.uuid ?? ''
    if (!branchUuid) {
      toast.error(t('new-appointment.NoActiveBranchPlease'))
      return
    }
    const result = buildAppointmentPayload({
      patientId: formData.patientId,
      doctorId: formData.doctorId,
      branchUuid,
      date: formData.date,
      time: formData.time,
      duration: Number(formData.duration),
      type: formData.type,
      notes: formData.notes,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    createAppointment.mutate(result.data, { onSuccess: () => onOpenChange(false) })
  }

  const availableDoctors = doctors.filter(d => d.status === 'available')

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-lg p-0">
        <div className="bg-gradient-to-r from-[#038387] to-[#038387]/80 px-6 py-4">
          <DialogHeader>
            <DialogTitle className="text-white text-lg flex items-center gap-2">
              <CalendarPlus className="w-5 h-5" />
              {t('new-appointment.NewAppointment')}
            </DialogTitle>
            <DialogDescription className="text-white/70 text-sm">
              {t('new-appointment.ScheduleAnAppointmen')}
            </DialogDescription>
          </DialogHeader>
        </div>

        <div className="px-6 py-4 space-y-4">
          {/* Patient */}
          <div className="space-y-2">
            <Label className="text-xs font-medium flex items-center gap-1.5">
              <User className="w-3.5 h-3.5" />
              {t('new-appointment.Patient')}
            </Label>
            <Select value={formData.patientId} onValueChange={v => updateField('patientId', v)}>
              <SelectTrigger className="h-10"><SelectValue placeholder={t('new-appointment.SelectPatient')} /></SelectTrigger>
              <SelectContent>
                {patients.map(p => (
                  <SelectItem key={p.id} value={p.id}>
                    <div className="flex items-center gap-2">
                      <span>{p.name}</span>
                      <span className="text-muted-foreground text-xs">({p.nationalId})</span>
                    </div>
                  </SelectItem>
                ))}
                {patients.length === 0 && (
                  <SelectItem value="" disabled>{t('new-appointment.NoPatientsAvailable')}</SelectItem>
                )}
              </SelectContent>
            </Select>
          </div>

          {/* Doctor */}
          <div className="space-y-2">
            <Label className="text-xs font-medium flex items-center gap-1.5">
              <Stethoscope className="w-3.5 h-3.5" />
              {t('new-appointment.Doctor')}
            </Label>
            <Select value={formData.doctorId} onValueChange={v => updateField('doctorId', v)}>
              <SelectTrigger className="h-10"><SelectValue placeholder={t('new-appointment.SelectDoctor')} /></SelectTrigger>
              <SelectContent>
                {availableDoctors.map(d => (
                  <SelectItem key={d.id} value={d.id}>
                    <div className="flex items-center gap-2">
                      <span>{d.name}</span>
                      <span className="text-muted-foreground text-xs">({d.specialty})</span>
                    </div>
                  </SelectItem>
                ))}
                {availableDoctors.length === 0 && (
                  <SelectItem value="" disabled>{t('new-appointment.NoAvailableDoctors')}</SelectItem>
                )}
              </SelectContent>
            </Select>
          </div>

          {/* Date & Time */}
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-2">
              <Label className="text-xs font-medium flex items-center gap-1.5">
                <CalendarPlus className="w-3.5 h-3.5" />
                {t('new-appointment.Date')}
              </Label>
              <Input type="date" className="h-10" value={formData.date} onChange={e => updateField('date', e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label className="text-xs font-medium flex items-center gap-1.5">
                <Clock className="w-3.5 h-3.5" />
                {t('new-appointment.Time')}
              </Label>
              <Input type="time" className="h-10" value={formData.time} onChange={e => updateField('time', e.target.value)} />
            </div>
          </div>

          {/* Duration & Type */}
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-2">
              <Label className="text-xs font-medium">{t('new-appointment.Duration')}</Label>
              <Select value={formData.duration} onValueChange={v => updateField('duration', v)}>
                <SelectTrigger className="h-10"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value="15">15 min</SelectItem>
                  <SelectItem value="30">30 min</SelectItem>
                  <SelectItem value="45">45 min</SelectItem>
                  <SelectItem value="60">60 min</SelectItem>
                  <SelectItem value="90">90 min</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-2">
              <Label className="text-xs font-medium">{t('new-appointment.Type')}</Label>
              <Select value={formData.type} onValueChange={v => updateField('type', v)}>
                <SelectTrigger className="h-10"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value="consultation">{t('new-appointment.Consultation')}</SelectItem>
                  <SelectItem value="follow-up">{t('new-appointment.FollowUp')}</SelectItem>
                  <SelectItem value="emergency">{t('new-appointment.Emergency')}</SelectItem>
                  <SelectItem value="telemedicine">{t('new-appointment.Telemedicine')}</SelectItem>
                  <SelectItem value="lab">{t('new-appointment.Lab')}</SelectItem>
                  <SelectItem value="imaging">{t('new-appointment.Imaging')}</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>

          {/* Branch (read-only context) */}
          <div className="space-y-2">
            <Label className="text-xs font-medium flex items-center gap-1.5">
              <AlertCircle className="w-3.5 h-3.5" />
              {t('new-appointment.Branch')}
            </Label>
            <Input
              className="h-10 text-xs bg-muted/40"
              value={activeBranchUuid ?? branches[0]?.name ?? ''}
              readOnly
            />
          </div>

          {/* Notes */}
          <div className="space-y-2">
            <Label className="text-xs font-medium">{t('new-appointment.Notes')}</Label>
            <Textarea placeholder={t('new-appointment.AdditionalNotes')} rows={2} value={formData.notes} onChange={e => updateField('notes', e.target.value)} />
          </div>
        </div>

        <div className="flex items-center justify-end gap-2 px-6 pb-4 pt-2 border-t">
          <Button variant="outline" onClick={() => onOpenChange(false)} className="text-sm">
            {t('new-appointment.Cancel')}
          </Button>
          <Button
            onClick={handleSubmit}
            disabled={createAppointment.isPending}
            className="text-sm bg-[#038387] hover:bg-[#038387]/90 text-white disabled:opacity-50"
          >
            {createAppointment.isPending ? (
              <span className="animate-spin mr-2">⏳</span>
            ) : (
              <CalendarPlus className="w-4 h-4 mr-2" />
            )}
            {createAppointment.isPending ? (t('new-appointment.Scheduling')) : (t('new-appointment.Schedule'))}
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  )
}
