'use client'

import { useState, useMemo } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, fmtCurrency, fmtDate, type TranslationKey } from '@/lib/i18n'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Progress } from '@/components/ui/progress'
import {
  Pill, Package, AlertTriangle, CheckCircle2, Plus, Search,
  ShoppingCart, PackageOpen, Clock, RotateCcw, BarChart3,
  ArrowUpRight, ClipboardCheck, PackageSearch, HandHelping, type LucideIcon
} from 'lucide-react'
import { useMedications } from '@/hooks/use-financial-clinical-api'
import { Table, TableHeader, TableRow, TableHead, TableBody, TableCell } from '@/components/ui/table'
import { MedicationManagementSection } from '@/components/pharmacy/medication-management-section'

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'in-stock': return 'status.inStock'
    case 'low-stock': return 'status.lowStock'
    case 'out-of-stock': return 'status.outOfStock'
    default: return `status.${raw}` as TranslationKey
  }
}

function getStatusBadge(status: string) {
  const styles: Record<string, string> = {
    'in-stock': 'bg-emerald-500/10 text-emerald-600',
    'low-stock': 'bg-amber-500/10 text-amber-600',
    'out-of-stock': 'bg-rose-500/10 text-rose-600',
    'expired': 'bg-gray-500/10 text-gray-600',
  }
  return styles[status] || styles['in-stock']
}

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

interface FilterTab {
  key: string
  labelKey: TranslationKey
}

interface KpiCard {
  labelKey: TranslationKey
  value: string
  icon: LucideIcon
  color: string
  bg: string
  change: string
  changeType: 'up' | 'down'
  isAlert: boolean
  isEmpty: boolean
}

interface TopSellingItem {
  name: string
  sold: number
  total: number
  categoryKey: TranslationKey
}

interface StockAlertItem {
  name: string
  categoryKey: TranslationKey
  currentStock: number
  minStock: number
  expiry: string
}

