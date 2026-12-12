'use client'

import { useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import { useT, fmtCurrency, fmtNumber, fmtDate, type TranslationKey } from '@/lib/i18n'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Shield, FileText, Search, CheckCircle2, AlertTriangle, Clock, DollarSign,
  Send, CheckCheck, Scale, RotateCcw, Lock, ArrowUpRight, ArrowDownRight,
  Wallet, CalendarDays, Percent, type LucideIcon
} from 'lucide-react'
import {
  useInsuranceDashboard,
  useInsuranceClaims,
  useInsuranceRemittances,
  useInsuranceClaimAction,
} from '@/hooks/use-financial-clinical-api'
import type { InsuranceClaim } from '@/lib/contracts/financial-clinical'

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'under_review': return 'status.underReview'
    case 'partially_accepted': return 'status.partiallyAccepted'
    case 'partially_paid': return 'status.partiallyPaid'
    case 'resubmission_required': return 'status.resubmissionRequired'
    default: return `status.${raw}` as TranslationKey
  }
}

function getStatusBadge(status: string) {
  const styles: Record<string, string> = {
    draft: 'bg-gray-500/10 text-gray-600',
    ready: 'bg-blue-500/10 text-blue-600',
    submitted: 'bg-sky-500/10 text-sky-600',
    acknowledged: 'bg-indigo-500/10 text-indigo-600',
    under_review: 'bg-amber-500/10 text-amber-600',
    accepted: 'bg-emerald-500/10 text-emerald-600',
    partially_accepted: 'bg-teal-500/10 text-teal-600',
    denied: 'bg-rose-500/10 text-rose-600',
    resubmission_required: 'bg-orange-500/10 text-orange-600',
    resubmitted: 'bg-violet-500/10 text-violet-600',
    partially_paid: 'bg-cyan-500/10 text-cyan-600',
    paid: 'bg-emerald-600/10 text-emerald-700',
    closed: 'bg-gray-500/10 text-gray-600',
    cancelled: 'bg-gray-500/10 text-gray-600',
  }
  return styles[status] || styles.draft
}

const containerVariants = {
  hidden: { opacity: 0 },
  visible: { opacity: 1, transition: { staggerChildren: 0.08 } },
}

const itemVariants = {
  hidden: { opacity: 0, y: 20 },
  visible: { opacity: 1, y: 0, transition: { duration: 0.4, ease: 'easeOut' as const } },
}

interface KpiCard {
  labelKey: TranslationKey
  value: string
  icon: LucideIcon
  color: string
  bg: string
  change: string
  changeType: 'up' | 'down'
  changeLabelKey: TranslationKey
}

interface AgingBucket {
  key: string
  labelKey: TranslationKey
  color: string
}

interface FilterOption {
  key: string
  labelKey: TranslationKey
}

const agingBuckets: AgingBucket[] = [
  { key: 'days_0_30', labelKey: 'insurance.aging.days0_30', color: 'text-emerald-600' },
  { key: 'days_31_60', labelKey: 'insurance.aging.days31_60', color: 'text-amber-600' },
  { key: 'days_61_90', labelKey: 'insurance.aging.days61_90', color: 'text-orange-600' },
  { key: 'days_90_plus', labelKey: 'insurance.aging.days90Plus', color: 'text-rose-600' },
]

