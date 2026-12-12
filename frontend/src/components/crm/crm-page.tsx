'use client'
import { useT } from '@/lib/i18n';

import { useAppStore } from '@/store/app-store'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { ScrollArea } from '@/components/ui/scroll-area'
import { Progress } from '@/components/ui/progress'
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip'
import {
  Users, Target, Megaphone, Star, Plus, TrendingUp, TrendingDown,
  Phone, Mail, Calendar, ArrowRight, ArrowLeft, DollarSign, Eye,
  MousePointerClick, BarChart3, Clock, AlertCircle, CheckCircle2,
  PhoneCall, Send, CalendarClock, UserCheck, Heart, MessageSquare,
  ThumbsUp, ThumbsDown, Zap, Award, Timer
} from 'lucide-react'
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip as RTooltip,
  ResponsiveContainer, PieChart, Pie, Cell
} from 'recharts'
import { motion } from 'framer-motion'
import { useState } from 'react'
import { toast } from 'sonner'

// ─── Data ───────────────────────────────────────────────────────────────────

const funnelStages = [
  { key: 'awareness', label: 'Awareness', labelAr: 'الوعي', count: 2840, pct: 100 },
  { key: 'interest', label: 'Interest', labelAr: 'الاهتمام', count: 1680, pct: 59 },
  { key: 'appointment', label: 'Appointment', labelAr: 'الموعد', count: 920, pct: 32 },
  { key: 'treatment', label: 'Treatment', labelAr: 'العلاج', count: 540, pct: 19 },
  { key: 'followup', label: 'Follow-up', labelAr: 'المتابعة', count: 380, pct: 13 },
  { key: 'retention', label: 'Retention', labelAr: 'الاحتفاظ', count: 295, pct: 10 },
]

const funnelColors = ['#038387', '#06919a', '#0ea5a0', '#10b981', '#34d399', '#6ee7b7']

const kanbanColumns = [
  {
    key: 'new' as const,
    label: 'New',
    labelAr: 'جديد',
    color: 'border-t-blue-500',
    leads: [
      { id: 1, name: 'Robert Chen', value: 2500, source: 'Website', lastContact: '2026-12-11', priority: 'high' as const, initials: 'RC' },
      { id: 5, name: 'James Thompson', value: 1500, source: 'Insurance Partner', lastContact: '2026-12-12', priority: 'medium' as const, initials: 'JT' },
      { id: 9, name: 'Yuki Tanaka', value: 3800, source: 'Referral', lastContact: '2026-12-12', priority: 'high' as const, initials: 'YT' },
    ]
  },
  {
    key: 'contacted' as const,
    label: 'Contacted',
    labelAr: 'تم التواصل',
    color: 'border-t-amber-500',
    leads: [
      { id: 2, name: 'Sarah Miller', value: 1800, source: 'Referral', lastContact: '2026-12-10', priority: 'medium' as const, initials: 'SM' },
      { id: 10, name: 'David Park', value: 2100, source: 'Social Media', lastContact: '2026-12-09', priority: 'low' as const, initials: 'DP' },
    ]
  },
  {
    key: 'qualified' as const,
    label: 'Qualified',
    labelAr: 'مؤهل',
    color: 'border-t-violet-500',
    leads: [
      { id: 3, name: 'Andrew Callahan', value: 3200, source: 'Social Media', lastContact: '2026-12-09', priority: 'high' as const, initials: 'AC' },
      { id: 11, name: 'Elena Petrova', value: 2800, source: 'Event', lastContact: '2026-12-08', priority: 'medium' as const, initials: 'EP' },
      { id: 12, name: 'Kevin O\'Brien', value: 4100, source: 'Walk-in', lastContact: '2026-12-10', priority: 'high' as const, initials: 'KO' },
    ]
  },
  {
    key: 'proposal' as const,
    label: 'Proposal',
    labelAr: 'عرض سعر',
    color: 'border-t-cyan-500',
    leads: [
      { id: 4, name: 'Lisa Wong', value: 4500, source: 'Walk-in', lastContact: '2026-12-08', priority: 'high' as const, initials: 'LW' },
      { id: 13, name: 'Nina Schmidt', value: 3600, source: 'Website', lastContact: '2026-12-07', priority: 'medium' as const, initials: 'NS' },
    ]
  },
  {
    key: 'won' as const,
    label: 'Won / Lost',
    labelAr: 'مكتسب / خاسر',
    color: 'border-t-emerald-500',
    leads: [
      { id: 7, name: 'Grace Sullivan', value: 3500, source: 'Referral', lastContact: '2026-12-06', priority: 'high' as const, initials: 'GS', won: true },
      { id: 14, name: 'Marco Rossi', value: 2200, source: 'Insurance Partner', lastContact: '2026-12-05', priority: 'medium' as const, initials: 'MR', won: true },
      { id: 8, name: 'Tom Anderson', value: 2000, source: 'Event', lastContact: '2026-12-05', priority: 'low' as const, initials: 'TA', won: false },
    ]
  },
]

