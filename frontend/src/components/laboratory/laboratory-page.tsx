'use client'

import { useState } from 'react'
import { motion } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, fmtDateTime, type TranslationKey } from '@/lib/i18n'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Progress } from '@/components/ui/progress'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import {
  FlaskConical, Clock, AlertTriangle, CheckCircle2, Plus,
  Search, Filter, ChevronRight, ArrowUpDown, TrendingUp,
  Download, Eye, CheckCheck, Send, Timer, Printer, FileDown, type LucideIcon
} from 'lucide-react'
import { useLabOrders } from '@/hooks/use-financial-clinical-api'
import type { LabOrder as LabOrderDTO } from '@/lib/contracts/financial-clinical'
import { exportToCSV } from '@/lib/csv-export'
import { generateLabReportPdf } from '@/lib/pdf-utils'
import { toast } from 'sonner'

interface StatusTab {
  key: string
  labelKey: TranslationKey
}

const statusTabs: StatusTab[] = [
  { key: 'all', labelKey: 'common.all' },
  { key: 'ordered', labelKey: 'status.ordered' },
  { key: 'collected', labelKey: 'status.collected' },
  { key: 'processing', labelKey: 'status.processing' },
  { key: 'completed', labelKey: 'status.completed' },
  { key: 'approved', labelKey: 'status.approved' },
]

const statusSteps = ['ordered', 'collected', 'processing', 'completed', 'approved'] as const

function statusKey(raw: string): TranslationKey {
  return `status.${raw}` as TranslationKey
}

function getPriorityBadge(priority: string) {
  const styles: Record<string, string> = {
    stat: 'bg-rose-500/10 text-rose-600 border-rose-200',
    urgent: 'bg-amber-500/10 text-amber-600 border-amber-200',
    routine: 'bg-muted text-muted-foreground border-border',
  }
  return styles[priority] || styles.routine
}

function getStatusColor(status: string) {
  const styles: Record<string, string> = {
    ordered: 'bg-blue-500',
    collected: 'bg-cyan-500',
    processing: 'bg-amber-500',
    completed: 'bg-emerald-500',
    approved: 'bg-[#038387]',
  }
  return styles[status] || 'bg-gray-400'
}

function AnimatedWorkflowIndicator({ status }: { status: string }) {
  const t = useT()
  const currentIdx = statusSteps.indexOf(status as typeof statusSteps[number])

  return (
    <div className="flex items-center gap-0">
      {statusSteps.map((step, idx) => {
        const isCompleted = idx < currentIdx
        const isCurrent = idx === currentIdx
        const isPending = idx > currentIdx

        return (
          <div key={step} className="flex items-center">
            <div className="flex flex-col items-center">
              <motion.div
                className={`w-3 h-3 rounded-full ${
                  isCompleted
                    ? 'bg-[#038387]'
                    : isCurrent
                      ? 'bg-amber-500'
                      : 'bg-gray-300 dark:bg-gray-600'
                }`}
                animate={isCurrent ? { scale: [1, 1.3, 1] } : {}}
                transition={isCurrent ? { duration: 2, repeat: Infinity, ease: 'easeInOut' } : {}}
              />
              <span className="text-[8px] text-muted-foreground mt-0.5 hidden lg:block max-w-[48px] text-center leading-tight">
                {t(statusKey(step))}
              </span>
            </div>
            {idx < statusSteps.length - 1 && (
              <div
                className={`h-0.5 w-4 md:w-6 ${
                  idx < currentIdx ? 'bg-[#038387]' : 'bg-gray-200 dark:bg-gray-700'
                }`}
              />
            )}
          </div>
        )
      })}
    </div>
  )
}

interface LabCsvRow {
  'Test ID': string
  'Patient Name': string
  'Test Name': string
  'Category': string
  'Status': string
  'Result': string
  'Date': string
}

interface KpiCard {
  labelKey: TranslationKey
  value: string
  icon: LucideIcon
  color: string
  bg: string
}

