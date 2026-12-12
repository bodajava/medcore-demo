'use client'

import { useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import { useT, fmtCurrency, fmtNumber, fmtDate, fmtDateTime, type TranslationKey } from '@/lib/i18n'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Progress } from '@/components/ui/progress'
import {
  DollarSign, CreditCard, Clock, AlertTriangle, CheckCircle2,
  Search, Plus, Download, Eye, Printer, TrendingUp, Shield, CalendarDays, Percent,
  Bell, ArrowUpRight, ArrowDownRight, BarChart3, FileText, ClipboardList, type LucideIcon
} from 'lucide-react'
import { BarChart, Bar, XAxis, YAxis, Tooltip, ResponsiveContainer, Cell } from 'recharts'
import { useInvoices } from '@/hooks/use-financial-clinical-api'
import type { Invoice as InvoiceDTO } from '@/lib/contracts/financial-clinical'
import { exportToCSV } from '@/lib/csv-export'
import { generateInvoicePdf } from '@/lib/pdf-utils'
import { toast } from 'sonner'

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'paid': return 'status.paid'
    case 'pending': return 'status.pending'
    case 'overdue': return 'status.overdue'
    case 'partial': return 'status.partial'
    case 'cancelled': return 'status.cancelled'
    default: return `status.${raw}` as TranslationKey
  }
}

function getStatusBadge(status: string) {
  const styles: Record<string, string> = {
    paid: 'bg-emerald-500/10 text-emerald-600',
    pending: 'bg-amber-500/10 text-amber-600',
    overdue: 'bg-rose-500/10 text-rose-600',
    partial: 'bg-blue-500/10 text-blue-600',
    cancelled: 'bg-gray-500/10 text-gray-600',
  }
  return styles[status] || styles.pending
}

interface PaymentMethodConfig {
  labelKey: TranslationKey
  color: string
}

const defaultPaymentMethodConfig: PaymentMethodConfig = {
  labelKey: 'billing.paymentMethod.cash',
  color: 'bg-emerald-500/10 text-emerald-600 border-emerald-200',
}

const paymentMethodConfig: Record<string, PaymentMethodConfig> = {
  cash: defaultPaymentMethodConfig,
  card: { labelKey: 'billing.paymentMethod.card', color: 'bg-violet-500/10 text-violet-600 border-violet-200' },
  insurance: { labelKey: 'billing.paymentMethod.insurance', color: 'bg-[#038387]/10 text-[#038387] border-[#038387]/30' },
  installment: { labelKey: 'billing.paymentMethod.installment', color: 'bg-amber-500/10 text-amber-600 border-amber-200' },
}

function getPaymentMethodBadge(method: string, t: (key: TranslationKey) => string) {
  const selectedConfig = paymentMethodConfig[method] ?? defaultPaymentMethodConfig
  return (
    <Badge variant="outline" className={`text-[10px] ${selectedConfig.color}`}>
      {t(selectedConfig.labelKey)}
    </Badge>
  )
}

// Payment trend data for last 4 weeks (mock)
const paymentTrendData = [
  { week: 'W1', amount: 4200 },
  { week: 'W2', amount: 5800 },
  { week: 'W3', amount: 3900 },
  { week: 'W4', amount: 7100 },
]

const containerVariants = {
  hidden: { opacity: 0 },
  visible: {
    opacity: 1,
    transition: {
      staggerChildren: 0.08,
    },
  },
}

const itemVariants = {
  hidden: { opacity: 0, y: 20 },
  visible: { opacity: 1, y: 0, transition: { duration: 0.4, ease: 'easeOut' as const } },
}

interface BillingCsvRow {
  'Invoice': string
  'Patient': string
  'Amount': number
  'Paid': number
  'Status': string
  'Payment Method': string
  'Date': string
}

interface KpiCard {
  labelKey: TranslationKey
  value: string
  icon: LucideIcon
  color: string
  bg: string
  change: string
  changeType: 'up' | 'down'
}