const campaigns = [
  { id: 1, name: 'Health Screening Drive', nameAr: 'حملة فحص الصحة', status: 'active', type: 'Offline', budget: 15000, spent: 8500, leads: 45, conversions: 12, revenue: 28800, channel: 'Offline' },
  { id: 2, name: 'Winter Wellness Campaign', nameAr: 'حملة العافية الشتوية', status: 'active', type: 'Digital', budget: 8000, spent: 5200, leads: 120, conversions: 28, revenue: 42000, channel: 'Digital' },
  { id: 3, name: 'Pediatric Care Awareness', nameAr: 'التوعية برعاية الأطفال', status: 'active', type: 'Social Media', budget: 5000, spent: 3800, leads: 78, conversions: 15, revenue: 19500, channel: 'Social Media' },
  { id: 4, name: 'New Year Resolution Health', nameAr: 'صحة عادات السنة الجديدة', status: 'completed', type: 'Email', budget: 3000, spent: 3000, leads: 95, conversions: 22, revenue: 31200, channel: 'Email' },
  { id: 5, name: 'Diabetes Awareness Month', nameAr: 'شهر التوعية بالسكري', status: 'completed', type: 'Multi-channel', budget: 20000, spent: 19500, leads: 200, conversions: 45, revenue: 72500, channel: 'Multi-channel' },
]

const channelData = [
  { name: 'Digital', nameAr: 'رقمي', revenue: 42000, cost: 5200 },
  { name: 'Email', nameAr: 'بريد إلكتروني', revenue: 31200, cost: 3000 },
  { name: 'Social Media', nameAr: 'وسائل التواصل', revenue: 19500, cost: 3800 },
  { name: 'Offline', nameAr: 'غير متصل', revenue: 28800, cost: 8500 },
  { name: 'Multi-channel', nameAr: 'متعدد القنوات', revenue: 72500, cost: 19500 },
]

const followUps = [
  { id: 1, patient: 'Sarah Miller', phone: '+1 (312) 555-0401', type: 'call' as const, due: '2026-12-11', staff: 'Dr. Claire Bennett', overdue: true },
  { id: 2, patient: 'Robert Chen', phone: '+1 (312) 555-0402', type: 'email' as const, due: '2026-12-11', staff: 'Nurse Rachel Kim', overdue: true },
  { id: 3, patient: 'Andrew Callahan', phone: '+1 (312) 555-0403', type: 'visit' as const, due: '2026-12-13', staff: 'Dr. Ethan Brooks', overdue: false },
  { id: 4, patient: 'Lisa Wong', phone: '+1 (312) 555-0404', type: 'call' as const, due: '2026-12-14', staff: 'Lincoln Park Desk', overdue: false },
  { id: 5, patient: 'Grace Sullivan', phone: '+1 (312) 555-0405', type: 'email' as const, due: '2026-12-15', staff: 'Dr. Maya Patel', overdue: false },
  { id: 6, patient: 'James Thompson', phone: '+1 (312) 555-0406', type: 'visit' as const, due: '2026-12-16', staff: 'Nurse Rachel Kim', overdue: false },
]

const ratingDistribution = [
  { stars: 5, count: 142 },
  { stars: 4, count: 87 },
  { stars: 3, count: 34 },
  { stars: 2, count: 12 },
  { stars: 1, count: 5 },
]

const reviews = [
  { id: 1, name: 'Hannah Caldwell', rating: 5, date: '2026-12-12', text: 'Exceptional care and very professional staff. Dr. Claire Bennett explained every step clearly.', textAr: 'رعاية استثنائية وطاقم عمل محترف جداً. شرحت الدكتورة كلير بينيت كل شيء بوضوح.' },
  { id: 2, name: 'John Parker', rating: 4, date: '2026-12-11', text: 'Great experience at Lincoln Park Main Clinic. Smooth check-in and thorough follow-up.', textAr: 'تجربة رائعة بشكل عام ومتابعة ممتازة.' },
  { id: 3, name: 'Rebecca Walsh', rating: 5, date: '2026-12-10', text: 'Telemedicine video visits make renewing prescriptions effortless. Highly responsive team.', textAr: 'استشارات الطب عن بعد سهّلت المتابعة وتجديد الوصفات بشكل كبير.' },
  { id: 4, name: 'Elena Morales', rating: 4, date: '2026-12-09', text: 'Very satisfied with post-op orthopedic recovery care at River North Medical Center.', textAr: 'راضية جداً عن رعاية المتابعة بعد عمليتي. أنصح بشدة.' },
]

const referralSources = [
  { name: 'Referral', nameAr: 'إحالة', value: 312, color: '#038387' },
  { name: 'Walk-in', nameAr: 'دخول مباشر', value: 198, color: '#0ea5a0' },
  { name: 'Website', nameAr: 'الموقع', value: 245, color: '#10b981' },
  { name: 'Social Media', nameAr: 'وسائل التواصل', value: 167, color: '#f59e0b' },
  { name: 'Insurance Partner', nameAr: 'شريك التأمين', value: 134, color: '#8b5cf6' },
  { name: 'Event', nameAr: 'فعالية', value: 89, color: '#ec4899' },
]

// ─── Helpers ────────────────────────────────────────────────────────────────

function getPriorityColor(priority: string) {
  const map: Record<string, string> = {
    high: 'bg-rose-500/10 text-rose-600 border-rose-500/20',
    medium: 'bg-amber-500/10 text-amber-600 border-amber-500/20',
    low: 'bg-sky-500/10 text-sky-600 border-sky-500/20',
  }
  return map[priority] || ''
}