export function InsurancePage() {
  const { language } = useAppStore()
  const t = useT()
  const [searchQuery, setSearchQuery] = useState('')
  const [activeFilter, setActiveFilter] = useState('all')

  const { data: dashboard } = useInsuranceDashboard()
  const { data: claims = [], isLoading, error } = useInsuranceClaims()
  const { data: remittances = [] } = useInsuranceRemittances()

  const submitClaim = useInsuranceClaimAction('submit')
  const validateClaim = useInsuranceClaimAction('validate')
  const acknowledgeClaim = useInsuranceClaimAction('acknowledge')
  const closeClaim = useInsuranceClaimAction('close')
  const cancelClaim = useInsuranceClaimAction('cancel')

  const filters: FilterOption[] = [
    { key: 'all', labelKey: 'common.all' },
    { key: 'under_review', labelKey: 'status.underReview' },
    { key: 'submitted', labelKey: 'status.submitted' },
    { key: 'paid', labelKey: 'status.paid' },
    { key: 'denied', labelKey: 'status.denied' },
  ]

  const filteredClaims = claims.filter(claim => {
    const matchesFilter = activeFilter === 'all' || claim.status === activeFilter
    const matchesSearch = searchQuery === '' ||
      (claim.patient_name || '').toLowerCase().includes(searchQuery.toLowerCase()) ||
      claim.claim_number.toLowerCase().includes(searchQuery.toLowerCase()) ||
      (claim.payer_name || '').toLowerCase().includes(searchQuery.toLowerCase())
    return matchesFilter && matchesSearch
  })

  const totalClaimed = claims.reduce((s, c) => s + Number(c.total_claimed || 0), 0)
  const totalApproved = claims.reduce((s, c) => s + Number(c.total_approved || 0), 0)
  const totalDenied = claims.reduce((s, c) => s + Number(c.total_denied || 0), 0)
  const totalPaid = claims.reduce((s, c) => s + Number(c.total_paid || 0), 0)
  const unpaidClaims = claims.filter(c => ['submitted', 'acknowledged', 'under_review', 'accepted', 'partially_accepted'].includes(c.status)).length

  const kpiCards: KpiCard[] = [
    {
      labelKey: 'insurance.kpi.outstandingClaims',
      value: fmtNumber(dashboard?.outstanding_claims ?? claims.length, language),
      icon: FileText,
      color: 'text-[#038387]',
      bg: 'bg-[#038387]/10',
      change: fmtNumber(unpaidClaims, language),
      changeType: 'down',
      changeLabelKey: 'insurance.kpi.unpaid',
    },
    {
      labelKey: 'insurance.kpi.totalClaimed',
      value: fmtCurrency(totalClaimed, language, 'USD'),
      icon: DollarSign,
      color: 'text-amber-600',
      bg: 'bg-amber-500/10',
      change: fmtNumber(claims.length, language),
      changeType: 'up',
      changeLabelKey: 'insurance.kpi.claims',
    },
    {
      labelKey: 'insurance.kpi.approvedAmount',
      value: fmtCurrency(totalApproved, language, 'USD'),
      icon: CheckCircle2,
      color: 'text-emerald-600',
      bg: 'bg-emerald-500/10',
      change: `${fmtNumber(Number(dashboard?.denial_rate ?? 0), language)}%`,
      changeType: 'down',
      changeLabelKey: 'insurance.kpi.denialRate',
    },
    {
      labelKey: 'insurance.kpi.paidByInsurance',
      value: fmtCurrency(totalPaid, language, 'USD'),
      icon: Wallet,
      color: 'text-violet-600',
      bg: 'bg-violet-500/10',
      change: fmtNumber(remittances.length, language),
      changeType: 'up',
      changeLabelKey: 'insurance.kpi.remittances',
    },
  ]

  const handleAction = (action: 'validate' | 'submit' | 'acknowledge' | 'close' | 'cancel', claim: InsuranceClaim) => {
    const hooks = { validate: validateClaim, submit: submitClaim, acknowledge: acknowledgeClaim, close: closeClaim, cancel: cancelClaim }
    const hook = hooks[action]
    if (!hook) return
    hook.mutate({ uuid: claim.uuid })
  }

  const canValidate = (c: InsuranceClaim) => c.status === 'draft'
  const canSubmit = (c: InsuranceClaim) => ['ready', 'resubmitted'].includes(c.status)
  const canAcknowledge = (c: InsuranceClaim) => c.status === 'submitted'
  const canClose = (c: InsuranceClaim) => c.status === 'paid'
  const canCancel = (c: InsuranceClaim) => ['draft', 'ready'].includes(c.status)

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-xl sm:text-2xl md:text-3xl font-extrabold tracking-tight">{t('insurance.title')}</h1>
          <p className="text-muted-foreground text-sm mt-1">{t('insurance.subtitle')}</p>
        </div>
        <Badge variant="outline" className="bg-[#038387]/10 text-[#038387] border-[#038387]/30 px-3 py-1.5">
          <Shield className="w-3.5 h-3.5 me-1.5" />
          {t('insurance.fullRevenueCycle')}
        </Badge>
      </div>

      {/* KPI Summary Cards */}
      <motion.div
        className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4"
        variants={containerVariants}
        initial="hidden"
        animate="visible"
      >
        {kpiCards.map((kpi) => {
          const Icon = kpi.icon
          return (
            <motion.div key={kpi.labelKey} variants={itemVariants}>
              <Card className="medical-card kpi-card">
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div className="flex-1">
                      <p className="text-xs text-muted-foreground">{t(kpi.labelKey)}</p>
                      <p className="text-xl font-bold mt-1 tabular-nums">{kpi.value}</p>
                      <div className={`flex items-center gap-0.5 mt-1.5 text-[11px] font-medium ${kpi.changeType === 'up' ? 'text-emerald-600' : 'text-amber-600'}`}>
                        {kpi.changeType === 'up' ? <ArrowUpRight className="w-3 h-3" /> : <ArrowDownRight className="w-3 h-3" />}
                        <span>{kpi.change}</span>
                        <span className="text-muted-foreground font-normal">{t(kpi.changeLabelKey)}</span>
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

      {/* Aging Summary */}
      <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.4 }}>
        <Card className="bg-gradient-to-r from-[#038387]/5 to-transparent border-[#038387]/20">
          <CardContent className="p-4">
            <div className="flex items-center gap-3 mb-3">
              <div className="w-11 h-11 rounded-xl bg-[#038387]/10 flex items-center justify-center shadow-sm">
                <Clock className="w-5 h-5 text-[#038387]" />
              </div>
              <div>
                <p className="text-sm font-semibold">{t('insurance.aging.title')}</p>
                <p className="text-xs text-muted-foreground">{t('insurance.aging.subtitle')}</p>
              </div>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
              {agingBuckets.map(bucket => (
                <div key={bucket.key}>
                  <p className="text-xs text-muted-foreground">{t(bucket.labelKey)}</p>
                  <p className={`text-2xl font-bold mt-1 tabular-nums ${bucket.color}`}>
                    {fmtNumber(dashboard?.aging?.[bucket.key as keyof typeof dashboard.aging] ?? 0, language)}
                  </p>
                </div>
              ))}
            </div>
            {dashboard && Number(dashboard.average_days_to_adjudication) > 0 && (
              <div className="flex items-center gap-1.5 mt-3 text-[11px] text-muted-foreground">
                <Percent className="w-3 h-3 text-[#038387]" />
                {t('insurance.aging.averageDaysToAdjudication', { n: fmtNumber(Number(dashboard.average_days_to_adjudication), language) })}
              </div>
            )}
          </CardContent>
        </Card>
      </motion.div>

      {/* Search & Filters */}
      <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }}>
        <div className="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
          <div className="relative flex-1">
            <Search className="w-4 h-4 absolute start-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
            <Input
              placeholder={t('insurance.searchPlaceholder')}
              value={searchQuery}
              onChange={e => setSearchQuery(e.target.value)}
              className="ps-9 h-9"
            />
          </div>
          <div className="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0">
            {filters.map(f => (
              <Button
                key={f.key}
                variant={activeFilter === f.key ? 'default' : 'outline'}
                size="sm"
                onClick={() => setActiveFilter(f.key)}
                className={activeFilter === f.key ? 'bg-[#038387] hover:bg-[#038387]/90' : ''}
              >
                {t(f.labelKey)}
              </Button>
            ))}
          </div>
        </div>
      </motion.div>

      {/* Claims List */}
      <div className="space-y-3">
        {isLoading && (
          <Card className="medical-card">
            <CardContent className="p-8 flex items-center justify-center text-sm text-muted-foreground">
              {t('insurance.loading')}
            </CardContent>
          </Card>
        )}
        {!isLoading && error && (
          <Card className="medical-card border-rose-200 dark:border-rose-800/50">
            <CardContent className="p-6 flex items-center gap-3 text-sm text-rose-600">
              <AlertTriangle className="w-5 h-5" />
              {t('insurance.failedToLoadClaims')}
            </CardContent>
          </Card>
        )}
        <AnimatePresence mode="popLayout">
          {!isLoading && !error && filteredClaims.map((claim, index) => {
            const isDenied = claim.status === 'denied'
            const isPaid = claim.status === 'paid'
            return (
              <motion.div
                key={claim.uuid}
                layout
                initial={{ opacity: 0, y: 10 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -10, transition: { duration: 0.2 } }}
                transition={{ delay: index * 0.03, duration: 0.3 }}
              >
                <Card className={`medical-card hover-elevate ${isDenied ? 'border-rose-200 dark:border-rose-800/50' : ''} ${isPaid ? 'border-emerald-200 dark:border-emerald-800/50' : ''}`}>
                  <CardContent className="p-4">
                    <div className="flex flex-col lg:flex-row lg:items-center gap-3 lg:gap-4">
                      <div className="flex items-start gap-3 flex-1 min-w-0">
                        <div className={`w-10 h-10 rounded-lg flex items-center justify-center shrink-0 ${isDenied ? 'bg-rose-500/10' : isPaid ? 'bg-emerald-500/10' : 'bg-[#038387]/10'}`}>
                          {isDenied ? <AlertTriangle className="w-5 h-5 text-rose-600" /> : isPaid ? <CheckCircle2 className="w-5 h-5 text-emerald-600" /> : <Shield className="w-5 h-5 text-[#038387]" />}
                        </div>
                        <div className="flex-1 min-w-0">
                          <div className="flex items-center gap-2 flex-wrap">
                            <h3 className="text-sm font-semibold">{claim.claim_number}</h3>
                            <Badge className={`text-[10px] ${getStatusBadge(claim.status)}`}>
                              {t(statusKey(claim.status))}
                            </Badge>
                            {claim.version && Number(claim.version) > 1 && (
                              <Badge variant="outline" className="text-[10px] text-violet-600 bg-violet-500/10">
                                v{claim.version}
                              </Badge>
                            )}
                          </div>
                          <p className="text-xs text-muted-foreground mt-0.5">
                            {claim.patient_name || '—'} · {claim.payer_name || '—'}
                            {claim.invoice_number ? ` · ${claim.invoice_number}` : ''}
                          </p>
                          <div className="flex items-center gap-2 mt-1.5 flex-wrap">
                            <span className="flex items-center gap-1 text-[10px] text-muted-foreground">
                              <CalendarDays className="w-3 h-3" />
                              {claim.submitted_at ? fmtDate(claim.submitted_at, language) : t('insurance.notSubmittedYet')}
                            </span>
                            {claim.total_denied && Number(claim.total_denied) > 0 && (
                              <span className="flex items-center gap-1 text-[10px] text-rose-600">
                                <AlertTriangle className="w-3 h-3" />
                                {t('status.denied')}: {fmtCurrency(Number(claim.total_denied), language, 'USD')}
                              </span>
                            )}
                          </div>
                        </div>
                      </div>

                      <div className="flex items-center gap-4 lg:gap-6 shrink-0">
                        <div className="text-end">
                          <p className="text-[10px] text-muted-foreground">{t('insurance.col.claimed')}</p>
                          <p className="text-sm font-bold tabular-nums">{fmtCurrency(Number(claim.total_claimed), language, 'USD')}</p>
                        </div>
                        <div className="text-end">
                          <p className="text-[10px] text-muted-foreground">{t('status.approved')}</p>
                          <p className={`text-sm font-bold tabular-nums ${Number(claim.total_approved || 0) > 0 ? 'text-emerald-600' : 'text-muted-foreground'}`}>
                            {fmtCurrency(Number(claim.total_approved || 0), language, 'USD')}
                          </p>
                        </div>
                        <div className="text-end">
                          <p className="text-[10px] text-muted-foreground">{t('status.paid')}</p>
                          <p className={`text-sm font-bold tabular-nums ${Number(claim.total_paid || 0) > 0 ? 'text-violet-600' : 'text-muted-foreground'}`}>
                            {fmtCurrency(Number(claim.total_paid || 0), language, 'USD')}
                          </p>
                        </div>
                      </div>

                      <div className="flex items-center gap-2 shrink-0 lg:ms-2">
                        {canValidate(claim) && (
                          <Button variant="outline" size="sm" onClick={() => handleAction('validate', claim)} disabled={validateClaim.isPending}>
                            <CheckCheck className="w-3.5 h-3.5 me-1.5" />
                            {t('insurance.action.validate')}
                          </Button>
                        )}
                        {canSubmit(claim) && (
                          <Button size="sm" className="bg-[#038387] hover:bg-[#038387]/90 text-white" onClick={() => handleAction('submit', claim)} disabled={submitClaim.isPending}>
                            <Send className="w-3.5 h-3.5 me-1.5" />
                            {t('insurance.action.submit')}
                          </Button>
                        )}
                        {canAcknowledge(claim) && (
                          <Button variant="outline" size="sm" onClick={() => handleAction('acknowledge', claim)} disabled={acknowledgeClaim.isPending}>
                            <CheckCheck className="w-3.5 h-3.5 me-1.5" />
                            {t('insurance.action.acknowledge')}
                          </Button>
                        )}
                        {canClose(claim) && (
                          <Button variant="outline" size="sm" className="text-emerald-600" onClick={() => handleAction('close', claim)} disabled={closeClaim.isPending}>
                            <Lock className="w-3.5 h-3.5 me-1.5" />
                            {t('common.close')}
                          </Button>
                        )}
                        {canCancel(claim) && (
                          <Button variant="ghost" size="sm" className="text-rose-600" onClick={() => handleAction('cancel', claim)} disabled={cancelClaim.isPending}>
                            <RotateCcw className="w-3.5 h-3.5 me-1.5" />
                            {t('common.cancel')}
                          </Button>
                        )}
                      </div>
                    </div>
                  </CardContent>
                </Card>
              </motion.div>
            )
          })}
        </AnimatePresence>
        {!isLoading && !error && filteredClaims.length === 0 && (
          <Card className="medical-card">
            <CardContent className="p-8 flex flex-col items-center gap-2 text-sm text-muted-foreground">
              <Scale className="w-8 h-8 opacity-40" />
              {t('insurance.noMatchingClaims')}
            </CardContent>
          </Card>
        )}
      </div>

      {/* Remittances */}
      {remittances.length > 0 && (
        <motion.div initial={{ opacity: 0, y: 15 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.5 }}>
          <Card className="medical-card">
            <CardHeader className="pb-2">
              <CardTitle className="text-sm flex items-center gap-2">
                <Wallet className="w-4 h-4 text-[#038387]" />
                {t('insurance.remittances.title')}
              </CardTitle>
              <CardDescription className="text-xs">{t('insurance.remittances.subtitle')}</CardDescription>
            </CardHeader>
            <CardContent className="pt-0">
              <div className="divide-y divide-border/60">
                {remittances.slice(0, 5).map(rem => (
                  <div key={rem.uuid} className="py-3 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-3 min-w-0">
                      <div className="w-9 h-9 rounded-lg bg-violet-500/10 flex items-center justify-center shrink-0">
                        <DollarSign className="w-4 h-4 text-violet-600" />
                      </div>
                      <div className="min-w-0">
                        <p className="text-sm font-semibold">{rem.remittance_number}</p>
                        <p className="text-xs text-muted-foreground truncate">{rem.payer_name || '—'}</p>
                      </div>
                    </div>
                    <div className="flex items-center gap-4 shrink-0">
                      <Badge className={`text-[10px] ${getStatusBadge(rem.status)}`}>{t(statusKey(rem.status))}</Badge>
                      <p className="text-sm font-bold tabular-nums">{fmtCurrency(Number(rem.total_amount), language, 'USD')}</p>
                    </div>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        </motion.div>
      )}

      <p className="text-[11px] text-muted-foreground text-center">
        <Shield className="w-3 h-3 inline me-1 opacity-60" />
        {t('insurance.dataSourceNote')}
      </p>
    </div>
  )
}
