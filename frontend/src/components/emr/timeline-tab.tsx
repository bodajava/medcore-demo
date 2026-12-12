'use client'

import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Skeleton } from '@/components/ui/skeleton'
import { motion } from 'framer-motion'
import {
  History, Stethoscope, BedDouble, Calendar, Pill, TestTubes, AlertTriangle, HeartPulse,
} from 'lucide-react'
import { usePatientTimeline } from '@/hooks/use-emr-api'
import type { TimelineItem } from '@/lib/contracts/emr'

import { useT } from '@/lib/i18n'

const typeConfig: Record<string, { icon: React.ComponentType<{ className?: string }>; color: string; bg: string }> = {
  encounter: { icon: Stethoscope, color: 'text-[#038387]', bg: 'bg-[#038387]/10' },
  admission: { icon: BedDouble, color: 'text-violet-600', bg: 'bg-violet-500/10' },
  appointment: { icon: Calendar, color: 'text-cyan-600', bg: 'bg-cyan-500/10' },
  prescription: { icon: Pill, color: 'text-amber-600', bg: 'bg-amber-500/10' },
  lab_order: { icon: TestTubes, color: 'text-blue-600', bg: 'bg-blue-500/10' },
  allergy: { icon: AlertTriangle, color: 'text-rose-600', bg: 'bg-rose-500/10' },
  chronic_condition: { icon: HeartPulse, color: 'text-emerald-600', bg: 'bg-emerald-500/10' },
}

const defaultConfig = { icon: Stethoscope, color: 'text-[#038387]', bg: 'bg-[#038387]/10' }

export function TimelineTab({ patientUuid }: { patientUuid: string }) {
  const t = useT()
  const { data: items = [], isLoading } = usePatientTimeline(patientUuid)

  return (
    <Card>
      <CardHeader className="pb-3">
        <CardTitle className="text-base font-semibold flex items-center gap-2">
          <History className="w-4 h-4 text-[#038387]" />
          {t('patientDetail.tabs.timeline')}
        </CardTitle>
      </CardHeader>
      <CardContent>
        {isLoading ? (
          <div className="space-y-3">
            <Skeleton className="h-14 w-full" />
            <Skeleton className="h-14 w-full" />
            <Skeleton className="h-14 w-full" />
          </div>
        ) : items.length === 0 ? (
          <div className="flex flex-col items-center justify-center py-12 gap-2 text-muted-foreground">
            <History className="w-8 h-8" />
            <p className="text-sm">{t('emr.noTimeline')}</p>
          </div>
        ) : (
          <div className="relative pl-6">
            <div className="absolute left-[7px] top-2 bottom-2 w-px bg-border" />
            <div className="space-y-5">
              {items.map((item, i) => {
                const config = typeConfig[item.type] ?? defaultConfig
                const Icon = config.icon
                return (
                  <motion.div
                    key={`${item.type}-${item.id}-${i}`}
                    initial={{ opacity: 0, x: -6 }}
                    animate={{ opacity: 1, x: 0 }}
                    transition={{ delay: i * 0.03 }}
                    className="relative"
                  >
                    <div className={`absolute -left-[23px] top-0.5 w-4 h-4 rounded-full ${config.bg} flex items-center justify-center ring-4 ring-background`}>
                      <Icon className={`w-2.5 h-2.5 ${config.color}`} />
                    </div>
                    <div className="flex items-start justify-between gap-3">
                      <div className="min-w-0">
                        <p className="text-sm font-medium">{item.title}</p>
                        <p className="text-xs text-muted-foreground truncate">
                          {item.subtitle ?? item.type.replace('_', ' ')}
                        </p>
                      </div>
                      <div className="shrink-0 text-right">
                        <p className="text-[11px] font-mono text-muted-foreground">
                          {new Date(item.timestamp).toLocaleDateString()}
                        </p>
                        <p className="text-[10px] font-mono text-muted-foreground">
                          {new Date(item.timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                        </p>
                      </div>
                    </div>
                    {item.type === 'encounter' && item.metadata.encounter_number ? (
                      <Badge variant="outline" className="mt-1 text-[10px] font-mono">
                        {String(item.metadata.encounter_number)}
                        {typeof item.metadata.version === 'number' && item.metadata.version > 1 ? ` · v${item.metadata.version}` : ''}
                      </Badge>
                    ) : null}
                  </motion.div>
                )
              })}
            </div>
          </div>
        )}
      </CardContent>
    </Card>
  )
}
