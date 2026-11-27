// ============================================================================
// FILE    : tableFilterConditions.js
// PURPOSE : Shared predicates for the centralized CIMH DataTable filter system.
//           They mirror the operators accepted by CimhTableList on the backend,
//           so the filter chips' green/red match feedback agrees with what the
//           server actually returns.
// ORIGIN  : App source (shared behaviour for every master table).
// ============================================================================

export const textFilterOperators = [
  { title: 'Contains', value: 'contains' },
  { title: 'Does not contain', value: 'notContains' },
  { title: 'Starts with', value: 'startsWith' },
  { title: 'Does not start with', value: 'notStartsWith' },
  { title: 'Ends with', value: 'endsWith' },
  { title: 'Does not end with', value: 'notEndsWith' },
  { title: 'Equals', value: 'equals' },
  { title: 'Does not equal', value: 'notEquals' },
]

export const numberFilterOperators = [
  { title: 'Equals', value: 'equals' },
  { title: 'Does not equal', value: 'notEquals' },
  { title: 'Greater than', value: 'greaterThan' },
  { title: 'Less than', value: 'lessThan' },
  { title: 'Greater than or equal to', value: 'greaterThanOrEquals' },
  { title: 'Less than or equal to', value: 'lessThanOrEquals' },
  { title: 'Between', value: 'between' },
  { title: 'Not between', value: 'notBetween' },
]

export const isRangeFilterOperator = operator => operator === 'between' || operator === 'notBetween'

export const textConditionMatches = (cellValue, needle, operator = 'contains') => {
  const value = String(cellValue ?? '').toLowerCase()
  const query = String(needle ?? '').toLowerCase()

  if (operator === 'notContains')
    return !value.includes(query)

  if (operator === 'startsWith')
    return value.startsWith(query)

  if (operator === 'notStartsWith')
    return !value.startsWith(query)

  if (operator === 'endsWith')
    return value.endsWith(query)

  if (operator === 'notEndsWith')
    return !value.endsWith(query)

  if (operator === 'equals')
    return value === query

  if (operator === 'notEquals')
    return value !== query

  return value.includes(query)
}

// An empty upper bound degrades "between" / "notBetween" to one-sided checks,
// matching the backend's applyNumberCondition() behaviour.
export const numberConditionMatches = (cellValue, from, to, operator = 'equals') => {
  if (cellValue === null || cellValue === undefined || String(cellValue).trim() === '')
    return false

  const cell = Number(cellValue)
  const min = Number(from)
  const max = to === '' || to === null || to === undefined ? null : Number(to)

  if (Number.isNaN(cell) || Number.isNaN(min))
    return false

  switch (operator) {
  case 'notEquals':
    return cell !== min
  case 'greaterThan':
    return cell > min
  case 'lessThan':
    return cell < min
  case 'greaterThanOrEquals':
    return cell >= min
  case 'lessThanOrEquals':
    return cell <= min
  case 'between':
    return cell >= min && (max === null || cell <= max)
  case 'notBetween':
    return cell < min || (max !== null && cell > max)
  default:
    return cell === min
  }
}

const toDateOnly = value => {
  if (value === null || value === undefined || value === '')
    return ''

  // Handles ISO timestamps and the database's "YYYY-MM-DD HH:mm:ss" strings.
  const match = String(value).match(/^\d{4}-\d{2}-\d{2}/)

  return match ? match[0] : ''
}

export const dateConditionMatches = (cellValue, from, to) => {
  const cell = toDateOnly(cellValue)

  if (!cell)
    return false

  const start = toDateOnly(from)
  const end = toDateOnly(to)

  if (start && cell < start)
    return false

  if (end && cell > end)
    return false

  return Boolean(start || end)
}
