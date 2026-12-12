import { describe, it, expect } from 'vitest'
import {
  formatPatientAddress,
  formatPatientContact,
  mapRawPatientToDto,
  rawPatientReadSchema,
} from '@/lib/contracts/patients'

describe('patient address & emergency contact formatting', () => {
  it('formats a structured address object', () => {
    expect(
      formatPatientAddress({ street: '1 E2E St', city: 'Testville', country: 'EG' })
    ).toBe('1 E2E St, Testville, EG')
  })

  it('formats a JSON string address from the API', () => {
    expect(
      formatPatientAddress('{"street":"1 E2E St","city":"Testville","country":"EG"}')
    ).toBe('1 E2E St, Testville, EG')
  })

  it('formats a structured emergency contact object', () => {
    expect(formatPatientContact({ name: 'E2E Contact', phone: '+1-555-E2E-002' })).toBe(
      'E2E Contact · +1-555-E2E-002'
    )
  })

  it('formats a JSON string emergency contact from the API', () => {
    expect(
      formatPatientContact('{"name":"E2E Contact","phone":"+1-555-E2E-002"}')
    ).toBe('E2E Contact · +1-555-E2E-002')
  })

  it('keeps legacy plain strings unchanged', () => {
    expect(formatPatientAddress('Cairo, Egypt')).toBe('Cairo, Egypt')
    expect(formatPatientContact('Mother - 555-0100')).toBe('Mother - 555-0100')
  })

  it('unwraps JSON-encoded plain strings', () => {
    expect(formatPatientAddress('"Main Street"')).toBe('Main Street')
  })

  it('skips empty or missing values', () => {
    expect(formatPatientAddress(null)).toBe('')
    expect(formatPatientAddress(undefined)).toBe('')
    expect(formatPatientAddress('')).toBe('')
    expect(formatPatientContact(undefined)).toBe('')
    expect(formatPatientContact('  ')).toBe('')
  })

  it('does not render raw JSON for malformed JSON strings', () => {
    expect(formatPatientAddress('{"street":"Broken')).toBe('{"street":"Broken')
    expect(formatPatientContact('[1,2,3]')).toBe('')
  })

  it('maps a raw API payload into a clean dto without raw JSON', () => {
    const parsed = rawPatientReadSchema.parse({
      uuid: '123e4567-e89b-12d3-a456-426614174000',
      name: 'Alice',
      phone: '+1-555-0100',
      address: '{"street":"1 E2E St","city":"Testville","country":"EG"}',
      emergency_contact: '{"name":"E2E Contact","phone":"+1-555-E2E-002"}',
    })

    const dto = mapRawPatientToDto(parsed)

    expect(dto.address).toBe('1 E2E St, Testville, EG')
    expect(dto.emergencyContact).toBe('E2E Contact · +1-555-E2E-002')
    expect(dto.address).not.toContain('{')
    expect(dto.emergencyContact).not.toContain('{')
  })
})
