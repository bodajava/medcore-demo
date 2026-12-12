'use client'

import { useMemo, useState } from 'react'
import { AlertTriangle, Boxes, Building2, ClipboardList, PackageCheck, Search, ShoppingCart, Truck } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { useT, fmtNumber } from '@/lib/i18n'
import { useAppStore } from '@/store/app-store'
import {
  useInventoryDashboard,
  useInventoryItems,
  useProcurementDashboard,
  usePurchaseOrders,
  usePurchaseRequisitions,
  useSuppliers,
} from '@/hooks/use-procurement-api'

function EmptyState({ text }: { text: string }) {
  return <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">{text}</div>
}

export function ProcurementPage() {
  const t = useT()
  const language = useAppStore((state) => state.language)
  const [search, setSearch] = useState('')
  const procurement = useProcurementDashboard()
  const inventory = useInventoryDashboard()
  const items = useInventoryItems()
  const requisitions = usePurchaseRequisitions()
  const orders = usePurchaseOrders()
  const suppliers = useSuppliers()

  const filteredItems = useMemo(() => {
    const value = search.trim().toLocaleLowerCase()
    if (!value) return items.data ?? []
    return (items.data ?? []).filter((item) => `${item.sku} ${item.name} ${item.name_ar ?? ''}`.toLocaleLowerCase().includes(value))
  }, [items.data, search])

  const cards = [
    { label: t('procurement.activeSuppliers'), value: procurement.data?.active_suppliers ?? 0, icon: Truck },
    { label: t('procurement.openRequisitions'), value: procurement.data?.open_requisitions ?? 0, icon: ClipboardList },
    { label: t('procurement.openOrders'), value: procurement.data?.open_purchase_orders ?? 0, icon: ShoppingCart },
    { label: t('procurement.lowStock'), value: inventory.data?.low_stock_items ?? 0, icon: AlertTriangle },
  ]

  return (
    <div className="w-full min-w-0 space-y-5 p-3 sm:p-5 lg:p-6" dir={language === 'ar' ? 'rtl' : 'ltr'}>
      <div>
        <h1 className="text-xl font-bold sm:text-2xl">{t('procurement.title')}</h1>
        <p className="mt-1 text-sm text-muted-foreground">{t('procurement.subtitle')}</p>
      </div>

      <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
        {cards.map(({ label, value, icon: Icon }) => (
          <Card key={label} className="min-w-0">
            <CardContent className="flex items-center gap-3 p-4">
              <div className="grid size-10 shrink-0 place-items-center rounded-xl bg-[#038387]/10 text-[#038387]"><Icon className="size-5" /></div>
              <div className="min-w-0"><p className="truncate text-xs text-muted-foreground">{label}</p><p className="text-xl font-bold">{fmtNumber(value, language)}</p></div>
            </CardContent>
          </Card>
        ))}
      </div>

      <Tabs defaultValue="inventory" className="min-w-0">
        <div className="w-full overflow-x-auto pb-1">
          <TabsList className="inline-flex min-w-max">
            <TabsTrigger value="inventory">{t('procurement.inventory')}</TabsTrigger>
            <TabsTrigger value="requisitions">{t('procurement.requisitions')}</TabsTrigger>
            <TabsTrigger value="orders">{t('procurement.orders')}</TabsTrigger>
            <TabsTrigger value="suppliers">{t('procurement.suppliers')}</TabsTrigger>
          </TabsList>
        </div>

        <TabsContent value="inventory">
          <Card>
            <CardHeader className="gap-3 sm:flex-row sm:items-center sm:justify-between">
              <CardTitle className="flex items-center gap-2 text-base"><Boxes className="size-5 text-[#038387]" />{t('procurement.inventoryItems')}</CardTitle>
              <div className="relative w-full sm:w-72"><Search className="absolute start-3 top-2.5 size-4 text-muted-foreground" /><Input value={search} onChange={(event) => setSearch(event.target.value)} className="ps-9" placeholder={t('procurement.searchItems')} /></div>
            </CardHeader>
            <CardContent>
              {items.isLoading ? <EmptyState text={t('common.loading')} /> : filteredItems.length === 0 ? <EmptyState text={t('procurement.noItems')} /> : (
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                  {filteredItems.map((item) => (
                    <div key={item.uuid} className="min-w-0 rounded-xl border p-4">
                      <div className="flex items-start justify-between gap-3"><div className="min-w-0"><p className="truncate font-semibold">{language === 'ar' && item.name_ar ? item.name_ar : item.name}</p><p className="truncate text-xs text-muted-foreground">{item.sku}</p></div><Badge variant="outline">{item.status ?? '—'}</Badge></div>
                      <div className="mt-4 grid grid-cols-2 gap-2 text-xs"><span className="text-muted-foreground">{t('procurement.available')}</span><strong className="text-end">{item.balance ? String(item.balance.available) : '0'} {item.base_unit}</strong></div>
                    </div>
                  ))}
                </div>
              )}
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="requisitions"><Card><CardHeader><CardTitle className="text-base">{t('procurement.requisitions')}</CardTitle></CardHeader><CardContent>{(requisitions.data?.length ?? 0) === 0 ? <EmptyState text={t('procurement.noRequisitions')} /> : <div className="space-y-2">{requisitions.data?.map((entry) => <div key={entry.uuid} className="flex min-w-0 flex-col gap-2 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between"><div className="min-w-0"><p className="font-medium">{entry.requisition_number}</p><p className="truncate text-xs text-muted-foreground">{entry.lines.map((line) => line.item.name).join(', ')}</p></div><Badge>{entry.status ?? '—'}</Badge></div>)}</div>}</CardContent></Card></TabsContent>
        <TabsContent value="orders"><Card><CardHeader><CardTitle className="flex items-center gap-2 text-base"><PackageCheck className="size-5" />{t('procurement.orders')}</CardTitle></CardHeader><CardContent>{(orders.data?.length ?? 0) === 0 ? <EmptyState text={t('procurement.noOrders')} /> : <div className="space-y-2">{orders.data?.map((order) => <div key={order.uuid} className="flex flex-col gap-2 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between"><div><p className="font-medium">{order.purchase_order_number}</p><p className="text-xs text-muted-foreground">{order.supplier?.name ?? '—'}</p></div><Badge>{order.status ?? '—'}</Badge></div>)}</div>}</CardContent></Card></TabsContent>
        <TabsContent value="suppliers"><Card><CardHeader><CardTitle className="flex items-center gap-2 text-base"><Building2 className="size-5" />{t('procurement.suppliers')}</CardTitle></CardHeader><CardContent>{(suppliers.data?.length ?? 0) === 0 ? <EmptyState text={t('procurement.noSuppliers')} /> : <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">{suppliers.data?.map((supplier) => <div key={supplier.uuid} className="rounded-xl border p-4"><p className="font-semibold">{language === 'ar' && supplier.name_ar ? supplier.name_ar : supplier.name}</p><p className="text-xs text-muted-foreground">{supplier.code}</p><Badge variant="outline" className="mt-3">{supplier.status ?? '—'}</Badge></div>)}</div>}</CardContent></Card></TabsContent>
      </Tabs>
    </div>
  )
}
