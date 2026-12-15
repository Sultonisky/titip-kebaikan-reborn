import { parseDate, type DateValue } from '@internationalized/date'

export interface IsoDateRange {
  start?: DateValue | null
  end?: DateValue | null
}

/** Format DateValue as API-friendly YYYY-MM-DD. */
export function dateValueToIso(value: DateValue | null | undefined): string {
  if (!value) {
    return ''
  }

  return `${value.year}-${String(value.month).padStart(2, '0')}-${String(value.day).padStart(2, '0')}`
}

export function isoToCalendarDate(value: string): DateValue | undefined {
  const trimmed = value.trim()
  if (!trimmed) {
    return undefined
  }

  try {
    return parseDate(trimmed)
  } catch {
    return undefined
  }
}

export function isoRangeToDateRange(dateFrom: string, dateTo: string): IsoDateRange {
  return {
    start: isoToCalendarDate(dateFrom) ?? null,
    end: isoToCalendarDate(dateTo) ?? null
  }
}
