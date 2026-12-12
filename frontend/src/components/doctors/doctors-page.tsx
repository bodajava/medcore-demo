'use client'

import { useState } from 'react'
import { motion } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, type TranslationKey } from '@/lib/i18n'
import { useDoctors } from '@/hooks/use-api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Star, Search, Calendar, Users, Clock, Phone, Mail, Filter, Download, ArrowUpDown, ArrowUp, ArrowDown } from 'lucide-react'
import { useSort } from '@/lib/use-sort'
import { exportToCSV } from '@/lib/csv-export'
import { toast } from 'sonner'
import { type DoctorReadDto, type DoctorStatus, type DoctorScheduleEntry } from '@/lib/contracts/doctors'

const statusColors: Record<DoctorStatus, string> = {
  available: 'bg-green-500',
  busy: 'bg-amber-500',
  'off-duty': 'bg-gray-400',
  'on-leave': 'bg-blue-500',
}

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'busy': return 'dashboard.busy'
    case 'off-duty': return 'status.offDuty'
    case 'on-leave': return 'status.onLeave'
    case 'in-progress': return 'status.inProgress'
    case 'no-show': return 'status.noShow'
    default: return `status.${raw}` as TranslationKey
  }
}

const DEPT_KEYS: Record<string, TranslationKey> = {
  Cardiology: 'dashboard.dept.cardiology',
  Orthopedics: 'dashboard.dept.orthopedics',
  Pediatrics: 'dashboard.dept.pediatrics',
  Dermatology: 'dashboard.dept.dermatology',
  Gynecology: 'dashboard.dept.obgyn',
  'OB-GYN': 'dashboard.dept.obgyn',
  Neurology: 'dashboard.dept.neurology',
  Emergency: 'dashboard.dept.emergency',
}

function deptLabel(raw: string, t: (key: TranslationKey) => string): string {
  const key = DEPT_KEYS[raw]
  return key ? t(key) : raw
}

const DAY_KEYS: Record<string, TranslationKey> = {
  Mon: 'time.day.mon',
  Tue: 'time.day.tue',
  Wed: 'time.day.wed',
  Thu: 'time.day.thu',
  Fri: 'time.day.fri',
  Sat: 'time.day.sat',
  Sun: 'time.day.sun',
}

function dayLabel(raw: string, t: (key: TranslationKey) => string): string {
  const key = DAY_KEYS[raw]
  return key ? t(key) : raw
}

interface DoctorCsvRow {
  [key: string]: string
  Name: string
  Specialty: string
  Department: string
  Status: string
  Rating: string
  'Patients Today': string
  Experience: string
  Phone: string
}

