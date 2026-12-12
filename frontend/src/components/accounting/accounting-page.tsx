'use client'

import { useAppStore } from '@/store/app-store'
import {
  useT, fmtNumber, fmtCurrency, fmtDate, fmtMonthShort,
  type TranslationKey, type Language
} from '@/lib/i18n'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { ScrollArea } from '@/components/ui/scroll-area'
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs'
import {
  DollarSign, TrendingUp, TrendingDown, ArrowUpRight, ArrowDownRight,
  Wallet, CreditCard, Receipt, Plus, Download,
  BookOpen, Landmark, CircleDollarSign, ArrowRightLeft, BarChart3, PieChart as PieChartIcon,
  AlertTriangle, ClipboardList, FileSpreadsheet, Banknote, RefreshCcw, FileBadge,
  type LucideIcon
} from 'lucide-react'
import {
  AreaChart, Area, Bar, XAxis, YAxis, CartesianGrid, Tooltip,
  ResponsiveContainer, PieChart, Pie, Cell, Legend, ComposedChart, ReferenceLine
} from 'recharts'
import { useAccounts, useJournalEntries } from '@/hooks/use-financial-clinical-api'
import { motion } from 'framer-motion'
import { useState, useMemo } from 'react'

function DemoBadge({ t }: { t: (key: TranslationKey) => string }) {
  return (
    <Badge variant="secondary" className="text-[10px] px-1.5 py-0">
      {t('accounting.demoBadge')}
    </Badge>
  )
}

// ───────────────────────────────────────
// Existing Data
// ───────────────────────────────────────
const monthlyFinancials = [
  { month: 'Jan', revenue: 185000, expenses: 98000, profit: 87000, receivable: 45000, payable: 22000 },
  { month: 'Feb', revenue: 192000, expenses: 102000, profit: 90000, receivable: 48000, payable: 24000 },
  { month: 'Mar', revenue: 178000, expenses: 95000, profit: 83000, receivable: 42000, payable: 20000 },
  { month: 'Apr', revenue: 205000, expenses: 108000, profit: 97000, receivable: 52000, payable: 26000 },
  { month: 'May', revenue: 215000, expenses: 112000, profit: 103000, receivable: 55000, payable: 28000 },
  { month: 'Jun', revenue: 198000, expenses: 105000, profit: 93000, receivable: 50000, payable: 25000 },
  { month: 'Jul', revenue: 225000, expenses: 115000, profit: 110000, receivable: 58000, payable: 30000 },
  { month: 'Aug', revenue: 218000, expenses: 110000, profit: 108000, receivable: 56000, payable: 29000 },
  { month: 'Sep', revenue: 235000, expenses: 120000, profit: 115000, receivable: 62000, payable: 32000 },
  { month: 'Oct', revenue: 242000, expenses: 118000, profit: 124000, receivable: 64000, payable: 31000 },
  { month: 'Nov', revenue: 255000, expenses: 125000, profit: 130000, receivable: 68000, payable: 33000 },
  { month: 'Dec', revenue: 268000, expenses: 130000, profit: 138000, receivable: 72000, payable: 35000 },
]

const recentTransactions = [
  { id: 1, date: '2026-12-12', description: 'Service payment - Hannah Caldwell', type: 'income', amount: 395, method: 'Insurance', status: 'completed' },
  { id: 2, date: '2026-12-11', description: 'Pharmacy purchase - Heartland Pharma', type: 'expense', amount: 12600, method: 'Bank Transfer', status: 'completed' },
  { id: 3, date: '2026-12-11', description: 'ERA remittance - Midwest Shield Health', type: 'income', amount: 690, method: 'Insurance', status: 'completed' },
  { id: 4, date: '2026-12-10', description: 'OR Suite 1 HEPA calibration', type: 'expense', amount: 1450, method: 'Bank Transfer', status: 'pending' },
  { id: 5, date: '2026-12-10', description: 'Lab reagents - Midwest Diagnostics Group', type: 'expense', amount: 4620, method: 'Bank Transfer', status: 'completed' },
  { id: 6, date: '2026-12-10', description: 'Orthopedic co-payment - Elena Morales', type: 'income', amount: 500, method: 'Card', status: 'completed' },
  { id: 7, date: '2026-12-09', description: 'Lincoln Park clinic lease payment', type: 'expense', amount: 16500, method: 'Bank Transfer', status: 'completed' },
  { id: 8, date: '2026-12-08', description: 'Insurance claim - Great Lakes Care HMO', type: 'income', amount: 2300, method: 'Insurance', status: 'pending' },
]

// ───────────────────────────────────────
// New Data: Cash Flow Statement
// ───────────────────────────────────────
interface CashFlowItem {
  labelKey: TranslationKey
  amount: number
  icon: string
}

const cashFlowData = {
  openingBalance: 328500,
  inflows: [
    { labelKey: 'accounting.cat.patientServices', amount: 185000, icon: 'services' },
    { labelKey: 'accounting.cat.insuranceClaims', amount: 95000, icon: 'insurance' },
    { labelKey: 'accounting.cat.pharmacySales', amount: 42000, icon: 'pharmacy' },
    { labelKey: 'accounting.cat.labProcedures', amount: 38000, icon: 'lab' },
  ] as CashFlowItem[],
  outflows: [
    { labelKey: 'accounting.cat.staffSalaries', amount: 180000, icon: 'staff' },
    { labelKey: 'accounting.cat.medicalSupplies', amount: 45000, icon: 'supplies' },
    { labelKey: 'accounting.cat.utilitiesRent', amount: 28000, icon: 'utilities' },
    { labelKey: 'accounting.cat.equipmentMaintenance', amount: 18500, icon: 'equipment' },
  ] as CashFlowItem[],
}

// ───────────────────────────────────────
// New Data: Budget vs Actual
// ───────────────────────────────────────
interface BudgetDept {
  id: number
  labelKey: TranslationKey
  budget: number
  actual: number
  icon: string
}

const budgetVsActual = [
  { id: 1, labelKey: 'dashboard.dept.emergency', budget: 95000, actual: 87200, icon: '🚨' },
  { id: 2, labelKey: 'dashboard.dept.cardiology', budget: 78000, actual: 82400, icon: '❤️' },
  { id: 3, labelKey: 'dashboard.dept.orthopedics', budget: 62000, actual: 58900, icon: '🦴' },
  { id: 4, labelKey: 'dashboard.dept.pediatrics', budget: 55000, actual: 49800, icon: '👶' },
  { id: 5, labelKey: 'accounting.dept.laboratory', budget: 48000, actual: 52300, icon: '🔬' },
  { id: 6, labelKey: 'accounting.dept.pharmacy', budget: 42000, actual: 38500, icon: '💊' },
] as BudgetDept[]

// ───────────────────────────────────────
// New Data: Revenue Breakdown
// ───────────────────────────────────────
interface RevenueSegment {
  labelKey: TranslationKey
  name: string
  value: number
  color: string
}

