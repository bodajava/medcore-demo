'use client'

import { useState } from 'react'
import { z } from 'zod'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Separator } from '@/components/ui/separator'
import { Badge } from '@/components/ui/badge'
import { useDoctors } from '@/hooks/use-api'
import {
  useCreateEncounter,
  useAmendEncounter,
  useRecordVitals,
  useRecordDiagnoses,
} from '@/hooks/use-emr-api'
import type {
  StoreEncounterPayload,
  AmendEncounterPayload,
  StoreVitalPayload,
  StoreDiagnosisPayload,
  Encounter,
} from '@/lib/contracts/emr'
import { Stethoscope, HeartPulse, ClipboardList } from 'lucide-react'

const vitalPayloadSchema = z
  .object({
    temperature: z.number().optional(),
    pulse: z.number().int().optional(),
    respiratory_rate: z.number().int().optional(),
    systolic_bp: z.number().int().optional(),
    diastolic_bp: z.number().int().optional(),
    spo2: z.number().int().optional(),
    weight: z.number().optional(),
    height: z.number().optional(),
    pain_score: z.number().int().optional(),
  })
  .transform((value) => {
    const cleaned: Record<string, number> = {}
    for (const [key, val] of Object.entries(value)) {
      if (val !== undefined) cleaned[key] = val
    }
    return cleaned
  })

type Mode = 'create' | 'amend'

interface Props {
  open: boolean
  onOpenChange: (open: boolean) => void
  patientUuid: string
  patientName: string
  mode?: Mode
  encounter?: Encounter | null
}

const emptySoap = {
  chief_complaint: '',
  history_of_present_illness: '',
  examination_summary: '',
  assessment: '',
  plan: '',
}