export function DoctorsPage() {
  const { language, setSelectedDoctorId, setCurrentPage } = useAppStore()
  const t = useT()
  const { data: doctors = [], isLoading, isError, refetch } = useDoctors()
  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState<string>('all')
  const [specialtyFilter, setSpecialtyFilter] = useState<string>('all')

  const filtered: DoctorReadDto[] = doctors.filter((d: DoctorReadDto) => {
    const matchSearch =
      d.name.toLowerCase().includes(search.toLowerCase()) ||
      (d.nameAr || '').includes(search) ||
      d.specialty.toLowerCase().includes(search.toLowerCase())
    const matchStatus = statusFilter === 'all' || d.status === statusFilter
    const matchSpecialty = specialtyFilter === 'all' || d.specialty === specialtyFilter
    return matchSearch && matchStatus && matchSpecialty
  })

  const specialties = [...new Set<string>(doctors.map((d: DoctorReadDto) => d.specialty))]

  const { sortedData, sortKey, sortDir, toggleSort } = useSort<DoctorReadDto>(
    filtered,
    { key: 'name', direction: null }
  )

  const handleExport = () => {
    const csvData: DoctorCsvRow[] = sortedData.map(d => ({
      'Name': String(d.name),
      'Specialty': String(d.specialty),
      'Department': String(d.department),
      'Status': String(d.status),
      'Rating': String(d.rating),
      'Patients Today': String(d.patientsToday),
      'Experience': String(d.experience),
      'Phone': String(d.phone),
    }))
    exportToCSV(csvData, [
      { key: 'Name', label: t('common.name') },
      { key: 'Specialty', label: t('doctors.specialty') },
      { key: 'Department', label: t('doctors.department') },
      { key: 'Status', label: t('common.status') },
      { key: 'Rating', label: t('doctors.rating') },
      { key: 'Patients Today', label: t('doctors.patientsToday') },
      { key: 'Experience', label: t('doctors.experience') },
      { key: 'Phone', label: t('common.phone') },
    ], 'doctors-list')
    toast.success(t('doctors.exportSuccess'))
  }

  const handleDoctorClick = (doctor: DoctorReadDto) => {
    setSelectedDoctorId(doctor.id)
    setCurrentPage('doctor-detail')
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">
            {t('doctors.title')}
          </h1>
          <p className="text-sm text-gray-500">
            {t('doctors.subtitle')}
          </p>
        </div>
        <div className="flex items-center gap-3">
          <Button variant="outline" size="sm" className="h-8 text-xs gap-1.5" onClick={handleExport}>
            <Download className="w-3.5 h-3.5" />
            {t('doctors.exportCsv')}
          </Button>
          <Badge variant="outline" className="text-[#038387] border-[#038387]">
            {t('doctors.count', { n: fmtNumber(filtered.length, language) })}
          </Badge>
        </div>
      </div>

      {/* Filters */}
      <motion.div
        initial={{ opacity: 0, y: -10 }}
        animate={{ opacity: 1, y: 0 }}
        className="flex flex-col gap-3 sm:flex-row"
      >
        <div className="relative flex-1">
          <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
          <Input
            placeholder={t('doctors.searchPlaceholder')}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="ps-10"
          />
        </div>
        <Select value={statusFilter} onValueChange={setStatusFilter}>
          <SelectTrigger className="w-full sm:w-[160px]">
            <Filter className="me-2 h-4 w-4" />
            <SelectValue placeholder={t('common.status')} />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">{t('doctors.filter.allStatuses')}</SelectItem>
            <SelectItem value="available">{t(statusKey('available'))}</SelectItem>
            <SelectItem value="busy">{t(statusKey('busy'))}</SelectItem>
            <SelectItem value="off-duty">{t(statusKey('off-duty'))}</SelectItem>
            <SelectItem value="on-leave">{t(statusKey('on-leave'))}</SelectItem>
          </SelectContent>
        </Select>
        <Select value={specialtyFilter} onValueChange={setSpecialtyFilter}>
          <SelectTrigger className="w-full sm:w-[180px]">
            <SelectValue placeholder={t('doctors.specialty')} />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">{t('doctors.filter.allSpecialties')}</SelectItem>
            {specialties.map((s: string) => (
              <SelectItem key={s} value={s}>{deptLabel(s, t)}</SelectItem>
            ))}
          </SelectContent>
        </Select>
      </motion.div>

      {/* Doctor Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        {sortedData.map((doctor, index) => (
          <motion.div
            key={doctor.id}
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: index * 0.05 }}
          >
            <Card
              className="medical-card cursor-pointer"
              onClick={() => handleDoctorClick(doctor)}
            >
              <CardContent className="p-5">
                <div className="flex items-start gap-4">
                  <div className="relative">
                    <Avatar className="h-14 w-14">
                      <AvatarFallback className="bg-[#038387]/10 text-[#038387] font-semibold text-lg">
                        {doctor.name.split(' ').slice(-2).map((n) => n[0]).join('')}
                      </AvatarFallback>
                    </Avatar>
                    <span className={`absolute -bottom-1 -end-1 h-3.5 w-3.5 rounded-full border-2 border-white ${statusColors[doctor.status]}`} />
                  </div>
                  <div className="flex-1 min-w-0">
                    <h3 className="font-semibold text-gray-900 truncate">
                      {doctor.nameAr && language === 'ar' ? doctor.nameAr : doctor.name}
                    </h3>
                    <p className="text-sm text-[#038387] font-medium">{deptLabel(doctor.specialty, t)}</p>
                    <p className="text-xs text-gray-500">{deptLabel(doctor.department, t)}</p>
                  </div>
                </div>

                {/* Status Badge */}
                <div className="mt-3">
                  <Badge
                    variant="secondary"
                    className={`${statusColors[doctor.status]}/15 text-gray-700 text-xs`}
                  >
                    <span className={`me-1.5 inline-block h-2 w-2 rounded-full ${statusColors[doctor.status]}`} />
                    {t(statusKey(doctor.status))}
                  </Badge>
                </div>

                {/* Stats Row */}
                <div className="mt-4 grid grid-cols-3 gap-3">
                  <div className="text-center">
                    <div className="flex items-center justify-center gap-1">
                      <Star className="h-3.5 w-3.5 text-amber-500 fill-amber-500" />
                      <span className="text-sm font-semibold">{fmtNumber(doctor.rating, language)}</span>
                    </div>
                    <p className="text-[10px] text-gray-400 mt-0.5">
                      {t('doctors.rating')}
                    </p>
                  </div>
                  <div className="text-center">
                    <div className="flex items-center justify-center gap-1">
                      <Users className="h-3.5 w-3.5 text-[#038387]" />
                      <span className="text-sm font-semibold">{fmtNumber(doctor.patientsToday, language)}</span>
                    </div>
                    <p className="text-[10px] text-gray-400 mt-0.5">
                      {t('common.today')}
                    </p>
                  </div>
                  <div className="text-center">
                    <div className="flex items-center justify-center gap-1">
                      <Clock className="h-3.5 w-3.5 text-gray-500" />
                      <span className="text-sm font-semibold">{fmtNumber(doctor.experience, language)}</span>
                    </div>
                    <p className="text-[10px] text-gray-400 mt-0.5">
                      {t('doctors.yearsExp')}
                    </p>
                  </div>
                </div>

                {/* Schedule Preview */}
                <div className="mt-4 flex flex-wrap gap-1.5">
                  {doctor.schedule.slice(0, 5).map((item: DoctorScheduleEntry) => (
                    <span
                      key={item.day}
                      className="inline-flex items-center gap-1 rounded-md bg-gray-50 px-2 py-0.5 text-[10px] text-gray-600"
                    >
                      <Calendar className="h-2.5 w-2.5" />
                      {dayLabel(item.day, t)} {item.start}-{item.end}
                    </span>
                  ))}
                </div>

                {/* Contact Row */}
                <div className="mt-3 flex items-center gap-4 text-xs text-gray-400">
                  <span className="flex items-center gap-1">
                    <Phone className="h-3 w-3" />
                    {doctor.phone}
                  </span>
                </div>
              </CardContent>
            </Card>
          </motion.div>
        ))}
      </div>

      {filtered.length === 0 && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          className="flex flex-col items-center justify-center py-16 text-gray-400"
        >
          <Users className="h-12 w-12 mb-3" />
          <p className="text-lg font-medium">{t('doctors.noResults')}</p>
          <p className="text-sm">{t('doctors.noResultsSub')}</p>
        </motion.div>
      )}
    </div>
  )
}