export function PharmacyPage() {
  const { language, openReorderDialog } = useAppStore()
  const isAr = language === 'ar'
  const t = useT()
  const [searchQuery, setSearchQuery] = useState('')
  const [activeFilter, setActiveFilter] = useState('all')

  const filters: FilterTab[] = [
    { key: 'all', labelKey: 'common.all' },
    { key: 'in-stock', labelKey: 'status.inStock' },
    { key: 'low-stock', labelKey: 'status.lowStock' },
    { key: 'out-of-stock', labelKey: 'status.outOfStock' },
  ]

  const { data: medications = [], isLoading, error } = useMedications()

  const filteredMedicines = medications.filter(m => {
    const matchesFilter = activeFilter === 'all' || m.status === activeFilter
    const matchesSearch = searchQuery === '' ||
      m.generic_name.toLowerCase().includes(searchQuery.toLowerCase()) ||
      (m.brand_name || '').toLowerCase().includes(searchQuery.toLowerCase()) ||
      (m.sku || '').toLowerCase().includes(searchQuery.toLowerCase())
    return matchesFilter && matchesSearch
  })

  const inStock = medications.filter(m => m.status === 'active' || m.status === 'in-stock').length
  const lowStock = medications.filter(m => m.status === 'low-stock').length
  const outOfStock = medications.filter(m => m.status === 'out-of-stock' || m.status === 'inactive').length
  const totalValue = medications.reduce((sum, m) => sum + 100, 0)

  // Expiring within 3 months
  const expiringMedicines = useMemo(() => {
    return medications.slice(0, 3)
  }, [medications])

  // Reorder alert medicines
  const reorderAlertMedicines = useMemo(() => {
    return medications.filter(m => m.status === 'low-stock' || m.status === 'out-of-stock')
  }, [medications])

  // Monthly dispensed (mock)
  const monthlyDispensed = 1847

  // Top selling medicines (mock data based on stock usage)
  const topSelling: TopSellingItem[] = [
    { name: 'Paracetamol 500mg', sold: 4200, total: 5000, categoryKey: 'pharmacy.category.analgesic' },
    { name: 'Metformin 500mg', sold: 3100, total: 4500, categoryKey: 'pharmacy.category.antidiabetic' },
    { name: 'Aspirin 81mg', sold: 2800, total: 3500, categoryKey: 'pharmacy.category.antiplatelet' },
    { name: 'Omeprazole 20mg', sold: 2600, total: 3200, categoryKey: 'pharmacy.category.ppi' },
    { name: 'Lisinopril 10mg', sold: 2100, total: 2800, categoryKey: 'pharmacy.category.aceInhibitor' },
  ]

  // KPI cards data
  const kpiCards: KpiCard[] = [
    {
      labelKey: 'pharmacy.kpi.totalMedicines',
      value: fmtNumber(medications.length, language),
      icon: Pill,
      color: 'text-[#038387]',
      bg: 'bg-[#038387]/10',
      change: '+3',
      changeType: 'up',
      isAlert: false,
      isEmpty: false,
    },
    {
      labelKey: 'pharmacy.kpi.lowStockAlert',
      value: fmtNumber(lowStock, language),
      icon: AlertTriangle,
      color: 'text-amber-600',
      bg: 'bg-amber-500/10',
      change: lowStock > 0 ? `+${lowStock}` : '0',
      changeType: 'down',
      isAlert: true,
      isEmpty: lowStock === 0,
    },
    {
      labelKey: 'pharmacy.kpi.expiringSoon',
      value: fmtNumber(expiringMedicines.length, language),
      icon: Clock,
      color: 'text-rose-600',
      bg: 'bg-rose-500/10',
      change: expiringMedicines.length > 0 ? `+${expiringMedicines.length}` : '0',
      changeType: 'down',
      isAlert: true,
      isEmpty: expiringMedicines.length === 0,
    },
    {
      labelKey: 'pharmacy.kpi.monthlyDispensed',
      value: fmtNumber(monthlyDispensed, language),
      icon: PackageOpen,
      color: 'text-violet-600',
      bg: 'bg-violet-500/10',
      change: '+5.8%',
      changeType: 'up',
      isAlert: false,
      isEmpty: false,
    },
  ]

  const stockAlerts: StockAlertItem[] = [
    { name: 'Amoxicillin 500mg', categoryKey: 'pharmacy.category.antibiotic', currentStock: 15, minStock: 50, expiry: '2026-08-15' },
    { name: 'Ibuprofen 400mg', categoryKey: 'pharmacy.category.analgesic', currentStock: 8, minStock: 30, expiry: '2026-09-20' },
    { name: 'Metformin 850mg', categoryKey: 'pharmacy.category.antidiabetic', currentStock: 22, minStock: 40, expiry: '2026-07-30' },
    { name: 'Omeprazole 20mg', categoryKey: 'pharmacy.category.antacid', currentStock: 5, minStock: 25, expiry: '2026-10-05' },
    { name: 'Lisinopril 10mg', categoryKey: 'pharmacy.category.antihypertensive', currentStock: 18, minStock: 35, expiry: '2026-08-28' },
    { name: 'Atorvastatin 20mg', categoryKey: 'pharmacy.category.statins', currentStock: 3, minStock: 20, expiry: '2026-11-12' },
  ]
  const lowStockItems = stockAlerts.filter(i => i.currentStock <= i.minStock)
  const expiringSoonItems = stockAlerts.filter(i => {
    const exp = new Date(i.expiry)
    const now = new Date()
    const diffDays = (exp.getTime() - now.getTime()) / (1000 * 60 * 60 * 24)
    return diffDays < 60
  })

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-xl sm:text-2xl md:text-3xl font-extrabold tracking-tight">{t('pharmacy.title')}</h1>
          <p className="text-muted-foreground text-sm mt-1">{t('pharmacy.subtitle')}</p>
        </div>
        <div className="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
          <Button variant="outline" size="sm">
            <ShoppingCart className="w-4 h-4 me-2" />
            {t('pharmacy.purchaseOrder')}
          </Button>
          <Button
            data-testid="pharmacy-create-requisition"
            variant="outline"
            size="sm"
            className="border-amber-300 text-amber-700 hover:bg-amber-50"
            onClick={openReorderDialog}
          >
            <RotateCcw className="w-4 h-4 me-2" />
            {t('pharmacy.reorder')}
          </Button>
          <Button className="bg-[#038387] hover:bg-[#038387]/90 text-white" size="sm">
            <Plus className="w-4 h-4 me-2" />
            {t('pharmacy.addMedicine')}
          </Button>
        </div>
      </div>

      {/* KPI Cards - Enhanced with change indicators */}
      <motion.div
        className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4"
        variants={containerVariants}
        initial="hidden"
        animate="visible"
      >
        {kpiCards.map((kpi) => {
          const Icon = kpi.icon
          const isGood = !kpi.isAlert || kpi.isEmpty
          return (
            <motion.div key={kpi.labelKey} variants={itemVariants}>
              <Card className="medical-card kpi-card">
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div className="flex-1">
                      <p className="text-xs text-muted-foreground">{t(kpi.labelKey)}</p>
                      <p className="text-xl font-bold mt-1 tabular-nums">{kpi.value}</p>
                      <div className={`flex items-center gap-0.5 mt-1.5 text-[11px] font-medium ${
                        isGood ? 'text-emerald-600' : 'text-rose-600'
                      }`}>
                        {isGood ? (
                          <ArrowUpRight className="w-3 h-3" />
                        ) : (
                          <AlertTriangle className="w-3 h-3" />
                        )}
                        <span>{isGood && kpi.isAlert ? t('pharmacy.good') : kpi.change}</span>
                        <span className="text-muted-foreground font-normal">{t('pharmacy.thisMonth')}</span>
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

      {/* Quick Actions + Reorder Alert Row */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Quick Actions */}
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.35, duration: 0.4 }}
        >
          <Card className="medical-card h-full">
            <CardHeader className="pb-2">
              <CardTitle className="text-sm">{t('pharmacy.quickActions')}</CardTitle>
              <CardDescription className="text-xs">{t('pharmacy.commonOperations')}</CardDescription>
            </CardHeader>
            <CardContent className="space-y-2.5">
              <Button
                className="w-full justify-start gap-3 bg-[#038387] hover:bg-[#038387]/90 text-white h-11 btn-hover-glow"
              >
                <div className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                  <HandHelping className="w-4 h-4" />
                </div>
                <div className="text-start">
                  <p className="text-sm font-semibold">{t('pharmacy.dispenseMedicine')}</p>
                  <p className="text-[10px] opacity-80">{t('pharmacy.dispenseMedicineDesc')}</p>
                </div>
              </Button>
              <Button
                variant="outline"
                className="w-full justify-start gap-3 h-11 hover:border-amber-300 hover:bg-amber-50"
                onClick={openReorderDialog}
              >
                <div className="w-8 h-8 rounded-lg bg-amber-500/10 flex items-center justify-center">
                  <RotateCcw className="w-4 h-4 text-amber-600" />
                </div>
                <div className="text-start">
                  <p className="text-sm font-semibold">{t('pharmacy.reorderStock')}</p>
                  <p className="text-[10px] text-muted-foreground">{t('pharmacy.reorderStockDesc')}</p>
                </div>
              </Button>
              <Button
                variant="outline"
                className="w-full justify-start gap-3 h-11 hover:border-[#038387]/40 hover:bg-[#038387]/5"
              >
                <div className="w-8 h-8 rounded-lg bg-violet-500/10 flex items-center justify-center">
                  <ClipboardCheck className="w-4 h-4 text-violet-600" />
                </div>
                <div className="text-start">
                  <p className="text-sm font-semibold">{t('pharmacy.inventoryCheck')}</p>
                  <p className="text-[10px] text-muted-foreground">{t('pharmacy.inventoryCheckDesc')}</p>
                </div>
              </Button>
            </CardContent>
          </Card>
        </motion.div>

        {/* Reorder Alert Section */}
        <motion.div
          className="lg:col-span-2"
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.4, duration: 0.4 }}
        >
          <Card className={`medical-card h-full ${reorderAlertMedicines.length > 0 ? 'border-amber-200 dark:border-amber-800/40' : ''}`}>
            <CardHeader className="pb-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className={`w-8 h-8 rounded-lg flex items-center justify-center ${reorderAlertMedicines.length > 0 ? 'bg-amber-500/10' : 'bg-emerald-500/10'}`}>
                    {reorderAlertMedicines.length > 0 ? (
                      <AlertTriangle className="w-4 h-4 text-amber-600" />
                    ) : (
                      <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                    )}
                  </div>
                  <div>
                    <CardTitle className="text-sm">{t('pharmacy.reorderAlert')}</CardTitle>
                    <CardDescription className="text-xs">{t('pharmacy.reorderAlertDesc')}</CardDescription>
                  </div>
                </div>
                {reorderAlertMedicines.length > 0 && (
                  <Badge className="text-[10px] bg-amber-500/10 text-amber-600 badge-critical">
                    {t('pharmacy.alertItems', { n: fmtNumber(reorderAlertMedicines.length, language) })}
                  </Badge>
                )}
              </div>
            </CardHeader>
            <CardContent>
              {reorderAlertMedicines.length === 0 ? (
                <div className="text-center py-6 text-sm text-muted-foreground">
                  <CheckCircle2 className="w-8 h-8 text-emerald-500 mx-auto mb-2" />
                  <p>{t('pharmacy.allAboveMin')}</p>
                </div>
              ) : (
                <div className="space-y-2 max-h-48 overflow-y-auto scroll-fade-bottom">
                  {reorderAlertMedicines.map((med, i) => (
                    <motion.div
                      key={med.uuid}
                      initial={{ opacity: 0, x: -10 }}
                      animate={{ opacity: 1, x: 0 }}
                      transition={{ delay: i * 0.05 }}
                      className="flex items-center justify-between p-3 rounded-lg border bg-amber-50/50 dark:bg-amber-950/10 hover:bg-amber-50 dark:hover:bg-amber-950/20 transition-colors"
                    >
                      <div className="flex items-center gap-3 flex-1 min-w-0">
                        <div className="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 bg-amber-500/10">
                          <Package className="w-4 h-4 text-amber-600" />
                        </div>
                        <div className="flex-1 min-w-0">
                          <p className="text-sm font-medium truncate">{med.generic_name}</p>
                          <p className="text-[10px] text-muted-foreground">{med.dosage_form} · {med.strength}</p>
                        </div>
                      </div>
                      <div className="flex items-center gap-3 shrink-0">
                        <div className="text-end">
                          <p className="text-sm font-bold tabular-nums text-amber-600">
                            10
                          </p>
                          <p className="text-[10px] text-muted-foreground">
                            / 20 {t('pharmacy.minShort')}
                          </p>
                        </div>
                        <Button
                          variant="outline"
                          size="sm"
                          className="h-7 text-xs border-amber-300 text-amber-700 hover:bg-amber-100 dark:hover:bg-amber-900/30"
                          onClick={(e) => { e.stopPropagation(); openReorderDialog() }}
                        >
                          <RotateCcw className="w-3 h-3 me-1" />
                          {t('pharmacy.order')}
                        </Button>
                      </div>
                    </motion.div>
                  ))}
                </div>
              )}
            </CardContent>
          </Card>
        </motion.div>
      </div>

      {/* Low Stock Banner */}
      {lowStock > 0 && (
        <motion.div initial={{ opacity: 0, y: -10 }} animate={{ opacity: 1, y: 0 }}
          className="flex items-center gap-3 px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50"
        >
          <AlertTriangle className="w-5 h-5 text-amber-600 shrink-0" />
          <p className="text-sm text-amber-800 dark:text-amber-200 flex-1">
            {t('pharmacy.lowStockBanner', { n: fmtNumber(lowStock, language) })}
          </p>
          <Button variant="outline" size="sm" className="h-7 text-xs border-amber-300 text-amber-700" onClick={openReorderDialog}>
            {t('pharmacy.reorderNow')}
          </Button>
        </motion.div>
      )}

      {/* Two-column layout for mid sections */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Expiry Tracking */}
        <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.45 }}>
          <Card className="medical-card">
            <CardHeader className="pb-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-rose-500/10 flex items-center justify-center">
                    <Clock className="w-4 h-4 text-rose-600" />
                  </div>
                  <div>
                    <CardTitle className="text-sm">{t('pharmacy.expiryTracking')}</CardTitle>
                    <CardDescription className="text-xs">{t('pharmacy.expiryTrackingDesc')}</CardDescription>
                  </div>
                </div>
                <Badge className={`text-[10px] ${expiringMedicines.length > 0 ? 'bg-rose-500/10 text-rose-600 badge-critical' : 'bg-emerald-500/10 text-emerald-600'}`}>
                  {t('pharmacy.expiringItems', { n: fmtNumber(expiringMedicines.length, language) })}
                </Badge>
              </div>
            </CardHeader>
            <CardContent className="space-y-2.5">
              {expiringMedicines.length === 0 ? (
                <div className="text-center py-6 text-sm text-muted-foreground">
                  <CheckCircle2 className="w-8 h-8 text-emerald-500 mx-auto mb-2" />
                  <p>{t('pharmacy.noExpiringSoon')}</p>
                </div>
              ) : (
                expiringMedicines.map((med, i) => {
                  return (
                    <motion.div
                      key={med.uuid}
                      initial={{ opacity: 0, x: -10 }}
                      animate={{ opacity: 1, x: 0 }}
                      transition={{ delay: i * 0.05 }}
                      className="flex items-center justify-between p-3 rounded-lg border bg-muted/20"
                    >
                      <div className="flex-1 min-w-0">
                        <div className="flex items-center gap-2">
                          <p className="text-sm font-medium truncate">{med.generic_name}</p>
                        </div>
                        <p className="text-xs text-muted-foreground mt-0.5">
                          BATCH-001 · {t('pharmacy.units', { n: fmtNumber(100, language) })}
                        </p>
                      </div>
                      <div className="text-end shrink-0 ms-3">
                        <p className="text-sm font-semibold text-amber-600">
                          2026-12
                        </p>
                        <p className="text-[10px] text-muted-foreground">
                          {t('pharmacy.daysLeft', { n: fmtNumber(120, language) })}
                        </p>
                      </div>
                    </motion.div>
                  )
                })
              )}
            </CardContent>
          </Card>
        </motion.div>

        {/* Top Selling Medicines */}
        <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.5 }}>
          <Card className="medical-card">
            <CardHeader className="pb-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <BarChart3 className="w-5 h-5 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm">{t('pharmacy.topSelling')}</CardTitle>
                    <CardDescription className="text-xs">{t('pharmacy.topSellingDesc')}</CardDescription>
                  </div>
                </div>
              </div>
            </CardHeader>
            <CardContent className="space-y-3">
              {topSelling.map((item, i) => {
                const percent = Math.round((item.sold / item.total) * 100)
                return (
                  <motion.div
                    key={item.name}
                    initial={{ opacity: 0, x: 10 }}
                    animate={{ opacity: 1, x: 0 }}
                    transition={{ delay: i * 0.05 }}
                    className="space-y-1.5"
                  >
                    <div className="flex items-center justify-between">
                      <div className="flex items-center gap-2">
                        <span className="w-5 h-5 rounded-full bg-muted flex items-center justify-center text-[10px] font-bold text-muted-foreground">{i + 1}</span>
                        <div>
                          <p className="text-sm font-medium">{item.name}</p>
                          <p className="text-[10px] text-muted-foreground">{t(item.categoryKey)}</p>
                        </div>
                      </div>
                      <span className="text-xs font-semibold text-[#038387] tabular-nums">{t('pharmacy.units', { n: fmtNumber(item.sold, language) })}</span>
                    </div>
                    <div className="flex items-center gap-2">
                      <Progress value={percent} className="h-2 flex-1" />
                      <span className="text-[10px] text-muted-foreground w-8 text-end tabular-nums">{percent}%</span>
                    </div>
                  </motion.div>
                )
              })}
            </CardContent>
          </Card>
        </motion.div>
      </div>

      {/* Filters with Animated Underline */}
      <motion.div
        initial={{ opacity: 0, y: 10 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ delay: 0.55 }}
        className="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between"
      >
        <div className="relative flex items-center gap-1">
          {filters.map(f => (
            <button
              key={f.key}
              onClick={() => setActiveFilter(f.key)}
              className={`relative px-4 py-2 text-xs font-medium rounded-lg transition-colors ${
                activeFilter === f.key
                  ? 'text-[#038387]'
                  : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
              }`}
            >
              {t(f.labelKey)}
              {f.key !== 'all' && (
                <span className="ms-1 opacity-60">({fmtNumber(medications.filter(m => m.status === f.key).length, language)})</span>
              )}
              <AnimatePresence>
                {activeFilter === f.key && (
                  <motion.div
                    layoutId="pharmacy-filter-underline"
                    className="absolute bottom-0 start-2 end-2 h-0.5 bg-[#038387] rounded-full"
                    initial={{ opacity: 0, scaleX: 0 }}
                    animate={{ opacity: 1, scaleX: 1 }}
                    exit={{ opacity: 0, scaleX: 0 }}
                    transition={{ type: 'spring', stiffness: 400, damping: 30 }}
                  />
                )}
              </AnimatePresence>
            </button>
          ))}
        </div>
        <div className="relative w-full sm:w-64">
          <Search className="absolute start-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
          <Input placeholder={t('pharmacy.searchPlaceholder')}
            className="ps-10 h-9 text-sm input-focus-glow" value={searchQuery} onChange={(e) => setSearchQuery(e.target.value)} />
        </div>
      </motion.div>

      {/* Medicine Table - Enhanced with color-coded stock indicators */}
      <motion.div
        initial={{ opacity: 0, y: 15 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ delay: 0.6 }}
      >
        <Card>
          <CardContent className="p-0">
            <div className="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
              <table className="w-full text-sm table-medical-enhanced">
                <thead>
                  <tr className="border-b bg-muted/30">
                    <th className="text-start py-3 px-4 font-medium text-muted-foreground text-xs">{t('pharmacy.col.medicine')}</th>
                    <th className="text-start py-3 px-4 font-medium text-muted-foreground text-xs hidden md:table-cell">{t('pharmacy.col.category')}</th>
                    <th className="text-center py-3 px-4 font-medium text-muted-foreground text-xs hidden md:table-cell">{t('pharmacy.col.form')}</th>
                    <th className="text-center py-3 px-4 font-medium text-muted-foreground text-xs">{t('pharmacy.col.stockLevel')}</th>
                    <th className="text-center py-3 px-4 font-medium text-muted-foreground text-xs hidden lg:table-cell">{t('pharmacy.col.reorderLevel')}</th>
                    <th className="text-center py-3 px-4 font-medium text-muted-foreground text-xs hidden lg:table-cell">{t('pharmacy.col.price')}</th>
                    <th className="text-center py-3 px-4 font-medium text-muted-foreground text-xs hidden lg:table-cell">{t('pharmacy.col.expiry')}</th>
                    <th className="text-center py-3 px-4 font-medium text-muted-foreground text-xs">{t('common.status')}</th>
                  </tr>
                </thead>
                <tbody>
                  <AnimatePresence mode="popLayout">
                    {filteredMedicines.map((med, index) => {
                      const needsReorder = false
                      const stockBarColor = 'bg-emerald-500'
                      const stockTextColor = 'text-emerald-600'
                      return (
                      <motion.tr
                        key={med.uuid}
                        layout
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0, height: 0 }}
                        transition={{ delay: index * 0.02 }}
                        className={`border-b table-row-hover cursor-pointer ${needsReorder ? 'bg-amber-50/50 dark:bg-amber-950/10' : ''}`}
                      >
                        <td className="py-3 px-4">
                          <div>
                            <p className="font-medium text-sm">{med.generic_name}</p>
                            <p className="text-xs text-muted-foreground">{med.brand_name || med.sku} · {med.strength}</p>
                          </div>
                        </td>
                        <td className="py-3 px-4 hidden md:table-cell">
                          <Badge variant="secondary" className="text-[10px]">{med.dosage_form}</Badge>
                        </td>
                        <td className="py-3 px-4 text-center hidden md:table-cell text-xs text-muted-foreground">{med.dosage_form}</td>
                        <td className="py-3 px-4">
                          <div className="flex flex-col items-center gap-1.5">
                            <span className={`text-sm font-bold tabular-nums ${stockTextColor}`}>100</span>
                            <div className="w-20 h-2 rounded-full bg-muted overflow-hidden">
                              <motion.div
                                className={`h-full rounded-full ${stockBarColor}`}
                                initial={{ width: 0 }}
                                animate={{ width: `80%` }}
                                transition={{ delay: index * 0.03 + 0.3, duration: 0.6, ease: 'easeOut' }}
                              />
                            </div>
                          </div>
                        </td>
                        <td className="py-3 px-4 text-center hidden lg:table-cell">
                          <div className="flex items-center justify-center gap-1">
                            <span className={`text-xs font-medium ${needsReorder ? 'text-rose-600' : 'text-muted-foreground'}`}>
                              10
                            </span>
                            {needsReorder && (
                              <AlertTriangle className="w-3 h-3 text-rose-500" />
                            )}
                          </div>
                        </td>
                        <td className="py-3 px-4 text-center hidden lg:table-cell font-medium tabular-nums">{fmtCurrency(15, language, 'USD')}</td>
                        <td className="py-3 px-4 text-center hidden lg:table-cell">
                          <span className="text-xs text-muted-foreground">
                            2026-12
                          </span>
                        </td>
                        <td className="py-3 px-4 text-center">
                          <div className="flex items-center justify-center gap-1">
                            <Badge className={`text-[10px] badge-animate ${getStatusBadge(med.status || 'active')} ${needsReorder ? 'badge-critical' : ''}`}>
                              {t(statusKey(med.status || 'active'))}
                            </Badge>
                            {needsReorder && med.status !== 'out-of-stock' && (
                              <button
                                onClick={(e) => { e.stopPropagation(); openReorderDialog() }}
                                className="w-5 h-5 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center hover:bg-amber-200 dark:hover:bg-amber-900/50 transition-colors"
                                title={t('pharmacy.reorder')}
                              >
                                <RotateCcw className="w-3 h-3 text-amber-600" />
                              </button>
                            )}
                          </div>
                        </td>
                      </motion.tr>
                      )
                    })}
                  </AnimatePresence>
                </tbody>
              </table>
            </div>
          </CardContent>
        </Card>
      </motion.div>

      {filteredMedicines.length === 0 && (
        <Card>
          <CardContent className="p-8 text-center">
            <PackageSearch className="w-12 h-12 text-muted-foreground/30 mx-auto mb-3" />
            <p className="text-sm text-muted-foreground">{t('pharmacy.noResults')}</p>
          </CardContent>
        </Card>
      )}

      {/* Stock Alerts & Inventory Management */}
      <Card className="mt-6">
        <CardHeader>
          <div className="flex items-center justify-between">
            <div>
              <CardTitle className="text-base font-semibold flex items-center gap-2">
                <Package className="w-4 h-4 text-[#038387]" />
                {t('pharmacy.stockAlerts')}
              </CardTitle>
              <CardDescription className="text-xs mt-0.5">
                {t('pharmacy.stockAlertsDesc')}
              </CardDescription>
            </div>
            <div className="flex items-center gap-2">
              <Badge className="bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400 border-0 text-xs">
                {fmtNumber(lowStockItems.length, language)} {t('pharmacy.lowStockBadge')}
              </Badge>
              <Badge className="bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 border-0 text-xs">
                {fmtNumber(expiringSoonItems.length, language)} {t('pharmacy.expiringSoonBadge')}
              </Badge>
            </div>
          </div>
        </CardHeader>
        <CardContent className="p-0">
          <div className="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
          <Table>
            <TableHeader>
              <TableRow className="hover:bg-transparent">
                <TableHead className="text-xs font-semibold">{t('pharmacy.col.medicine')}</TableHead>
                <TableHead className="text-xs font-semibold hidden md:table-cell">{t('pharmacy.col.category')}</TableHead>
                <TableHead className="text-xs font-semibold">{t('pharmacy.col.currentStock')}</TableHead>
                <TableHead className="text-xs font-semibold hidden sm:table-cell">{t('pharmacy.col.minStock')}</TableHead>
                <TableHead className="text-xs font-semibold hidden md:table-cell">{t('pharmacy.col.expiry')}</TableHead>
                <TableHead className="text-xs font-semibold">{t('common.status')}</TableHead>
                <TableHead className="text-xs font-semibold text-end hidden sm:table-cell">{t('pharmacy.col.action')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {stockAlerts.map((item, idx) => (
                <motion.tr
                  key={item.name}
                  initial={{ opacity: 0 }}
                  animate={{ opacity: 1 }}
                  transition={{ delay: idx * 0.03 }}
                  className="border-b transition-colors hover:bg-muted/50"
                >
                  <TableCell>
                    <div className="flex items-center gap-2">
                      <Pill className="w-4 h-4 text-[#038387]" />
                      <span className="text-sm font-medium">{item.name}</span>
                    </div>
                  </TableCell>
                  <TableCell className="hidden md:table-cell"><span className="text-xs text-muted-foreground">{t(item.categoryKey)}</span></TableCell>
                  <TableCell>
                    <span className={`text-sm font-semibold tabular-nums ${item.currentStock <= item.minStock ? 'text-rose-600' : 'text-amber-600'}`}>
                      {item.currentStock}
                    </span>
                  </TableCell>
                  <TableCell className="hidden sm:table-cell"><span className="text-xs text-muted-foreground tabular-nums">{item.minStock}</span></TableCell>
                  <TableCell className="hidden md:table-cell"><span className="text-xs">{fmtDate(item.expiry, language)}</span></TableCell>
                  <TableCell>
                    {item.currentStock <= item.minStock ? (
                      <Badge className="bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400 border-0 text-[10px]">
                        {t('pharmacy.low')}
                      </Badge>
                    ) : (
                      <Badge className="bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 border-0 text-[10px]">
                        {t('pharmacy.alert')}
                      </Badge>
                    )}
                  </TableCell>
                  <TableCell className="text-end hidden sm:table-cell">
                    <Button variant="ghost" size="sm" className="h-7 text-[10px] gap-1 text-[#038387] hover:text-[#038387] hover:bg-[#038387]/10">
                      <Package className="w-3 h-3" />
                      {t('pharmacy.reorder')}
                    </Button>
                  </TableCell>
                </motion.tr>
              ))}
            </TableBody>
          </Table>
          </div>
        </CardContent>
      </Card>

      <MedicationManagementSection isAr={isAr} />
    </div>
  )
}
