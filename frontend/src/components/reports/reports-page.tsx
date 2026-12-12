'use client'

import { useAppStore } from '@/store/app-store'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table'
import {
  FileText, Download, Printer, Calendar, TrendingUp, Users, DollarSign,
  FlaskConical, Stethoscope, BarChart3, FileSpreadsheet, FileDown,
  Clock, CheckCircle2, XCircle, PlayCircle, Eye, ArrowUpRight
} from 'lucide-react'
import {
  AreaChart, Area, BarChart, Bar, LineChart, Line, XAxis, YAxis,
  CartesianGrid, Tooltip, ResponsiveContainer, PieChart, Pie, Cell, Legend
} from 'recharts'
import { motion } from 'framer-motion'

const patientVisitsData = [
  { month: 'Jan', visits: 420 },
  { month: 'Feb', visits: 380 },
  { month: 'Mar', visits: 510 },
  { month: 'Apr', visits: 475 },
  { month: 'May', visits: 520 },
  { month: 'Jun', visits: 490 },
  { month: 'Jul', visits: 560 },
  { month: 'Aug', visits: 540 },
  { month: 'Sep', visits: 580 },
  { month: 'Oct', visits: 610 },
  { month: 'Nov', visits: 595 },
  { month: 'Dec', visits: 640 },
]

const departmentRevenueData = [
  { dept: 'Cardiology', revenue: 285000, fill: 'oklch(0.495 0.09 195)' },
  { dept: 'Orthopedics', revenue: 245000, fill: 'oklch(0.55 0.1 200)' },
  { dept: 'Pediatrics', revenue: 198000, fill: 'oklch(0.6 0.11 195)' },
  { dept: 'Neurology', revenue: 176000, fill: 'oklch(0.65 0.1 200)' },
  { dept: 'Emergency', revenue: 312000, fill: 'oklch(0.7 0.08 195)' },
  { dept: 'Radiology', revenue: 224000, fill: 'oklch(0.5 0.07 195)' },
]

const revenueExpenseData = [
  { month: 'Jan', revenue: 480000, expenses: 320000 },
  { month: 'Feb', revenue: 450000, expenses: 310000 },
  { month: 'Mar', revenue: 520000, expenses: 340000 },
  { month: 'Apr', revenue: 490000, expenses: 335000 },
  { month: 'May', revenue: 540000, expenses: 350000 },
  { month: 'Jun', revenue: 510000, expenses: 345000 },
  { month: 'Jul', revenue: 570000, expenses: 360000 },
  { month: 'Aug', revenue: 555000, expenses: 355000 },
  { month: 'Sep', revenue: 590000, expenses: 370000 },
  { month: 'Oct', revenue: 620000, expenses: 380000 },
  { month: 'Nov', revenue: 600000, expenses: 375000 },
  { month: 'Dec', revenue: 650000, expenses: 390000 },
]

const satisfactionData = [
  { name: 'Excellent', value: 45, fill: '#038387' },
  { name: 'Good', value: 30, fill: '#14b8a6' },
  { name: 'Average', value: 15, fill: '#f59e0b' },
  { name: 'Poor', value: 10, fill: '#ef4444' },
]

const recentReports = [
  { id: 1, name: 'Daily Patient Census — Chicago Branches', nameAr: 'الإحصاء اليومي للمرضى', category: 'Medical', date: 'Dec 12, 09:30', status: 'completed' as const, generatedBy: 'System' },
  { id: 2, name: 'Revenue & Payer Mix Export (USD)', nameAr: 'تصدير لوحة الإيرادات', category: 'Financial', date: 'Dec 12, 08:45', status: 'completed' as const, generatedBy: 'Dr. Claire Bennett' },
  { id: 3, name: 'STAT & Routine Lab Turnaround Summary', nameAr: 'ملخص اختبارات المختبر', category: 'Laboratory', date: 'Dec 11, 17:20', status: 'processing' as const, generatedBy: 'Megan Hayes, MLS' },
  { id: 4, name: 'Insurance Claims & ERA Remittance Report', nameAr: 'تقرير مطالبات التأمين', category: 'Insurance', date: 'Dec 11, 16:00', status: 'completed' as const, generatedBy: 'Laura Hayes, CPC' },
  { id: 5, name: 'Monthly Clinical Staffing Report', nameAr: 'التقرير الشهري للموظفين', category: 'HR', date: 'Dec 10, 14:30', status: 'completed' as const, generatedBy: 'HR Operations' },
  { id: 6, name: 'Physician Productivity & Telemedicine Q4', nameAr: 'أداء الأطباء الربع الرابع', category: 'Clinical', date: 'Dec 09, 16:45', status: 'completed' as const, generatedBy: 'Medical Director' },
]