function getPriorityLabel(priority: string, isAr: boolean) {
  const map: Record<string, { en: string; ar: string }> = {
    high: { en: 'High', ar: 'عالي' },
    medium: { en: 'Med', ar: 'متوسط' },
    low: { en: 'Low', ar: 'منخفض' },
  }
  return map[priority]?.[isAr ? 'ar' : 'en'] || priority
}

function getFollowUpIcon(type: string) {
  if (type === 'call') return PhoneCall
  if (type === 'email') return Send
  return CalendarClock
}

function getFollowUpLabel(type: string, isAr: boolean) {
  const map: Record<string, { en: string; ar: string }> = {
    call: { en: 'Call', ar: 'مكالمة' },
    email: { en: 'Email', ar: 'بريد' },
    visit: { en: 'Visit', ar: 'زيارة' },
  }
  return map[type]?.[isAr ? 'ar' : 'en'] || type
}

function getFollowUpTypeBg(type: string) {
  if (type === 'call') return 'bg-blue-500/10 text-blue-600'
  if (type === 'email') return 'bg-violet-500/10 text-violet-600'
  return 'bg-amber-500/10 text-amber-600'
}

// ─── Star Rating Component ──────────────────────────────────────────────────

function StarRating({ rating }: { rating: number }) {
  return (
    <div className="flex items-center gap-0.5">
      {[1, 2, 3, 4, 5].map((s) => (
        <Star
          key={s}
          className={`w-3.5 h-3.5 ${s <= rating ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground/30'}`}
        />
      ))}
    </div>
  )
}

// ─── Main Component ─────────────────────────────────────────────────────────

