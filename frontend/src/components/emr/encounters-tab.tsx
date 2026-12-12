'use client'

import { useState } from 'react'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent,
  AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Textarea } from '@/components/ui/textarea'
import { Skeleton } from '@/components/ui/skeleton'
import { Separator } from '@/components/ui/separator'
import { motion } from 'framer-motion'
import {
  FileText, Plus, Stethoscope, PenLine, CheckCircle2, XCircle, History, HeartPulse,
} from 'lucide-react'
import {
  useEncounters, useSignEncounter, useCancelEncounter,
  usePatientAllergies, usePatientConditions,
} from '@/hooks/use-emr-api'
import type { Encounter } from '@/lib/contracts/emr'
import { EncounterWorkflowDialog } from './encounter-workflow-dialog'
import { toast } from 'sonner'

import { useT, fmtDateTime } from '@/lib/i18n'

const statusStyles: Record<string, string> = {
  draft: 'bg-gray-100 text-gray-700 dark:bg-gray-800/40 dark:text-gray-400',
  in_progress: 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-400',
  signed: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400',
  amended: 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-400',
  cancelled: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400',
}

const severityStyles: Record<string, string> = {
  mild: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400',
  moderate: 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400',
  severe: 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-400',
  life_threatening: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400',
}

export function EncountersTab({ patientUuid, patientName }: { patientUuid: string; patientName: string }) {
  const t = useT()
  const { data, isLoading } = useEncounters({ patient_uuid: patientUuid })
  const { data: allergies = [] } = usePatientAllergies(patientUuid)
  const { data: conditions = [] } = usePatientConditions(patientUuid)
  const [createOpen, setCreateOpen] = useState(false)
  const [selected, setSelected] = useState<Encounter | null>(null)
  const [amendTarget, setAmendTarget] = useState<Encounter | null>(null)
  const [cancelTarget, setCancelTarget] = useState<Encounter | null>(null)
  const [signTarget, setSignTarget] = useState<Encounter | null>(null)
  const [cancelReason, setCancelReason] = useState('')
  const signEncounter = useSignEncounter(signTarget?.uuid ?? '', patientUuid)
  const cancelEncounter = useCancelEncounter(cancelTarget?.uuid ?? '', patientUuid)

  const encounters = data?.items ?? []

  return (
    <div className="space-y-4">
      {/* Clinical summary strip */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <Card className="medical-card">
          <CardHeader className="pb-2">
            <CardTitle className="text-sm font-semibold flex items-center gap-2">
              <span className="text-rose-500">⚠</span> {t('emr.allergies')}
            </CardTitle>
          </CardHeader>
          <CardContent>
            {allergies.length === 0 ? (
              <p className="text-xs text-muted-foreground">{t('emr.noAllergies')}</p>
            ) : (
              <div className="flex flex-wrap gap-1.5">
                {allergies.map((a) => (
                  <Badge key={a.id} className={`border-0 text-[10px] ${severityStyles[a.severity] ?? ''}`}>
                    {a.substance}{a.status !== 'active' ? ` · ${a.status}` : ''}
                  </Badge>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
        <Card className="medical-card">
          <CardHeader className="pb-2">
            <CardTitle className="text-sm font-semibold flex items-center gap-2">
              <Stethoscope className="w-4 h-4 text-[#038387]" /> {t('emr.conditions')}
            </CardTitle>
          </CardHeader>
          <CardContent>
            {conditions.length === 0 ? (
              <p className="text-xs text-muted-foreground">{t('emr.noneRecorded')}</p>
            ) : (
              <div className="flex flex-wrap gap-1.5">
                {conditions.map((c) => (
                  <Badge key={c.id} variant="outline" className="text-[10px]">
                    {c.name}{c.status !== 'active' ? ` · ${c.status}` : ''}
                  </Badge>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader className="pb-3 flex-row items-center justify-between">
          <CardTitle className="text-base font-semibold flex items-center gap-2">
            <FileText className="w-4 h-4 text-[#038387]" />
            {t('patientDetail.tabs.encounters')}
          </CardTitle>
          <Button className="bg-[#038387] hover:bg-[#026e71] h-8 gap-1.5" onClick={() => setCreateOpen(true)}>
            <Plus className="w-4 h-4" />
            {t('emr.newEncounter')}
          </Button>
        </CardHeader>
        <CardContent className="p-0">
          {isLoading ? (
            <div className="p-6 space-y-3">
              <Skeleton className="h-16 w-full" />
              <Skeleton className="h-16 w-full" />
            </div>
          ) : encounters.length === 0 ? (
            <div className="flex flex-col items-center justify-center py-12 gap-2 text-muted-foreground">
              <FileText className="w-8 h-8" />
              <p className="text-sm">{t('emr.noEncounters')}</p>
            </div>
          ) : (
            <div className="divide-y">
              {encounters.map((enc, i) => (
                <motion.div
                  key={enc.uuid}
                  initial={{ opacity: 0, y: 6 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: i * 0.03 }}
                  className="px-4 py-3 hover:bg-muted/30 transition-colors"
                >
                  <div className="flex items-center gap-4">
                    <div className="w-9 h-9 rounded-lg bg-[#038387]/10 flex items-center justify-center shrink-0">
                      <Stethoscope className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center gap-2">
                        <p className="text-sm font-medium font-mono">{enc.encounter_number}</p>
                        <Badge variant="outline" className="text-[10px] capitalize">{enc.type.replace('_', ' ')}</Badge>
                        {enc.version > 1 && (
                          <Badge variant="outline" className="text-[10px] text-violet-600">v{enc.version}</Badge>
                        )}
                      </div>
                      <p className="text-xs text-muted-foreground truncate mt-0.5">
                        {enc.chief_complaint ?? 'No chief complaint'} · {enc.doctor_name ?? 'Unassigned'} · {enc.started_at ? new Date(enc.started_at).toLocaleString() : ''}
                      </p>
                    </div>
                    <Badge className={`border-0 text-[10px] capitalize ${statusStyles[enc.status] ?? ''}`}>
                      {enc.status.replace('_', ' ')}
                    </Badge>
                    <div className="flex items-center gap-1.5 shrink-0">
                      {enc.status === 'draft' || enc.status === 'in_progress' ? (
                        <>
                          <Button variant="ghost" size="sm" className="h-7 text-[11px] gap-1"
                            onClick={() => setSignTarget(enc)}>
                            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" /> Sign
                          </Button>
                          <Button variant="ghost" size="sm" className="h-7 text-[11px] gap-1"
                            onClick={() => setCancelTarget(enc)}>
                            <XCircle className="w-3.5 h-3.5 text-rose-500" /> Cancel
                          </Button>
                        </>
                      ) : null}
                      {enc.status === 'signed' ? (
                        <Button variant="ghost" size="sm" className="h-7 text-[11px] gap-1"
                          onClick={() => setAmendTarget(enc)}>
                          <History className="w-3.5 h-3.5 text-violet-600" /> Amend
                        </Button>
                      ) : null}
                      <Button variant="outline" size="sm" className="h-7 text-[11px]"
                        onClick={() => setSelected(selected?.uuid === enc.uuid ? null : enc)}>
                        <PenLine className="w-3.5 h-3.5" /> View
                      </Button>
                    </div>
                  </div>

                  {selected?.uuid === enc.uuid && (
                    <motion.div
                      initial={{ opacity: 0, height: 0 }}
                      animate={{ opacity: 1, height: 'auto' }}
                      className="mt-3 pl-[52px] space-y-3"
                    >
                      <Separator />
                      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div className="space-y-2">
                          {[
                            ['Chief complaint', enc.chief_complaint],
                            ['History', enc.history_of_present_illness],
                            ['Examination', enc.examination_summary],
                            ['Assessment', enc.assessment],
                            ['Plan', enc.plan],
                          ].map(([label, value]) => (
                            <div key={label} className="text-xs">
                              <p className="font-semibold text-muted-foreground">{label}</p>
                              <p className="mt-0.5 whitespace-pre-wrap">{value ?? '—'}</p>
                            </div>
                          ))}
                        </div>
                        <div className="space-y-3">
                          <div className="text-xs">
                            <p className="font-semibold text-muted-foreground flex items-center gap-1">
                              <HeartPulse className="w-3.5 h-3.5 text-rose-500" /> Vitals
                            </p>
                            {(enc.vitals ?? []).length === 0 ? (
                              <p className="mt-0.5 text-muted-foreground">None recorded</p>
                            ) : (
                              <div className="mt-1 space-y-1">
                                {enc.vitals?.map((v) => (
                                  <p key={v.id} className="font-mono">
                                    {v.recorded_at ? new Date(v.recorded_at).toLocaleString() : ''} — T {v.temperature ?? '—'} · P {v.pulse ?? '—'} · BP {v.systolic_bp ?? '—'}/{v.diastolic_bp ?? '—'} · SpO2 {v.spo2 ?? '—'}%
                                  </p>
                                ))}
                              </div>
                            )}
                          </div>
                          <div className="text-xs">
                            <p className="font-semibold text-muted-foreground">Diagnoses</p>
                            {(enc.diagnoses ?? []).length === 0 ? (
                              <p className="mt-0.5 text-muted-foreground">None recorded</p>
                            ) : (
                              <div className="mt-1 space-y-1">
                                {enc.diagnoses?.map((d) => (
                                  <p key={d.id}>
                                    <Badge variant="outline" className="text-[9px] mr-1">{d.type}</Badge>
                                    {d.is_primary ? '★ ' : ''}{d.description}
                                    {d.code ? ` (${d.code})` : ''}
                                  </p>
                                ))}
                              </div>
                            )}
                          </div>
                          <div className="text-xs">
                            <p className="font-semibold text-muted-foreground">Procedures</p>
                            {(enc.procedures ?? []).length === 0 ? (
                              <p className="mt-0.5 text-muted-foreground">None recorded</p>
                            ) : (
                              <div className="mt-1 space-y-1">
                                {enc.procedures?.map((p) => (
                                  <p key={p.id}>{p.name} <Badge variant="outline" className="text-[9px]">{p.status}</Badge></p>
                                ))}
                              </div>
                            )}
                          </div>
                          {enc.status === 'signed' && (
                            <p className="text-[11px] text-emerald-600">
                              Signed by {enc.signed_by ?? '—'} on {enc.signed_at ? new Date(enc.signed_at).toLocaleString() : '—'}
                            </p>
                          )}
                        </div>
                      </div>
                    </motion.div>
                  )}
                </motion.div>
              ))}
            </div>
          )}
        </CardContent>
      </Card>

      <EncounterWorkflowDialog
        open={createOpen}
        onOpenChange={setCreateOpen}
        patientUuid={patientUuid}
        patientName={patientName}
        mode="create"
      />

      <EncounterWorkflowDialog
        open={amendTarget !== null}
        onOpenChange={(open) => { if (!open) setAmendTarget(null) }}
        patientUuid={patientUuid}
        patientName={patientName}
        mode="amend"
        encounter={amendTarget}
      />

      <AlertDialog open={signTarget !== null} onOpenChange={(open) => { if (!open) setSignTarget(null) }}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle className="flex items-center gap-2">
              <CheckCircle2 className="w-5 h-5 text-emerald-600" /> Sign encounter
            </AlertDialogTitle>
            <AlertDialogDescription>
              Signing locks the encounter permanently. Corrections afterwards require an amendment.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Keep editing</AlertDialogCancel>
            <AlertDialogAction
              className="bg-emerald-600 hover:bg-emerald-700"
              disabled={signEncounter.isPending}
              onClick={async (e) => {
                e.preventDefault()
                try {
                  await signEncounter.mutateAsync()
                  setSignTarget(null)
                } catch (err) {
                  toast.error(err instanceof Error ? err.message : 'Signing failed')
                }
              }}
            >
              {signEncounter.isPending ? 'Signing…' : 'Sign encounter'}
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>

      <AlertDialog open={cancelTarget !== null} onOpenChange={(open) => { if (!open) setCancelTarget(null) }}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle className="flex items-center gap-2">
              <XCircle className="w-5 h-5 text-rose-500" /> Cancel encounter
            </AlertDialogTitle>
            <AlertDialogDescription>
              The encounter will be marked as cancelled and can no longer be signed.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <div className="space-y-2">
            <Textarea
              rows={2}
              value={cancelReason}
              onChange={(e) => setCancelReason(e.target.value)}
              placeholder="Cancellation reason (required)"
            />
          </div>
          <AlertDialogFooter>
            <AlertDialogCancel>Keep encounter</AlertDialogCancel>
            <AlertDialogAction
              className="bg-rose-600 hover:bg-rose-700"
              disabled={cancelEncounter.isPending || cancelReason.trim() === ''}
              onClick={async (e) => {
                e.preventDefault()
                try {
                  await cancelEncounter.mutateAsync(cancelReason)
                  setCancelTarget(null)
                  setCancelReason('')
                } catch (err) {
                  toast.error(err instanceof Error ? err.message : 'Cancellation failed')
                }
              }}
            >
              {cancelEncounter.isPending ? 'Cancelling…' : 'Cancel encounter'}
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  )
}
