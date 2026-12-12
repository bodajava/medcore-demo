'use client'
import { useT } from '@/lib/i18n';

import { useState, useMemo } from 'react'
import { toast } from 'sonner'
import { useAppStore } from '@/store/app-store'
import {
  Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'
import { Separator } from '@/components/ui/separator'
import { Badge } from '@/components/ui/badge'
import { ShoppingCart, Info, LoaderCircle } from 'lucide-react'
import { useCreateRequisition, useInventoryItems, useWarehouses } from '@/hooks/use-procurement-api'

export function PharmacyReorderDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
  const { language } = useAppStore()
  const t = useT()
  const isAr = language === 'ar'
  const [medicineId, setMedicineId] = useState('')
  const [reorderQty, setReorderQty] = useState(50)
  const [priority, setPriority] = useState('')
  const [deliveryDate, setDeliveryDate] = useState('')
  const [notes, setNotes] = useState('')

  const [warehouseId, setWarehouseId] = useState('')
  const { data: inventoryItems = [], isLoading: itemsLoading } = useInventoryItems()
  const { data: warehouses = [], isLoading: warehousesLoading } = useWarehouses()
  const createRequisition = useCreateRequisition()
  const selectedMedicine = useMemo(() => inventoryItems.find((item) => item.uuid === medicineId), [inventoryItems, medicineId])

  const getPriorityColor = (p: string) => {
    switch (p) {
      case 'normal': return 'bg-emerald-500/10 text-emerald-600'
      case 'urgent': return 'bg-amber-500/10 text-amber-600'
      case 'critical': return 'bg-rose-500/10 text-rose-600'
      default: return 'bg-slate-500/10 text-slate-600'
    }
  }

  const getPriorityLabel = (p: string) => {
    switch (p) {
      case 'normal': return t('pharmacy-reorder.Normal')
      case 'urgent': return t('pharmacy-reorder.Urgent')
      case 'critical': return t('pharmacy-reorder.Critical')
      default: return ''
    }
  }

  const resetForm = () => {
    setMedicineId('')
    setReorderQty(50)
    setWarehouseId('')
    setPriority('')
    setDeliveryDate('')
    setNotes('')
  }

  const handleSubmit = () => {
    if (!medicineId || !warehouseId || !priority || reorderQty < 1) {
      toast.error(t('procurement.completeRequired'))
      return
    }
    const line = {
      item_uuid: medicineId,
      quantity: reorderQty,
      ...(notes ? { justification: notes } : {}),
    }
    createRequisition.mutate({
      warehouse_uuid: warehouseId,
      priority: priority as 'normal' | 'urgent' | 'critical',
      ...(deliveryDate ? { needed_by: deliveryDate } : {}),
      ...(notes ? { notes } : {}),
      lines: [line],
    }, {
      onSuccess: () => {
        toast.success(t('procurement.requisitionCreated'))
        resetForm()
        onOpenChange(false)
      },
      onError: (error: Error) => toast.error(error.message),
    })
  }

  return (
    <Dialog open={open} onOpenChange={(v) => { if (!v) resetForm(); onOpenChange(v) }}>
      <DialogContent className="max-w-lg p-0 max-h-[90vh]">
        {/* Header */}
        <div className="bg-gradient-to-r from-[#038387] to-[#038387]/80 px-6 py-4 rounded-t-lg">
          <DialogHeader>
            <DialogTitle className="text-white text-lg flex items-center gap-2">
              <ShoppingCart className="w-5 h-5" />
              {t('pharmacy-reorder.ReorderMedicine')}
            </DialogTitle>
            <DialogDescription className="text-white/70 text-sm">
              {t('pharmacy-reorder.SubmitAReorderReques')}
            </DialogDescription>
          </DialogHeader>
        </div>

        <div className="px-6 py-4 space-y-5 overflow-y-auto max-h-[calc(90vh-200px)]">
          <div className="flex items-start gap-2 p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50">
            <ShoppingCart className="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
            <div>
              <p className="text-xs font-medium text-emerald-800 dark:text-emerald-200">
                {t('procurement.realWorkflow')}
              </p>
              <p className="text-[10px] text-emerald-700 dark:text-emerald-300">
                {t('procurement.realWorkflowDesc')}
              </p>
            </div>
          </div>

          {/* Medicine Selection */}
          <div className="space-y-2">
            <Label className="text-xs font-medium">{t('pharmacy-reorder.Medicine')}</Label>
            <Select value={medicineId} onValueChange={(v) => setMedicineId(v)} disabled={itemsLoading || createRequisition.isPending}>
              <SelectTrigger className="h-10">
                <SelectValue placeholder={t('pharmacy-reorder.SelectMedicine')} />
              </SelectTrigger>
              <SelectContent>
                {inventoryItems.map(m => (
                  <SelectItem key={m.uuid} value={m.uuid}>
                    <span className="flex items-center gap-2">
                      <span>{isAr && m.name_ar ? m.name_ar : m.name}</span>
                      <span className="text-muted-foreground text-xs">({m.sku})</span>
                    </span>
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          {/* Current Stock Display (real data only) */}
          {selectedMedicine && (
            <div className="rounded-lg border bg-muted/30 p-4 space-y-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <Info className="w-4 h-4 text-[#038387]" />
                  <span className="text-sm font-semibold">{t('pharmacy-reorder.MedicineDetails')}</span>
                </div>
                {selectedMedicine.status && (
                  <Badge variant="secondary" className="text-[10px]">
                    {selectedMedicine.status}
                  </Badge>
                )}
              </div>
              <div className="grid grid-cols-2 gap-4 text-xs">
                <div>
                  <span className="text-muted-foreground">{t('pharmacy-reorder.Generic')}:</span>
                  <span className="font-medium ms-1">{isAr && selectedMedicine.name_ar ? selectedMedicine.name_ar : selectedMedicine.name}</span>
                </div>
                <div>
                  <span className="text-muted-foreground">{t('pharmacy-reorder.Form')}:</span>
                  <span className="font-medium ms-1">{selectedMedicine.item_type ?? '—'}</span>
                </div>
                <div>
                  <span className="text-muted-foreground">{t('pharmacy-reorder.Strength')}:</span>
                  <span className="font-medium ms-1">{selectedMedicine.category ?? '—'}</span>
                </div>
                <div>
                  <span className="text-muted-foreground">{t('pharmacy-reorder.Unit')}:</span>
                  <span className="font-medium ms-1">{selectedMedicine.base_unit}</span>
                </div>
              </div>
              <p className="text-[10px] text-muted-foreground">
                {t('pharmacy-reorder.StockLevelsAreManage')}
              </p>
            </div>
          )}

          <Separator />

          {/* Reorder Quantity */}
          <div className="space-y-2">
            <Label className="text-xs font-medium">{t('pharmacy-reorder.ReorderQuantity')}</Label>
            <div className="flex items-center gap-2">
              <Button variant="outline" size="icon" className="h-9 w-9" onClick={() => setReorderQty(Math.max(1, reorderQty - 10))} disabled={createRequisition.isPending}>
                <span className="sr-only">-</span>−
              </Button>
              <Input
                type="number"
                min={1}
                className="h-9 text-center font-semibold text-sm flex-1"
                value={reorderQty}
                onChange={e => setReorderQty(Math.max(1, parseInt(e.target.value) || 1))}
                disabled={createRequisition.isPending}
              />
              <Button variant="outline" size="icon" className="h-9 w-9" onClick={() => setReorderQty(reorderQty + 10)} disabled={createRequisition.isPending}>
                <span className="sr-only">+</span>+
              </Button>
            </div>
          </div>

          {/* Warehouse */}
          <div className="space-y-2">
            <Label className="text-xs font-medium">{t('procurement.warehouse')}</Label>
            <Select value={warehouseId} onValueChange={setWarehouseId} disabled={warehousesLoading || createRequisition.isPending}>
              <SelectTrigger className="h-10"><SelectValue placeholder={t('procurement.selectWarehouse')} /></SelectTrigger>
              <SelectContent>{warehouses.map((warehouse) => <SelectItem key={warehouse.uuid} value={warehouse.uuid}>{isAr && warehouse.name_ar ? warehouse.name_ar : warehouse.name}</SelectItem>)}</SelectContent>
            </Select>
          </div>

          {/* Priority & Delivery Date */}
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-2">
              <Label className="text-xs font-medium">{t('pharmacy-reorder.Priority')}</Label>
              <Select value={priority} onValueChange={setPriority} disabled={createRequisition.isPending}>
                <SelectTrigger className="h-10">
                  <SelectValue placeholder={t('pharmacy-reorder.SelectPriority')} />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="normal">{t('pharmacy-reorder.Normal')}</SelectItem>
                  <SelectItem value="urgent">{t('pharmacy-reorder.Urgent')}</SelectItem>
                  <SelectItem value="critical">{t('pharmacy-reorder.Critical')}</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-2">
              <Label className="text-xs font-medium flex items-center gap-1">
                <span>📅</span>
                {t('pharmacy-reorder.EstDeliveryDate')}
              </Label>
              <Input
                type="date"
                className="h-10 text-sm"
                value={deliveryDate}
                onChange={e => setDeliveryDate(e.target.value)}
                disabled={createRequisition.isPending}
              />
            </div>
          </div>

          {/* Notes */}
          <div className="space-y-2">
            <Label className="text-xs font-medium">{t('pharmacy-reorder.Notes')}</Label>
            <Textarea
              placeholder={t('pharmacy-reorder.AdditionalNotes')}
              rows={2}
              className="text-xs resize-none"
              value={notes}
              onChange={e => setNotes(e.target.value)}
              disabled={createRequisition.isPending}
            />
          </div>
        </div>

        {/* Footer */}
        <div className="flex items-center justify-end gap-2 px-6 pb-4 pt-2 border-t">
          <Button variant="outline" onClick={() => { resetForm(); onOpenChange(false) }} className="text-sm">
            {t('pharmacy-reorder.Cancel')}
          </Button>
          <Button
            className="text-sm bg-[#038387] hover:bg-[#038387]/90 text-white"
            disabled={createRequisition.isPending || !medicineId || !warehouseId || !priority}
            onClick={handleSubmit}
          >
            {createRequisition.isPending ? <LoaderCircle className="w-4 h-4 me-2 animate-spin" /> : <ShoppingCart className="w-4 h-4 me-2" />}
            {createRequisition.isPending ? t('common.saving') : t('procurement.submitRequisition')}
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  )
}
