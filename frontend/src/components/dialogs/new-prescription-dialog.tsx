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
import { FileText, Plus, X, Pill, AlertTriangle, Search } from 'lucide-react'
import { toast } from 'sonner'
import { usePatients, useDoctors } from '@/hooks/use-api'
import { useMedications, useCreatePrescription } from '@/hooks/use-financial-clinical-api'
import { buildPrescriptionPayload, type MedicationEntryUI } from '@/lib/payload-builders'

export function NewPrescriptionDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
  const { language } = useAppStore()
  const t = useT()
  const isAr = language === 'ar'
  const { data: patients = [] } = usePatients()
  const { data: doctors = [] } = useDoctors()
  const { data: realMedications = [] } = useMedications()
  const createPrescription = useCreatePrescription()
  const [medicationSearch, setMedicationSearch] = useState('')
  const [medications, setMedications] = useState<MedicationEntryUI[]>([
    { name: '', medicationUuid: '', dosage: '', frequency: 'Twice daily', duration: '30 days', quantity: 30, instructions: '' },
  ])
  const [notes, setNotes] = useState('')
  const [patientId, setPatientId] = useState('')
  const [doctorId, setDoctorId] = useState('')

  const addMedication = () => {
    setMedications(prev => [
      ...prev,
      { name: '', medicationUuid: '', dosage: '', frequency: 'Twice daily', duration: '30 days', quantity: 30, instructions: '' },
    ])
  }

  const removeMedication = (index: number) => {
    if (medications.length > 1) {
      setMedications(prev => prev.filter((_, i) => i !== index))
    }
  }

  const updateMedication = (index: number, field: keyof MedicationEntryUI, value: string | number) => {
    setMedications(prev => prev.map((m, i) => (i === index ? { ...m, [field]: value } : m)))
  }

  const filteredMedicines = realMedications.filter(m =>
    m.generic_name.toLowerCase().includes(medicationSearch.toLowerCase()) ||
    (m.brand_name || '').toLowerCase().includes(medicationSearch.toLowerCase())
  )

  const selectedPatient = patients.find(p => p.id === patientId)

  const handleSubmit = () => {
    if (!patientId || !doctorId) {
      toast.error(t('new-prescription.PleaseSelectPatientA'))
      return
    }
    const result = buildPrescriptionPayload({
      patientId,
      doctorId,
      medications,
      prescribedAt: new Date().toISOString().slice(0, 10),
      notes,
    })
    if (!result.success) {
      toast.error(result.message)
      return
    }
    createPrescription.mutate(result.data, { onSuccess: () => onOpenChange(false) })
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-2xl p-0 max-h-[85vh]">
        <div className="bg-gradient-to-r from-[#038387] to-[#038387]/80 px-6 py-4">
          <DialogHeader>
            <DialogTitle className="text-white text-lg flex items-center gap-2">
              <FileText className="w-5 h-5" />
              {t('new-prescription.NewPrescription')}
            </DialogTitle>
            <DialogDescription className="text-white/70 text-sm">
              {t('new-prescription.CreateANewPrescripti')}
            </DialogDescription>
          </DialogHeader>
        </div>

        <div className="px-6 py-4 space-y-4 overflow-y-auto max-h-[calc(85vh-140px)]">
          {/* Patient & Doctor */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div className="space-y-2">
              <Label className="text-xs font-medium">{t('new-prescription.Patient')}</Label>
              <Select value={patientId} onValueChange={setPatientId}>
                <SelectTrigger className="h-10"><SelectValue placeholder={t('new-prescription.SelectPatient')} /></SelectTrigger>
                <SelectContent>
                  {patients.map(p => (
                    <SelectItem key={p.id} value={p.id}>{p.name} <span className="text-muted-foreground text-xs">({p.bloodType})</span></SelectItem>
                  ))}
                  {patients.length === 0 && <SelectItem value="" disabled>{t('new-prescription.NoPatientsAvailable')}</SelectItem>}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-2">
              <Label className="text-xs font-medium">{t('new-prescription.Doctor')}</Label>
              <Select value={doctorId} onValueChange={setDoctorId}>
                <SelectTrigger className="h-10"><SelectValue placeholder={t('new-prescription.SelectDoctor')} /></SelectTrigger>
                <SelectContent>
                  {doctors.map(d => (
                    <SelectItem key={d.id} value={d.id}>{d.name} <span className="text-muted-foreground text-xs">({d.specialty})</span></SelectItem>
                  ))}
                  {doctors.length === 0 && <SelectItem value="" disabled>{t('new-prescription.NoDoctorsAvailable')}</SelectItem>}
                </SelectContent>
              </Select>
            </div>
          </div>

          {/* Medications */}
          <div className="space-y-3">
            <div className="flex items-center justify-between">
              <Label className="text-sm font-semibold flex items-center gap-1.5">
                <Pill className="w-4 h-4 text-[#038387]" />
                {t('new-prescription.Medications')}
              </Label>
              <Button variant="outline" size="sm" className="h-7 text-xs" onClick={addMedication}>
                <Plus className="w-3 h-3 mr-1" />
                {t('new-prescription.AddMedicine')}
              </Button>
            </div>

            {/* Drug Quick Search */}
            <div className="relative">
              <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-muted-foreground" />
              <Input
                placeholder={t('new-prescription.QuickDrugSearch')}
                className="pl-9 h-8 text-xs"
                value={medicationSearch}
                onChange={e => setMedicationSearch(e.target.value)}
              />
              {medicationSearch && (
                <div className="absolute z-50 top-full mt-1 w-full rounded-lg border bg-popover shadow-md max-h-40 overflow-y-auto">
                  {filteredMedicines.slice(0, 6).map(m => (
                    <button
                      key={m.uuid}
                      className="w-full text-left px-3 py-2 text-xs hover:bg-muted/50 flex items-center justify-between border-b last:border-0"
                      onClick={() => {
                        const idx = medications.length - 1
                        updateMedication(idx, 'name', m.generic_name)
                        updateMedication(idx, 'medicationUuid', m.uuid)
                        updateMedication(idx, 'dosage', m.strength)
                        setMedicationSearch('')
                      }}
                    >
                      <span className="font-medium">{m.generic_name}</span>
                      <span className="text-muted-foreground">{m.strength} · {m.dosage_form}</span>
                    </button>
                  ))}
                  {filteredMedicines.length === 0 && (
                    <p className="px-3 py-2 text-xs text-muted-foreground">{t('new-prescription.NoResults')}</p>
                  )}
                </div>
              )}
            </div>

            {/* Medication Rows */}
            <div className="space-y-2">
              {medications.map((med, index) => (
                <div key={index} className="p-3 rounded-lg border bg-muted/20 space-y-2">
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-semibold text-muted-foreground">
                      {t('new-prescription.MEDICINE')} #{index + 1}
                    </span>
                    {medications.length > 1 && (
                      <button onClick={() => removeMedication(index)} className="text-muted-foreground hover:text-destructive">
                        <X className="w-3.5 h-3.5" />
                      </button>
                    )}
                  </div>
                  <div className="grid grid-cols-2 gap-2">
                    <Input
                      placeholder={t('new-prescription.MedicineName')}
                      className="h-8 text-xs"
                      value={med.name}
                      onChange={e => updateMedication(index, 'name', e.target.value)}
                    />
                    <Input
                      placeholder={t('new-prescription.DosageEG500mg')}
                      className="h-8 text-xs"
                      value={med.dosage}
                      onChange={e => updateMedication(index, 'dosage', e.target.value)}
                    />
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <Select value={med.frequency} onValueChange={v => updateMedication(index, 'frequency', v)}>
                      <SelectTrigger className="h-8 text-xs"><SelectValue /></SelectTrigger>
                      <SelectContent>
                        <SelectItem value="Once daily">{t('new-prescription.OnceDaily')}</SelectItem>
                        <SelectItem value="Twice daily">{t('new-prescription.TwiceDaily')}</SelectItem>
                        <SelectItem value="Three times daily">{t('new-prescription.ThreeTimesDaily')}</SelectItem>
                        <SelectItem value="Every 4 hours">{t('new-prescription.Every4h')}</SelectItem>
                        <SelectItem value="Every 6 hours">{t('new-prescription.Every6h')}</SelectItem>
                        <SelectItem value="Every 8 hours">{t('new-prescription.Every8h')}</SelectItem>
                        <SelectItem value="As needed">{t('new-prescription.AsNeeded')}</SelectItem>
                      </SelectContent>
                    </Select>
                    <Select value={med.duration} onValueChange={v => updateMedication(index, 'duration', v)}>
                      <SelectTrigger className="h-8 text-xs"><SelectValue /></SelectTrigger>
                      <SelectContent>
                        <SelectItem value="5 days">5 {t('new-prescription.days')}</SelectItem>
                        <SelectItem value="7 days">7 {t('new-prescription.days')}</SelectItem>
                        <SelectItem value="14 days">14 {t('new-prescription.days')}</SelectItem>
                        <SelectItem value="30 days">30 {t('new-prescription.days')}</SelectItem>
                        <SelectItem value="60 days">60 {t('new-prescription.days')}</SelectItem>
                        <SelectItem value="90 days">90 {t('new-prescription.days')}</SelectItem>
                      </SelectContent>
                    </Select>
                    <Input
                      type="number"
                      min={1}
                      placeholder={t('new-prescription.Qty')}
                      className="h-8 text-xs"
                      value={med.quantity}
                      onChange={e => updateMedication(index, 'quantity', Math.max(1, parseInt(e.target.value) || 1))}
                    />
                    <Input
                      placeholder={t('new-prescription.Instructions')}
                      className="h-8 text-xs"
                      value={med.instructions}
                      onChange={e => updateMedication(index, 'instructions', e.target.value)}
                    />
                  </div>
                </div>
              ))}
            </div>

            {/* Allergy Warning */}
            {selectedPatient && (
              <div className="flex items-center gap-2 p-3 rounded-lg bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50">
                <AlertTriangle className="w-4 h-4 text-amber-600 shrink-0" />
                <div>
                  <p className="text-xs font-medium text-amber-800 dark:text-amber-200">
                    {t('new-prescription.AllergyAlert')}
                  </p>
                  <p className="text-[10px] text-amber-600 dark:text-amber-300">
                    {selectedPatient.allergies.length
                      ? `${t('new-prescription.KnownAllergies')}: ${selectedPatient.allergies.join(', ')}`
                      : (t('new-prescription.NoKnownAllergies'))}
                  </p>
                </div>
              </div>
            )}
          </div>

          {/* Notes */}
          <div className="space-y-2">
            <Label className="text-xs font-medium">{t('new-prescription.PrescriptionNotes')}</Label>
            <Textarea placeholder={t('new-prescription.AdditionalNotes')} rows={2} value={notes} onChange={e => setNotes(e.target.value)} />
          </div>
        </div>

        <div className="flex items-center justify-end gap-2 px-6 pb-4">
          <Button variant="outline" onClick={() => onOpenChange(false)} className="text-sm">
            {t('new-prescription.Cancel')}
          </Button>
          <Button
            onClick={handleSubmit}
            disabled={createPrescription.isPending}
            className="text-sm bg-[#038387] hover:bg-[#038387]/90 text-white disabled:opacity-50"
          >
            {createPrescription.isPending ? (
              <span className="animate-spin mr-2">⏳</span>
            ) : (
              <FileText className="w-4 h-4 mr-2" />
            )}
            {createPrescription.isPending ? (t('new-prescription.Creating')) : (t('new-prescription.CreatePrescription'))}
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  )
}
