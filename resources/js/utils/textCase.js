/**
 * Display helpers shared by table cells and labels.
 *
 * Name comes from the stored record; case is normalized only for display so
 * uppercase legacy data ("SILVER OAK") reads as normal title case ("Silver Oak").
 * ISO dates are displayed as dd-mm-yyyy without changing stored values.
 */

export const toTitleCase = value => (value || '').toLowerCase().replace(/\b\w/g, char => char.toUpperCase())

const emailOrUrl = /@|https?:\/\/|www\./i
const nonTextOnly = /^\P{L}+$/u
const singleToken = /^\S+$/
const isoDate = /^(\d{4})-(\d{2})-(\d{2})(?:[ T]\d{2}:\d{2}(?::\d{2})?(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})?)?$/

/**
 * Format an ISO date or datetime cell as dd-mm-yyyy, leaving all other values
 * (including month-only YYYY-MM strings and already formatted dd-mm-yyyy) intact.
 */
export const formatTableDate = value => {
  if (typeof value !== 'string')
    return value

  const match = value.trim().match(isoDate)

  if (!match)
    return value

  const [, year, month, day] = match

  if (Number(month) < 1 || Number(month) > 12 || Number(day) < 1 || Number(day) > 31)
    return value

  return `${day}-${month}-${year}`
}

/**
 * Title-case a CimhDataTable text cell while preserving structured values:
 * emails, URLs, codes, phone numbers, voucher/bill numbers and amounts, and
 * displaying ISO dates as dd-mm-yyyy.
 */
export const formatTableCellText = value => {
  if (typeof value !== 'string')
    return value

  const trimmed = value.trim()

  if (!trimmed || emailOrUrl.test(trimmed))
    return trimmed

  const dateText = formatTableDate(trimmed)

  if (dateText !== trimmed)
    return dateText

  if (nonTextOnly.test(trimmed))
    return trimmed

  if (singleToken.test(trimmed) && /[\d/_\-.:#]/.test(trimmed))
    return trimmed

  return toTitleCase(trimmed)
}

const dropdownTextKeys = ['title', 'text', 'label']
const shortCode = /^[A-Z]{1,4}$/
const structuredToken = /[\d/_.#:]/

const formatDropdownText = value => {
  if (typeof value !== 'string')
    return value

  const trimmed = value.trim()

  if (!trimmed || emailOrUrl.test(trimmed) || nonTextOnly.test(trimmed))
    return trimmed

  if (shortCode.test(trimmed))
    return trimmed

  if (singleToken.test(trimmed) && structuredToken.test(trimmed))
    return trimmed

  return toTitleCase(trimmed)
}

const readPath = (obj, path) => path.split('.').reduce((value, key) => value?.[key], obj)

const writePath = (obj, path, newValue) => {
  const keys = path.split('.')
  let target = obj

  for (let i = 0; i < keys.length - 1; i++) {
    if (!target[keys[i]] || typeof target[keys[i]] !== 'object')
      return

    target = target[keys[i]]
  }

  target[keys.at(-1)] = newValue
}

/**
 * Title-case the display text of dropdown options while leaving their values
 * (and structured data like codes, emails, numbers and dates) untouched.
 * Supports plain string items, custom item-title paths and grouped children.
 */
export const formatDropdownItem = (item, titleKey = 'title') => {
  if (typeof item === 'string')
    return formatDropdownText(item)

  if (!item || typeof item !== 'object')
    return item

  const formatted = { ...item }

  for (const key of new Set([...dropdownTextKeys, titleKey])) {
    if (typeof formatted[key] === 'string')
      formatted[key] = formatDropdownText(formatted[key])
  }

  if (titleKey.includes('.')) {
    const nested = readPath(formatted, titleKey)

    if (typeof nested === 'string')
      writePath(formatted, titleKey, formatDropdownText(nested))
  }

  if (!dropdownTextKeys.some(key => typeof formatted[key] === 'string') && readPath(formatted, titleKey) === undefined && typeof formatted.value === 'string')
    formatted.title = formatDropdownText(formatted.value)

  if (typeof formatted.props?.subtitle === 'string') {
    formatted.props = {
      ...formatted.props,
      subtitle: formatDropdownText(formatted.props.subtitle),
    }
  }

  if (Array.isArray(formatted.children))
    formatted.children = formatted.children.map(child => formatDropdownItem(child, titleKey))

  return formatted
}

export const formatDropdownItems = (items, titleKey = 'title') => {
  const arr = Array.isArray(items) ? items : (items && items.value !== undefined ? items.value : null)

  return arr === null ? items : arr.map(item => formatDropdownItem(item, titleKey))
}
