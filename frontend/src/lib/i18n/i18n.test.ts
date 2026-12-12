import { describe, it, expect } from 'vitest'
import { en } from './en'
import { ar } from './ar'

describe('i18n Translation Integrity', () => {
  it('should have 100% key parity between English and Arabic dictionaries', () => {
    const enKeys = Object.keys(en).sort()
    const arKeys = Object.keys(ar).sort()

    const missingInAr = enKeys.filter(k => !(k in ar))
    const missingInEn = arKeys.filter(k => !(k in en))

    expect(missingInAr, `Keys in en.ts missing from ar.ts: ${missingInAr.join(', ')}`).toEqual([])
    expect(missingInEn, `Keys in ar.ts missing from en.ts: ${missingInEn.join(', ')}`).toEqual([])
  })

  it('should not contain empty translation values', () => {
    for (const [key, val] of Object.entries(en)) {
      expect(val.trim(), `Empty translation in en.ts for key: ${key}`).not.toBe('')
    }
    for (const [key, val] of Object.entries(ar)) {
      expect(val.trim(), `Empty translation in ar.ts for key: ${key}`).not.toBe('')
    }
  })
})
