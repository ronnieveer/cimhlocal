// ============================================================================
// FILE    : useTableFilters.js
// PURPOSE : Config-driven filter state for the centralized CIMH DataTable.
//           A page declares its filterable columns once; this composable owns
//           the active-filter list, per-filter values/operators, the request
//           params sent to Laravel, the chip match feedback and the exported
//           filter summary.
// ORIGIN  : App source (shared behaviour for every master table).
//
// Filter configuration entry:
//   {
//     key: 'maxCapacity',            // chip identity / state key
//     label: 'Capacity',
//     type: 'text' | 'number' | 'select' | 'multiSelect' | 'dateRange',
//     param: 'maxCapacity',          // request param (defaults to key)
//     opParam: 'maxCapacityOp',      // text/number operator param
//     toParam: 'maxCapacityTo',      // number range / date range upper param
//     fromParam: 'createdFrom',      // date range lower param
//     options: () => locationOptions.value,  // array, ref or getter
//     accessor: row => row.locationID,       // cell used for chip matching
//     match: (row, value) => Boolean,        // optional custom match
//   }
// ============================================================================

import {
  dateConditionMatches,
  isRangeFilterOperator,
  numberConditionMatches,
  textConditionMatches,
} from '@/utils/tableFilterConditions'

const defaultTextOperator = 'contains'
const defaultNumberOperator = 'equals'

const trim = value => (typeof value === 'string' ? value.trim() : value)

const defaultStateValue = entry => {
  if (entry.type === 'multiSelect')
    return []

  if (entry.type === 'select')
    return entry.default ?? null

  return entry.default ?? ''
}

