'use client'

import { useState, useMemo, useCallback } from 'react'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, fmtCurrency, fmtDate, type TranslationKey } from '@/lib/i18n'
import { usePatients } from '@/hooks/use-api'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import {
  Search, Users, UserCheck, UserX, AlertTriangle, Phone, Calendar,
  ChevronLeft, ChevronRight, Download, Filter, Plus, UserCircle,
  ArrowUpDown, ArrowUp, ArrowDown, type LucideIcon,
} from 'lucide-react'
import { motion } from 'framer-motion'
import { useSort, SortDirection } from '@/lib/use-sort'
import { exportToCSV } from '@/lib/csv-export'
import { PatientQuickView } from '@/components/patients/patient-quick-view'
import { toast } from 'sonner'
import { type PatientReadDto } from '@/lib/contracts/patients'

type SortableKey = 'name' | 'nationalId' | 'gender' | 'bloodType' | 'insurance' | 'lastVisit' | 'status' | 'balance'

interface KpiCard {
  labelKey: TranslationKey
  value: number
  icon: LucideIcon
  color: string
  bg: string
}

interface PatientCsvRow {
  Name: string
  'National ID': string
  Gender: string
  'Blood Type': string
  Insurance: string
  'Last Visit': string
  Status: string
  Balance: number
}

function SortHeader({
  sortKeyVal,
  label,
  className,
  isActive,
  sortDir,
  onToggle,
}: {
  sortKeyVal: SortableKey
  label: string
  className?: string
  isActive: boolean
  sortDir: SortDirection
  onToggle: (key: SortableKey) => void
}) {
  return (
    <TableHead
      className={`text-xs font-semibold cursor-pointer select-none hover:text-[#038387] transition-colors ${className ?? ''}`}
      onClick={() => onToggle(sortKeyVal)}
    >
      <span className="inline-flex items-center gap-1">
        {label}
        {isActive ? (
          sortDir === 'asc' ? (
            <ArrowUp className="w-3.5 h-3.5 text-[#038387]" />
          ) : (
            <ArrowDown className="w-3.5 h-3.5 text-[#038387]" />
          )
        ) : (
          <ArrowUpDown className="w-3.5 h-3.5 opacity-40" />
        )}
      </span>
    </TableHead>
  )
}

