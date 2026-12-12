'use client'

import { useState, useMemo } from 'react'

export type SortDirection = 'asc' | 'desc' | null

export function useSort<T>(
  data: T[],
  defaultSort?: { key: keyof T; direction: SortDirection }
) {
  const [sortKey, setSortKey] = useState<keyof T | null>(defaultSort?.key ?? null)
  const [sortDir, setSortDir] = useState<SortDirection>(defaultSort?.direction ?? null)

  const toggleSort = (key: keyof T) => {
    if (sortKey === key) {
      if (sortDir === 'asc') setSortDir('desc')
      else if (sortDir === 'desc') { setSortKey(null); setSortDir(null) }
      else setSortDir('asc')
    } else {
      setSortKey(key)
      setSortDir('asc')
    }
  }

  const sortedData = useMemo(() => {
    if (!sortKey || !sortDir) return data
    return [...data].sort((a, b) => {
      const aVal = a[sortKey]
      const bVal = b[sortKey]
      if (aVal === bVal) return 0
      if (aVal == null) return 1
      if (bVal == null) return -1
      if (typeof aVal === 'string' && typeof bVal === 'string') {
        return sortDir === 'asc' ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal)
      }
      if (typeof aVal === 'number' && typeof bVal === 'number') {
        return sortDir === 'asc' ? aVal - bVal : bVal - aVal
      }
      return 0
    })
  }, [data, sortKey, sortDir])

  return { sortedData, sortKey, sortDir, toggleSort }
}