export function BillingPage() {
  const { language, setCurrentPage, setSelectedPatientId, openInvoiceDialog } = useAppStore()
  const t = useT()
  const [searchQuery, setSearchQuery] = useState('')
  const [activeFilter, setActiveFilter] = useState('all')

  const { data: invoices = [], isLoading, error } = useInvoices()

  const filteredInvoices = invoices.filter(inv => {
    const matchesFilter = activeFilter === 'all' || inv.status === activeFilter
    const matchesSearch = searchQuery === '' ||
      (inv.patient?.name || '').toLowerCase().includes(searchQuery.toLowerCase()) ||
      inv.invoice_number.toLowerCase().includes(searchQuery.toLowerCase()) ||
      inv.uuid.toLowerCase().includes(searchQuery.toLowerCase())
    return matchesFilter && matchesSearch
  })

  const totalRevenue = invoices.reduce((s, i) => s + Number(i.total_amount || 0), 0)
  const totalPaid = invoices.reduce((s, i) => s + Number(i.paid_amount || 0), 0)
  const totalPending = invoices.filter(i => i.status === 'pending').reduce((s, i) => s + Number(i.balance_amount || 0), 0)
  const totalOverdue = invoices.filter(i => i.status === 'overdue').reduce((s, i) => s + Number(i.balance_amount || 0), 0)
  const paidThisMonth = invoices.filter(i => i.status === 'paid').reduce((s, i) => s + Number(i.paid_amount || 0), 0)
  const collectionRate = totalRevenue > 0 ? ((totalPaid / totalRevenue) * 100).toFixed(1) : '0'
  const overdueCount = invoices.filter(i => i.status === 'overdue').length

  const handleExport = () => {
    const csvData = filteredInvoices.map(inv => ({
      'Invoice': inv.invoice_number,
      'Patient': inv.patient?.name || '',
      'Amount': inv.total_amount,
      'Paid': inv.paid_amount,
      'Status': inv.status,
      'Payment Method': 'cash',
      'Date': inv.created_at || '',
    }))
    exportToCSV(csvData, [
      { key: 'Invoice', label: t('billing.invoiceNumber') },
      { key: 'Patient', label: t('billing.patientName') },
      { key: 'Amount', label: t('common.amount') },
      { key: 'Paid', label: t('status.paid') },
      { key: 'Status', label: t('common.status') },
      { key: 'Payment Method', label: t('billing.paymentMethod') },
      { key: 'Date', label: t('common.date') },
    ], 'billing-invoices')
    toast.success(t('billing.exportSuccess'))
  }

  const handleSendReminder = (invId: string, patientName: string) => {
    toast.success(t('billing.reminderSent', { patientName }))
  }

  const handlePrintInvoice = async (inv: InvoiceDTO) => {
    try {
      await generateInvoicePdf(inv)
      toast.success(t('billing.pdfGenerated'))
    } catch {
      toast.error(t('billing.pdfFailed'))
    }
  }

  // KPI summary cards data
  const kpiCards: KpiCard[] = [
    {
      labelKey: 'billing.totalRevenue',
      value: fmtCurrency(totalRevenue, language, 'USD'),
      icon: TrendingUp,
      color: 'text-[#038387]',
      bg: 'bg-[#038387]/10',
      change: '+12.5%',
      changeType: 'up',
    },
    {
      labelKey: 'billing.pendingInvoices',
      value: fmtCurrency(totalPending, language, 'USD'),
      icon: Clock,
      color: 'text-amber-600',
      bg: 'bg-amber-500/10',
      change: '+3',
      changeType: 'down',
    },
    {
      labelKey: 'billing.paidThisMonth',
      value: fmtCurrency(paidThisMonth, language, 'USD'),
      icon: CheckCircle2,
      color: 'text-emerald-600',
      bg: 'bg-emerald-500/10',
      change: '+8.2%',
      changeType: 'up',
    },
    {
      labelKey: 'billing.overdueAmount',
      value: fmtCurrency(totalOverdue, language, 'USD'),
      icon: AlertTriangle,
      color: 'text-rose-600',
      bg: 'bg-rose-500/10',
      change: '-2.1%',
      changeType: 'up',
    },
  ]

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-xl sm:text-2xl md:text-3xl font-extrabold tracking-tight">{t('billing.title')}</h1>
          <p className="text-muted-foreground text-sm mt-1">{t('billing.subtitle')}</p>
        </div>
        <div className="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
          <Button variant="outline" size="sm" onClick={handleExport}>
            <Download className="w-4 h-4 me-2" />
            {t('billing.exportCsv')}
          </Button>
          <Button
            className="bg-[#038387] hover:bg-[#038387]/90 text-white"
            size="sm"
            onClick={openInvoiceDialog}
          >
            <Plus className="w-4 h-4 me-2" />
            {t('billing.createInvoice')}
          </Button>
        </div>
      </div>

      {/* KPI Summary Cards - Enhanced with change percentages */}
      <motion.div
        className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4"
        variants={containerVariants}
        initial="hidden"
        animate="visible"
      >
        {kpiCards.map((kpi) => {
          const Icon = kpi.icon
          const isPositiveChange = kpi.changeType === 'up'
          return (
            <motion.div key={kpi.labelKey} variants={itemVariants}>
              <Card className="medical-card kpi-card">
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div className="flex-1">
                      <p className="text-xs text-muted-foreground">{t(kpi.labelKey)}</p>
                      <p className="text-xl font-bold mt-1 tabular-nums">{kpi.value}</p>
                      <div className={`flex items-center gap-0.5 mt-1.5 text-[11px] font-medium ${isPositiveChange ? 'text-emerald-600' : 'text-rose-600'}`}>
                        {isPositiveChange ? (
                          <ArrowUpRight className="w-3 h-3" />
                        ) : (
                          <ArrowDownRight className="w-3 h-3" />
                        )}
                        <span>{kpi.change}</span>
                        <span className="text-muted-foreground font-normal">{t('billing.vsLastWeek')}</span>
                      </div>
                    </div>
                    <div className={`w-11 h-11 rounded-xl ${kpi.bg} flex items-center justify-center shrink-0`}>
                      <Icon className={`w-5 h-5 ${kpi.color}`} />
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </motion.div>

      {/* Payment Trend Chart + Quick Actions Row */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Payment Trend Mini Bar Chart */}
        <motion.div
          className="lg:col-span-2"
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.35, duration: 0.4 }}
        >
          <Card className="medical-card">
            <CardHeader className="pb-2">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <BarChart3 className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm">{t('billing.paymentTrend')}</CardTitle>
                    <CardDescription className="text-xs">{t('billing.last4Weeks')}</CardDescription>
                  </div>
                </div>
                <Badge variant="secondary" className="text-[10px] bg-emerald-500/10 text-emerald-600">
                  {t('billing.upward')}
                </Badge>
              </div>
            </CardHeader>
            <CardContent className="pt-0">
              <div className="h-40">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={paymentTrendData} barCategoryGap="30%">
                    <XAxis
                      dataKey="week"
                      axisLine={false}
                      tickLine={false}
                      tick={{ fontSize: 11, fill: 'oklch(0.5 0.01 200)' }}
                    />
                    <YAxis hide />
                    <Tooltip
                      contentStyle={{
                        backgroundColor: 'oklch(1 0 0 / 0.95)',
                        border: '1px solid oklch(0.91 0.005 180)',
                        borderRadius: '8px',
                        fontSize: '12px',
                        boxShadow: '0 4px 12px oklch(0 0 0 / 0.08)',
                      }}
                      formatter={(value: number) => [fmtCurrency(value, language, 'USD'), t('common.amount')]}
                    />
                    <Bar dataKey="amount" radius={[6, 6, 0, 0]}>
                      {paymentTrendData.map((entry, index) => (
                        <Cell
                          key={`cell-${index}`}
                          fill={index === 3 ? '#038387' : 'oklch(0.495 0.09 195 / 0.3)'}
                        />
                      ))}
                    </Bar>
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </CardContent>
          </Card>
        </motion.div>

        {/* Quick Actions */}
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.4, duration: 0.4 }}
        >
          <Card className="medical-card h-full">
            <CardHeader className="pb-2">
              <CardTitle className="text-sm">{t('billing.quickActions')}</CardTitle>
              <CardDescription className="text-xs">{t('billing.commonActions')}</CardDescription>
            </CardHeader>
            <CardContent className="space-y-2.5">
              <Button
                className="w-full justify-start gap-3 bg-[#038387] hover:bg-[#038387]/90 text-white h-11 btn-hover-glow"
                onClick={openInvoiceDialog}
              >
                <div className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                  <FileText className="w-4 h-4" />
                </div>
                <div className="text-start">
                  <p className="text-sm font-semibold">{t('billing.newInvoice')}</p>
                  <p className="text-[10px] opacity-80">{t('billing.newInvoiceDesc')}</p>
                </div>
              </Button>
              <Button
                variant="outline"
                className="w-full justify-start gap-3 h-11 hover:border-[#038387]/40 hover:bg-[#038387]/5"
              >
                <div className="w-8 h-8 rounded-lg bg-emerald-500/10 flex items-center justify-center">
                  <CreditCard className="w-4 h-4 text-emerald-600" />
                </div>
                <div className="text-start">
                  <p className="text-sm font-semibold">{t('billing.recordPayment')}</p>
                  <p className="text-[10px] text-muted-foreground">{t('billing.recordPaymentDesc')}</p>
                </div>
              </Button>
              <Button
                variant="outline"
                className="w-full justify-start gap-3 h-11 hover:border-[#038387]/40 hover:bg-[#038387]/5"
                onClick={handleExport}
              >
                <div className="w-8 h-8 rounded-lg bg-violet-500/10 flex items-center justify-center">
                  <ClipboardList className="w-4 h-4 text-violet-600" />
                </div>
                <div className="text-start">
                  <p className="text-sm font-semibold">{t('billing.exportReport')}</p>
                  <p className="text-[10px] text-muted-foreground">{t('billing.exportReportDesc')}</p>
                </div>
              </Button>
            </CardContent>
          </Card>
        </motion.div>
      </div>

      {/* Collection Summary */}
      <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.45 }}>
        <Card className="bg-gradient-to-r from-[#038387]/5 to-transparent border-[#038387]/20">
          <CardContent className="p-4">
            <div className="flex items-center gap-3 mb-3">
              <div className="w-11 h-11 rounded-xl bg-[#038387]/10 flex items-center justify-center shadow-sm">
                <Percent className="w-5 h-5 text-[#038387]" />
              </div>
              <div>
                <p className="text-sm font-semibold">{t('billing.collectionSummary')}</p>
                <p className="text-xs text-muted-foreground">{t('billing.collectionSummaryDesc')}</p>
              </div>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.collectionRate')}</p>
                <p className="text-2xl font-bold text-[#038387] mt-1">{fmtNumber(parseFloat(collectionRate), language, { maximumFractionDigits: 1 })}%</p>
                <Progress value={parseFloat(collectionRate)} className="h-1.5 mt-2" />
              </div>
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.amountCollected')}</p>
                <p className="text-2xl font-bold text-emerald-600 mt-1">{fmtCurrency(totalPaid, language, 'USD')}</p>
              </div>
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.totalDue')}</p>
                <p className="text-2xl font-bold text-amber-600 mt-1">{fmtCurrency(totalRevenue - totalPaid, language, 'USD')}</p>
              </div>
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.overdueTotal')}</p>
                <p className="text-2xl font-bold text-rose-600 mt-1">{fmtCurrency(totalOverdue, language, 'USD')}</p>
                <p className="text-[10px] text-rose-500 mt-1">
                  {t('billing.overdueInvoiceCount', { n: fmtNumber(overdueCount, language) })}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </motion.div>

      {/* Status Filter Tabs with Animated Underline */}
      {/* Search & Filters */}
      <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }}>
        <div className="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
          <div className="relative flex-1">
            <Search className="w-4 h-4 absolute start-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
            <Input
              placeholder={t('billing.searchPlaceholder')}
              value={searchQuery}
              onChange={e => setSearchQuery(e.target.value)}
              className="ps-9 h-9"
            />
          </div>
          <div className="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0">
            <Button
              variant={activeFilter === 'all' ? 'default' : 'outline'}
              size="sm"
              onClick={() => setActiveFilter('all')}
              className={activeFilter === 'all' ? 'bg-[#038387] hover:bg-[#038387]/90' : ''}
            >
              {t('common.all')}
            </Button>
            <Button
              variant={activeFilter === 'paid' ? 'default' : 'outline'}
              size="sm"
              onClick={() => setActiveFilter('paid')}
              className={activeFilter === 'paid' ? 'bg-emerald-600 hover:bg-emerald-700' : ''}
            >
              {t(statusKey('paid'))}
            </Button>
            <Button
              variant={activeFilter === 'pending' ? 'default' : 'outline'}
              size="sm"
              onClick={() => setActiveFilter('pending')}
              className={activeFilter === 'pending' ? 'bg-amber-600 hover:bg-amber-700' : ''}
            >
              {t(statusKey('pending'))}
            </Button>
            <Button
              variant={activeFilter === 'overdue' ? 'default' : 'outline'}
              size="sm"
              onClick={() => setActiveFilter('overdue')}
              className={activeFilter === 'overdue' ? 'bg-rose-600 hover:bg-rose-700' : ''}
            >
              {t(statusKey('overdue'))}
            </Button>
          </div>
        </div>
      </motion.div>

      {/* Invoice List - Enhanced with hover effects */}
      <div className="space-y-3">
        <AnimatePresence mode="popLayout">
          {filteredInvoices.map((inv, index) => {
            const balance = Number(inv.balance_amount || 0)
            const isOverdue = inv.status === 'overdue'
            const dueDate = new Date(inv.created_at || Date.now())
            dueDate.setDate(dueDate.getDate() + 30)
            return (
              <motion.div
                key={inv.uuid}
                layout
                initial={{ opacity: 0, y: 10 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -10, transition: { duration: 0.2 } }}
                transition={{ delay: index * 0.03, duration: 0.3 }}
              >
                <Card className={`medical-card cursor-pointer hover-elevate ${isOverdue ? 'border-rose-200 dark:border-rose-800/50' : ''}`}
                  onClick={() => { if (inv.patient?.uuid) { setSelectedPatientId(inv.patient.uuid); setCurrentPage('patient-detail') } }}>
                  <CardContent className="p-4">
                    <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4">
                      <div className="flex items-start gap-3 flex-1 min-w-0">
                        <div className="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-amber-500/10">
                          <DollarSign className="w-5 h-5 text-amber-600" />
                        </div>
                        <div className="flex-1 min-w-0">
                          <div className="flex items-center gap-2 flex-wrap">
                            <h3 className="text-sm font-semibold">{inv.invoice_number}</h3>
                            <Badge className={`text-[10px] ${getStatusBadge(inv.status)} ${isOverdue ? 'badge-critical' : 'badge-animate'}`}>
                              {t(statusKey(inv.status))}
                            </Badge>
                          </div>
                          <p className="text-xs text-muted-foreground mt-0.5">{inv.patient?.name || t('billing.patient')} · {fmtDateTime(inv.created_at, language)}</p>

                          {/* Payment method badge + due date */}
                          <div className="flex items-center gap-2 mt-1.5 flex-wrap">
                            {getPaymentMethodBadge('cash', t)}
                            <span className="flex items-center gap-1 text-[10px] text-muted-foreground">
                              <CalendarDays className="w-3 h-3" />
                              {t('billing.due')}: {fmtDate(dueDate, language)}
                            </span>
                          </div>
                        </div>
                      </div>
                      <div className="text-end shrink-0">
                        <p className="text-lg font-bold tabular-nums">{fmtCurrency(Number(inv.total_amount), language, 'USD')}</p>
                        {balance > 0 && (
                          <p className={`text-xs font-medium ${isOverdue ? 'text-rose-600' : 'text-amber-600'}`}>
                            {t('billing.balance')}: {fmtCurrency(balance, language, 'USD')}
                          </p>
                        )}
                        {inv.status === 'paid' && (
                          <p className="text-xs text-emerald-600 font-medium">
                            <CheckCircle2 className="w-3 h-3 inline me-0.5" />
                            {t('billing.fullyPaid')}
                          </p>
                        )}
                        {inv.status === 'partial' && (
                          <div className="mt-1">
                            <Progress value={(Number(inv.paid_amount) / (Number(inv.total_amount) || 1)) * 100} className="h-1.5 w-16" />
                            <p className="text-[10px] text-muted-foreground mt-0.5">
                              {t('billing.percentPaid', { percent: fmtNumber((Number(inv.paid_amount) / (Number(inv.total_amount) || 1)) * 100, language, { maximumFractionDigits: 0 }) })}
                            </p>
                          </div>
                        )}
                      </div>
                    </div>

                    {/* Items preview */}
                    <div className="mt-3 pt-3 border-t border-border/50">
                      <div className="flex flex-wrap gap-1.5">
                        {(inv.items || []).slice(0, 3).map((item, i) => (
                          <span key={i} className="text-[10px] px-2 py-0.5 rounded-full bg-muted text-muted-foreground">
                            {item.description} ×{item.quantity} = {fmtCurrency(Number(item.total_amount || 0), language, 'USD')}
                          </span>
                        ))}
                        {(inv.items || []).length > 3 && (
                          <span className="text-[10px] px-2 py-0.5 rounded-full bg-muted text-muted-foreground">
                            {t('billing.moreItems', { n: fmtNumber((inv.items || []).length - 3, language) })}
                          </span>
                        )}
                      </div>
                    </div>

                    {/* Actions */}
                    <div className="mt-3 pt-2 flex items-center gap-2 border-t border-border/50">
                      <Button variant="ghost" size="sm" className="h-7 text-xs">
                        <Eye className="w-3 h-3 me-1" />
                        {t('common.view')}
                      </Button>
                      <Button variant="ghost" size="sm" className="h-7 text-xs"
                        onClick={(e) => { e.stopPropagation(); handlePrintInvoice(inv) }}>
                        <Printer className="w-3 h-3 me-1" />
                        {t('common.print')}
                      </Button>
                      {isOverdue && (
                        <Button variant="ghost" size="sm" className="h-7 text-xs text-rose-600 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/30"
                          onClick={(e) => { e.stopPropagation(); handleSendReminder(inv.uuid, inv.patient?.name || t('billing.patient')) }}>
                          <Bell className="w-3 h-3 me-1" />
                          {t('billing.sendReminder')}
                        </Button>
                      )}
                      {balance > 0 && (
                        <Button size="sm" className="h-7 text-xs ms-auto bg-[#038387] hover:bg-[#038387]/90 text-white">
                          <CreditCard className="w-3 h-3 me-1" />
                          {t('billing.recordPayment')}
                        </Button>
                      )}
                    </div>
                  </CardContent>
                </Card>
              </motion.div>
            )
          })}
        </AnimatePresence>
      </div>

      {/* Bottom Summary */}
      <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.6 }}>
        <Card className="bg-muted/30">
          <CardContent className="p-4">
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 text-center">
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.totalAmount')}</p>
                <p className="text-lg font-bold mt-1 tabular-nums">{fmtCurrency(totalRevenue, language, 'USD')}</p>
              </div>
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.collected')}</p>
                <p className="text-lg font-bold text-emerald-600 mt-1 tabular-nums">{fmtCurrency(totalPaid, language, 'USD')}</p>
              </div>
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.outstanding')}</p>
                <p className="text-lg font-bold text-amber-600 mt-1 tabular-nums">{fmtCurrency(totalRevenue - totalPaid, language, 'USD')}</p>
              </div>
              <div>
                <p className="text-xs text-muted-foreground">{t('billing.collectionRate')}</p>
                <p className="text-lg font-bold text-[#038387] mt-1 tabular-nums">{fmtNumber(parseFloat(collectionRate), language, { maximumFractionDigits: 1 })}%</p>
              </div>
            </div>
          </CardContent>
        </Card>
      </motion.div>
    </div>
  )
}