const reportCategories = [
  { name: 'Clinical Reports', nameAr: 'التقارير السريرية', icon: Stethoscope, count: 48, desc: 'Patient summaries, Diagnosis reports', descAr: 'ملخصات المرضى، تقارير التشخيص' },
  { name: 'Financial Reports', nameAr: 'التقارير المالية', icon: DollarSign, count: 36, desc: 'Revenue reports, Expense analysis', descAr: 'تقارير الإيرادات، تحليل المصروفات' },
  { name: 'Administrative', nameAr: 'التقارير الإدارية', icon: Users, count: 24, desc: 'Staff performance, Compliance', descAr: 'أداء الموظفين، الامتثال' },
  { name: 'Laboratory', nameAr: 'تقارير المختبر', icon: FlaskConical, count: 32, desc: 'Test statistics, Quality metrics', descAr: 'إحصائيات الاختبارات، مؤشرات الجودة' },
]

const statusBadge = (status: string, isAr: boolean) => {
  switch (status) {
    case 'completed':
      return <Badge className="bg-emerald-500/15 text-emerald-600 hover:bg-emerald-500/20 border-0 text-[10px]">{isAr ? 'مكتمل' : 'Completed'}</Badge>
    case 'processing':
      return <Badge className="bg-amber-500/15 text-amber-600 hover:bg-amber-500/20 border-0 text-[10px]">{isAr ? 'قيد المعالجة' : 'Processing'}</Badge>
    case 'failed':
      return <Badge className="bg-rose-500/15 text-rose-600 hover:bg-rose-500/20 border-0 text-[10px]">{isAr ? 'فشل' : 'Failed'}</Badge>
    default:
      return null
  }
}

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
}

const CustomTooltip = ({ active, payload, label }: ChartTooltipProps) => {
  if (!active || !payload?.length) return null
  return (
    <div className="bg-popover border border-border rounded-lg px-3 py-2 shadow-lg">
      <p className="text-xs font-medium mb-1">{label}</p>
      {payload.map((entry: ChartTooltipPayloadItem, i: number) => (
        <div key={i} className="flex items-center gap-2 text-xs">
          <div className="w-2 h-2 rounded-full" style={{ backgroundColor: entry.color }} />
          <span className="text-muted-foreground">{entry.name}:</span>
          <span className="font-medium">{typeof entry.value === 'number' && entry.value > 999 ? `$${(entry.value / 1000).toFixed(0)}K` : entry.value}</span>
        </div>
      ))}
    </div>
  )
}