export function CRMPage() {
  const { language } = useAppStore()
  const t = useT()
  const isAr = language === 'ar'
  const [activeFunnelStage, setActiveFunnelStage] = useState<string | null>(null)
  const [selectedReferral, setSelectedReferral] = useState<string | null>(null)
  const [visibleFollowUps, setVisibleFollowUps] = useState(followUps)

  const totalLeads = kanbanColumns.reduce((sum, col) => sum + col.leads.length, 0)
  const wonLeadsCol = kanbanColumns[4]
  const wonLeads = wonLeadsCol ? wonLeadsCol.leads.filter(l => 'won' in l && l.won).length : 0
  const conversionRate = Math.round((wonLeads / totalLeads) * 100)
  const activeCampaigns = campaigns.filter(c => c.status === 'active').length
  const satisfactionScore = 4.6
  const npsScore = 72
  const totalPipelineValue = kanbanColumns.reduce((sum, col) => sum + col.leads.reduce((s, l) => s + l.value, 0), 0)
  const avgResponseTime = '2.4h'

  const kpiCards = [
    { label: t('crm.TotalLeads'), value: totalLeads, icon: Users, color: 'text-[#038387]', bg: 'bg-[#038387]/10', change: '+12%', up: true },
    { label: t('crm.ConversionRate'), value: `${conversionRate}%`, icon: Target, color: 'text-emerald-600', bg: 'bg-emerald-500/10', change: '+5.2%', up: true },
    { label: t('crm.ActiveCampaigns'), value: activeCampaigns, icon: Megaphone, color: 'text-violet-600', bg: 'bg-violet-500/10', change: `${campaigns.length} ${t('crm.total')}`, up: true },
    { label: t('crm.Satisfaction'), value: `${satisfactionScore}/5`, icon: Star, color: 'text-amber-600', bg: 'bg-amber-500/10', change: '+0.2', up: true },
    { label: t('crm.PipelineValue'), value: `$${totalPipelineValue.toLocaleString()}`, icon: DollarSign, color: 'text-teal-600', bg: 'bg-teal-500/10', change: '+18%', up: true },
    { label: t('crm.AvgResponse'), value: avgResponseTime, icon: Timer, color: 'text-orange-600', bg: 'bg-orange-500/10', change: '-15%', up: false },
  ]

  return (
    <TooltipProvider>
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-2xl md:text-3xl font-extrabold tracking-tight">{t('crm.CRMMarketing')}</h1>
          <p className="text-muted-foreground text-sm mt-1">
            {t('crm.LeadManagementCampai')}
          </p>
        </div>
        <div className="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
          <Button variant="outline" size="sm" className="hover-elevate">
            <BarChart3 className={`w-4 h-4 ${t('crm.me2')}`} />
            {t('crm.Analytics')}
          </Button>
          <Button size="sm" className="bg-[#038387] hover:bg-[#038387]/90 text-white hover-elevate">
            <Plus className={`w-4 h-4 ${t('crm.me2')}`} />
            {t('crm.NewLead')}
          </Button>
        </div>
      </div>

      {/* KPI Cards */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
        {kpiCards.map((kpi, index) => {
          const Icon = kpi.icon
          return (
            <motion.div
              key={kpi.label}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.04 }}
            >
              <Card className="kpi-card cursor-pointer hover:border-primary/20 hover-elevate">
                <CardContent className="p-4">
                  <div className="flex items-start justify-between">
                    <div className="space-y-1">
                      <p className="text-[11px] text-muted-foreground font-medium">{kpi.label}</p>
                      <p className="text-xl font-extrabold tracking-tight">{kpi.value}</p>
                      <div className="flex items-center gap-1">
                        {kpi.up ? (
                          <TrendingUp className="w-3 h-3 text-emerald-500" />
                        ) : (
                          <TrendingDown className="w-3 h-3 text-emerald-500" />
                        )}
                        <span className={`text-[11px] font-medium ${kpi.up ? 'text-emerald-500' : 'text-emerald-500'}`}>
                          {kpi.change}
                        </span>
                      </div>
                    </div>
                    <div className={`w-10 h-10 rounded-xl ${kpi.bg} flex items-center justify-center shrink-0`}>
                      <Icon className={`w-4 h-4 ${kpi.color}`} />
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* ─── 1. Patient Engagement Funnel ──────────────────────────────────── */}
      <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }}>
        <Card className="border-[#038387]/20">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-[#038387]/10 flex items-center justify-center">
                  <Zap className="w-5 h-5 text-[#038387]" />
                </div>
                <div>
                  <CardTitle className="text-base font-semibold">{t('crm.PatientEngagementFun')}</CardTitle>
                  <CardDescription className="text-xs">
                    {t('crm.CompletePatientJourn')}
                  </CardDescription>
                </div>
              </div>
              <Badge variant="secondary" className="text-xs">
                {t('crm.Total')}: {(funnelStages[0]?.count ?? 0).toLocaleString()} {t('crm.prospects')}
              </Badge>
            </div>
          </CardHeader>
          <CardContent className="pb-5">
            <div className="flex flex-col items-center gap-1.5">
              {funnelStages.map((stage, i) => {
                const widthPct = 100 - i * 12
                const isActive = activeFunnelStage === stage.key
                const prevStage = funnelStages[i - 1]
                const convRate = i > 0 && prevStage
                  ? Math.round((stage.count / prevStage.count) * 100)
                  : null
                return (
                  <Tooltip key={stage.key}>
                    <TooltipTrigger asChild>
                      <motion.div
                        className={`relative flex items-center justify-between rounded-lg cursor-pointer transition-all ${
                          isActive ? 'ring-2 ring-[#038387]/40' : ''
                        }`}
                        style={{ width: `${widthPct}%`, minHeight: '44px' }}
                        whileHover={{ scale: 1.02 }}
                        onClick={() => setActiveFunnelStage(isActive ? null : stage.key)}
                      >
                        <div
                          className="absolute inset-0 rounded-lg"
                          style={{ backgroundColor: funnelColors[i], opacity: 0.15 }}
                        />
                        <div
                          className="absolute inset-y-0 start-0 rounded-s-lg"
                          style={{ width: '4px', backgroundColor: funnelColors[i] }}
                        />
                        <div className="relative flex items-center justify-between w-full px-4 py-2.5">
                          <div className="flex items-center gap-3">
                            <span className="text-sm font-semibold" style={{ color: funnelColors[i] }}>
                              {isAr ? stage.labelAr : stage.label}
                            </span>
                          </div>
                          <div className="flex items-center gap-4">
                            <span className="text-sm font-bold">{stage.count.toLocaleString()}</span>
                            <div className="flex items-center gap-1.5">
                              <Badge variant="outline" className="text-[10px] px-1.5 py-0 font-semibold" style={{ borderColor: funnelColors[i], color: funnelColors[i] }}>
                                {stage.pct}%
                              </Badge>
                              {convRate !== null && (
                                <span className="text-[10px] text-muted-foreground">
                                  {t('crm.conv')} {convRate}%
                                </span>
                              )}
                            </div>
                          </div>
                        </div>
                      </motion.div>
                    </TooltipTrigger>
                    <TooltipContent>
                      <p className="text-xs font-medium">{isAr ? stage.labelAr : stage.label}: {stage.count.toLocaleString()} {t('crm.prospects')}</p>
                      {convRate !== null && <p className="text-[10px] text-muted-foreground">{t('crm.ConversionFromPrevio')}: {convRate}%</p>}
                    </TooltipContent>
                  </Tooltip>
                )
              })}
            </div>
            {/* Funnel summary bar */}
            <div className="mt-4 flex flex-wrap items-center gap-4 text-xs text-muted-foreground">
              <div className="flex items-center gap-1.5">
                <TrendingUp className="w-3.5 h-3.5 text-emerald-500" />
                <span>{t('crm.OverallConversion')}: <strong className="text-foreground">{funnelStages[funnelStages.length - 1]?.pct ?? 0}%</strong></span>
              </div>
              <div className="flex items-center gap-1.5">
                <Users className="w-3.5 h-3.5 text-[#038387]" />
                <span>{t('crm.RetainedPatients')}: <strong className="text-foreground">{(funnelStages[funnelStages.length - 1]?.count ?? 0).toLocaleString()}</strong></span>
              </div>
              <div className="flex items-center gap-1.5">
                <Target className="w-3.5 h-3.5 text-violet-500" />
                <span>{t('crm.BestConversion')}: <strong className="text-foreground">{t('crm.AwarenessInterest')} (59%)</strong></span>
              </div>
            </div>
          </CardContent>
        </Card>
      </motion.div>

      {/* ─── 2. Lead Kanban Pipeline ──────────────────────────────────────── */}
      <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.15 }}>
        <Card className="border-[#038387]/20">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-[#038387]/10 flex items-center justify-center">
                  <Target className="w-5 h-5 text-[#038387]" />
                </div>
                <div>
                  <CardTitle className="text-base font-semibold">{t('crm.LeadPipeline')}</CardTitle>
                  <CardDescription className="text-xs">
                    {t('crm.KanbanBoardForLeadSt')}
                  </CardDescription>
                </div>
              </div>
              <div className="flex items-center gap-2">
                <Badge variant="secondary" className="text-xs">${totalPipelineValue.toLocaleString()} {t('crm.total')}</Badge>
              </div>
            </div>
          </CardHeader>
          <CardContent className="p-0">
            <div className="overflow-x-auto">
              <div className="flex gap-3 p-4 min-w-[900px]">
                {kanbanColumns.map((col) => (
                  <div key={col.key} className={`flex-1 min-w-[170px] rounded-xl border border-t-2 ${col.color} bg-muted/20`}>
                    {/* Column header */}
                    <div className="px-3 py-2.5 border-b border-border/50">
                      <div className="flex items-center justify-between">
                        <span className="text-xs font-semibold">{isAr ? col.labelAr : col.label}</span>
                        <Badge variant="secondary" className="text-[10px] px-1.5 py-0 h-5">
                          {col.leads.length}
                        </Badge>
                      </div>
                    </div>
                    {/* Cards */}
                    <div className="p-2 space-y-2">
                      {col.leads.map((lead) => (
                        <motion.div
                          key={lead.id}
                          whileHover={{ y: -2 }}
                          className="bg-background rounded-lg border p-3 shadow-sm hover-elevate cursor-pointer"
                        >
                          <div className="flex items-start justify-between mb-2">
                            <div className="flex items-center gap-2">
                              <div className="w-7 h-7 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                                <span className="text-[10px] font-bold text-[#038387]">{lead.initials}</span>
                              </div>
                              <span className="text-xs font-semibold truncate max-w-[100px]">{lead.name}</span>
                            </div>
                            <Badge className={`text-[9px] px-1 py-0 border ${getPriorityColor(lead.priority)}`}>
                              {getPriorityLabel(lead.priority, isAr)}
                            </Badge>
                          </div>
                          <div className="space-y-1.5">
                            <div className="flex items-center justify-between">
                              <span className="text-xs font-bold text-[#038387]">${lead.value.toLocaleString()}</span>
                              {'won' in lead && (
                                <Badge className={`text-[9px] px-1 py-0 ${lead.won ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600'}`}>
                                  {lead.won ? (t('crm.Won')) : (t('crm.Lost'))}
                                </Badge>
                              )}
                            </div>
                            <p className="text-[10px] text-muted-foreground">
                              {lead.source} · {lead.lastContact}
                            </p>
                            {/* Action buttons */}
                            <div className="flex items-center gap-1 pt-1 border-t border-border/50">
                              <Tooltip>
                                <TooltipTrigger asChild>
                                  <Button variant="ghost" size="sm" className="h-6 w-6 p-0">
                                    <Phone className="w-3 h-3 text-blue-500" />
                                  </Button>
                                </TooltipTrigger>
                                <TooltipContent><p className="text-[10px]">{t('crm.Call')}</p></TooltipContent>
                              </Tooltip>
                              <Tooltip>
                                <TooltipTrigger asChild>
                                  <Button variant="ghost" size="sm" className="h-6 w-6 p-0">
                                    <Mail className="w-3 h-3 text-violet-500" />
                                  </Button>
                                </TooltipTrigger>
                                <TooltipContent><p className="text-[10px]">{t('crm.Email')}</p></TooltipContent>
                              </Tooltip>
                              <Tooltip>
                                <TooltipTrigger asChild>
                                  <Button variant="ghost" size="sm" className="h-6 w-6 p-0">
                                    <Calendar className="w-3 h-3 text-amber-500" />
                                  </Button>
                                </TooltipTrigger>
                                <TooltipContent><p className="text-[10px]">{t('crm.Schedule')}</p></TooltipContent>
                              </Tooltip>
                            </div>
                          </div>
                        </motion.div>
                      ))}
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </CardContent>
        </Card>
      </motion.div>

      {/* ─── 3. Campaign Performance Dashboard ───────────────────────────── */}
      <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }}>
        <Card className="border-[#038387]/20">
          <CardHeader className="pb-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-[#038387]/10 flex items-center justify-center">
                  <Megaphone className="w-5 h-5 text-[#038387]" />
                </div>
                <div>
                  <CardTitle className="text-base font-semibold">{t('crm.CampaignPerformance')}</CardTitle>
                  <CardDescription className="text-xs">
                    {t('crm.ROIComparisonAndCost')}
                  </CardDescription>
                </div>
              </div>
              <Button variant="outline" size="sm" className="hover-elevate">
                <Megaphone className={`w-4 h-4 ${t('crm.me2')}`} />
                {t('crm.NewCampaign')}
              </Button>
            </div>
          </CardHeader>
          <CardContent className="space-y-5">
            {/* Campaign cards */}
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              {campaigns.map((c) => {
                const roi = Math.round(((c.revenue - c.spent) / c.spent) * 100)
                const cpl = Math.round(c.spent / c.leads)
                const cpc = Math.round(c.spent / c.conversions)
                const progressPct = Math.round((c.spent / c.budget) * 100)
                return (
                  <motion.div key={c.id} whileHover={{ y: -2 }} className="rounded-xl border bg-background p-4 hover-elevate cursor-pointer">
                    <div className="flex items-start justify-between mb-3">
                      <div className="flex-1 min-w-0">
                        <p className="text-sm font-semibold truncate">{isAr ? c.nameAr : c.name}</p>
                        <div className="flex items-center gap-1.5 mt-1">
                          <Badge variant="secondary" className="text-[10px] px-1.5 py-0">{c.type}</Badge>
                          <Badge className={`text-[10px] px-1.5 py-0 ${c.status === 'active' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-gray-100 text-gray-500'}`}>
                            {c.status === 'active' ? (t('crm.Active')) : (t('crm.Completed'))}
                          </Badge>
                        </div>
                      </div>
                      <div className={`w-12 h-12 rounded-xl flex flex-col items-center justify-center ${roi >= 200 ? 'bg-emerald-500/10' : roi >= 100 ? 'bg-amber-500/10' : 'bg-rose-500/10'}`}>
                        <span className={`text-xs font-bold ${roi >= 200 ? 'text-emerald-600' : roi >= 100 ? 'text-amber-600' : 'text-rose-600'}`}>{roi}%</span>
                        <span className="text-[9px] text-muted-foreground">ROI</span>
                      </div>
                    </div>
                    {/* Budget progress */}
                    <div className="space-y-1 mb-3">
                      <div className="flex justify-between text-[10px] text-muted-foreground">
                        <span>${c.spent.toLocaleString()} / ${c.budget.toLocaleString()}</span>
                        <span>{progressPct}%</span>
                      </div>
                      <Progress value={progressPct} className="h-1.5" />
                    </div>
                    {/* Metrics grid */}
                    <div className="grid grid-cols-3 gap-2">
                      <div className="text-center p-1.5 rounded-md bg-muted/40">
                        <p className="text-xs font-bold">{c.leads}</p>
                        <p className="text-[9px] text-muted-foreground">{t('crm.Leads')}</p>
                      </div>
                      <div className="text-center p-1.5 rounded-md bg-muted/40">
                        <p className="text-xs font-bold">${cpl}</p>
                        <p className="text-[9px] text-muted-foreground">{t('crm.CPL')}</p>
                      </div>
                      <div className="text-center p-1.5 rounded-md bg-muted/40">
                        <p className="text-xs font-bold">${cpc}</p>
                        <p className="text-[9px] text-muted-foreground">{t('crm.CPC')}</p>
                      </div>
                    </div>
                    {/* Revenue & conversions */}
                    <div className="flex items-center justify-between mt-3 pt-2 border-t border-border/50">
                      <div className="flex items-center gap-1">
                        <DollarSign className="w-3 h-3 text-emerald-500" />
                        <span className="text-xs font-semibold text-emerald-600">${c.revenue.toLocaleString()}</span>
                        <span className="text-[10px] text-muted-foreground">{t('crm.revenue')}</span>
                      </div>
                      <div className="flex items-center gap-1">
                        <CheckCircle2 className="w-3 h-3 text-[#038387]" />
                        <span className="text-xs font-semibold">{c.conversions}</span>
                        <span className="text-[10px] text-muted-foreground">{t('crm.convs')}</span>
                      </div>
                    </div>
                  </motion.div>
                )
              })}
            </div>

            {/* Channel Performance Bar Chart */}
            <div className="rounded-xl border bg-muted/20 p-4">
              <p className="text-sm font-semibold mb-3">{t('crm.ChannelPerformanceCo')}</p>
              <ResponsiveContainer width="100%" height={220}>
                <BarChart data={channelData} barGap={4}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="hsl(var(--border))" />
                  <XAxis dataKey={t('crm.name')} tick={{ fontSize: 11 }} />
                  <YAxis tick={{ fontSize: 11 }} tickFormatter={(v) => `$${(v / 1000).toFixed(0)}k`} />
                  <RTooltip
                    contentStyle={{ fontSize: 12, borderRadius: 8, border: '1px solid hsl(var(--border))' }}
                    formatter={(value: number, name: string) => [
                      `$${value.toLocaleString()}`,
                      name === 'revenue' ? (t('crm.Revenue')) : (t('crm.Cost'))
                    ]}
                  />
                  <Bar dataKey="revenue" fill="#038387" radius={[4, 4, 0, 0]} name="revenue" />
                  <Bar dataKey="cost" fill="#0ea5a0" radius={[4, 4, 0, 0]} name="cost" opacity={0.6} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </CardContent>
        </Card>
      </motion.div>

      {/* ─── Bottom Grid: Follow-ups, Satisfaction, Referrals ─────────────── */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {/* ─── 4. Follow-up Reminders ─────────────────────────────────────── */}
        <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.25 }}>
          <Card className="h-full border-[#038387]/20">
            <CardHeader className="pb-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 rounded-xl bg-amber-500/10 flex items-center justify-center">
                    <Clock className="w-5 h-5 text-amber-600" />
                  </div>
                  <div>
                    <CardTitle className="text-base font-semibold">{t('crm.FollowUpReminders')}</CardTitle>
                    <CardDescription className="text-xs">
                      {visibleFollowUps.filter(f => f.overdue).length} {t('crm.overdue')}
                    </CardDescription>
                  </div>
                </div>
              </div>
            </CardHeader>
            <CardContent className="p-0">
              <ScrollArea className="h-[420px]">
                <div className="divide-y">
                  {visibleFollowUps.map((fu) => {
                    const FUIcon = getFollowUpIcon(fu.type)
                    return (
                      <div key={fu.id} className={`flex items-center gap-3 px-4 py-3 hover:bg-muted/30 transition-colors cursor-pointer ${fu.overdue ? 'bg-rose-500/5' : ''}`}>
                        <div className={`w-9 h-9 rounded-lg ${getFollowUpTypeBg(fu.type)} flex items-center justify-center shrink-0`}>
                          <FUIcon className="w-4 h-4" />
                        </div>
                        <div className="flex-1 min-w-0">
                          <div className="flex items-center gap-2">
                            <p className="text-sm font-medium truncate">{fu.patient}</p>
                            {fu.overdue && (
                              <Badge className="bg-rose-500/10 text-rose-600 text-[9px] px-1 py-0 border border-rose-500/20">
                                <AlertCircle className={`w-2.5 h-2.5 ${t('crm.me05')}`} />
                                {t('crm.Overdue')}
                              </Badge>
                            )}
                          </div>
                          <div className="flex items-center gap-2 mt-0.5">
                            <Badge variant="secondary" className="text-[9px] px-1 py-0">
                              {getFollowUpLabel(fu.type, isAr)}
                            </Badge>
                            <span className="text-[10px] text-muted-foreground">{fu.due}</span>
                            <span className="text-[10px] text-muted-foreground">· {fu.staff}</span>
                          </div>
                        </div>
                        <div className="flex items-center gap-1 shrink-0">
                          <Tooltip>
                            <TooltipTrigger asChild>
                              <Button variant="ghost" size="sm" className="h-7 w-7 p-0" onClick={() => { window.location.href = `tel:${fu.phone}` }}>
                                <Phone className="w-3.5 h-3.5" />
                              </Button>
                            </TooltipTrigger>
                            <TooltipContent><p className="text-[10px]">{t('crm.Call')}</p></TooltipContent>
                          </Tooltip>
                          <Tooltip>
                            <TooltipTrigger asChild>
                              <Button variant="ghost" size="sm" className="h-7 w-7 p-0" onClick={() => { window.location.href = `sms:${fu.phone}` }}>
                                <Send className="w-3.5 h-3.5" />
                              </Button>
                            </TooltipTrigger>
                            <TooltipContent><p className="text-[10px]">{t('crm.Message')}</p></TooltipContent>
                          </Tooltip>
                          <Tooltip>
                            <TooltipTrigger asChild>
                              <Button variant="ghost" size="sm" className="h-7 w-7 p-0" onClick={() => { setVisibleFollowUps((items) => items.filter((item) => item.id !== fu.id)); toast.success(t('crm.followUpCompleted')) }}>
                                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-500" />
                              </Button>
                            </TooltipTrigger>
                            <TooltipContent><p className="text-[10px]">{t('crm.Done')}</p></TooltipContent>
                          </Tooltip>
                        </div>
                      </div>
                    )
                  })}
                </div>
              </ScrollArea>
            </CardContent>
          </Card>
        </motion.div>

        {/* ─── 5. Patient Satisfaction Metrics ────────────────────────────── */}
        <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3 }}>
          <Card className="h-full border-[#038387]/20">
            <CardHeader className="pb-3">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-amber-500/10 flex items-center justify-center">
                  <Heart className="w-5 h-5 text-amber-600" />
                </div>
                <div>
                  <CardTitle className="text-base font-semibold">{t('crm.PatientSatisfaction')}</CardTitle>
                  <CardDescription className="text-xs">
                    {t('crm.RatingsAndRecentFeed')}
                  </CardDescription>
                </div>
              </div>
            </CardHeader>
            <CardContent className="space-y-4">
              {/* NPS Score Card */}
              <div className="flex items-center gap-4 p-4 rounded-xl bg-gradient-to-r from-[#038387]/10 to-emerald-500/5 border border-[#038387]/20">
                <div className="text-center">
                  <p className="text-3xl font-extrabold text-[#038387]">{npsScore}</p>
                  <p className="text-[10px] text-muted-foreground font-medium">NPS</p>
                </div>
                <div className="h-10 w-px bg-border" />
                <div className="flex-1 space-y-1.5">
                  <div className="flex items-center justify-between text-xs">
                    <div className="flex items-center gap-1.5">
                      <ThumbsUp className="w-3 h-3 text-emerald-500" />
                      <span>{t('crm.Promoters')}</span>
                    </div>
                    <span className="font-semibold">72%</span>
                  </div>
                  <div className="flex items-center justify-between text-xs">
                    <div className="flex items-center gap-1.5">
                      <ThumbsDown className="w-3 h-3 text-rose-500" />
                      <span>{t('crm.Detractors')}</span>
                    </div>
                    <span className="font-semibold">0%</span>
                  </div>
                  <div className="flex items-center justify-between text-xs">
                    <div className="flex items-center gap-1.5">
                      <MessageSquare className="w-3 h-3 text-amber-500" />
                      <span>{t('crm.Passives')}</span>
                    </div>
                    <span className="font-semibold">28%</span>
                  </div>
                </div>
                <div className="text-center">
                  <div className="flex items-center gap-0.5 justify-center">
                    {Array.from({ length: 5 }).map((_, i) => (
                      <Star key={i} className={`w-4 h-4 ${i < Math.floor(satisfactionScore) ? 'fill-amber-400 text-amber-400' : 'fill-amber-400/30 text-amber-400'}`} />
                    ))}
                  </div>
                  <p className="text-xs font-bold mt-1">{satisfactionScore}/5</p>
                  <p className="text-[10px] text-muted-foreground">{ratingDistribution.reduce((s, r) => s + r.count, 0)} {t('crm.reviews')}</p>
                </div>
              </div>

              {/* Star Distribution Bar Chart */}
              <div>
                <p className="text-xs font-semibold mb-2">{t('crm.RatingDistribution')}</p>
                <div className="space-y-1.5">
                  {ratingDistribution.map((r) => {
                    const maxCount = ratingDistribution[0]?.count ?? 1
                    const barWidth = (r.count / maxCount) * 100
                    return (
                      <div key={r.stars} className="flex items-center gap-2">
                        <div className="flex items-center gap-0.5 w-14 shrink-0 justify-end">
                          <span className="text-[11px] font-medium">{r.stars}</span>
                          <Star className="w-3 h-3 fill-amber-400 text-amber-400" />
                        </div>
                        <div className="flex-1 h-5 rounded-full bg-muted/50 overflow-hidden">
                          <motion.div
                            className="h-full rounded-full"
                            style={{ backgroundColor: r.stars >= 4 ? '#038387' : r.stars === 3 ? '#f59e0b' : '#ef4444' }}
                            initial={{ width: 0 }}
                            animate={{ width: `${barWidth}%` }}
                            transition={{ duration: 0.6, delay: r.stars * 0.05 }}
                          />
                        </div>
                        <span className="text-[11px] font-medium w-8 text-end">{r.count}</span>
                      </div>
                    )
                  })}
                </div>
              </div>

              {/* Recent Reviews */}
              <div>
                <p className="text-xs font-semibold mb-2">{t('crm.RecentReviews')}</p>
                <div className="space-y-2 max-h-[180px] overflow-y-auto">
                  {reviews.map((r) => (
                    <div key={r.id} className="p-2.5 rounded-lg border bg-background hover-elevate cursor-pointer">
                      <div className="flex items-center justify-between mb-1">
                        <div className="flex items-center gap-2">
                          <div className="w-6 h-6 rounded-full bg-[#038387]/10 flex items-center justify-center">
                            <span className="text-[9px] font-bold text-[#038387]">{r.name.split(' ').map(n => n[0]).join('')}</span>
                          </div>
                          <span className="text-xs font-medium">{r.name}</span>
                        </div>
                        <StarRating rating={r.rating} />
                      </div>
                      <p className="text-[11px] text-muted-foreground leading-relaxed">{isAr ? r.textAr : r.text}</p>
                      <p className="text-[9px] text-muted-foreground/60 mt-1">{r.date}</p>
                    </div>
                  ))}
                </div>
              </div>
            </CardContent>
          </Card>
        </motion.div>

        {/* ─── 6. Referral Sources ────────────────────────────────────────── */}
        <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.35 }}>
          <Card className="h-full border-[#038387]/20">
            <CardHeader className="pb-3">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-[#038387]/10 flex items-center justify-center">
                  <UserCheck className="w-5 h-5 text-[#038387]" />
                </div>
                <div>
                  <CardTitle className="text-base font-semibold">{t('crm.ReferralSources')}</CardTitle>
                  <CardDescription className="text-xs">
                    {t('crm.WherePatientsComeFro')}
                  </CardDescription>
                </div>
              </div>
            </CardHeader>
            <CardContent className="space-y-4">
              <ResponsiveContainer width="100%" height={240}>
                <PieChart>
                  <Pie
                    data={referralSources}
                    dataKey="value"
                    nameKey={t('crm.name')}
                    cx="50%"
                    cy="50%"
                    outerRadius={90}
                    innerRadius={50}
                    paddingAngle={2}
                    strokeWidth={0}
                    onClick={(data) => setSelectedReferral(selectedReferral === data.name ? null : data.name as string)}
                    cursor="pointer"
                  >
                    {referralSources.map((entry, index) => (
                      <Cell
                        key={`cell-${index}`}
                        fill={entry.color}
                        opacity={selectedReferral && selectedReferral !== entry.name ? 0.35 : 1}
                        stroke="none"
                      />
                    ))}
                  </Pie>
                  <RTooltip
                    contentStyle={{ fontSize: 12, borderRadius: 8, border: '1px solid hsl(var(--border))' }}
                    formatter={(value: number) => [value, t('crm.Patients')]}
                  />
                </PieChart>
              </ResponsiveContainer>

              {/* Legend / Source List */}
              <div className="space-y-2">
                {referralSources.map((source) => {
                  const total = referralSources.reduce((s, r) => s + r.value, 0)
                  const pct = Math.round((source.value / total) * 100)
                  const isSelected = selectedReferral === source.name
                  return (
                    <motion.div
                      key={source.name}
                      className={`flex items-center gap-3 p-2 rounded-lg cursor-pointer transition-all ${isSelected ? 'bg-muted/60 border' : 'hover:bg-muted/30'}`}
                      onClick={() => setSelectedReferral(isSelected ? null : source.name)}
                      whileHover={{ x: 2 }}
                    >
                      <div className="w-3 h-3 rounded-full shrink-0" style={{ backgroundColor: source.color }} />
                      <span className={`text-xs flex-1 ${isSelected ? 'font-semibold' : 'font-medium'}`}>{isAr ? source.nameAr : source.name}</span>
                      <span className="text-xs font-bold">{source.value}</span>
                      <span className="text-[10px] text-muted-foreground w-10 text-end">{pct}%</span>
                    </motion.div>
                  )
                })}
              </div>
            </CardContent>
          </Card>
        </motion.div>
      </div>
    </div>
    </TooltipProvider>
  )
}