const revenueBreakdown = [
  { labelKey: 'accounting.src.consultationFees', name: 'Consultation Fees', value: 185000, color: '#038387' },
  { labelKey: 'accounting.src.labTests', name: 'Lab Tests', value: 98000, color: '#0EA5A9' },
  { labelKey: 'accounting.src.pharmacy', name: 'Pharmacy', value: 72000, color: '#14B8A6' },
  { labelKey: 'accounting.src.procedures', name: 'Procedures', value: 64000, color: '#F97316' },
  { labelKey: 'accounting.cat.insuranceClaims', name: 'Insurance Claims', value: 95000, color: '#10B981' },
] as RevenueSegment[]

// ───────────────────────────────────────
// New Data: Accounts Receivable Aging
// ───────────────────────────────────────
interface ArBucket {
  labelKey: TranslationKey
  days: string
  amount: number
  percentage: number
  color: string
  bgColor: string
}

const arAgingBuckets = [
  { labelKey: 'accounting.ar.current', days: '0-30', amount: 52400, percentage: 41.6, color: '#10B981', bgColor: 'bg-emerald-500' },
  { labelKey: 'accounting.ar.days30', days: '31-60', amount: 28200, percentage: 22.4, color: '#F59E0B', bgColor: 'bg-amber-500' },
  { labelKey: 'accounting.ar.days60', days: '61-90', amount: 19500, percentage: 15.5, color: '#F97316', bgColor: 'bg-orange-500' },
  { labelKey: 'accounting.ar.days90', days: '91-120', amount: 14200, percentage: 11.3, color: '#EF4444', bgColor: 'bg-red-500' },
  { labelKey: 'accounting.ar.days90Plus', days: '120+', amount: 11500, percentage: 9.1, color: '#DC2626', bgColor: 'bg-red-700' },
] as ArBucket[]

const totalARAging = arAgingBuckets.reduce((sum, b) => sum + b.amount, 0)

// ───────────────────────────────────────
// Derived Cash Flow
// ───────────────────────────────────────
const totalInflows = cashFlowData.inflows.reduce((s, i) => s + i.amount, 0)
const totalOutflows = cashFlowData.outflows.reduce((s, o) => s + o.amount, 0)
const closingBalance = cashFlowData.openingBalance + totalInflows - totalOutflows

// Waterfall chart data for cash flow
interface WaterfallItem {
  nameKey?: TranslationKey
  value: number
  type: 'base' | 'inflow' | 'outflow'
  fill: string
}

const waterfallData: WaterfallItem[] = [
  { value: cashFlowData.openingBalance, type: 'base', fill: '#038387' },
  { nameKey: 'accounting.flow.patientSvc', value: 185000, type: 'inflow', fill: '#10B981' },
  { nameKey: 'accounting.flow.insurance', value: 95000, type: 'inflow', fill: '#34D399' },
  { nameKey: 'accounting.flow.pharmacy', value: 42000, type: 'inflow', fill: '#6EE7B7' },
  { nameKey: 'accounting.flow.labProc', value: 38000, type: 'inflow', fill: '#A7F3D0' },
  { nameKey: 'accounting.flow.salaries', value: -180000, type: 'outflow', fill: '#EF4444' },
  { nameKey: 'accounting.flow.supplies', value: -45000, type: 'outflow', fill: '#F87171' },
  { nameKey: 'accounting.flow.utilities', value: -28000, type: 'outflow', fill: '#FCA5A5' },
  { nameKey: 'accounting.flow.equipment', value: -18500, type: 'outflow', fill: '#FECACA' },
  { value: closingBalance, type: 'base', fill: '#038387' },
]

// ───────────────────────────────────────
// Helper: Custom Tooltip
// ───────────────────────────────────────
interface ChartTooltipPayloadItem {
  name?: string
  value?: number | string
  color?: string
  fill?: string
}

interface ChartTooltipProps {
  active?: boolean
  payload?: ChartTooltipPayloadItem[]
  label?: string | number
  lang: Language
}

function CustomTooltip({ active, payload, label, lang }: ChartTooltipProps) {
  if (!active || !payload?.length) return null
  return (
    <div className="bg-background border border-border rounded-lg shadow-lg p-3 text-xs">
      <p className="font-semibold text-foreground mb-1">{label}</p>
      {payload.map((entry: ChartTooltipPayloadItem, idx: number) => {
        const val = typeof entry.value === 'number' ? Math.abs(entry.value) : Number(entry.value || 0)
        return (
          <p key={idx} className="flex items-center gap-1.5">
            <span className="w-2 h-2 rounded-full" style={{ backgroundColor: entry.color || entry.fill }} />
            <span className="text-muted-foreground">{entry.name}:</span>
            <span className="font-semibold tabular-nums">{fmtCurrency(val, lang, 'USD')}</span>
          </p>
        )
      })}
    </div>
  )
}

// ───────────────────────────────────────
// Status Badge Helpers
// ───────────────────────────────────────
function txnStatusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'completed': return 'status.completed'
    case 'pending': return 'status.pending'
    default: return `status.${raw}` as TranslationKey
  }
}

function journalStatusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'Posted': return 'status.posted'
    case 'Draft': return 'status.draft'
    case 'Pending Review': return 'status.pendingReview'
    default: return 'status.draft'
  }
}

interface JournalStatusConfig {
  labelKey: TranslationKey
  className: string
}

const defaultJournalStatusConfig: JournalStatusConfig = {
  labelKey: 'status.draft',
  className: 'bg-slate-500/10 text-slate-600 border-slate-200',
}

const journalStatusConfig: Record<string, JournalStatusConfig> = {
  Posted: { labelKey: 'status.posted', className: 'bg-emerald-500/10 text-emerald-600 border-emerald-200' },
  Draft: defaultJournalStatusConfig,
  'Pending Review': { labelKey: 'status.pendingReview', className: 'bg-amber-500/10 text-amber-600 border-amber-200' },
}

function JournalStatusBadge({ status, t }: { status: string; t: (key: TranslationKey) => string }) {
  const selectedConfig = journalStatusConfig[status] ?? defaultJournalStatusConfig
  return (
    <Badge variant="outline" className={`text-[10px] px-1.5 py-0 ${selectedConfig.className}`}>
      {t(selectedConfig.labelKey)}
    </Badge>
  )
}

const accountTypeLabels: Record<string, TranslationKey> = {
  Asset: 'accounting.type.asset',
  Liability: 'accounting.type.liability',
  Equity: 'accounting.type.equity',
  Revenue: 'accounting.type.revenue',
  Expense: 'accounting.type.expense',
}

function accountTypeLabel(raw: string, t: (key: TranslationKey) => string): string {
  const key = accountTypeLabels[raw]
  return key ? t(key) : raw
}

// ───────────────────────────────────────
// Main Component
// ───────────────────────────────────────
interface KpiCard {
  labelKey: TranslationKey
  value: string
  icon: LucideIcon
  color: string
  bg: string
  change: string
  up: boolean
  demo: boolean
}