export function EncounterWorkflowDialog({
  open,
  onOpenChange,
  patientUuid,
  patientName,
  mode = 'create',
  encounter = null,
}: Props) {
  const isAr = false
  const { data: doctors = [] } = useDoctors()
  const createEncounter = useCreateEncounter(patientUuid)
  const amendEncounter = useAmendEncounter(encounter?.uuid ?? '', patientUuid)
  const recordVitals = useRecordVitals(patientUuid)
  const recordDiagnoses = useRecordDiagnoses(patientUuid)
  const [type, setType] = useState('outpatient')
  const [doctorUuid, setDoctorUuid] = useState('')
  const [soap, setSoap] = useState(emptySoap)
  const [vitals, setVitals] = useState<StoreVitalPayload>({})
  const [diagnosis, setDiagnosis] = useState<StoreDiagnosisPayload>({ description: '', is_primary: true })
  const [amendmentReason, setAmendmentReason] = useState('')
  const [error, setError] = useState('')

  const setVital = (key: keyof StoreVitalPayload) => (value: string) => {
    if (value === '') {
      setVitals((prev) => {
        const { [key]: _removed, ...rest } = prev
        return rest
      })
      return
    }
    setVitals((prev) => ({ ...prev, [key]: Number(value) }))
  }

  const submitting = createEncounter.isPending || amendEncounter.isPending || recordVitals.isPending || recordDiagnoses.isPending

  const handleSubmit = async () => {
    setError('')
    if (mode === 'create') {
      const payload: StoreEncounterPayload = {
        patient_uuid: patientUuid,
        type: type as StoreEncounterPayload['type'],
        ...(doctorUuid ? { doctor_uuid: doctorUuid } : {}),
        ...soap,
      }
      const vitalResult = vitalPayloadSchema.safeParse(vitals)
      if (!vitalResult.success) {
        setError('Invalid vital values — check ranges')
        return
      }
      try {
        const created = await createEncounter.mutateAsync(payload)
        const hasVitals = Object.keys(vitalResult.data).length > 0
        const hasDiagnosis = diagnosis.description.trim() !== ''
        if (hasVitals) {
          await recordVitals.mutateAsync({ uuid: created.uuid, ...vitalResult.data })
        }
        if (hasDiagnosis) {
          await recordDiagnoses.mutateAsync({ uuid: created.uuid, diagnoses: [diagnosis] })
        }
      } catch (err) {
        setError(err instanceof Error ? err.message : 'Failed to create encounter')
        return
      }
      onOpenChange(false)
      return
    }

    if (!encounter) return
    const amendPayload: AmendEncounterPayload = {
      amendment_reason: amendmentReason,
      ...soap,
    }
    try {
      await amendEncounter.mutateAsync(amendPayload)
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to amend encounter')
      return
    }
    onOpenChange(false)
  }

  const label = mode === 'create' ? 'New Encounter' : 'Amend Encounter'

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-2xl max-h-[85vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            <Stethoscope className="w-5 h-5 text-[#038387]" />
            {label}
          </DialogTitle>
          <DialogDescription>
            {patientName} · {isAr ? 'زيارة سريرية' : 'Clinical encounter'}
          </DialogDescription>
        </DialogHeader>

        <div className="space-y-5">
          {mode === 'create' && (
            <div className="grid grid-cols-2 gap-4">
              <div className="space-y-2">
                <Label className="text-xs">Type</Label>
                <Select value={type} onValueChange={setType}>
                  <SelectTrigger><SelectValue /></SelectTrigger>
                  <SelectContent>
                    {['outpatient', 'emergency', 'inpatient', 'telemedicine', 'follow_up'].map((t) => (
                      <SelectItem key={t} value={t}>{t.replace('_', ' ')}</SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-2">
                <Label className="text-xs">Doctor</Label>
                <Select value={doctorUuid} onValueChange={setDoctorUuid}>
                  <SelectTrigger><SelectValue placeholder="Select doctor" /></SelectTrigger>
                  <SelectContent>
                    {doctors.map((doc) => (
                      <SelectItem key={doc.id} value={doc.id}>{doc.name}</SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
            </div>
          )}

          {mode === 'amend' && (
            <div className="space-y-2">
              <Label className="text-xs">Amendment reason</Label>
              <Textarea
                rows={2}
                value={amendmentReason}
                onChange={(e) => setAmendmentReason(e.target.value)}
                placeholder="Reason for the amendment (required)"
              />
            </div>
          )}

          <div className="space-y-3">
            <div className="flex items-center gap-2">
              <ClipboardList className="w-4 h-4 text-[#038387]" />
              <p className="text-sm font-semibold">SOAP Note</p>
            </div>
            <div className="space-y-2">
              <Label className="text-xs">Chief complaint</Label>
              <Textarea rows={2} value={soap.chief_complaint} onChange={(e) => setSoap({ ...soap, chief_complaint: e.target.value })} />
            </div>
            <div className="space-y-2">
              <Label className="text-xs">History of present illness</Label>
              <Textarea rows={3} value={soap.history_of_present_illness} onChange={(e) => setSoap({ ...soap, history_of_present_illness: e.target.value })} />
            </div>
            <div className="space-y-2">
              <Label className="text-xs">Examination summary</Label>
              <Textarea rows={3} value={soap.examination_summary} onChange={(e) => setSoap({ ...soap, examination_summary: e.target.value })} />
            </div>
            <div className="space-y-2">
              <Label className="text-xs">Assessment</Label>
              <Textarea rows={3} value={soap.assessment} onChange={(e) => setSoap({ ...soap, assessment: e.target.value })} />
            </div>
            <div className="space-y-2">
              <Label className="text-xs">Plan</Label>
              <Textarea rows={3} value={soap.plan} onChange={(e) => setSoap({ ...soap, plan: e.target.value })} />
            </div>
          </div>

          {mode === 'create' && (
            <>
              <Separator />
              <div className="space-y-3">
                <div className="flex items-center gap-2">
                  <HeartPulse className="w-4 h-4 text-rose-500" />
                  <p className="text-sm font-semibold">Vitals</p>
                  <Badge variant="outline" className="text-[10px] text-muted-foreground">optional</Badge>
                </div>
                <div className="grid grid-cols-4 gap-3">
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">Temp °C</Label>
                    <Input type="number" step="0.1" onChange={(e) => setVital('temperature')(e.target.value)} />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">Pulse</Label>
                    <Input type="number" onChange={(e) => setVital('pulse')(e.target.value)} />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">RR</Label>
                    <Input type="number" onChange={(e) => setVital('respiratory_rate')(e.target.value)} />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">SpO2 %</Label>
                    <Input type="number" onChange={(e) => setVital('spo2')(e.target.value)} />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">BP sys</Label>
                    <Input type="number" onChange={(e) => setVital('systolic_bp')(e.target.value)} />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">BP dia</Label>
                    <Input type="number" onChange={(e) => setVital('diastolic_bp')(e.target.value)} />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">Weight kg</Label>
                    <Input type="number" step="0.1" onChange={(e) => setVital('weight')(e.target.value)} />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-[10px] text-muted-foreground">Height cm</Label>
                    <Input type="number" step="0.1" onChange={(e) => setVital('height')(e.target.value)} />
                  </div>
                </div>
              </div>

              <Separator />
              <div className="space-y-2">
                <div className="flex items-center gap-2">
                  <ClipboardList className="w-4 h-4 text-[#038387]" />
                  <p className="text-sm font-semibold">Primary diagnosis</p>
                  <Badge variant="outline" className="text-[10px] text-muted-foreground">optional</Badge>
                </div>
                <Input
                  value={diagnosis.description}
                  onChange={(e) => setDiagnosis({ ...diagnosis, description: e.target.value })}
                  placeholder="Diagnosis description"
                />
              </div>
            </>
          )}

          {error && (
            <p className="text-xs text-rose-600 bg-rose-50 dark:bg-rose-900/20 rounded-lg px-3 py-2">{error}</p>
          )}

          <div className="flex justify-end gap-2">
            <Button variant="outline" onClick={() => onOpenChange(false)}>Cancel</Button>
            <Button
              className="bg-[#038387] hover:bg-[#026e71]"
              disabled={submitting || (mode === 'amend' && amendmentReason.trim() === '')}
              onClick={handleSubmit}
            >
              {submitting ? 'Saving…' : mode === 'create' ? 'Create Encounter' : 'Submit Amendment'}
            </Button>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  )
}
