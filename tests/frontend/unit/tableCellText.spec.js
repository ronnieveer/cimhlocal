import { describe, expect, it } from 'vitest'
import { formatTableCellText, toTitleCase } from '@/utils/textCase'

describe('formatTableCellText', () => {
  it('title-cases uppercase, lowercase and mixed text cells', () => {
    expect(formatTableCellText('SILVER OAK')).toBe('Silver Oak')
    expect(formatTableCellText('PUNE ')).toBe('Pune')
    expect(formatTableCellText('LUX SOAP')).toBe('Lux Soap')
    expect(formatTableCellText('HDFC Bank')).toBe('Hdfc Bank')
    expect(formatTableCellText('DR.HARSHWARDHAN LOKHNDE')).toBe('Dr.Harshwardhan Lokhnde')
    expect(formatTableCellText('24 Parganas')).toBe('24 Parganas')
  })

  it('preserves emails, URLs, codes, phone numbers, amounts and formats ISO dates for display', () => {
    expect(formatTableCellText('info@hospital.com')).toBe('info@hospital.com')
    expect(formatTableCellText('https://example.com/hospital')).toBe('https://example.com/hospital')
    expect(formatTableCellText('SBIN0011648')).toBe('SBIN0011648')
    expect(formatTableCellText('ANKPL5069P')).toBe('ANKPL5069P')
    expect(formatTableCellText('03192-233449')).toBe('03192-233449')
    expect(formatTableCellText('VCH/2026/001')).toBe('VCH/2026/001')
    expect(formatTableCellText('2026-12-23')).toBe('23-12-2026')
    expect(formatTableCellText('1,250.00')).toBe('1,250.00')
  })

  it('leaves non-string values and empty cells unchanged', () => {
    expect(formatTableCellText(1234)).toBe(1234)
    expect(formatTableCellText(null)).toBeNull()
    expect(formatTableCellText(undefined)).toBeUndefined()
    expect(formatTableCellText('   ')).toBe('')
    expect(formatTableCellText('—')).toBe('—')
  })

  it('keeps employeeLabel title-casing via the shared helper', () => {
    expect(toTitleCase('JOHN DOE')).toBe('John Doe')
  })
})
