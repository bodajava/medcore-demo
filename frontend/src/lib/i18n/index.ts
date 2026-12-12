import { useCallback } from 'react'
import { useAppStore } from '@/store/app-store'
import { extractApiError, extractApiErrorCode } from '@/lib/api-error'
import { en, type EnDict } from './en'
import { ar } from './ar'

export type Language = 'en' | 'ar'
export type TranslationKey = keyof EnDict

export const locales: Record<Language, string> = { en: 'en-US', ar: 'ar-EG' }

const dictionaries: Record<Language, EnDict> = { en, ar }

export function translate(
  key: TranslationKey,
  lang: Language,
  params?: Record<string, string | number>,
): string {
  let str: string = dictionaries[lang][key]
  if (str === undefined) str = en[key]
  if (str === undefined) return String(key)
  if (params) {
    for (const [k, v] of Object.entries(params)) {
      str = str.split(`{${k}}`).join(String(v))
    }
  }
  return str
}

export function useT() {
  const language = useAppStore((s) => s.language)
  return useCallback(
    (key: TranslationKey, params?: Record<string, string | number>) =>
      translate(key, language, params),
    [language],
  )
}

// ── Date / number formatting (Intl) ─────────────────────────────────────────

const DATE_ONLY = /^\d{4}-\d{2}-\d{2}$/

export function toDate(value: string | number | Date | null | undefined): Date | null {
  if (value === null || value === undefined) return null
  if (value instanceof Date) return Number.isNaN(value.getTime()) ? null : value
  if (typeof value === 'number') {
    const d = new Date(value)
    return Number.isNaN(d.getTime()) ? null : d
  }
  const s = String(value).trim()
  if (DATE_ONLY.test(s)) {
    const [y, m, d] = s.split('-').map(Number)
    if (y === undefined || m === undefined || d === undefined) return null
    return new Date(y, m - 1, d)
  }
  const normalized = s.includes('T') ? s : s.replace(' ', 'T')
  const d = new Date(normalized)
  return Number.isNaN(d.getTime()) ? null : d
}

function fmt(
  value: string | number | Date | null | undefined,
  lang: Language,
  options: Intl.DateTimeFormatOptions,
): string {
  const d = toDate(value)
  if (!d) return ''
  try {
    return new Intl.DateTimeFormat(locales[lang], options).format(d)
  } catch {
    return ''
  }
}

export function fmtDate(
  value: string | number | Date | null | undefined,
  lang: Language,
): string {
  return fmt(value, lang, { year: 'numeric', month: 'short', day: 'numeric' })
}

export function fmtDateTime(
  value: string | number | Date | null | undefined,
  lang: Language,
): string {
  return fmt(value, lang, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

export function fmtTime(
  value: string | number | Date | null | undefined,
  lang: Language,
): string {
  return fmt(value, lang, { hour: '2-digit', minute: '2-digit' })
}

export function fmtClock(
  value: string | number | Date | null | undefined,
  lang: Language,
  options: Intl.DateTimeFormatOptions = {},
): string {
  return fmt(value, lang, options)
}

const MONTH_SHORT_EN = [
  'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
  'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
]

export function fmtMonthShort(
  value: string | number | Date,
  lang: Language,
): string {
  if (typeof value === 'string') {
    const idx = MONTH_SHORT_EN.indexOf(value)
    if (idx >= 0) return fmt(new Date(2000, idx, 1), lang, { month: 'short' })
  }
  return fmt(value, lang, { month: 'short' })
}

export function fmtNumber(
  value: number | null | undefined,
  lang: Language,
  options: Intl.NumberFormatOptions = {},
): string {
  if (value === null || value === undefined) return ''
  try {
    return new Intl.NumberFormat(locales[lang], options).format(value)
  } catch {
    return String(value)
  }
}

export function fmtCurrency(
  value: number | null | undefined,
  lang: Language,
  currency = 'USD',
): string {
  return fmtNumber(value, lang, { style: 'currency', currency })
}

// ── API error messages → localized presentation ─────────────────────────────

export function apiErrorMessage(
  json: unknown,
  lang: Language,
  fallback?: string,
): string {
  const code = extractApiErrorCode(json)
  if (code) {
    const key = `errors.${code.toLowerCase().replaceAll('-', '_')}` as TranslationKey
    if (key in en) return translate(key, lang)
  }
  const message = extractApiError(json)
  if (message) return message
  return fallback ?? translate('errors.unexpected', lang)
}