export function LaboratoryPage() {
  const { language, setCurrentPage, setSelectedPatientId } = useAppStore()
  const t = useT()
  const [activeTab, setActiveTab] = useState('all')
  const [searchQuery, setSearchQuery] = useState('')
  const [priorityFilter, setPriorityFilter] = useState('all')

  const { data: labOrders = [], isLoading, error } = useLabOrders()

  const handleDownloadReport = async (test: LabOrderDTO) => {
    try {
      await generateLabReportPdf(test)
      toast.success(t('laboratory.pdfGenerated'))
    } catch {
      toast.error(t('laboratory.pdfFailed'))
    }
  }

  const handlePrintReport = async (test: LabOrderDTO) => {
    await handleDownloadReport(test)
  }

  const filteredTests = labOrders.filter(t => {
    const matchesTab = activeTab === 'all' || t.status === activeTab
    const matchesPriority = priorityFilter === 'all' || t.priority === priorityFilter
    const matchesSearch = searchQuery === '' ||
      (t.patient?.name || '').toLowerCase().includes(searchQuery.toLowerCase()) ||
      t.order_number.toLowerCase().includes(searchQuery.toLowerCase()) ||
      t.uuid.toLowerCase().includes(searchQuery.toLowerCase())
    return matchesTab && matchesPriority && matchesSearch
  })

  const ordered = labOrders.filter(t => t.status === 'ordered').length
  const collected = labOrders.filter(t => t.status === 'collected').length
  const processing = labOrders.filter(t => t.status === 'processing').length
  const completed = labOrders.filter(t => t.status === 'completed' || t.status === 'verified').length
  const urgentCount = labOrders.filter(t => t.priority === 'stat' || t.priority === 'urgent').length

  // Average turnaround time (simulated)
  const avgTurnaroundHours = 4.2

  const kpiCards: KpiCard[] = [
    { labelKey: 'laboratory.kpi.totalOrders', value: fmtNumber(labOrders.length, language), icon: FlaskConical, color: 'text-[#038387]', bg: 'bg-[#038387]/10' },
    { labelKey: 'laboratory.kpi.pendingCollection', value: fmtNumber(ordered, language), icon: Clock, color: 'text-blue-600', bg: 'bg-blue-500/10' },
    { labelKey: 'status.processing', value: fmtNumber(processing, language), icon: Filter, color: 'text-amber-600', bg: 'bg-amber-500/10' },
    { labelKey: 'laboratory.kpi.completedToday', value: fmtNumber(completed, language), icon: CheckCircle2, color: 'text-emerald-600', bg: 'bg-emerald-500/10' },
    { labelKey: 'laboratory.kpi.urgentStat', value: fmtNumber(urgentCount, language), icon: AlertTriangle, color: 'text-rose-600', bg: 'bg-rose-500/10' },
    { labelKey: 'laboratory.kpi.avgTurnaround', value: `${fmtNumber(avgTurnaroundHours, language)}h`, icon: Timer, color: 'text-violet-600', bg: 'bg-violet-500/10' },
  ]

  const handleExportCSV = () => {
    const csvData = filteredTests.map(test => ({
      'Test ID': test.uuid,
      'Patient Name': test.patient?.name || '',
      'Test Name': test.order_number,
      'Category': test.items?.[0]?.lab_test?.category || 'General',
      'Priority': test.priority,
      'Status': test.status,
      'Date': test.ordered_at,
    }))
    exportToCSV(csvData, [
      { key: 'Test ID', label: t('laboratory.orderId') },
      { key: 'Patient Name', label: t('billing.patientName') },
      { key: 'Test Name', label: t('laboratory.orderNumber') },
      { key: 'Category', label: t('laboratory.category') },
      { key: 'Priority', label: t('laboratory.priority') },
      { key: 'Status', label: t('common.status') },
      { key: 'Date', label: t('laboratory.orderDate') },
    ], `lab-report-${new Date().toISOString().split('T')[0]}.csv`)
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-xl sm:text-2xl font-bold tracking-tight">{t('laboratory.title')}</h1>
          <p className="text-muted-foreground text-sm mt-1">{t('laboratory.subtitle')}</p>
        </div>
        <div className="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
          <Button variant="outline" size="sm" onClick={handleExportCSV}>
            <Download className="w-4 h-4 me-2" />
            {t('laboratory.exportCsv')}
          </Button>
          <Button className="bg-[#038387] hover:bg-[#038387]/90 text-white">
            <Plus className="w-4 h-4 me-2" />
            {t('laboratory.newOrder')}
          </Button>
        </div>
      </div>

      {/* KPI Cards */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
        {kpiCards.map((kpi, i) => {
          const Icon = kpi.icon
          return (
            <motion.div key={kpi.labelKey} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.05 }}>
              <Card className="medical-card">
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div>
                      <p className="text-xs text-muted-foreground">{t(kpi.labelKey)}</p>
                      <p className="text-3xl font-extrabold mt-1">{kpi.value}</p>
                    </div>
                    <div className={`w-12 h-12 rounded-2xl ${kpi.bg} flex items-center justify-center shadow-sm`}>
                      <Icon className={`w-6 h-6 ${kpi.color}`} />
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* Status Progress */}
      <Card>
        <CardContent className="p-4">
          <div className="flex items-center gap-4">
            <span className="text-xs font-medium text-muted-foreground whitespace-nowrap">{t('laboratory.orderProgress')}</span>
            <div className="flex-1 flex h-3 rounded-full overflow-hidden bg-muted">
              {ordered > 0 && <div className="bg-blue-500" style={{ width: `${(ordered / (labOrders.length || 1)) * 100}%` }} />}
              {collected > 0 && <div className="bg-cyan-500" style={{ width: `${(collected / (labOrders.length || 1)) * 100}%` }} />}
              {processing > 0 && <div className="bg-amber-500" style={{ width: `${(processing / (labOrders.length || 1)) * 100}%` }} />}
              {completed > 0 && <div className="bg-emerald-500" style={{ width: `${(completed / (labOrders.length || 1)) * 100}%` }} />}
            </div>
            <span className="text-xs text-muted-foreground">{fmtNumber(completed, language)}/{fmtNumber(labOrders.length, language)} {t('laboratory.done')}</span>
          </div>
        </CardContent>
      </Card>

      {/* Filters */}
      <div className="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
        <div className="flex items-center gap-2 flex-wrap">
          {statusTabs.map(tab => (
            <Button
              key={tab.key}
              variant={activeTab === tab.key ? 'default' : 'outline'}
              size="sm"
              className={`h-8 text-xs ${activeTab === tab.key ? 'bg-[#038387] hover:bg-[#038387]/90' : ''}`}
              onClick={() => setActiveTab(tab.key)}
            >
              {t(tab.labelKey)}
              {tab.key !== 'all' && (
                <span className="ms-1 opacity-70">
                  ({fmtNumber(labOrders.filter(x => x.status === tab.key).length, language)})
                </span>
              )}
            </Button>
          ))}
        </div>
        <div className="flex items-center gap-2 w-full sm:w-auto">
          <Select value={priorityFilter} onValueChange={setPriorityFilter}>
            <SelectTrigger className="w-full sm:w-[140px] h-9 text-xs">
              <Filter className="me-2 h-3.5 w-3.5" />
              <SelectValue placeholder={t('laboratory.priority')} />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">{t('laboratory.allPriorities')}</SelectItem>
              <SelectItem value="routine">{t('status.routine')}</SelectItem>
              <SelectItem value="urgent">{t('status.urgent')}</SelectItem>
              <SelectItem value="stat">STAT</SelectItem>
            </SelectContent>
          </Select>
          <div className="relative flex-1 sm:flex-none sm:w-56">
            <Search className="absolute start-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
            <Input
              placeholder={t('laboratory.searchPlaceholder')}
              className="ps-10 h-9 text-sm"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
            />
          </div>
        </div>
      </div>

      {/* Test List */}
      <div className="space-y-3">
        {filteredTests.map((test, index) => (
          <motion.div
            key={test.uuid}
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: index * 0.03 }}
          >
            <Card className="medical-card">
              <CardContent className="p-4">
                <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4">
                  <div className="flex items-start gap-3 flex-1 min-w-0 cursor-pointer" onClick={() => { if (test.patient?.uuid) { setSelectedPatientId(test.patient.uuid); setCurrentPage('patient-detail') } }}>
                    <div className={`w-2 h-full min-h-[60px] rounded-full ${getStatusColor(test.status)} shrink-0`} />
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center gap-2 flex-wrap">
                        <h3 className="text-sm font-semibold">{test.order_number}</h3>
                        <Badge variant="outline" className={`text-[10px] px-1.5 py-0 ${getPriorityBadge(test.priority)}`}>
                          {test.priority.toUpperCase()}
                        </Badge>
                        <Badge className="text-[10px] bg-muted text-muted-foreground">{test.items?.[0]?.lab_test?.category || 'General'}</Badge>
                      </div>
                      <p className="text-xs text-muted-foreground mt-1">{test.patient?.name || t('laboratory.patient')}</p>
                      <p className="text-[10px] text-muted-foreground mt-0.5">{test.uuid} · {fmtDateTime(test.ordered_at, language)}</p>
                    </div>
                  </div>
                  <div className="flex flex-col items-end gap-2 shrink-0">
                    <Badge variant="secondary" className="text-[10px]">
                      {t(statusKey(test.status))}
                    </Badge>
                  </div>
                </div>

                {/* Animated Workflow Indicator */}
                <div className="mt-3 pt-3 border-t border-border/50">
                  <AnimatedWorkflowIndicator status={test.status} />
                </div>

                {/* Action Column */}
                <div className="mt-3 pt-2 flex items-center gap-2 border-t border-border/50">
                  <Button variant="ghost" size="sm" className="h-7 text-xs">
                    <Eye className="w-3 h-3 me-1" />
                    {t('laboratory.viewResults')}
                  </Button>
                  {(test.status === 'completed') && (
                    <Button variant="ghost" size="sm" className="h-7 text-xs text-[#038387] hover:text-[#038387]">
                      <CheckCheck className="w-3 h-3 me-1" />
                      {t('laboratory.approve')}
                    </Button>
                  )}
                  {test.status === 'approved' && (
                    <>
                      <Button variant="ghost" size="sm" className="h-7 text-xs text-[#038387] hover:text-[#038387]">
                        <Send className="w-3 h-3 me-1" />
                        {t('laboratory.sendToDoctor')}
                      </Button>
                      <div className="ms-auto flex items-center gap-1">
                        <Button variant="ghost" size="sm" className="h-7 text-xs text-muted-foreground hover:text-foreground"
                          onClick={() => handlePrintReport(test)}>
                          <Printer className="w-3 h-3 me-1" />
                          {t('common.print')}
                        </Button>
                        <Button variant="ghost" size="sm" className="h-7 text-xs text-muted-foreground hover:text-foreground"
                          onClick={() => handleDownloadReport(test)}>
                          <FileDown className="w-3 h-3 me-1" />
                          PDF
                        </Button>
                      </div>
                    </>
                  )}
                </div>
              </CardContent>
            </Card>
          </motion.div>
        ))}

        {filteredTests.length === 0 && (
          <Card>
            <CardContent className="p-8 text-center">
              <FlaskConical className="w-12 h-12 text-muted-foreground/30 mx-auto mb-3" />
              <p className="text-sm text-muted-foreground">{t('laboratory.noResults')}</p>
            </CardContent>
          </Card>
        )}
      </div>
    </div>
  )
}