export function PatientsPage() {
  const { language, setCurrentPage, setSelectedPatientId, openPatientDialog } = useAppStore()
  const t = useT()

  const { data: patients = [], isLoading, isError, refetch } = usePatients()

  const [searchQuery, setSearchQuery] = useState('')
  const [statusFilter, setStatusFilter] = useState<string>('all')
  const [genderFilter, setGenderFilter] = useState<string>('all')
  const [currentPage, setCurrentPageNum] = useState(1)
  const pageSize = 8

  const filteredPatients = useMemo(() => {
    return patients.filter((p: PatientReadDto) => {
      const matchesSearch =
        searchQuery === '' ||
        p.name.toLowerCase().includes(searchQuery.toLowerCase()) ||
        p.nationalId.toLowerCase().includes(searchQuery.toLowerCase()) ||
        p.phone.includes(searchQuery)

      const matchesStatus = statusFilter === 'all' || p.status === statusFilter
      const matchesGender = genderFilter === 'all' || p.gender === genderFilter

      return matchesSearch && matchesStatus && matchesGender
    })
  }, [searchQuery, statusFilter, genderFilter, patients])

  const { sortedData, sortKey, sortDir, toggleSort } = useSort<PatientReadDto>(
    filteredPatients,
  )

  const totalPages = Math.ceil(sortedData.length / pageSize)
  const paginatedPatients = sortedData.slice(
    (currentPage - 1) * pageSize,
    currentPage * pageSize,
  )

  const activeCount = patients.filter((p: PatientReadDto) => p.status === 'active').length
  const criticalCount = patients.filter((p: PatientReadDto) => p.status === 'critical').length
  const inactiveCount = patients.filter((p: PatientReadDto) => p.status === 'inactive').length

  const handleExport = useCallback(() => {
    const exportData: PatientCsvRow[] = sortedData.map((p) => ({
      Name: p.name,
      'National ID': p.nationalId,
      Gender: p.gender,
      'Blood Type': p.bloodType,
      Insurance: p.insurance,
      'Last Visit': p.lastVisit,
      Status: p.status,
      Balance: p.balance,
    }))
    exportToCSV(
      exportData,
      [
        { key: 'Name', label: 'Name' },
        { key: 'National ID', label: 'National ID' },
        { key: 'Gender', label: 'Gender' },
        { key: 'Blood Type', label: 'Blood Type' },
        { key: 'Insurance', label: 'Insurance' },
        { key: 'Last Visit', label: 'Last Visit' },
        { key: 'Status', label: 'Status' },
        { key: 'Balance', label: 'Balance' },
      ],
      'patients',
    )
    toast.success(
      t('patients.exportSuccess', { count: fmtNumber(sortedData.length, language) }),
    )
  }, [sortedData, t, language])

  const kpiCards: KpiCard[] = [
    {
      labelKey: 'patients.totalPatients',
      value: patients.length,
      icon: Users,
      color: 'text-[#038387]',
      bg: 'bg-[#038387]/10',
    },
    {
      labelKey: 'status.active',
      value: activeCount,
      icon: UserCheck,
      color: 'text-emerald-600',
      bg: 'bg-emerald-500/10',
    },
    {
      labelKey: 'status.critical',
      value: criticalCount,
      icon: AlertTriangle,
      color: 'text-rose-600',
      bg: 'bg-rose-500/10',
    },
    {
      labelKey: 'status.inactive',
      value: inactiveCount,
      icon: UserX,
      color: 'text-gray-500',
      bg: 'bg-gray-500/10',
    },
  ]

  function getStatusBadge(status: string) {
    switch (status) {
      case 'active':
        return (
          <Badge className="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 border-0 text-xs">
            {t('status.active')}
          </Badge>
        )
      case 'critical':
        return (
          <Badge className="bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400 border-0 text-xs">
            {t('status.critical')}
          </Badge>
        )
      case 'inactive':
        return (
          <Badge className="bg-gray-100 text-gray-600 dark:bg-gray-800/40 dark:text-gray-400 border-0 text-xs">
            {t('status.inactive')}
          </Badge>
        )
      default:
        return null
    }
  }

  function getGenderDisplay(gender: string) {
    if (gender === 'male') return t('patients.gender.male')
    return t('patients.gender.female')
  }

  function formatDate(dateStr: string) {
    const formatted = fmtDate(dateStr, language)
    return formatted === '' ? '—' : formatted
  }

  const handleToggleSort = useCallback(
    (key: SortableKey) => {
      toggleSort(key)
    },
    [toggleSort],
  )

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">
            {t('patients.title')}
          </h1>
          <p className="text-muted-foreground text-sm mt-1">
            {t('patients.subtitle')}
          </p>
        </div>
        <div className="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
          <Button
            variant="outline"
            size="sm"
            className="h-8 text-xs gap-1.5"
            onClick={handleExport}
          >
            <Download className="w-3.5 h-3.5" />
            {t('common.export')}
          </Button>
          <Button size="sm" className="h-8 text-xs gap-1.5 bg-[#038387] hover:bg-[#038387]/90" onClick={openPatientDialog}>
            <Plus className="w-3.5 h-3.5" />
            {t('patients.newPatient')}
          </Button>
        </div>
      </div>

      {/* KPI Cards */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        {kpiCards.map((kpi, index) => {
          const Icon = kpi.icon
          return (
            <motion.div
              key={kpi.labelKey}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.05 }}
            >
              <Card className="medical-card">
                <CardContent className="p-4">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-xs text-muted-foreground font-medium">
                        {t(kpi.labelKey)}
                      </p>
                      <p className="text-3xl font-extrabold tracking-tight mt-1">
                        {kpi.value}
                      </p>
                    </div>
                    <div
                      className={`w-12 h-12 rounded-2xl ${kpi.bg} flex items-center justify-center shadow-sm`}
                    >
                      <Icon className={`w-6 h-6 ${kpi.color}`} />
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* Filters & Search */}
      <Card>
        <CardContent className="p-4">
          <div className="flex flex-col md:flex-row gap-3">
            <div className="relative flex-1">
              <Search className="absolute start-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <Input
                placeholder={t('patients.searchPlaceholder')}
                className="ps-9 h-9 text-sm"
                value={searchQuery}
                onChange={(e) => {
                  setSearchQuery(e.target.value)
                  setCurrentPageNum(1)
                }}
              />
            </div>
            <div className="flex items-center gap-2">
              <div className="flex items-center gap-1.5">
                <Filter className="w-4 h-4 text-muted-foreground hidden sm:block" />
                <Select
                  value={statusFilter}
                  onValueChange={(val) => {
                    setStatusFilter(val)
                    setCurrentPageNum(1)
                  }}
                >
                  <SelectTrigger className="h-9 text-xs w-[120px]">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="all">
                      {t('patients.filter.allStatus')}
                    </SelectItem>
                    <SelectItem value="active">
                      {t('status.active')}
                    </SelectItem>
                    <SelectItem value="critical">
                      {t('status.critical')}
                    </SelectItem>
                    <SelectItem value="inactive">
                      {t('status.inactive')}
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <Select
                value={genderFilter}
                onValueChange={(val) => {
                  setGenderFilter(val)
                  setCurrentPageNum(1)
                }}
              >
                <SelectTrigger className="h-9 text-xs w-[110px]">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">
                    {t('patients.filter.allGender')}
                  </SelectItem>
                  <SelectItem value="male">
                    {t('patients.gender.male')}
                  </SelectItem>
                  <SelectItem value="female">
                    {t('patients.gender.female')}
                  </SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>
        </CardContent>
      </Card>

      {/* Patients Table */}
      <Card>
        <CardHeader className="pb-3">
          <div className="flex items-center justify-between">
            <div>
              <CardTitle className="text-base font-semibold">
                {t('patients.records')}
              </CardTitle>
              <CardDescription className="text-xs mt-0.5">
                {t('patients.recordCount', { n: fmtNumber(filteredPatients.length, language) })}
              </CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent className="p-0">
          <div className="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
          <Table>
            <TableHeader>
              <TableRow className="hover:bg-transparent">
                <SortHeader sortKeyVal="name" label={t('patients.col.patient')} isActive={sortKey === 'name'} sortDir={sortDir} onToggle={handleToggleSort} />
                <SortHeader sortKeyVal="nationalId" label={t('patients.col.nationalId')} isActive={sortKey === 'nationalId'} sortDir={sortDir} onToggle={handleToggleSort} className="hidden sm:table-cell" />
                <SortHeader sortKeyVal="gender" label={t('patients.gender')} isActive={sortKey === 'gender'} sortDir={sortDir} onToggle={handleToggleSort} className="hidden md:table-cell" />
                <SortHeader sortKeyVal="bloodType" label={t('patients.col.blood')} isActive={sortKey === 'bloodType'} sortDir={sortDir} onToggle={handleToggleSort} className="hidden lg:table-cell" />
                <SortHeader sortKeyVal="insurance" label={t('patients.col.insurance')} isActive={sortKey === 'insurance'} sortDir={sortDir} onToggle={handleToggleSort} className="hidden lg:table-cell" />
                <SortHeader sortKeyVal="lastVisit" label={t('patients.col.lastVisit')} isActive={sortKey === 'lastVisit'} sortDir={sortDir} onToggle={handleToggleSort} className="hidden md:table-cell" />
                <SortHeader sortKeyVal="status" label={t('common.status')} isActive={sortKey === 'status'} sortDir={sortDir} onToggle={handleToggleSort} />
                <SortHeader sortKeyVal="balance" label={t('patients.col.balance')} isActive={sortKey === 'balance'} sortDir={sortDir} onToggle={handleToggleSort} className="text-end" />
              </TableRow>
            </TableHeader>
            <TableBody>
              {isLoading ? (
                Array.from({ length: 5 }).map((_, i) => (
                  <TableRow key={i}>
                    <TableCell>
                      <div className="flex items-center gap-3">
                        <div className="w-9 h-9 rounded-full bg-muted animate-pulse" />
                        <div className="space-y-2">
                          <div className="h-4 w-24 bg-muted animate-pulse rounded" />
                          <div className="h-3 w-16 bg-muted animate-pulse rounded" />
                        </div>
                      </div>
                    </TableCell>
                    <TableCell className="hidden sm:table-cell"><div className="h-4 w-20 bg-muted animate-pulse rounded" /></TableCell>
                    <TableCell className="hidden md:table-cell"><div className="h-4 w-12 bg-muted animate-pulse rounded" /></TableCell>
                    <TableCell className="hidden lg:table-cell"><div className="h-5 w-8 bg-muted animate-pulse rounded" /></TableCell>
                    <TableCell className="hidden lg:table-cell"><div className="h-4 w-16 bg-muted animate-pulse rounded" /></TableCell>
                    <TableCell className="hidden md:table-cell"><div className="h-4 w-20 bg-muted animate-pulse rounded" /></TableCell>
                    <TableCell><div className="h-5 w-14 bg-muted animate-pulse rounded" /></TableCell>
                    <TableCell className="text-end"><div className="h-4 w-12 bg-muted animate-pulse rounded ms-auto" /></TableCell>
                  </TableRow>
                ))
              ) : isError ? (
                <TableRow>
                  <TableCell colSpan={8} className="h-32 text-center">
                    <div className="flex flex-col items-center gap-3 text-muted-foreground">
                      <AlertTriangle className="w-8 h-8 text-rose-500" />
                      <p className="text-sm">{t('patients.loadError')}</p>
                      <Button variant="outline" size="sm" onClick={() => refetch()} className="h-8 text-xs gap-1.5">
                        {t('patients.retry')}
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              ) : paginatedPatients.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={8} className="h-32 text-center">
                    <div className="flex flex-col items-center gap-2 text-muted-foreground">
                      <UserCircle className="w-8 h-8" />
                      <p className="text-sm">
                        {t('patients.noResults')}
                      </p>
                    </div>
                  </TableCell>
                </TableRow>
              ) : (
                paginatedPatients.map((patient, index) => (
                  <PatientQuickView
                    key={patient.id}
                    patientId={patient.id}
                  >
                    <motion.tr
                      initial={{ opacity: 0 }}
                      animate={{ opacity: 1 }}
                      transition={{ delay: index * 0.03 }}
                      className="border-b transition-colors hover:bg-muted/50 cursor-pointer"
                      onClick={() => {
                        setSelectedPatientId(patient.id)
                        setCurrentPage('patient-detail')
                      }}
                    >
                      <TableCell>
                        <div className="flex items-center gap-3">
                          <div className="w-9 h-9 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                            <span className="text-xs font-bold text-[#038387]">
                              {patient.name
                                .split(' ')
                                .map((n) => n[0])
                                .join('')
                                .slice(0, 2)}
                            </span>
                          </div>
                          <div className="min-w-0">
                            <p className="text-sm font-medium truncate max-w-[140px]">
                              {patient.name}
                            </p>
                            <div className="flex items-center gap-1 text-muted-foreground">
                              <Phone className="w-3 h-3" />
                              <p className="text-[11px] truncate max-w-[120px]">
                                {patient.phone}
                              </p>
                            </div>
                          </div>
                        </div>
                      </TableCell>
                      <TableCell className="hidden sm:table-cell">
                        <span className="text-xs font-mono">{patient.nationalId}</span>
                      </TableCell>
                      <TableCell className="hidden md:table-cell">
                        <span className="text-xs">{getGenderDisplay(patient.gender)}</span>
                      </TableCell>
                      <TableCell className="hidden lg:table-cell">
                        <Badge variant="outline" className="text-[10px] px-2 py-0 h-6 font-semibold">
                          {patient.bloodType}
                        </Badge>
                      </TableCell>
                      <TableCell className="hidden lg:table-cell">
                        <span className="text-xs truncate max-w-[110px] block">
                          {patient.insurance}
                        </span>
                      </TableCell>
                      <TableCell className="hidden md:table-cell">
                        <div className="flex items-center gap-1 text-xs text-muted-foreground">
                          <Calendar className="w-3 h-3" />
                          {formatDate(patient.lastVisit)}
                        </div>
                      </TableCell>
                      <TableCell>{getStatusBadge(patient.status)}</TableCell>
                      <TableCell className="text-end">
                        <span
                          className={`text-xs font-semibold ${
                            patient.balance > 0
                              ? 'text-amber-600'
                              : 'text-muted-foreground'
                          }`}
                        >
                          {patient.balance > 0
                            ? fmtCurrency(patient.balance, language, 'USD')
                            : '—'}
                        </span>
                      </TableCell>
                    </motion.tr>
                  </PatientQuickView>
                ))
              )}
            </TableBody>
          </Table>
          </div>

          {/* Pagination */}
          {totalPages > 1 && (
            <div className="flex items-center justify-between px-4 py-3 border-t">
              <p className="text-xs text-muted-foreground">
                {t('patients.pagination', {
                  from: fmtNumber((currentPage - 1) * pageSize + 1, language),
                  to: fmtNumber(Math.min(currentPage * pageSize, sortedData.length), language),
                  total: fmtNumber(sortedData.length, language),
                })}
              </p>
              <div className="flex items-center gap-1">
                <Button
                  variant="outline"
                  size="sm"
                  className="h-11 w-11 lg:h-8 lg:w-8 p-0"
                  disabled={currentPage === 1}
                  onClick={() => setCurrentPageNum((p) => p - 1)}
                >
                  <ChevronLeft className="w-4 h-4 rtl:rotate-180" />
                </Button>
                {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
                  <Button
                    key={page}
                    variant={page === currentPage ? 'default' : 'outline'}
                    size="sm"
                    className={`h-11 w-11 lg:h-8 lg:w-8 p-0 text-xs ${page === currentPage ? 'bg-[#038387] hover:bg-[#038387]/90' : ''}`}
                    onClick={() => setCurrentPageNum(page)}
                  >
                    {page}
                  </Button>
                ))}
                <Button
                  variant="outline"
                  size="sm"
                  className="h-11 w-11 lg:h-8 lg:w-8 p-0"
                  disabled={currentPage === totalPages}
                  onClick={() => setCurrentPageNum((p) => p + 1)}
                >
                  <ChevronRight className="w-4 h-4 rtl:rotate-180" />
                </Button>
              </div>
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  )
}
