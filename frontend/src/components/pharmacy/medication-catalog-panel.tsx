'use client'

import { useMemo, useState } from 'react'
import { Search, Filter, RefreshCw, CheckCircle2, PackageSearch, Layers } from 'lucide-react'
import { useAppStore } from '@/store/app-store'
import { useT, fmtNumber, type TranslationKey } from '@/lib/i18n'
import { Card, CardContent } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Skeleton } from '@/components/ui/skeleton'
import {
  Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select'
import {
  Table, TableHeader, TableRow, TableHead, TableBody, TableCell,
} from '@/components/ui/table'
import {
  useCatalogItems, useCatalogSectors, useActivateCatalogItems,
} from '@/hooks/use-medication-catalog-api'
import { SECTOR_LABELS } from '@/lib/contracts/medication-catalog'

interface MedicationCatalogPanelProps {
  isAr: boolean
}

function statusKey(raw: string): TranslationKey {
  switch (raw) {
    case 'discontinued': return 'medicationCatalog.status.discontinued'
    default: return `status.${raw}` as TranslationKey
  }
}

export function MedicationCatalogPanel({ isAr }: MedicationCatalogPanelProps) {
  const { language } = useAppStore()
  const t = useT()
  const [query, setQuery] = useState('')
  const [sector, setSector] = useState('all')
  const [status, setStatus] = useState('all')
  const [controlled, setControlled] = useState('all')
  const [selected, setSelected] = useState<number[]>([])

  const { data: items, isLoading, isFetching, refetch } = useCatalogItems({
    search: query || undefined,
    sector: sector === 'all' ? undefined : sector,
    status: status === 'all' ? undefined : status,
    controlled: controlled === 'all' ? undefined : controlled,
  })
  const { data: sectors } = useCatalogSectors()
  const activate = useActivateCatalogItems()

  const list = items?.items ?? []
  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase()
    return q ? list.filter((i) => (i.generic_name + ' ' + i.brand_name + ' ' + (i.source_code ?? '')).toLowerCase().includes(q)) : list
  }, [list, query])

  function toggleSelect(id: number) {
    setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]))
  }

  function handleActivate() {
    if (selected.length === 0) return
    activate.mutate({ catalog_ids: selected }, {
      onSuccess: () => {
        setSelected([])
        refetch()
      },
    })
  }

  const allVisibleSelected = filtered.length > 0 && filtered.every((i) => selected.includes(i.id))

  return (
    <div className="space-y-4">
      {/* Toolbar */}
      <div className="flex flex-col sm:flex-row gap-2 sm:items-center sm:justify-between">
        <div className="flex flex-1 gap-2 flex-wrap sm:max-w-xl">
          <div className="relative flex-1 min-w-[180px]">
            <Search className="absolute start-2.5 top-2.5 w-4 h-4 text-muted-foreground" />
            <Input
              className="ps-8"
              placeholder={t('medicationCatalog.searchPlaceholder')}
              value={query}
              onChange={(e) => setQuery(e.target.value)}
            />
          </div>
          <Select value={sector} onValueChange={setSector}>
            <SelectTrigger className="w-[140px]"><Filter className="w-3.5 h-3.5 me-1" /><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="all">{t('medicationCatalog.filter.allSectors')}</SelectItem>
              {Object.entries(SECTOR_LABELS).map(([key, labels]) => (
                <SelectItem key={key} value={key}>{isAr ? labels.ar : labels.en}</SelectItem>
              ))}
            </SelectContent>
          </Select>
          <Select value={status} onValueChange={setStatus}>
            <SelectTrigger className="w-[140px]"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="all">{t('medicationCatalog.filter.allStatuses')}</SelectItem>
              <SelectItem value="active">{t('status.active')}</SelectItem>
              <SelectItem value="discontinued">{t('medicationCatalog.status.discontinued')}</SelectItem>
            </SelectContent>
          </Select>
          <Select value={controlled} onValueChange={setControlled}>
            <SelectTrigger className="w-[150px]"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="all">{t('medicationCatalog.filter.allDrugTypes')}</SelectItem>
              <SelectItem value="1">{t('medicationCatalog.controlled')}</SelectItem>
              <SelectItem value="0">{t('medicationCatalog.nonControlled')}</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <Button variant="ghost" size="sm" onClick={() => refetch()} disabled={isFetching}>
          <RefreshCw className={`w-4 h-4 me-1 ${isFetching ? 'animate-spin' : ''}`} /> {t('common.refresh')}
        </Button>
      </div>

      {/* Activation bar */}
      {selected.length > 0 && (
        <div className="rounded-lg border border-[#038387]/30 bg-[#038387]/5 px-3 py-2 flex items-center justify-between gap-2">
          <span className="text-sm font-medium text-[#038387]">
            {t('medicationCatalog.selectedCount', { n: fmtNumber(selected.length, language) })}
          </span>
          <Button size="sm" className="bg-[#038387] hover:bg-[#038387]/90" onClick={handleActivate} disabled={activate.isPending}>
            <CheckCircle2 className="w-4 h-4 me-1" />
            {activate.isPending ? t('medicationCatalog.activating') : t('medicationCatalog.addToCompanyCatalog')}
          </Button>
        </div>
      )}

      {/* Table */}
      <Card>
        <CardContent className="p-0">
          {isLoading ? (
            <div className="space-y-2 p-4">
              {Array.from({ length: 6 }).map((_, i) => (
                <Skeleton key={i} className="h-10 w-full" />
              ))}
            </div>
          ) : filtered.length === 0 ? (
            <div className="p-10 text-center text-muted-foreground">
              <PackageSearch className="w-10 h-10 mx-auto mb-2 opacity-40" />
              <p className="text-sm">{t('medicationCatalog.noItemsFound')}</p>
            </div>
          ) : (
            <div className="max-h-[480px] overflow-y-auto">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead className="w-10">
                      <input
                        type="checkbox"
                        checked={allVisibleSelected}
                        onChange={() => setSelected(allVisibleSelected ? [] : filtered.map((i) => i.id))}
                        className="accent-[#038387]"
                      />
                    </TableHead>
                    <TableHead>{t('medicationCatalog.col.genericName')}</TableHead>
                    <TableHead>{t('medicationCatalog.col.brand')}</TableHead>
                    <TableHead>{t('medicationCatalog.col.code')}</TableHead>
                    <TableHead>{t('medicationCatalog.col.strength')}</TableHead>
                    <TableHead>{t('medicationCatalog.col.sectors')}</TableHead>
                    <TableHead>{t('common.status')}</TableHead>
                    <TableHead>{t('common.type')}</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {filtered.map((item) => (
                    <TableRow key={item.id}>
                      <TableCell>
                        <input
                          type="checkbox"
                          checked={selected.includes(item.id)}
                          onChange={() => toggleSelect(item.id)}
                          className="accent-[#038387]"
                        />
                      </TableCell>
                      <TableCell className="font-medium text-sm">{item.generic_name}</TableCell>
                      <TableCell className="text-sm text-muted-foreground">{item.brand_name ?? '—'}</TableCell>
                      <TableCell className="text-sm text-muted-foreground">{item.source_code ?? '—'}</TableCell>
                      <TableCell className="text-sm">
                        {item.strength_value ? `${item.strength_value} ${item.strength_unit ?? ''}`.trim() : '—'}
                      </TableCell>
                      <TableCell>
                        <div className="flex gap-1 flex-wrap">
                          {item.sectors.length === 0 && <span className="text-xs text-muted-foreground">—</span>}
                          {item.sectors.slice(0, 2).map((s) => (
                            <Badge key={s} variant="outline" className="text-[10px]">{isAr ? (SECTOR_LABELS[s]?.ar ?? s) : (SECTOR_LABELS[s]?.en ?? s)}</Badge>
                          ))}
                          {item.sectors.length > 2 && <Badge variant="outline" className="text-[10px]">+{fmtNumber(item.sectors.length - 2, language)}</Badge>}
                        </div>
                      </TableCell>
                      <TableCell>
                        <Badge variant={item.status === 'active' ? 'default' : 'secondary'} className={item.status === 'active' ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : ''}>
                          {t(statusKey(item.status))}
                        </Badge>
                      </TableCell>
                      <TableCell>
                        {item.controlled_substance ? (
                          <Badge className="bg-rose-100 text-rose-700 border-rose-200">{t('medicationCatalog.controlled')}</Badge>
                        ) : (
                          <Badge variant="outline" className="text-muted-foreground">{t('common.no')}</Badge>
                        )}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          )}
        </CardContent>
      </Card>

      {/* Sector stats */}
      {sectors && sectors.total > 0 && (
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
          {Object.entries(sectors).filter(([key]) => key !== 'total').map(([sector, count]) => (
            <div key={sector} className="rounded-lg border bg-card px-3 py-2 flex items-center justify-between">
              <span className="text-xs text-muted-foreground flex items-center gap-1.5">
                <Layers className="w-3.5 h-3.5 text-[#038387]" />
                {isAr ? (SECTOR_LABELS[sector]?.ar ?? sector) : (SECTOR_LABELS[sector]?.en ?? sector)}
              </span>
              <span className="text-sm font-bold">{fmtNumber(count, language)}</span>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
