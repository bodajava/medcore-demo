'use client'

import { useState } from 'react'
import { motion } from 'framer-motion'
import { FileUp, History, BookOpen, Loader2 } from 'lucide-react'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, type TranslationKey } from '@/lib/i18n'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Skeleton } from '@/components/ui/skeleton'
import {
  Table, TableHeader, TableRow, TableHead, TableBody, TableCell,
} from '@/components/ui/table'
import { MedicationImportWizard } from '@/components/pharmacy/medication-import-wizard'
import { MedicationCatalogPanel } from '@/components/pharmacy/medication-catalog-panel'
import { useImportJobs } from '@/hooks/use-medication-catalog-api'
import { IMPORT_MODE_LABELS } from '@/lib/contracts/medication-catalog'

interface MedicationManagementSectionProps {
  isAr: boolean
}

type Tab = 'catalog' | 'imports'

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'completed_with_errors': return 'status.completedWithErrors'
    default: return `status.${raw}` as TranslationKey
  }
}

function statusBadge(status: string, t: (key: TranslationKey) => string) {
  const label = t(statusKey(status))
  switch (status) {
    case 'completed':
      return <Badge className="bg-emerald-100 text-emerald-700 border-emerald-200">{label}</Badge>
    case 'completed_with_errors':
      return <Badge className="bg-amber-100 text-amber-700 border-amber-200">{label}</Badge>
    case 'failed':
    case 'cancelled':
      return <Badge variant="destructive">{label}</Badge>
    case 'paused':
      return <Badge className="bg-slate-100 text-slate-600 border-slate-200">{label}</Badge>
    case 'uploaded':
    case 'validating':
    case 'ready':
      return <Badge variant="outline">{label}</Badge>
    default:
      return <Badge className="bg-sky-100 text-sky-700 border-sky-200">{label}</Badge>
  }
}

export function MedicationManagementSection({ isAr }: MedicationManagementSectionProps) {
  const { language } = useAppStore()
  const t = useT()
  const [tab, setTab] = useState<Tab>('catalog')
  const [wizardOpen, setWizardOpen] = useState(false)
  const { data: jobs, isLoading } = useImportJobs()

  return (
    <Card>
      <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4">
        <div>
          <CardTitle className="flex items-center gap-2 text-lg">
            <BookOpen className="w-5 h-5 text-[#038387]" />
            {t('medicationManagement.title')}
          </CardTitle>
          <CardDescription>
            {t('medicationManagement.subtitle')}
          </CardDescription>
        </div>
        <Button className="bg-[#038387] hover:bg-[#038387]/90 shrink-0" size="sm" onClick={() => setWizardOpen(true)}>
          <FileUp className="w-4 h-4 me-2" />
          {t('medicationManagement.newImport')}
        </Button>
      </CardHeader>

      <CardContent className="space-y-4">
        {/* Tabs */}
        <div className="flex gap-1 rounded-lg bg-muted/60 p-1 w-fit">
          {(
            [
              { id: 'catalog' as Tab, icon: <BookOpen className="w-4 h-4" />, labelKey: 'medicationManagement.tab.catalog' as TranslationKey },
              { id: 'imports' as Tab, icon: <History className="w-4 h-4" />, labelKey: 'medicationManagement.tab.importHistory' as TranslationKey },
            ]
          ).map((item) => (
            <button
              key={item.id}
              onClick={() => setTab(item.id)}
              className={`relative flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${
                tab === item.id ? 'text-foreground' : 'text-muted-foreground hover:text-foreground'
              }`}
            >
              {tab === item.id && (
                <motion.span
                  layoutId={`mms-tab-${isAr ? 'ar' : 'en'}`}
                  className="absolute inset-0 rounded-md bg-background shadow-sm"
                  transition={{ type: 'spring', bounce: 0.2, duration: 0.4 }}
                />
              )}
              <span className="relative z-10 flex items-center gap-2">{item.icon}{t(item.labelKey)}</span>
            </button>
          ))}
        </div>

        {tab === 'catalog' && <MedicationCatalogPanel isAr={isAr} />}

        {tab === 'imports' && (
          <div className="rounded-lg border overflow-hidden">
            {isLoading ? (
              <div className="space-y-2 p-4">
                {Array.from({ length: 4 }).map((_, i) => (
                  <Skeleton key={i} className="h-10 w-full" />
                ))}
              </div>
            ) : jobs === undefined || jobs.length === 0 ? (
              <div className="p-10 text-center text-muted-foreground">
                <History className="w-10 h-10 mx-auto mb-2 opacity-40" />
                <p className="text-sm">{t('medicationManagement.noImports')}</p>
              </div>
            ) : (
              <div className="max-h-[480px] overflow-y-auto">
                <Table>
                  <TableHeader>
                    <TableRow>
                      <TableHead>{t('medicationManagement.col.file')}</TableHead>
                      <TableHead>{t('medicationManagement.col.mode')}</TableHead>
                      <TableHead>{t('medicationManagement.col.rows')}</TableHead>
                      <TableHead>{t('medicationManagement.col.inserted')}</TableHead>
                      <TableHead>{t('medicationManagement.col.updated')}</TableHead>
                      <TableHead>{t('medicationManagement.col.skipped')}</TableHead>
                      <TableHead>{t('medicationManagement.col.errors')}</TableHead>
                      <TableHead>{t('common.status')}</TableHead>
                    </TableRow>
                  </TableHeader>
                  <TableBody>
                    {jobs.map((job) => (
                      <TableRow key={job.uuid}>
                        <TableCell className="max-w-[220px] truncate text-sm font-medium" title={job.original_filename}>
                          {job.original_filename}
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                          {job.import_mode ? (isAr ? IMPORT_MODE_LABELS[job.import_mode]?.ar ?? job.import_mode : IMPORT_MODE_LABELS[job.import_mode]?.en ?? job.import_mode) : '—'}
                        </TableCell>
                        <TableCell className="text-sm">{fmtNumber(job.total_rows, language) || '—'}</TableCell>
                        <TableCell className="text-sm text-emerald-600">{fmtNumber(job.inserted_rows, language)}</TableCell>
                        <TableCell className="text-sm text-sky-600">{fmtNumber(job.updated_rows, language)}</TableCell>
                        <TableCell className="text-sm text-amber-600">{fmtNumber(job.skipped_rows, language)}</TableCell>
                        <TableCell className="text-sm text-rose-600">{fmtNumber(job.error_count, language)}</TableCell>
                        <TableCell className="flex items-center gap-1">
                          {['queued', 'processing', 'validating'].includes(job.status) && (
                            <Loader2 className="w-3.5 h-3.5 animate-spin text-[#038387]" />
                          )}
                          {statusBadge(job.status, t)}
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}
          </div>
        )}
      </CardContent>

      <MedicationImportWizard open={wizardOpen} onOpenChange={setWizardOpen} isAr={isAr} />
    </Card>
  )
}
