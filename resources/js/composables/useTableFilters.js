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
  const MAX_FILTERS_PER_COLUMN = 4
  const entries = [...config]
  const byKey = Object.fromEntries(entries.map(entry => [entry.key, entry]))

  const values = reactive({})
  const operators = reactive({})
  const activeKeys = ref([])
  const openMenus = reactive({})
  const baseline = ref([])

  const baseKeyOf = instanceId => String(instanceId).replace(/__\d+$/, '')
  const instanceSuffix = instanceId => String(instanceId).slice(baseKeyOf(instanceId).length)
  const configOf = instanceId => byKey[baseKeyOf(instanceId)]
  const instancesOf = key => activeKeys.value.filter(id => baseKeyOf(id) === key)
  const activeCount = key => instancesOf(key).length
  const canAddFilter = key => Boolean(byKey[key]) && activeCount(key) < MAX_FILTERS_PER_COLUMN

  const toKeyOf = (entry, instanceId = entry.key) => `${entry.toKey ?? `${entry.key}To`}${instanceSuffix(instanceId)}`

  const defaultOperator = entry => entry.op
    ?? (entry.type === 'number' ? defaultNumberOperator : defaultTextOperator)

  const ensureInstanceState = instanceId => {
    const entry = configOf(instanceId)

    if (!entry)
      return

    if (!(instanceId in values))
      values[instanceId] = defaultStateValue(entry)

    if ((entry.type === 'number' || entry.type === 'dateRange') && !(toKeyOf(entry, instanceId) in values))
      values[toKeyOf(entry, instanceId)] = ''

    if (!(instanceId in operators))
      operators[instanceId] = defaultOperator(entry)
  }

  entries.forEach(entry => ensureInstanceState(entry.key))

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

  const isRangeEntry = (entry, instanceId = entry.key) => entry.type === 'dateRange'
    || (entry.type === 'number' && isRangeFilterOperator(operators[instanceId]))

  const hasValue = instanceId => {
    const entry = configOf(instanceId)

    if (!entry)
      return false

    const value = values[instanceId]

    if (entry.type === 'multiSelect')
      return Array.isArray(value) && value.length > 0

    if (entry.type === 'select')
      return value !== null && value !== undefined && value !== ''

    if (entry.type === 'dateRange') {
      return String(trim(value) ?? '') !== ''
        || String(trim(values[toKeyOf(entry, instanceId)]) ?? '') !== ''
    }

    return String(value ?? '').trim() !== ''
  }

  const isActive = key => activeCount(key) > 0

  const nextInstanceId = key => {
    if (!activeKeys.value.includes(key))
      return key

    for (let i = 2; i <= MAX_FILTERS_PER_COLUMN; i++) {
      const candidate = `${key}__${i}`

      if (!activeKeys.value.includes(candidate))
        return candidate
    }

    return null
  }

  const addFilter = key => {
    const baseKey = baseKeyOf(key)
    const instanceId = nextInstanceId(baseKey)

    if (!instanceId)
      return

    ensureInstanceState(instanceId)
    activeKeys.value = [...activeKeys.value, instanceId]
    openMenus[instanceId] = true
  }

  const resetFilter = instanceId => {
    const entry = configOf(instanceId)

    if (!entry)
      return

    values[instanceId] = defaultStateValue(entry)

    if (entry.type === 'number' || entry.type === 'dateRange')
      values[toKeyOf(entry, instanceId)] = ''

    operators[instanceId] = defaultOperator(entry)
    delete openMenus[instanceId]
  }

  const removeFilter = instanceId => {
    activeKeys.value = activeKeys.value.filter(active => active !== instanceId)
    resetFilter(instanceId)
  }

  const clearAll = () => {
    [...activeKeys.value].forEach(instanceId => resetFilter(instanceId))
    activeKeys.value = []
  }

  const pushParam = (params, key, value) => {
    if (params[key] === undefined) {
      params[key] = value

      return
    }

    params[key] = Array.isArray(params[key]) ? [...params[key], value] : [params[key], value]
  }

  const serverParams = () => {
    const params = {}

    activeKeys.value.forEach(instanceId => {
      if (!hasValue(instanceId))
        return

      const entry = configOf(instanceId)
      const value = values[instanceId]

      if (entry.type === 'text') {
        pushParam(params, entry.param ?? entry.key, trim(value))

        if (entry.opParam)
          pushParam(params, entry.opParam, operators[instanceId])
      }
      else if (entry.type === 'number') {
        pushParam(params, entry.param ?? entry.key, trim(value))

        if (entry.opParam)
          pushParam(params, entry.opParam, operators[instanceId])

        const upper = trim(values[toKeyOf(entry, instanceId)])

        if (isRangeFilterOperator(operators[instanceId]) && upper)
          pushParam(params, entry.toParam ?? `${entry.param ?? entry.key}To`, upper)
      }
      else if (entry.type === 'select') {
        pushParam(params, entry.param ?? entry.key, value)
      }
      else if (entry.type === 'multiSelect') {
        const param = entry.param ?? entry.key
        const existing = Array.isArray(params[param]) ? params[param] : []

        params[param] = [...new Set([...existing, ...value])]
      }
      else if (entry.type === 'dateRange') {
        const from = trim(values[instanceId])
        const to = trim(values[toKeyOf(entry, instanceId)])

        if (from)
          pushParam(params, entry.fromParam ?? entry.param ?? entry.key, from)

        if (to)
          pushParam(params, entry.toParam ?? `${entry.param ?? entry.key}To`, to)
      }
    })

    return params
  }

  const matches = (entry, row, instanceId = entry.key) => {
    if (!hasValue(instanceId))
      return true

    const value = values[instanceId]

    if (entry.match)
      return entry.match(row, value)

    const cell = entry.accessor ? entry.accessor(row) : row[entry.param ?? entry.key]

    switch (entry.type) {
    case 'text':
      return textConditionMatches(cell, trim(value), operators[instanceId])
    case 'number':
      return numberConditionMatches(
        cell,
        trim(value),
        trim(values[toKeyOf(entry, instanceId)]),
        operators[instanceId],
      )
    case 'select':
      return sameId(cell, value)
    case 'multiSelect':
      return Array.isArray(value) && value.some(item => sameId(item, cell))
    case 'dateRange':
      return dateConditionMatches(cell, trim(value), trim(values[toKeyOf(entry, instanceId)]))
    default:
      return true
    }
  }

  const chipClass = instanceId => {
    const entry = configOf(instanceId)

    if (!entry || !hasValue(instanceId) || !baseline.value.length)
      return ''

    return baseline.value.some(row => matches(entry, row, instanceId))
      ? 'text-success font-weight-medium'
      : 'text-error font-weight-medium'
  }

  const valueLabel = (entry, instanceId = entry.key) => {
    const value = values[instanceId]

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
      if (!isRangeFilterOperator(operators[instanceId]))
        return trim(value)

      const upper = trim(values[toKeyOf(entry, instanceId)])

      return upper ? `${trim(value)} to ${upper}` : `${trim(value)} to ...`
    }

    if (entry.type === 'dateRange') {
      const to = trim(values[toKeyOf(entry, instanceId)])

      return `${trim(value) || '...'} to ${to || '...'}`
    }

    return trim(value)
  }

  const summary = () => activeKeys.value
    .filter(instanceId => hasValue(instanceId))
    .map(instanceId => {
      const entry = configOf(instanceId)

      return `${entry.label} - ${valueLabel(entry, instanceId)}`
    })

  const anyActive = computed(() => activeKeys.value.some(instanceId => hasValue(instanceId)))

  return {
    config: entries,
    values,
    operators,
    activeKeys,
    openMenus,
    baseline,
    anyActive,
    maxFiltersPerColumn: MAX_FILTERS_PER_COLUMN,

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
    baseKeyOf,
    configOf,
    activeCount,
    canAddFilter,

    toKeyOf,

    bindRows: rowsGetter => {
      watch([() => rowsGetter(), anyActive], ([currentRows, filtered]) => {
        if (!filtered)
          baseline.value = currentRows ?? []
      }, { immediate: true })
    },
  }
}