interface QuickAction {
  labelKey: TranslationKey
  icon: LucideIcon
  variant: 'default' | 'outline'
}

interface ExpenseItem {
  labelKey: TranslationKey
  amount: number
  percentage: number
  color: string
}

export function AccountingPage() {
  const { language } = useAppStore()
  const t = useT()
  const [activeRevenueSegment, setActiveRevenueSegment] = useState<string | null>(null)
  const [activeTab, setActiveTab] = useState('overview')

  const { data: realAccounts = [], isLoading: isAccountsLoading, error: accountsError } = useAccounts()
  const { data: realJournalEntries = [], isLoading: isJournalLoading, error: journalError } = useJournalEntries()

  const totalRevenue = monthlyFinancials.reduce((sum, m) => sum + m.revenue, 0)
  const totalExpenses = monthlyFinancials.reduce((sum, m) => sum + m.expenses, 0)
  const totalProfit = totalRevenue - totalExpenses

  const arAccount = realAccounts.find(a => a.code === '1100')
  const apAccount = realAccounts.find(a => a.code === '2000')
  const accountsReceivable = arAccount?.balance != null ? Number(arAccount.balance) : null
  const accountsPayable = apAccount?.balance != null ? Number(apAccount.balance) : null

  const kpiCards: KpiCard[] = [
    { labelKey: 'dashboard.revenue', value: `$${fmtNumber(totalRevenue / 1000, language, { maximumFractionDigits: 0 })}K`, icon: DollarSign, color: 'text-[#038387]', bg: 'bg-[#038387]/10', change: '+12.5%', up: true, demo: true },
    { labelKey: 'dashboard.expenses', value: `$${fmtNumber(totalExpenses / 1000, language, { maximumFractionDigits: 0 })}K`, icon: Receipt, color: 'text-rose-600', bg: 'bg-rose-500/10', change: '+8.3%', up: true, demo: true },
    { labelKey: 'accounting.kpi.netProfit', value: `$${fmtNumber(totalProfit / 1000, language, { maximumFractionDigits: 0 })}K`, icon: TrendingUp, color: 'text-emerald-600', bg: 'bg-emerald-500/10', change: '+15.2%', up: true, demo: true },
    { labelKey: 'accounting.kpi.accountsReceivable', value: accountsReceivable != null ? `$${fmtNumber(accountsReceivable / 1000, language, { maximumFractionDigits: 1 })}K` : '—', icon: Wallet, color: 'text-amber-600', bg: 'bg-amber-500/10', change: '-5%', up: false, demo: false },
    { labelKey: 'accounting.kpi.accountsPayable', value: accountsPayable != null ? `$${fmtNumber(accountsPayable / 1000, language, { maximumFractionDigits: 1 })}K` : '—', icon: CreditCard, color: 'text-violet-600', bg: 'bg-violet-500/10', change: '-2%', up: false, demo: false },
  ]

  const quickActions: QuickAction[] = [
    { labelKey: 'accounting.action.newJournalEntry', icon: BookOpen, variant: 'default' },
    { labelKey: 'accounting.action.recordPayment', icon: Banknote, variant: 'outline' },
    { labelKey: 'accounting.action.generateReport', icon: FileSpreadsheet, variant: 'outline' },
    { labelKey: 'accounting.action.reconcile', icon: RefreshCcw, variant: 'outline' },
    { labelKey: 'accounting.action.taxFiling', icon: FileBadge, variant: 'outline' },
  ]

  const accountTypeColors: Record<string, string> = {
    Asset: '#038387',
    Liability: '#f97316',
    Equity: '#8b5cf6',
    Revenue: '#10b981',
    Expense: '#ef4444',
  }

  const totalBudget = budgetVsActual.reduce((s, b) => s + b.budget, 0)
  const totalActual = budgetVsActual.reduce((s, b) => s + b.actual, 0)

  // Waterfall stacked data for recharts
  const waterfallStacked = useMemo(() => {
    let cumulative = cashFlowData.openingBalance
    const inflowBase: number[] = []
    const inflowValue: number[] = []
    const outflowBase: number[] = []
    const outflowValue: number[] = []

    waterfallData.forEach((item) => {
      if (item.type === 'base') {
        inflowBase.push(0)
        inflowValue.push(0)
        outflowBase.push(0)
        outflowValue.push(0)
      } else if (item.type === 'inflow') {
        inflowBase.push(cumulative)
        inflowValue.push(item.value)
        outflowBase.push(0)
        outflowValue.push(0)
        cumulative += item.value
      } else {
        cumulative += item.value // item.value is negative
        outflowBase.push(cumulative)
        outflowValue.push(Math.abs(item.value))
        inflowBase.push(0)
        inflowValue.push(0)
      }
    })

    return waterfallData.map((item, i) => ({
      ...item,
      name: item.nameKey ? t(item.nameKey) : '',
      inflowBase: inflowBase[i],
      inflowValue: inflowValue[i],
      outflowBase: outflowBase[i],
      outflowValue: outflowValue[i],
    }))
  }, [t])

  const revenueVsExpenses = [
    { month: 'Jan', revenue: 285000, expenses: 198000 },
    { month: 'Feb', revenue: 312000, expenses: 205000 },
    { month: 'Mar', revenue: 298000, expenses: 215000 },
    { month: 'Apr', revenue: 340000, expenses: 208000 },
    { month: 'May', revenue: 358000, expenses: 222000 },
    { month: 'Jun', revenue: 375000, expenses: 230000 },
    { month: 'Jul', revenue: 362000, expenses: 218000 },
    { month: 'Aug', revenue: 390000, expenses: 235000 },
    { month: 'Sep', revenue: 410000, expenses: 240000 },
    { month: 'Oct', revenue: 385000, expenses: 225000 },
    { month: 'Nov', revenue: 420000, expenses: 248000 },
    { month: 'Dec', revenue: 445000, expenses: 260000 },
  ]

  const expenseBreakdown: ExpenseItem[] = [
    { labelKey: 'accounting.cat.staffSalaries', amount: 145000, percentage: 62, color: 'oklch(0.495 0.09 195)' },
    { labelKey: 'accounting.cat.medicalSupplies', amount: 42000, percentage: 28, color: 'oklch(0.65 0.15 140)' },
    { labelKey: 'accounting.cat.equipment', amount: 25000, percentage: 17, color: 'oklch(0.6 0.2 40)' },
    { labelKey: 'accounting.cat.utilities', amount: 12000, percentage: 8, color: 'oklch(0.65 0.15 310)' },
    { labelKey: 'accounting.cat.insurance', amount: 8500, percentage: 6, color: 'oklch(0.55 0.15 260)' },
  ]

  return (
    <div className="space-y-6">
      {/* ── Page Header ── */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-3xl font-extrabold tracking-tight">{t('accounting.title')}</h1>
          <p className="text-muted-foreground text-sm mt-1">
            {t('accounting.subtitle')}
          </p>
        </div>
        <div className="mt-2">
          <Badge variant="secondary" className="text-[10px]">
            {t('accounting.demoAnalyticsNote')}
          </Badge>
        </div>
        <div className="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
          <Button variant="outline" size="sm">
            <Download className="w-4 h-4 me-2" />
            {t('common.export')}
          </Button>
          <Button size="sm" className="bg-[#038387] hover:bg-[#038387]/90 text-white">
            <Plus className="w-4 h-4 me-2" />
            {t('accounting.newEntry')}
          </Button>
        </div>
      </div>

      {/* ── Quick Actions ── */}
      <motion.div
        initial={{ opacity: 0, y: -10 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.3 }}
      >
        <div className="flex flex-wrap gap-2">
          {quickActions.map((action, idx) => {
            const Icon = action.icon
            return (
              <Button
                key={idx}
                variant={action.variant}
                size="sm"
                className={
                  action.variant === 'default'
                    ? 'bg-[#038387] hover:bg-[#038387]/90 text-white shadow-sm h-11 w-11 lg:h-9 lg:w-auto'
                    : 'hover:border-[#038387]/30 hover:text-[#038387] hover:bg-[#038387]/5 h-11 w-11 lg:h-9 lg:w-auto'
                }
              >
                <Icon className="w-4 h-4 me-1.5" />
                <span className="hidden sm:inline">{t(action.labelKey)}</span>
              </Button>
            )
          })}
        </div>
      </motion.div>

      {/* ── KPI Cards ── */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        {kpiCards.map((kpi, index) => {
          const Icon = kpi.icon
          return (
            <motion.div
              key={kpi.labelKey}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.05 }}
            >
              <Card className="medical-card kpi-card cursor-pointer hover-elevate">
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div className="space-y-1.5">
                      <p className="text-xs text-muted-foreground font-medium flex items-center gap-1.5">
                        {t(kpi.labelKey)}
                        {kpi.demo && <DemoBadge t={t} />}
                      </p>
                      <p className="text-2xl sm:text-3xl font-extrabold tracking-tight">{kpi.value}</p>
                      <div className="flex items-center gap-1">
                        {kpi.up ? (
                          <ArrowUpRight className="w-3 h-3 text-emerald-500" />
                        ) : (
                          <ArrowDownRight className="w-3 h-3 text-rose-500" />
                        )}
                        <span className={`text-xs font-medium ${kpi.up ? 'text-emerald-500' : 'text-rose-500'}`}>
                          {kpi.change}
                        </span>
                      </div>
                    </div>
                    <div className={`w-11 h-11 sm:w-12 sm:h-12 rounded-2xl ${kpi.bg} flex items-center justify-center`}>
                      <Icon className={`w-5 h-5 ${kpi.color}`} />
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* ── Tabs: Overview | Cash Flow | Budget | Journal ── */}
      <Tabs value={activeTab} onValueChange={setActiveTab}>
        <TabsList className="flex-wrap">
          <TabsTrigger value="overview">{t('accounting.tab.overview')}</TabsTrigger>
          <TabsTrigger value="cashflow">{t('accounting.tab.cashflow')}</TabsTrigger>
          <TabsTrigger value="budget">{t('accounting.tab.budget')}</TabsTrigger>
          <TabsTrigger value="journal">{t('accounting.tab.journal')}</TabsTrigger>
        </TabsList>

        {/* ══════════════════════════════════
            TAB: OVERVIEW (default)
        ══════════════════════════════════ */}
        <TabsContent value="overview" className="space-y-6 mt-4">
          {/* Monthly Financial Chart */}
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }}>
            <Card>
              <CardHeader className="pb-2">
                <div className="flex items-center justify-between">
                  <div>
                    <CardTitle className="text-base font-semibold">{t('accounting.monthlySummary')}</CardTitle>
                    <CardDescription className="text-xs mt-0.5">{t('accounting.monthlySummarySub')}</CardDescription>
                  </div>
                  <Badge variant="secondary" className="text-xs">
                    <TrendingUp className="w-3 h-3 me-1" />
                    +15.2%
                  </Badge>
                </div>
              </CardHeader>
              <CardContent className="pt-2">
                <div className="h-[320px]">
                  <ResponsiveContainer width="100%" height="100%">
                    <AreaChart data={monthlyFinancials.map(m => ({ ...m, month: fmtMonthShort(m.month, language) }))} margin={{ top: 5, right: 5, left: -20, bottom: 0 }}>
                      <defs>
                        <linearGradient id="colorRevenueAcc" x1="0" y1="0" x2="0" y2="1">
                          <stop offset="5%" stopColor="#038387" stopOpacity={0.3} />
                          <stop offset="95%" stopColor="#038387" stopOpacity={0} />
                        </linearGradient>
                        <linearGradient id="colorExpensesAcc" x1="0" y1="0" x2="0" y2="1">
                          <stop offset="5%" stopColor="#f97316" stopOpacity={0.3} />
                          <stop offset="95%" stopColor="#f97316" stopOpacity={0} />
                        </linearGradient>
                      </defs>
                      <CartesianGrid strokeDasharray="3 3" className="stroke-muted/50" />
                      <XAxis dataKey="month" tick={{ fontSize: 11 }} className="text-muted-foreground" />
                      <YAxis tick={{ fontSize: 11 }} className="text-muted-foreground" />
                      <Tooltip content={<CustomTooltip lang={language} />} />
                      <Area type="monotone" dataKey="revenue" stroke="#038387" fillOpacity={1} fill="url(#colorRevenueAcc)" strokeWidth={2} name={t('dashboard.revenue')} />
                      <Area type="monotone" dataKey="expenses" stroke="#f97316" fillOpacity={1} fill="url(#colorExpensesAcc)" strokeWidth={2} name={t('dashboard.expenses')} />
                    </AreaChart>
                  </ResponsiveContainer>
                </div>
              </CardContent>
            </Card>
          </motion.div>

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {/* Revenue Breakdown Pie Chart */}
            <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.15 }}>
              <Card className="h-full">
                <CardHeader className="pb-2">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-2">
                      <PieChartIcon className="w-4 h-4 text-[#038387]" />
                      <div>
                        <CardTitle className="text-base font-semibold">{t('accounting.revenueBreakdown')}</CardTitle>
                        <CardDescription className="text-xs mt-0.5">{t('accounting.revenueBreakdownSub')}</CardDescription>
                      </div>
                    </div>
                    <Badge variant="secondary" className="text-xs">
                      ${fmtNumber(revenueBreakdown.reduce((s, r) => s + r.value, 0) / 1000, language, { maximumFractionDigits: 0 })}K {t('accounting.total')}
                    </Badge>
                  </div>
                </CardHeader>
                <CardContent className="pt-2">
                  <div className="h-[320px]">
                    <ResponsiveContainer width="100%" height="100%">
                      <PieChart>
                        <Pie
                          data={revenueBreakdown}
                          cx="50%"
                          cy="50%"
                          innerRadius={60}
                          outerRadius={100}
                          paddingAngle={3}
                          dataKey="value"
                          nameKey="name"
                          onMouseEnter={(_, index) => {
                            const segment = revenueBreakdown[index]
                            if (segment) {
                              setActiveRevenueSegment(segment.name)
                            }
                          }}
                          onMouseLeave={() => setActiveRevenueSegment(null)}
                          cursor="pointer"
                          strokeWidth={2}
                          stroke="hsl(var(--background))"
                        >
                          {revenueBreakdown.map((entry, index) => (
                            <Cell
                              key={`cell-${index}`}
                              fill={activeRevenueSegment === entry.name ? entry.color : entry.color}
                              opacity={activeRevenueSegment && activeRevenueSegment !== entry.name ? 0.4 : 1}
                              style={{ transition: 'opacity 0.2s' }}
                            />
                          ))}
                        </Pie>
                        <Tooltip
                          formatter={(value: number) => fmtCurrency(value, language, 'USD')}
                          labelFormatter={(label) => {
                            const item = revenueBreakdown.find(r => r.name === label)
                            return item ? t(item.labelKey) : String(label)
                          }}
                          contentStyle={{
                            borderRadius: '8px',
                            border: '1px solid oklch(0.91 0.005 180)',
                            boxShadow: '0 4px 12px rgba(0,0,0,0.1)',
                            fontSize: '12px',
                          }}
                        />
                        <Legend
                          verticalAlign="bottom"
                          iconType="circle"
                          iconSize={8}
                          formatter={(value: string) => {
                            const item = revenueBreakdown.find(r => r.name === value)
                            return item ? (
                              <span className="text-xs text-muted-foreground">
                                {t(item.labelKey)}
                              </span>
                            ) : value
                          }}
                        />
                      </PieChart>
                    </ResponsiveContainer>
                  </div>
                </CardContent>
              </Card>
            </motion.div>

            {/* Recent Transactions */}
            <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }}>
              <Card className="h-full">
                <CardHeader className="pb-3">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-2">
                      <ArrowRightLeft className="w-4 h-4 text-[#038387]" />
                      <CardTitle className="text-base font-semibold">{t('accounting.recentTransactions')}</CardTitle>
                    </div>
                    <Badge variant="secondary" className="text-xs">{recentTransactions.length}</Badge>
                  </div>
                </CardHeader>
                <CardContent className="p-0">
                  <ScrollArea className="h-[340px]">
                    <div className="divide-y">
                      {recentTransactions.map((txn) => (
                        <div key={txn.id} className="flex items-center gap-3 px-4 py-3 hover:bg-muted/30 transition-colors">
                          <div className={`w-10 h-10 rounded-xl flex items-center justify-center shrink-0 ${txn.type === 'income' ? 'bg-emerald-500/10' : 'bg-rose-500/10'}`}>
                            {txn.type === 'income'
                              ? <TrendingUp className="w-4 h-4 text-emerald-600" />
                              : <TrendingDown className="w-4 h-4 text-rose-600" />
                            }
                          </div>
                          <div className="flex-1 min-w-0">
                            <p className="text-sm font-medium truncate">{txn.description}</p>
                            <p className="text-[10px] text-muted-foreground">{fmtDate(txn.date, language)} · {txn.method}</p>
                          </div>
                          <div className="text-end shrink-0">
                            <p className={`text-sm font-semibold tabular-nums ${txn.type === 'income' ? 'text-emerald-600' : 'text-rose-600'}`}>
                              {txn.type === 'income' ? '+' : '-'}{fmtNumber(txn.amount, language)}
                            </p>
                            <Badge variant="secondary" className={`text-[10px] px-1.5 py-0 ${txn.status === 'completed' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-amber-500/10 text-amber-600'}`}>
                              {t(txnStatusKey(txn.status))}
                            </Badge>
                          </div>
                        </div>
                      ))}
                    </div>
                  </ScrollArea>
                </CardContent>
              </Card>
            </motion.div>
          </div>

          {/* Chart of Accounts */}
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.25 }}>
            <Card>
              <CardHeader className="pb-3">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <Landmark className="w-4 h-4 text-[#038387]" />
                    <CardTitle className="text-base font-semibold">{t('accounting.chartOfAccounts')}</CardTitle>
                  </div>
                  <Badge variant="secondary" className="text-xs">{t('accounting.accountsCount', { n: fmtNumber(realAccounts.length, language) })}</Badge>
                </div>
              </CardHeader>
              <CardContent className="p-0">
                <ScrollArea className="h-[360px]">
                  {isAccountsLoading ? (
                    <div className="p-8 text-center text-sm text-muted-foreground">{t('accounting.loadingAccounts')}</div>
                  ) : accountsError ? (
                    <div className="p-8 text-center text-sm text-rose-500">{t('accounting.failedToLoadAccounts')}</div>
                  ) : realAccounts.length === 0 ? (
                    <div className="p-8 text-center text-sm text-muted-foreground">{t('accounting.noAccounts')}</div>
                  ) : (
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 divide-y sm:divide-y-0">
                      {realAccounts.map((account) => (
                        <div key={account.uuid} className="flex items-center gap-3 px-4 py-3 hover:bg-muted/30 transition-colors cursor-pointer">
                          <div className="w-2 h-8 rounded-full shrink-0" style={{ backgroundColor: accountTypeColors[account.type] || '#038387' }} />
                          <div className="flex-1 min-w-0">
                            <div className="flex items-center gap-2">
                              <span className="text-xs font-mono text-muted-foreground">{account.code}</span>
                              <p className="text-sm font-medium truncate">{account.name}</p>
                            </div>
                            <Badge variant="secondary" className="text-[10px] px-1.5 py-0 mt-0.5">
                              {accountTypeLabel(account.type, t)}
                            </Badge>
                          </div>
                          <p className="text-sm font-semibold tabular-nums">{fmtCurrency(Number(account.balance || 0), language, 'USD')}</p>
                        </div>
                      ))}
                    </div>
                  )}
                </ScrollArea>
              </CardContent>
            </Card>
          </motion.div>

          {/* Accounts Receivable Aging */}
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3 }}>
            <Card>
              <CardHeader className="pb-3">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <AlertTriangle className="w-4 h-4 text-amber-500" />
                    <div>
                      <CardTitle className="text-base font-semibold">{t('accounting.arAging')}</CardTitle>
                      <CardDescription className="text-xs mt-0.5">{t('accounting.arAgingSub')}</CardDescription>
                    </div>
                  </div>
                  <Badge variant="secondary" className="text-xs">
                    <Wallet className="w-3 h-3 me-1" />
                    {fmtCurrency(totalARAging, language, 'USD')} {t('accounting.total')}
                  </Badge>
                </div>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  {arAgingBuckets.map((bucket) => (
                    <div key={bucket.labelKey} className="space-y-1.5">
                      <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2">
                          <div className={`w-3 h-3 rounded-full ${bucket.bgColor}`} />
                          <span className="text-sm font-medium">{t(bucket.labelKey)}</span>
                          <span className="text-[10px] text-muted-foreground font-mono">{bucket.days} {t('accounting.days')}</span>
                        </div>
                        <div className="flex items-center gap-3">
                          <span className="text-sm font-semibold tabular-nums">{fmtCurrency(bucket.amount, language, 'USD')}</span>
                          <span className="text-xs text-muted-foreground tabular-nums w-10 text-end">{fmtNumber(bucket.percentage, language, { maximumFractionDigits: 1 })}%</span>
                        </div>
                      </div>
                      <div className="h-3 bg-muted rounded-full overflow-hidden">
                        <motion.div
                          className="h-full rounded-full"
                          style={{ backgroundColor: bucket.color }}
                          initial={{ width: 0 }}
                          animate={{ width: `${bucket.percentage}%` }}
                          transition={{ duration: 0.8, delay: 0.1 }}
                        />
                      </div>
                    </div>
                  ))}
                </div>

                {/* Stacked horizontal bar summary */}
                <div className="mt-4 pt-4 border-t">
                  <div className="flex items-center gap-1 rounded-full overflow-hidden h-4">
                    {arAgingBuckets.map((bucket) => (
                      <motion.div
                        key={bucket.labelKey}
                        className="h-full"
                        style={{ backgroundColor: bucket.color, width: `${bucket.percentage}%` }}
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        transition={{ delay: 0.5 }}
                        title={`${t(bucket.labelKey)}: ${fmtNumber(bucket.percentage, language, { maximumFractionDigits: 1 })}%`}
                      />
                    ))}
                  </div>
                  <div className="flex flex-wrap justify-center gap-x-3 gap-y-1 mt-2">
                    {arAgingBuckets.map((bucket) => (
                      <span key={bucket.labelKey} className="flex items-center gap-1 text-[10px] text-muted-foreground">
                        <span className="w-2 h-2 rounded-full" style={{ backgroundColor: bucket.color }} />
                        {t(bucket.labelKey)}
                      </span>
                    ))}
                  </div>
                </div>
              </CardContent>
            </Card>
          </motion.div>
        </TabsContent>

        {/* ══════════════════════════════════
            TAB: CASH FLOW STATEMENT
        ══════════════════════════════════ */}
        <TabsContent value="cashflow" className="space-y-6 mt-4">
          {/* Cash Flow Waterfall Chart */}
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }}>
            <Card>
              <CardHeader className="pb-2">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <BarChart3 className="w-4 h-4 text-[#038387]" />
                    <div>
                      <CardTitle className="text-base font-semibold">{t('accounting.cashFlowStatement')}</CardTitle>
                      <CardDescription className="text-xs mt-0.5">{t('accounting.cashFlowStatementSub')}</CardDescription>
                    </div>
                  </div>
                  <Badge variant="secondary" className="text-xs">
                    <CircleDollarSign className="w-3 h-3 me-1" />
                    {fmtCurrency(closingBalance, language, 'USD')} {t('accounting.closing')}
                  </Badge>
                </div>
              </CardHeader>
              <CardContent className="pt-2">
                <div className="h-[300px]">
                  <ResponsiveContainer width="100%" height="100%">
                    <ComposedChart data={waterfallStacked} margin={{ top: 10, right: 5, left: -20, bottom: 0 }}>
                      <CartesianGrid strokeDasharray="3 3" className="stroke-muted/50" />
                      <XAxis dataKey="name" tick={{ fontSize: 10 }} className="text-muted-foreground" />
                      <YAxis tick={{ fontSize: 10 }} className="text-muted-foreground" />
                      <Tooltip content={<CustomTooltip lang={language} />} />
                      <ReferenceLine y={0} stroke="hsl(var(--border))" />
                      <Bar dataKey="inflowValue" stackId="a" fill="#10B981" radius={[4, 4, 0, 0]} isAnimationActive />
                      <Bar dataKey="inflowBase" stackId="a" fill="#038387" opacity={0.15} />
                      <Bar dataKey="outflowValue" stackId="b" fill="#EF4444" radius={[4, 4, 0, 0]} isAnimationActive />
                      <Bar dataKey="outflowBase" stackId="b" fill="#EF4444" opacity={0.08} />
                    </ComposedChart>
                  </ResponsiveContainer>
                </div>
                <div className="flex items-center justify-center gap-4 mt-2">
                  <span className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <span className="w-2.5 h-2.5 rounded bg-emerald-500" />
                    {t('accounting.inflows')}
                  </span>
                  <span className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <span className="w-2.5 h-2.5 rounded bg-red-500" />
                    {t('accounting.outflows')}
                  </span>
                  <span className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <span className="w-2.5 h-2.5 rounded bg-[#038387]/15" />
                    {t('accounting.balances')}
                  </span>
                </div>
              </CardContent>
            </Card>
          </motion.div>

          {/* Cash Flow Summary Cards */}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }}>
              <Card className="medical-card gradient-brand-soft">
                <CardContent className="p-4">
                  <div className="flex items-center gap-2 mb-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <Wallet className="w-4 h-4 text-[#038387]" />
                    </div>
                    <span className="text-xs text-muted-foreground font-medium">{t('accounting.openingBalance')}</span>
                  </div>
                  <p className="text-2xl font-extrabold tabular-nums text-[#038387]">{fmtCurrency(cashFlowData.openingBalance, language, 'USD')}</p>
                </CardContent>
              </Card>
            </motion.div>
            <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.15 }}>
              <Card className="medical-card border-emerald-200 dark:border-emerald-800">
                <CardContent className="p-4">
                  <div className="flex items-center gap-2 mb-2">
                    <div className="w-8 h-8 rounded-lg bg-emerald-500/10 flex items-center justify-center">
                      <TrendingUp className="w-4 h-4 text-emerald-600" />
                    </div>
                    <span className="text-xs text-muted-foreground font-medium">{t('accounting.totalInflows')}</span>
                  </div>
                  <p className="text-2xl font-extrabold tabular-nums text-emerald-600">+{fmtCurrency(totalInflows, language, 'USD')}</p>
                  <div className="mt-2 space-y-1">
                    {cashFlowData.inflows.map((inf, i) => (
                      <div key={i} className="flex justify-between text-[10px]">
                        <span className="text-muted-foreground">{t(inf.labelKey)}</span>
                        <span className="font-medium tabular-nums">{fmtCurrency(inf.amount, language, 'USD')}</span>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            </motion.div>
            <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }}>
              <Card className="medical-card border-rose-200 dark:border-rose-800">
                <CardContent className="p-4">
                  <div className="flex items-center gap-2 mb-2">
                    <div className="w-8 h-8 rounded-lg bg-rose-500/10 flex items-center justify-center">
                      <TrendingDown className="w-4 h-4 text-rose-600" />
                    </div>
                    <span className="text-xs text-muted-foreground font-medium">{t('accounting.totalOutflows')}</span>
                  </div>
                  <p className="text-2xl font-extrabold tabular-nums text-rose-600">-{fmtCurrency(totalOutflows, language, 'USD')}</p>
                  <div className="mt-2 space-y-1">
                    {cashFlowData.outflows.map((out, i) => (
                      <div key={i} className="flex justify-between text-[10px]">
                        <span className="text-muted-foreground">{t(out.labelKey)}</span>
                        <span className="font-medium tabular-nums">{fmtCurrency(out.amount, language, 'USD')}</span>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          </div>

          {/* Closing Balance Banner */}
          <motion.div initial={{ opacity: 0, scale: 0.98 }} animate={{ opacity: 1, scale: 1 }} transition={{ delay: 0.25 }}>
            <Card className="overflow-hidden">
              <div className="bg-gradient-to-r from-[#038387] to-[#0EA5A9] p-5 text-white">
                <div className="flex items-center justify-between">
                  <div>
                    <p className="text-sm font-medium opacity-80">{t('accounting.closingBalance')}</p>
                    <p className="text-3xl font-extrabold tabular-nums mt-1">{fmtCurrency(closingBalance, language, 'USD')}</p>
                    <p className="text-xs opacity-70 mt-1">
                      {t('accounting.netCashFlow', { amount: fmtCurrency(totalInflows - totalOutflows, language, 'USD') })}
                    </p>
                  </div>
                  <div className="hidden sm:flex items-center gap-2">
                    <Landmark className="w-12 h-12 opacity-30" />
                    <ArrowUpRight className="w-8 h-8 opacity-50" />
                  </div>
                </div>
              </div>
            </Card>
          </motion.div>
        </TabsContent>

        {/* ══════════════════════════════════
            TAB: BUDGET VS ACTUAL
        ══════════════════════════════════ */}
        <TabsContent value="budget" className="space-y-6 mt-4">
          {/* Budget Summary */}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.05 }}>
              <Card className="medical-card">
                <CardContent className="p-4">
                  <p className="text-xs text-muted-foreground font-medium">{t('accounting.totalBudget')}</p>
                  <p className="text-xl font-extrabold tabular-nums mt-1">{fmtCurrency(totalBudget, language, 'USD')}</p>
                </CardContent>
              </Card>
            </motion.div>
            <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }}>
              <Card className="medical-card">
                <CardContent className="p-4">
                  <p className="text-xs text-muted-foreground font-medium">{t('accounting.totalActualSpent')}</p>
                  <p className="text-xl font-extrabold tabular-nums mt-1">{fmtCurrency(totalActual, language, 'USD')}</p>
                </CardContent>
              </Card>
            </motion.div>
            <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.15 }}>
              <Card className="medical-card">
                <CardContent className="p-4">
                  <p className="text-xs text-muted-foreground font-medium">{t('accounting.totalVariance')}</p>
                  <p className={`text-xl font-extrabold tabular-nums mt-1 ${totalBudget - totalActual >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}>
                    {totalBudget - totalActual >= 0 ? '+' : ''}{fmtCurrency(totalBudget - totalActual, language, 'USD')}
                  </p>
                </CardContent>
              </Card>
            </motion.div>
          </div>

          {/* Department Budget Cards */}
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {budgetVsActual.map((dept, index) => {
              const variance = dept.budget - dept.actual
              const variancePct = ((variance / dept.budget) * 100).toFixed(1)
              const utilization = ((dept.actual / dept.budget) * 100).toFixed(0)
              const isOverBudget = variance < 0
              const progressColor = isOverBudget ? '[#EF4444]' : '[#10B981]'

              return (
                <motion.div
                  key={dept.id}
                  initial={{ opacity: 0, y: 20 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: index * 0.05 }}
                >
                  <Card className={`medical-card hover-elevate ${isOverBudget ? 'border-rose-200 dark:border-rose-800' : 'border-emerald-200 dark:border-emerald-800'}`}>
                    <CardContent className="p-4 space-y-3">
                      <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2">
                          <span className="text-lg">{dept.icon}</span>
                          <div>
                            <p className="text-sm font-semibold">{t(dept.labelKey)}</p>
                          </div>
                        </div>
                        <Badge
                          variant="outline"
                          className={`text-[10px] px-1.5 py-0 ${
                            isOverBudget
                              ? 'bg-rose-500/10 text-rose-600 border-rose-200'
                              : 'bg-emerald-500/10 text-emerald-600 border-emerald-200'
                          }`}
                        >
                          {isOverBudget ? (
                            <><ArrowUpRight className="w-3 h-3 me-0.5" />{t('accounting.overBudget')}</>
                          ) : (
                            <><ArrowDownRight className="w-3 h-3 me-0.5" />{t('accounting.underBudget')}</>
                          )}
                        </Badge>
                      </div>

                      <div className="space-y-1.5">
                        <div className="flex justify-between text-xs">
                          <span className="text-muted-foreground">{t('accounting.budget')}</span>
                          <span className="font-semibold tabular-nums">{fmtCurrency(dept.budget, language, 'USD')}</span>
                        </div>
                        <div className="flex justify-between text-xs">
                          <span className="text-muted-foreground">{t('accounting.actual')}</span>
                          <span className="font-semibold tabular-nums">{fmtCurrency(dept.actual, language, 'USD')}</span>
                        </div>
                        <div className="flex justify-between text-xs">
                          <span className="text-muted-foreground">{t('accounting.variance')}</span>
                          <span className={`font-bold tabular-nums ${isOverBudget ? 'text-rose-600' : 'text-emerald-600'}`}>
                            {variance >= 0 ? '+' : ''}{fmtCurrency(variance, language, 'USD')} ({fmtNumber(Number(variancePct), language, { maximumFractionDigits: 1 })}%)
                          </span>
                        </div>
                      </div>

                      <div className="space-y-1">
                        <div className="flex justify-between text-[10px]">
                          <span className="text-muted-foreground">{t('accounting.utilization')}</span>
                          <span className="font-medium tabular-nums">{fmtNumber(Number(utilization), language, { maximumFractionDigits: 0 })}%</span>
                        </div>
                        <div className="h-2 bg-muted rounded-full overflow-hidden">
                          <motion.div
                            className="h-full rounded-full"
                            style={{
                              backgroundColor: isOverBudget ? '#EF4444' : '#10B981',
                            }}
                            initial={{ width: 0 }}
                            animate={{ width: `${Math.min(Number(utilization), 100)}%` }}
                            transition={{ duration: 0.6, delay: index * 0.05 + 0.2 }}
                          />
                        </div>
                      </div>
                    </CardContent>
                  </Card>
                </motion.div>
              )
            })}
          </div>
        </TabsContent>

        {/* ══════════════════════════════════
            TAB: JOURNAL ENTRIES
        ══════════════════════════════════ */}
        <TabsContent value="journal" className="space-y-6 mt-4">
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }}>
            <Card>
              <CardHeader className="pb-3">
                <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <ClipboardList className="w-4 h-4 text-[#038387]" />
                    <div>
                      <CardTitle className="text-base font-semibold">{t('accounting.journalEntries')}</CardTitle>
                      <CardDescription className="text-xs mt-0.5">{t('accounting.journalEntriesSub')}</CardDescription>
                    </div>
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge variant="secondary" className="text-xs">{t('accounting.entriesCount', { n: fmtNumber(realJournalEntries.length, language) })}</Badge>
                  </div>
                </div>
              </CardHeader>
              <CardContent className="p-0">
                <ScrollArea className="h-[520px]">
                  {isJournalLoading ? (
                    <div className="p-8 text-center text-sm text-muted-foreground">{t('accounting.loadingJournal')}</div>
                  ) : journalError ? (
                    <div className="p-8 text-center text-sm text-rose-500">{t('accounting.failedToLoadJournal')}</div>
                  ) : realJournalEntries.length === 0 ? (
                    <div className="p-8 text-center text-sm text-muted-foreground">{t('accounting.noJournalEntries')}</div>
                  ) : (
                    <>
                      {/* Desktop Table */}
                      <div className="hidden md:block">
                        <table className="w-full text-sm">
                          <thead>
                            <tr className="border-b bg-muted/30">
                              <th className="text-start px-4 py-2.5 text-xs font-semibold text-muted-foreground">{t('common.date')}</th>
                              <th className="text-start px-4 py-2.5 text-xs font-semibold text-muted-foreground">{t('accounting.col.description')}</th>
                              <th className="text-start px-4 py-2.5 text-xs font-semibold text-muted-foreground">{t('accounting.col.debit')}</th>
                              <th className="text-start px-4 py-2.5 text-xs font-semibold text-muted-foreground">{t('accounting.col.credit')}</th>
                              <th className="text-end px-4 py-2.5 text-xs font-semibold text-muted-foreground">{t('common.amount')}</th>
                              <th className="text-start px-4 py-2.5 text-xs font-semibold text-muted-foreground">{t('accounting.col.ref')}</th>
                              <th className="text-center px-4 py-2.5 text-xs font-semibold text-muted-foreground">{t('common.status')}</th>
                            </tr>
                          </thead>
                          <tbody className="divide-y">
                            {realJournalEntries.map((entry) => (
                              <tr key={entry.uuid} className="hover:bg-muted/20 transition-colors cursor-pointer">
                                <td className="px-4 py-3 text-xs text-muted-foreground tabular-nums whitespace-nowrap">{fmtDate(entry.date, language)}</td>
                                <td className="px-4 py-3">
                                  <p className="text-xs font-medium truncate max-w-[200px]">{entry.description || '-'}</p>
                                </td>
                                <td className="px-4 py-3">
                                  <Badge variant="secondary" className="text-[10px] font-mono">{entry.lines?.[0]?.account_code || '1000'}</Badge>
                                </td>
                                <td className="px-4 py-3">
                                  <Badge variant="secondary" className="text-[10px] font-mono">{entry.lines?.[1]?.account_code || '4000'}</Badge>
                                </td>
                                <td className="px-4 py-3 text-end">
                                  <span className="text-xs font-bold tabular-nums">{fmtCurrency(Number(entry.lines?.[0]?.debit || 0), language, 'USD')}</span>
                                </td>
                                <td className="px-4 py-3">
                                  <span className="text-[10px] font-mono text-muted-foreground">{entry.entry_number}</span>
                                </td>
                                <td className="px-4 py-3 text-center">
                                  <JournalStatusBadge status={entry.status} t={t} />
                                </td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>

                      {/* Mobile Cards */}
                      <div className="md:hidden divide-y">
                        {realJournalEntries.map((entry) => (
                          <div key={entry.uuid} className="p-4 space-y-2 hover:bg-muted/20 transition-colors">
                            <div className="flex items-start justify-between">
                              <div className="space-y-0.5">
                                <p className="text-sm font-medium">{entry.description || '-'}</p>
                                <p className="text-[10px] text-muted-foreground">{fmtDate(entry.date, language)} · {entry.entry_number}</p>
                              </div>
                              <JournalStatusBadge status={entry.status} t={t} />
                            </div>
                            <p className="text-sm font-bold tabular-nums text-[#038387]">{fmtCurrency(Number(entry.lines?.[0]?.debit || 0), language, 'USD')}</p>
                          </div>
                        ))}
                      </div>
                    </>
                  )}
                </ScrollArea>
              </CardContent>
            </Card>
          </motion.div>
        </TabsContent>
      </Tabs>

      {/* Revenue Analytics */}
      <div className="mt-6 space-y-4">
        <h3 className="text-base font-semibold flex items-center gap-2">
          <TrendingUp className="w-4 h-4 text-[#038387]" />
          {t('accounting.revenueAnalytics')}
        </h3>
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          {/* Revenue vs Expenses Trend */}
          <Card>
            <CardHeader className="pb-2">
              <CardTitle className="text-sm font-semibold">{t('accounting.revenueVsExpenses')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ResponsiveContainer width="100%" height={220}>
                <AreaChart data={revenueVsExpenses.map(d => ({ ...d, month: fmtMonthShort(d.month, language) }))}>
                  <defs>
                    <linearGradient id="revenueGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%" stopColor="oklch(0.495 0.09 195)" stopOpacity={0.3} />
                      <stop offset="100%" stopColor="oklch(0.495 0.09 195)" stopOpacity={0} />
                    </linearGradient>
                    <linearGradient id="expenseGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%" stopColor="oklch(0.577 0.245 27.325)" stopOpacity={0.3} />
                      <stop offset="100%" stopColor="oklch(0.577 0.245 27.325)" stopOpacity={0} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" stroke="oklch(0.91 0.005 180)" />
                  <XAxis dataKey="month" tick={{ fontSize: 11 }} />
                  <YAxis tick={{ fontSize: 11 }} />
                  <Tooltip contentStyle={{ fontSize: '12px', borderRadius: '8px' }} />
                  <Area type="monotone" dataKey="revenue" name={t('dashboard.revenue')} stroke="oklch(0.495 0.09 195)" fill="url(#revenueGrad)" strokeWidth={2} />
                  <Area type="monotone" dataKey="expenses" name={t('dashboard.expenses')} stroke="oklch(0.577 0.245 27.325)" fill="url(#expenseGrad)" strokeWidth={2} />
                </AreaChart>
              </ResponsiveContainer>
            </CardContent>
          </Card>

          {/* Expense Breakdown */}
          <Card>
            <CardHeader className="pb-2">
              <CardTitle className="text-sm font-semibold">{t('accounting.expenseBreakdown')}</CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-3">
                {expenseBreakdown.map(item => (
                  <div key={item.labelKey} className="space-y-1">
                    <div className="flex items-center justify-between text-xs">
                      <span className="flex items-center gap-2">
                        <div className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: item.color }} />
                        {t(item.labelKey)}
                      </span>
                      <span className="font-semibold tabular-nums">{fmtCurrency(item.amount, language, 'USD')}</span>
                    </div>
                    <div className="h-2 rounded-full bg-muted overflow-hidden">
                      <div className="h-full rounded-full transition-all duration-700" style={{ width: `${item.percentage}%`, backgroundColor: item.color }} />
                    </div>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
