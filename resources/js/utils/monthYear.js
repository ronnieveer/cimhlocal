// Month and year dropdown options.
//
// The first month/year filter in the app: nothing else built these, so they live
// here rather than being copy-pasted into each page. Month is stored as 1-12 and
// year as a four-digit calendar year (no financial-year logic exists in this
// project), so these are plain calendar lists and not April-March grouped.

export const MONTH_NAMES = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
]

// Three-character abbreviations used in dropdown filters and compact displays.
export const MONTH_ABBR = MONTH_NAMES.map(name => name.slice(0, 3))

// Title/value pairs to match the { title, value } shape AppSelect consumes.
// Dropdown filters use the 3-char abbreviation to keep the list compact.
export const monthOptions = (withAll = false) => {
  const options = MONTH_ABBR.map((title, index) => ({ title, value: index + 1 }))

  return withAll ? [{ title: 'All Months', value: null }, ...options] : options
}

export const currentMonth = () => new Date().getMonth() + 1

export const currentYear = () => new Date().getFullYear()

// The first year this system records. Hard floor rather than a rolling window so
// the list never offers a year the data cannot belong to.
export const FIRST_YEAR = 2026

/**
 * Year list running from FIRST_YEAR through the current year plus one, so next
 * year's entries can be created before the year starts.
 *
 * Ascending from 2026 because the list is anchored at that floor rather than at
 * today - a descending recent-first list would hide the floor year.
 */
export const yearOptions = (withAll = false) => {
  const lastYear = Math.max(currentYear(), FIRST_YEAR) + 1
  const options = []

  for (let year = FIRST_YEAR; year <= lastYear; year++) {
    options.push({ title: String(year), value: year })
  }

  return withAll ? [{ title: 'All Years', value: null }, ...options] : options
}

export const monthTitle = value => MONTH_NAMES[Number(value) - 1] ?? ''