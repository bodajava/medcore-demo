'use client'

import { useState } from 'react'
import { motion } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import { usePrescriptions } from '@/hooks/use-financial-clinical-api'
import type { Prescription as PrescriptionDTO } from '@/lib/contracts/financial-clinical'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import {
  Search, Printer, QrCode, FileText, Pill, Filter, Eye, ChevronDown, ChevronUp,
  Calendar, User, Stethoscope, AlertCircle, CheckCircle2, Clock,
} from 'lucide-react'
import { generatePrescriptionPdf } from '@/lib/pdf-utils'
import { toast } from 'sonner'

type RxStatus = 'active' | 'completed' | 'expired'

const statusConfig: Record<RxStatus, { color: string; bg: string; en: string; ar: string }> = {
  active: { color: 'text-green-700', bg: 'bg-green-100', en: 'Active', ar: '\u0646\u0634\u0637' },
  completed: { color: 'text-blue-700', bg: 'bg-blue-100', en: 'Completed', ar: '\u0645\u0643\u062a\u0645\u0644' },
  expired: { color: 'text-red-700', bg: 'bg-red-100', en: 'Expired', ar: '\u0645\u0646\u062a\u0647\u064a' },
}

export function PrescriptionsPage() {
  const { language } = useAppStore()
  const isAr = language === 'ar'
  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState<string>('all')
  const [expandedId, setExpandedId] = useState<string | null>(null)

  const { data: prescriptions = [], isLoading, error } = usePrescriptions()

  const handlePrintRx = async (rx: PrescriptionDTO) => {
    try {
      await generatePrescriptionPdf(rx)
      toast.success(isAr ? 'تم إنشاء ملف الوصفة الطبية PDF' : 'Prescription PDF generated')
    } catch {
      toast.error(isAr ? 'فشل إنشاء ملف PDF' : 'Failed to generate PDF')
    }
  }

  const filtered = prescriptions.filter((rx) => {
    const matchSearch =
      rx.prescription_number.toLowerCase().includes(search.toLowerCase()) ||
      (rx.patient?.name || '').toLowerCase().includes(search.toLowerCase()) ||
      (rx.doctor?.name || '').toLowerCase().includes(search.toLowerCase())
    const matchStatus = statusFilter === 'all' || rx.status === statusFilter
    return matchSearch && matchStatus
  })

  const toggleExpand = (id: string) => setExpandedId(expandedId === id ? null : id)

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">{isAr ? '\u0627\u0644\u0648\u0635\u0641\u0627\u062a \u0627\u0644\u0637\u0628\u064a\u0629' : 'Prescriptions'}</h1>
          <p className="text-sm text-gray-500">{isAr ? '\u0625\u062f\u0627\u0631\u0629 \u0627\u0644\u0648\u0635\u0641\u0627\u062a \u0627\u0644\u0637\u0628\u064a\u0629 \u0648\u0627\u0644\u0623\u062f\u0648\u064a\u0629' : 'Manage prescriptions & medications'}</p>
        </div>
        <div className="flex items-center gap-3">
          <Badge variant="outline" className="text-[#038387] border-[#038387]">
            {filtered.length} {isAr ? '\u0648\u0635\u0641\u0629' : 'prescriptions'}
          </Badge>
        </div>
      </div>

      {/* Filters */}
      <motion.div initial={{ opacity: 0, y: -10 }} animate={{ opacity: 1, y: 0 }} className="flex flex-col gap-3 sm:flex-row">
        <div className="relative flex-1">
          <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
          <Input placeholder={isAr ? '\u0628\u062d\u062b...' : 'Search by Rx ID, patient, or doctor...'} value={search} onChange={(e) => setSearch(e.target.value)} className="pl-10" />
        </div>
        <Select value={statusFilter} onValueChange={setStatusFilter}>
          <SelectTrigger className="w-full sm:w-[170px]">
            <Filter className="mr-2 h-4 w-4" />
            <SelectValue placeholder={isAr ? '\u0627\u0644\u062d\u0627\u0644\u0629' : 'Status'} />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">{isAr ? '\u0627\u0644\u0643\u0644' : 'All Statuses'}</SelectItem>
            <SelectItem value="active">{isAr ? '\u0646\u0634\u0637' : 'Active'}</SelectItem>
            <SelectItem value="completed">{isAr ? '\u0645\u0643\u062a\u0645\u0644' : 'Completed'}</SelectItem>
            <SelectItem value="expired">{isAr ? '\u0645\u0646\u062a\u0647\u064a' : 'Expired'}</SelectItem>
          </SelectContent>
        </Select>
      </motion.div>

      {/* Prescription Cards */}
      <div className="space-y-4">
        {filtered.map((rx, index) => {
          const sc = statusConfig[(rx.status as RxStatus) || 'active'] || statusConfig.active
          const isExpanded = expandedId === rx.uuid
          return (
            <motion.div key={rx.uuid} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: index * 0.06 }}>
              <Card className="medical-card overflow-hidden">
                <CardContent className="p-0">
                  {/* Main Row */}
                  <div className="flex items-center gap-4 p-4 cursor-pointer" onClick={() => toggleExpand(rx.uuid)}>
                    {/* Rx Icon + QR indicator */}
                    <div className="relative flex-shrink-0">
                      <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-[#038387]/10">
                        <FileText className="h-6 w-6 text-[#038387]" />
                      </div>
                      <QrCode className="absolute -top-1 -right-1 h-4 w-4 text-gray-400" />
                    </div>

                    {/* Info */}
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center gap-2">
                        <h3 className="font-semibold text-gray-900">{rx.prescription_number}</h3>
                        <Badge className={`${sc.bg} ${sc.color} text-[10px] border-0`}>{sc[language]}</Badge>
                      </div>
                      <div className="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-500">
                        <span className="flex items-center gap-1"><User className="h-3.5 w-3.5" />{rx.patient?.name || 'Patient'}</span>
                        <span className="flex items-center gap-1"><Stethoscope className="h-3.5 w-3.5" />{rx.doctor?.name || 'Doctor'}</span>
                        <span className="flex items-center gap-1"><Calendar className="h-3.5 w-3.5" />{rx.prescribed_at}</span>
                      </div>
                    </div>

                    {/* Actions */}
                    <div className="flex items-center gap-2 flex-shrink-0">
                      <Button variant="outline" size="sm" className="text-[#038387] border-[#038387]/30 hover:bg-[#038387]/5" onClick={(e) => { e.stopPropagation(); handlePrintRx(rx) }}>
                        <Printer className="mr-1.5 h-3.5 w-3.5" />
                        <span className="hidden sm:inline">{isAr ? '\u0637\u0628\u0627\u0639\u0629' : 'Print'}</span>
                      </Button>
                      <Button variant="ghost" size="icon" className="h-8 w-8" onClick={(e) => { e.stopPropagation(); toggleExpand(rx.uuid) }}>
                        {isExpanded ? <ChevronUp className="h-4 w-4" /> : <ChevronDown className="h-4 w-4" />}
                      </Button>
                    </div>
                  </div>

                  {/* Expanded Medication Details */}
                  {isExpanded && (
                    <motion.div initial={{ height: 0, opacity: 0 }} animate={{ height: 'auto', opacity: 1 }} exit={{ height: 0, opacity: 0 }} className="border-t">
                      <div className="p-4 space-y-4">
                        {/* Medications Table */}
                        <div>
                          <h4 className="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                            <Pill className="h-4 w-4 text-[#038387]" />
                            {isAr ? '\u0627\u0644\u0623\u062f\u0648\u064a\u0629' : 'Medications'} ({(rx.items || []).length})
                          </h4>
                          <div className="rounded-lg border overflow-hidden">
                            <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                              <thead><tr className="bg-gray-50 text-left text-xs text-gray-500 uppercase">
                                <th className="p-3">{isAr ? '\u0627\u0644\u062f\u0648\u0627\u0621' : 'Medication'}</th>
                                <th className="p-3">{isAr ? '\u0627\u0644\u062c\u0631\u0639\u0629' : 'Dosage'}</th>
                                <th className="p-3 hidden md:table-cell">{isAr ? '\u0627\u0644\u062a\u0643\u0631\u0627\u0631' : 'Frequency'}</th>
                                <th className="p-3 hidden md:table-cell">{isAr ? '\u0627\u0644\u0645\u062f\u0629' : 'Duration'}</th>
                                <th className="p-3 hidden lg:table-cell">{isAr ? '\u0627\u0644\u062a\u0639\u0644\u064a\u0645\u0627\u062a' : 'Instructions'}</th>
                              </tr></thead>
                              <tbody className="divide-y">
                                {(rx.items || []).map((med, i) => (
                                  <tr key={i} className="hover:bg-gray-50/50">
                                    <td className="p-3 font-medium text-gray-900">{med.medication?.generic_name || 'Medication'}</td>
                                    <td className="p-3"><Badge variant="outline" className="text-[#038387] border-[#038387]/30 font-mono text-xs">{med.dosage || '500mg'}</Badge></td>
                                    <td className="p-3 text-gray-600 hidden md:table-cell">{med.frequency || 'Daily'}</td>
                                    <td className="p-3 text-gray-600 hidden md:table-cell">{med.duration || '7 days'}</td>
                                    <td className="p-3 text-gray-500 hidden lg:table-cell text-xs">-</td>
                                  </tr>
                                ))}
                              </tbody>
                            </table>
                            </div>
                          </div>
                        </div>

                        {/* Notes */}
                        {rx.notes && (
                          <div className="bg-amber-50/50 rounded-lg p-3 text-xs text-amber-900 border border-amber-200/50 flex items-start gap-2">
                            <AlertCircle className="h-4 w-4 text-amber-600 flex-shrink-0 mt-0.5" />
                            <div>
                              <span className="font-semibold">{isAr ? '\u0645\u0644\u0627\u062d\u0638\u0627\u062a \u0627\u0644\u0637\u0628\u064a\u0628:' : 'Doctor Notes:'}</span> {rx.notes}
                            </div>
                          </div>
                        )}

                        {/* QR Code + Actions */}
                        <div className="flex items-center justify-between">
                          <div className="flex items-center gap-2 text-xs text-gray-400">
                            <QrCode className="h-4 w-4" />
                            <span>{isAr ? '\u0645\u062a\u0648\u0641\u0631 \u0643\u0648\u062f QR' : 'QR code available for verification'}</span>
                          </div>
                          <div className="flex gap-2">
                            <Button size="sm" variant="outline" className="text-[#038387] border-[#038387]/30 hover:bg-[#038387]/5" onClick={() => handlePrintRx(rx)}>
                              <Printer className="mr-1.5 h-3.5 w-3.5" />{isAr ? '\u0637\u0628\u0627\u0639\u0629' : 'Print Rx'}</Button>
                            <Button size="sm" variant="ghost"><Eye className="mr-1.5 h-3.5 w-3.5" />{isAr ? '\u0639\u0631\u0636' : 'View'}</Button>
                          </div>
                        </div>
                      </div>
                    </motion.div>
                  )}
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* Empty State */}
      {filtered.length === 0 && (
        <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="flex flex-col items-center justify-center py-16 text-gray-400">
          <FileText className="h-12 w-12 mb-3" />
          <p className="text-lg font-medium">{isAr ? '\u0644\u0627 \u062a\u0648\u062c\u062f \u0648\u0635\u0641\u0627\u062a' : 'No prescriptions found'}</p>
          <p className="text-sm">{isAr ? '\u062d\u0627\u0648\u0644 \u062a\u063a\u064a\u064a\u0631 \u0645\u0639\u0627\u064a\u064a\u0631 \u0627\u0644\u0628\u062d\u062b' : 'Try adjusting your search criteria'}</p>
        </motion.div>
      )}
    </div>
  )
}