export const useTableFilters = (config = []) => {
  const entries = [...config]
  const byKey = Object.fromEntries(entries.map(entry => [entry.key, entry]))

  const values = reactive({})
  const operators = reactive({})
  const activeKeys = ref([])
  const openMenus = reactive({})
  const baseline = ref([])

  const toKeyOf = entry => entry.toKey ?? `${entry.key}To`

  const defaultOperator = entry => entry.op
    ?? (entry.type === 'number' ? defaultNumberOperator : defaultTextOperator)

  entries.forEach(entry => {
    values[entry.key] = defaultStateValue(entry)

    if (entry.type === 'number' || entry.type === 'dateRange')
      values[toKeyOf(entry)] = ''

    operators[entry.key] = defaultOperator(entry)
  })

  const resolveOptions = entry => {
    const raw = typeof entry.options === 'function'
      ? (entry.options() ?? [])
      : (entry.options && entry.options.value !== undefined
        ? (entry.options.value ?? [])
        : (entry.options ?? []))

    if (!Array.isArray(raw) || raw.length < 2)
      return raw

    return [...raw].sort((a, b) => {
      const ta = (a?.title ?? a?.text ?? a?.label ?? String(a?.value ?? a ?? '')).toString().toLowerCase()
      const tb = (b?.title ?? b?.text ?? b?.label ?? String(b?.value ?? b ?? '')).toString().toLowerCase()

      return ta.localeCompare(tb)
    })
  }

  const sameId = (left, right) => {
    const leftNumber = Number(left)
    const rightNumber = Number(right)

    if (!Number.isNaN(leftNumber) && !Number.isNaN(rightNumber))
      return leftNumber === rightNumber

    return String(left ?? '') === String(right ?? '')
  }

  const isRangeEntry = entry => entry.type === 'dateRange'
    || (entry.type === 'number' && isRangeFilterOperator(operators[entry.key]))

  const hasValue = key => {
    const entry = byKey[key]

    if (!entry)
      return false

    const value = values[key]

    if (entry.type === 'multiSelect')
      return Array.isArray(value) && value.length > 0

    if (entry.type === 'select')
      return value !== null && value !== undefined && value !== ''

    if (entry.type === 'dateRange') {
      return String(trim(value) ?? '') !== ''
        || String(trim(values[toKeyOf(entry)]) ?? '') !== ''
    }

    return String(value ?? '').trim() !== ''
  }

  const isActive = key => activeKeys.value.includes(key)

  const addFilter = key => {
    if (!byKey[key] || isActive(key))
      return

    activeKeys.value = [...activeKeys.value, key]
  }

  const resetFilter = key => {
    const entry = byKey[key]

    if (!entry)
      return

    values[key] = defaultStateValue(entry)

    if (entry.type === 'number' || entry.type === 'dateRange')
      values[toKeyOf(entry)] = ''

    operators[key] = defaultOperator(entry)
    delete openMenus[key]
  }

  const removeFilter = key => {
    activeKeys.value = activeKeys.value.filter(active => active !== key)
    resetFilter(key)
  }

  const clearAll = () => {
    entries.forEach(entry => resetFilter(entry.key))
    activeKeys.value = []
  }

  const serverParams = () => {
    const params = {}

    entries.forEach(entry => {
      if (!hasValue(entry.key))
        return

      const value = values[entry.key]

      if (entry.type === 'text') {
        params[entry.param ?? entry.key] = trim(value)

        if (entry.opParam)
          params[entry.opParam] = operators[entry.key]
      }
      else if (entry.type === 'number') {
        params[entry.param ?? entry.key] = trim(value)

        if (entry.opParam)
          params[entry.opParam] = operators[entry.key]

        const upper = trim(values[toKeyOf(entry)])

        if (isRangeFilterOperator(operators[entry.key]) && upper)
          params[entry.toParam ?? `${entry.param ?? entry.key}To`] = upper
      }
      else if (entry.type === 'select') {
        params[entry.param ?? entry.key] = value
      }
      else if (entry.type === 'multiSelect') {
        params[entry.param ?? entry.key] = [...value]
      }
      else if (entry.type === 'dateRange') {
        const from = trim(values[entry.key])
        const to = trim(values[toKeyOf(entry)])

        if (from)
          params[entry.fromParam ?? entry.param ?? entry.key] = from

        if (to)
          params[entry.toParam ?? toKeyOf(entry)] = to
      }
    })

    return params
  }

  const matches = (entry, row) => {
    if (!hasValue(entry.key))
      return true

    const value = values[entry.key]

    if (entry.match)
      return entry.match(row, value)

    const cell = entry.accessor ? entry.accessor(row) : row[entry.param ?? entry.key]

    switch (entry.type) {
    case 'text':
      return textConditionMatches(cell, trim(value), operators[entry.key])
    case 'number':
      return numberConditionMatches(
        cell,
        trim(value),
        trim(values[toKeyOf(entry)]),
        operators[entry.key],
      )
    case 'select':
      return sameId(cell, value)
    case 'multiSelect':
      return Array.isArray(value) && value.some(item => sameId(item, cell))
    case 'dateRange':
      return dateConditionMatches(cell, trim(value), trim(values[toKeyOf(entry)]))
    default:
      return true
    }
  }

  // Chip feedback: green when the filter matches at least one row from the
  // un-filtered baseline set, red when it matches none.
  const chipClass = key => {
    const entry = byKey[key]

    if (!entry || !hasValue(key) || !baseline.value.length)
      return ''

    return baseline.value.some(row => matches(entry, row))
      ? 'text-success font-weight-medium'
      : 'text-error font-weight-medium'
  }

  const valueLabel = entry => {
    const value = values[entry.key]

    if (entry.type === 'select') {
      const option = resolveOptions(entry).find(item => sameId(item.value, value))

      return option?.title ?? value
    }

    if (entry.type === 'multiSelect') {
      return (Array.isArray(value) ? value : [])
        .map(item => resolveOptions(entry).find(option => sameId(option.value, item))?.title ?? item)
        .join(', ')
    }

    if (entry.type === 'number') {
      if (!isRangeFilterOperator(operators[entry.key]))
        return trim(value)

      const upper = trim(values[toKeyOf(entry)])

      return upper ? `${trim(value)} to ${upper}` : `${trim(value)} to ...`
    }

    if (entry.type === 'dateRange') {
      const to = trim(values[toKeyOf(entry)])

      return `${trim(value) || '...'} to ${to || '...'}`
    }

    return trim(value)
  }

  // Human-readable "Label - value" parts, joined by the page/export layer.
  const summary = () => entries
    .filter(entry => hasValue(entry.key))
    .map(entry => `${entry.label} - ${valueLabel(entry)}`)

  const anyActive = computed(() => entries.some(entry => hasValue(entry.key)))

  return {
    config: entries,
    values,
    operators,
    activeKeys,
    openMenus,
    baseline,
    anyActive,

    addFilter,
    removeFilter,
    resetFilter,
    clearAll,
    isActive,
    hasValue,
    isRangeEntry,
    resolveOptions,
    serverParams,
    summary,
    chipClass,
    matches,
    valueLabel,
    byKey,

    toKeyOf,

    // Wire the un-filtered row set used for chip colours once the table
    // composable exists (avoids a circular dependency at creation time).
    bindRows: rowsGetter => {
      watch([() => rowsGetter(), anyActive], ([currentRows, filtered]) => {
        if (!filtered)
          baseline.value = currentRows ?? []
      }, { immediate: true })
    },
  }
}