export function ReportsPage() {
  const { language } = useAppStore()
  const isAr = language === 'ar'

  const kpiCards = [
    { label: isAr ? 'إجمالي التقارير' : 'Total Reports', value: 284, icon: FileText, change: '+12%', up: true, color: 'text-[#038387]', bg: 'bg-[#038387]/10' },
    { label: isAr ? 'هذا الشهر' : 'This Month', value: 43, icon: Calendar, change: '+8%', up: true, color: 'text-emerald-600', bg: 'bg-emerald-500/10' },
    { label: isAr ? 'مجدول' : 'Scheduled', value: 8, icon: Clock, change: '+2', up: true, color: 'text-amber-600', bg: 'bg-amber-500/10' },
    { label: isAr ? 'بانتظار المراجعة' : 'Pending Review', value: 12, icon: PlayCircle, change: '-3', up: false, color: 'text-rose-600', bg: 'bg-rose-500/10' },
  ]

  const totalRevenue = revenueExpenseData.reduce((sum, d) => sum + d.revenue, 0)
  const totalExpenses = revenueExpenseData.reduce((sum, d) => sum + d.expenses, 0)

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-3xl font-extrabold tracking-tight">{isAr ? 'مركز التقارير' : 'Reports Center'}</h1>
          <p className="text-sm text-muted-foreground">{isAr ? 'تحليلات شاملة وتقارير بيانات متقدمة' : 'Comprehensive analytics & advanced data reporting'}</p>
        </div>
        <div className="flex flex-wrap gap-2 w-full sm:w-auto">
          <Button variant="outline" size="sm" className="gap-1.5">
            <Download className="w-3.5 h-3.5" />
            {isAr ? 'تصدير PDF' : 'Export PDF'}
          </Button>
          <Button variant="outline" size="sm" className="gap-1.5">
            <FileSpreadsheet className="w-3.5 h-3.5" />
            {isAr ? 'تصدير Excel' : 'Excel'}
          </Button>
          <Button variant="outline" size="sm" className="gap-1.5">
            <Printer className="w-3.5 h-3.5" />
            {isAr ? 'طباعة' : 'Print'}
          </Button>
          <Button size="sm" className="btn-brand text-white gap-1.5">
            <BarChart3 className="w-3.5 h-3.5" />
            {isAr ? 'إنشاء تقرير' : 'New Report'}
          </Button>
        </div>
      </div>

      {/* KPI Cards */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        {kpiCards.map((kpi, i) => {
          const Icon = kpi.icon
          return (
            <motion.div
              key={i}
              initial={{ opacity: 0, y: 12 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: i * 0.05 }}
            >
              <Card className="medical-card kpi-card">
                <CardContent className="p-4">
                  <div className="flex items-center justify-between mb-2">
                    <div className={`w-12 h-12 rounded-2xl ${kpi.bg} flex items-center justify-center`}>
                      <Icon className={`w-5 h-5 ${kpi.color}`} />
                    </div>
                    <div className={`flex items-center gap-0.5 text-xs font-medium ${kpi.up ? 'text-emerald-600' : 'text-rose-600'}`}>
                      <ArrowUpRight className={`w-3 h-3 ${!kpi.up ? 'rotate-90' : ''}`} />
                      {kpi.change}
                    </div>
                  </div>
                  <p className="text-2xl font-bold">{kpi.value}</p>
                  <p className="text-xs text-muted-foreground mt-0.5">{kpi.label}</p>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* Charts Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        {/* Patient Visits Over Time */}
        <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.15 }}>
          <Card className="medical-card h-full">
            <CardHeader className="pb-2">
              <div className="flex items-center justify-between">
                <div>
                  <CardTitle className="text-sm font-semibold">{isAr ? 'زيارات المرضى عبر الوقت' : 'Patient Visits Over Time'}</CardTitle>
                  <p className="text-xs text-muted-foreground mt-0.5">{isAr ? 'أخر 12 شهر' : 'Last 12 months'}</p>
                </div>
                <Badge variant="outline" className="text-[10px]">{isAr ? 'شهري' : 'Monthly'}</Badge>
              </div>
            </CardHeader>
            <CardContent className="pt-0">
              <ResponsiveContainer width="100%" height={220}>
                <AreaChart data={patientVisitsData}>
                  <defs>
                    <linearGradient id="visitGradient" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#038387" stopOpacity={0.3} />
                      <stop offset="95%" stopColor="#038387" stopOpacity={0} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" stroke="oklch(0.91 0.005 180 / 0.5)" />
                  <XAxis dataKey="month" tick={{ fontSize: 11 }} stroke="oklch(0.7 0.01 200)" />
                  <YAxis tick={{ fontSize: 11 }} stroke="oklch(0.7 0.01 200)" />
                  <Tooltip content={<CustomTooltip />} />
                  <Area type="monotone" dataKey="visits" name="Visits" stroke="#038387" strokeWidth={2} fill="url(#visitGradient)" />
                </AreaChart>
              </ResponsiveContainer>
            </CardContent>
          </Card>
        </motion.div>

        {/* Department Revenue */}
        <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }}>
          <Card className="medical-card h-full">
            <CardHeader className="pb-2">
              <div className="flex items-center justify-between">
                <div>
                  <CardTitle className="text-sm font-semibold">{isAr ? 'إيرادات الأقسام' : 'Department Revenue'}</CardTitle>
                  <p className="text-xs text-muted-foreground mt-0.5">{isAr ? 'توزيع الإيرادات حسب القسم' : 'Revenue distribution by department'}</p>
                </div>
                <Badge variant="outline" className="text-[10px]">{isAr ? 'سنوي' : 'Annual'}</Badge>
              </div>
            </CardHeader>
            <CardContent className="pt-0">
              <ResponsiveContainer width="100%" height={220}>
                <BarChart data={departmentRevenueData} layout="vertical">
                  <CartesianGrid strokeDasharray="3 3" stroke="oklch(0.91 0.005 180 / 0.5)" />
                  <XAxis type="number" tick={{ fontSize: 10 }} stroke="oklch(0.7 0.01 200)" tickFormatter={(v) => `$${(v / 1000).toFixed(0)}K`} />
                  <YAxis type="category" dataKey="dept" tick={{ fontSize: 10 }} stroke="oklch(0.7 0.01 200)" width={80} />
                  <Tooltip content={<CustomTooltip />} />
                  <Bar dataKey="revenue" name="Revenue" radius={[0, 6, 6, 0]}>
                    {departmentRevenueData.map((entry, i) => (
                      <Cell key={i} fill={entry.fill} />
                    ))}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </CardContent>
          </Card>
        </motion.div>

        {/* Revenue vs Expenses */}
        <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.25 }}>
          <Card className="medical-card h-full">
            <CardHeader className="pb-2">
              <div className="flex items-center justify-between">
                <div>
                  <CardTitle className="text-sm font-semibold">{isAr ? 'الإيرادات مقابل المصروفات' : 'Revenue vs Expenses'}</CardTitle>
                  <p className="text-xs text-muted-foreground mt-0.5">{isAr ? 'اتجاه الأرباح الشهرية' : 'Monthly profit trend'}</p>
                </div>
              </div>
            </CardHeader>
            <CardContent className="pt-0">
              <ResponsiveContainer width="100%" height={180}>
                <LineChart data={revenueExpenseData}>
                  <CartesianGrid strokeDasharray="3 3" stroke="oklch(0.91 0.005 180 / 0.5)" />
                  <XAxis dataKey="month" tick={{ fontSize: 10 }} stroke="oklch(0.7 0.01 200)" />
                  <YAxis tick={{ fontSize: 10 }} stroke="oklch(0.7 0.01 200)" tickFormatter={(v) => `$${(v / 1000).toFixed(0)}K`} />
                  <Tooltip content={<CustomTooltip />} />
                  <Legend iconType="circle" iconSize={8} wrapperStyle={{ fontSize: 11 }} />
                  <Line type="monotone" dataKey="revenue" name="Revenue" stroke="#038387" strokeWidth={2} dot={false} />
                  <Line type="monotone" dataKey="expenses" name="Expenses" stroke="#ef4444" strokeWidth={2} dot={false} strokeDasharray="5 5" />
                </LineChart>
              </ResponsiveContainer>
              {/* Summary */}
              <div className="grid grid-cols-3 gap-4 mt-3 pt-3 border-t border-border/50">
                <div className="text-center">
                  <p className="text-lg font-bold text-emerald-600">${(totalRevenue / 1000000).toFixed(1)}M</p>
                  <p className="text-[10px] text-muted-foreground">{isAr ? 'إجمالي الإيرادات' : 'Total Revenue'}</p>
                </div>
                <div className="text-center">
                  <p className="text-lg font-bold text-rose-600">${(totalExpenses / 1000000).toFixed(1)}M</p>
                  <p className="text-[10px] text-muted-foreground">{isAr ? 'إجمالي المصروفات' : 'Total Expenses'}</p>
                </div>
                <div className="text-center">
                  <p className="text-lg font-bold text-[#038387]">${((totalRevenue - totalExpenses) / 1000000).toFixed(1)}M</p>
                  <p className="text-[10px] text-muted-foreground">{isAr ? 'صافي الربح' : 'Net Profit'}</p>
                </div>
              </div>
            </CardContent>
          </Card>
        </motion.div>

        {/* Patient Satisfaction */}
        <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3 }}>
          <Card className="medical-card h-full">
            <CardHeader className="pb-2">
              <div className="flex items-center justify-between">
                <div>
                  <CardTitle className="text-sm font-semibold">{isAr ? 'رضا المرضى' : 'Patient Satisfaction'}</CardTitle>
                  <p className="text-xs text-muted-foreground mt-0.5">{isAr ? 'مستوى رضا المرضى العام' : 'Overall patient satisfaction level'}</p>
                </div>
                <Badge variant="outline" className="text-[10px]">{isAr ? 'هذا الربع' : 'This Quarter'}</Badge>
              </div>
            </CardHeader>
            <CardContent className="pt-0">
              <div className="flex items-center gap-6">
                <ResponsiveContainer width="50%" height={200}>
                  <PieChart>
                    <Pie data={satisfactionData} cx="50%" cy="50%" innerRadius={50} outerRadius={75} paddingAngle={4} dataKey="value">
                      {satisfactionData.map((entry, i) => (
                        <Cell key={i} fill={entry.fill} />
                      ))}
                    </Pie>
                    <Tooltip content={<CustomTooltip />} />
                  </PieChart>
                </ResponsiveContainer>
                <div className="flex-1 space-y-2.5">
                  {satisfactionData.map((item, i) => (
                    <div key={i} className="flex items-center justify-between">
                      <div className="flex items-center gap-2">
                        <div className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: item.fill }} />
                        <span className="text-xs">{item.name}</span>
                      </div>
                      <div className="flex items-center gap-2">
                        <div className="w-16 h-1.5 rounded-full bg-muted overflow-hidden">
                          <div className="h-full rounded-full" style={{ backgroundColor: item.fill, width: `${item.value}%` }} />
                        </div>
                        <span className="text-xs font-medium w-8 text-right">{item.value}%</span>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </CardContent>
          </Card>
        </motion.div>
      </div>

      {/* Report Categories */}
      <div>
        <h2 className="text-lg font-semibold mb-4">{isAr ? 'أقسام التقارير' : 'Report Categories'}</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
          {reportCategories.map((cat, i) => {
            const Icon = cat.icon
            return (
              <motion.div key={i} initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3 + i * 0.05 }}>
                <Card className="medical-card group cursor-pointer">
                  <CardContent className="p-4">
                    <div className="flex items-start justify-between mb-3">
                      <div className="w-11 h-11 rounded-xl bg-[#038387]/10 flex items-center justify-center group-hover:bg-[#038387]/20 transition-colors">
                        <Icon className="w-6 h-6 text-[#038387]" />
                      </div>
                      <Badge variant="secondary" className="text-xs">{cat.count}</Badge>
                    </div>
                    <p className="text-sm font-semibold">{isAr ? cat.nameAr : cat.name}</p>
                    <p className="text-xs text-muted-foreground mt-1">{isAr ? cat.descAr : cat.desc}</p>
                    <Button variant="ghost" size="sm" className="mt-3 h-7 text-xs text-[#038387] hover:text-[#038387] hover:bg-[#038387]/10 gap-1 px-0">
                      {isAr ? 'إنشاء تقرير' : 'Generate'}
                      <FileDown className="w-3 h-3" />
                    </Button>
                  </CardContent>
                </Card>
              </motion.div>
            )
          })}
        </div>
      </div>

      {/* Recent Reports Table */}
      <Card>
        <CardHeader className="pb-3">
          <div className="flex items-center justify-between">
            <CardTitle className="text-sm font-semibold">{isAr ? 'التقارير الأخيرة' : 'Recent Reports'}</CardTitle>
            <Badge variant="secondary" className="text-xs">{recentReports.length} {isAr ? 'تقارير' : 'reports'}</Badge>
          </div>
        </CardHeader>
        <CardContent className="p-0">
          <Table>
            <TableHeader>
              <TableRow className="hover:bg-transparent">
                <TableHead className="text-xs">{isAr ? 'اسم التقرير' : 'Report Name'}</TableHead>
                <TableHead className="text-xs">{isAr ? 'الفئة' : 'Category'}</TableHead>
                <TableHead className="text-xs">{isAr ? 'التاريخ' : 'Date'}</TableHead>
                <TableHead className="text-xs">{isAr ? 'بواسطة' : 'Generated By'}</TableHead>
                <TableHead className="text-xs">{isAr ? 'الحالة' : 'Status'}</TableHead>
                <TableHead className="text-xs text-right">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {recentReports.map((report) => (
                <TableRow key={report.id} className="table-row-hover">
                  <TableCell className="text-sm font-medium">{isAr ? report.nameAr : report.name}</TableCell>
                  <TableCell>
                    <Badge variant="outline" className="text-[10px]">{report.category}</Badge>
                  </TableCell>
                  <TableCell className="text-xs text-muted-foreground">{report.date}</TableCell>
                  <TableCell className="text-xs text-muted-foreground">{report.generatedBy}</TableCell>
                  <TableCell>{statusBadge(report.status, isAr)}</TableCell>
                  <TableCell className="text-right">
                    <div className="flex items-center justify-end gap-1">
                      <Button variant="ghost" size="icon" className="h-7 w-7">
                        <Eye className="w-3.5 h-3.5" />
                      </Button>
                      <Button variant="ghost" size="icon" className="h-7 w-7">
                        <Download className="w-3.5 h-3.5" />
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </CardContent>
      </Card>
    </div>
  )
}
