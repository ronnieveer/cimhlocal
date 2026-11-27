// ============================================================================
// FILE    : useDataTable.js
// PURPOSE : Single engine behind every CIMH master listing table. It composes
//           the existing useCimhTable data controller with the shared filter,
//           preference, selection and export systems so each page only
//           declares its columns, filters and CRUD handlers.
// ORIGIN  : App source (centralized DataTable system).
//
// Page usage:
//   const table = useDataTable({
//     tableId: 'masters-leavetype',
//     endpoint: '/leavetypes',
//     primaryKey: 'leaveTypeID',
//     defaultSort: { key: 'leaveTypeName', order: 'asc' },
//     sortColumns: { ... },
//     columns: [ ... ],
//     filters: [ ... ],
//     mandatoryColumns: ['actions'],  // optional: cannot be hidden in the column manager
//     searchPlaceholder: 'Search Leave Type',
//     reportTitle: 'Leave Type Master Report',
//   })
// ============================================================================

import Swal from 'sweetalert2'

import { $api } from '@/utils/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { useCimhTable } from '@/composables/useCimhTable'
import { useTableFilters } from '@/composables/useTableFilters'
import { useTablePreferences } from '@/composables/useTablePreferences'
import { useReportExport } from '@/composables/useReportExport'

const STATUS_OPTIONS = [
  { title: 'Active', value: 'active' },
  { title: 'Inactive', value: 'inactive' },
  { title: 'All', value: 'all' },
]

const LAYOUT_ROW_HEIGHTS = {
  default: 40,
  compact: 32,
  comfortable: 52,
}

const resolveRows = value => (typeof value === 'function' ? value() : value) ?? []

export const useDataTable = (options = {}) => {
  const {
    tableId,
    endpoint,
    primaryKey = 'id',
    rowKey = primaryKey,
    defaultSort,
    sortColumns = null,
    searchMode,
    localSearchKeys = [],
    chunkSize,
    columns = [],
    filters: filterConfig = [],
    searchPlaceholder = 'Search',
    reportTitle,
    selectedReportTitle,
    exportCellValue: customExportCellValue,
    generatedByName: customGeneratedByName,
    status = true,
    defaultStatus = 'active',
    extraParams = () => ({}),
    defaultItemsPerPage = 10,
    defaultHiddenColumns = ['__select'],
    defaultFixedColumns = [],
    mandatoryColumns = [],
    deleteEndpoint,
    bulkDeleteNoun,
    toast = {},
  } = options

  if (!tableId)
    throw new Error('useDataTable requires a unique tableId')

  const authStore = useAuthStore()
  const { success: toastSuccess, error: toastError } = useToast()

  // ---------------------------------------------------------------------------
  // Status filter (kept separate from column filters because it predates them
  // and owns the toolbar select).
  const statusFilter = ref(status ? defaultStatus : 'all')

  const statusLabel = computed(() => {
    if (statusFilter.value === 'active')
      return 'Active'

    if (statusFilter.value === 'inactive')
      return 'Inactive'

    return 'All'
  })

  const statusServerParams = () => {
    if (!status || statusFilter.value === 'all')
      return {}

    return { status: statusFilter.value === 'active' ? 1 : 0 }
  }

  // ---------------------------------------------------------------------------
  // Column filters
  const columnFilters = useTableFilters(filterConfig.filter(entry => entry.key !== 'status'))

  // ---------------------------------------------------------------------------
  // Display preferences (localStorage per table + user)
  const preferences = useTablePreferences(tableId, {
    hiddenColumns: [...defaultHiddenColumns],
    fixedColumns: [...defaultFixedColumns],
    itemsPerPage: defaultItemsPerPage,
  })

  // Row density is a per-user application setting, not a per-table preference.
  const rowHeight = computed(() => LAYOUT_ROW_HEIGHTS[authStore.tableRowDensity] ?? 40)

  // ---------------------------------------------------------------------------
  // Data controller
  const table = useCimhTable({
    endpoint,
    primaryKey,
    defaultSort,
    sortColumns,
    searchMode,
    localSearchKeys,
    chunkSize,
    serverParams: () => ({
      ...statusServerParams(),
      ...columnFilters.serverParams(),
      ...extraParams(),
    }),
  })

  const {
    search,
    sort,
    setSort,
    itemsPerPage,
    page,
    rows,
    sortedLocal,
    visibleTotal,
    initialLoading,
    refresh,
  } = table

  // Persisted page size wins over the controller default, and user changes are
  // written back so the next visit opens on the same page size.
  itemsPerPage.value = preferences.state.value.itemsPerPage

  watch(() => preferences.state.value.itemsPerPage, value => {
    if (itemsPerPage.value !== value)
      itemsPerPage.value = value
  })

  watch(itemsPerPage, value => {
    if (preferences.state.value.itemsPerPage !== value)
      preferences.patch({ itemsPerPage: value })
  })

  // Chip match feedback needs the un-filtered row set.
  columnFilters.bindRows(() => sortedLocal.value)

  // ---------------------------------------------------------------------------
  // Columns + visibility + pinning
  const allHeaders = computed(() => resolveRows(columns))

  const hiddenColumns = computed(() => preferences.state.value.hiddenColumns)
  const fixedColumns = computed(() => preferences.state.value.fixedColumns)

  const visibleHeaders = computed(() => {
    const filtered = allHeaders.value.filter(header =>
      header.key !== '__select' && !hiddenColumns.value.includes(header.key),
    )

    let offsetPx = 0
    let offsetPercent = 0

    return filtered.map((header, index) => {
      const isSticky = fixedColumns.value.includes(header.key)
      const width = header.width
      const isPercent = typeof width === 'string' && width.trim().endsWith('%')
      const numericWidth = typeof width === 'string' ? Number.parseFloat(width) : (width || 0)

      // Pinned offsets follow the configured width and its own unit, so pages
      // that size columns in pixels and pages that size them in percentages
      // both line up with their header cell.
      const stickyLeft = isSticky
        ? (isPercent ? `${offsetPercent}%` : `${offsetPx}px`)
        : 0

      if (isSticky) {
        if (isPercent)
          offsetPercent += numericWidth
        else
          offsetPx += numericWidth
      }

      return {
        ...header,
        isSticky,
        stickyLeft,
        stickyIndex: isSticky ? index : 0,
      }
    })
  })

  const nativeColumns = computed(() => visibleHeaders.value.map(header => ({
    key: header.key,
    title: header.title,
    sortable: header.sortable !== false,
    isSticky: header.isSticky,
    stickyLeft: header.stickyLeft,
    stickyIndex: header.stickyIndex,
    ...(header.sortKey ? { sortKey: header.sortKey } : {}),
    ...(header.align ? { align: header.align } : {}),
    ...(header.width ? { width: header.width } : {}),
    ...(header.minWidth ? { minWidth: header.minWidth } : {}),
    ...(header.maxWidth ? { maxWidth: header.maxWidth } : {}),
    ...(header.class ? { class: header.class } : {}),
  })))

  const showSelectColumn = computed(() => !hiddenColumns.value.includes('__select'))

  const colspanCount = computed(() => visibleHeaders.value.length + (showSelectColumn.value ? 1 : 0))

  const errorText = computed(() => {
    const error = table.errorMessage.value

    if (!error)
      return ''

    return error?.response?._data?.message || error?.message || String(error || '')
  })

  const toggleColumn = key => {
    if (!canHideColumn(key))
      return

    const hidden = hiddenColumns.value

    preferences.patch({
      hiddenColumns: hidden.includes(key)
        ? hidden.filter(item => item !== key)
        : [...hidden, key],
    })
  }

  const hideColumn = key => {
    if (canHideColumn(key) && !hiddenColumns.value.includes(key))
      preferences.patch({ hiddenColumns: [...hiddenColumns.value, key] })
  }

  const canHideColumn = key => !mandatoryColumns.includes(key)

  const resetColumns = () => preferences.resetColumns()

  const toggleFixedColumn = key => {
    const fixed = fixedColumns.value

    preferences.patch({
      fixedColumns: fixed.includes(key)
        ? fixed.filter(item => item !== key)
        : [...fixed, key],
    })
  }

  // ---------------------------------------------------------------------------
  // Row selection
  const selectedIds = ref(new Set())
  const selectAllActive = ref(false)
  let previousRowIds = new Set()

  const allSelected = computed(() =>
    rows.value.length > 0 && rows.value.every(row => selectedIds.value.has(row[rowKey])),
  )

  const someSelected = computed(() =>
    rows.value.some(row => selectedIds.value.has(row[rowKey])),
  )

  const toggleRowSelect = row => {
    const next = new Set(selectedIds.value)

    if (next.has(row[rowKey]))
      next.delete(row[rowKey])
    else
      next.add(row[rowKey])

    selectedIds.value = next
  }

  const toggleSelectAll = checked => {
    selectAllActive.value = checked

    const next = new Set(selectedIds.value)

    rows.value.forEach(row => {
      if (checked)
        next.add(row[rowKey])
      else
        next.delete(row[rowKey])
    })

    selectedIds.value = next
  }

  const clearSelection = () => {
    selectedIds.value = new Set()
    selectAllActive.value = false
  }

  // Infinite scroll keeps appending rows; keep extending the selection while
  // "select all" is active so newly loaded rows are included too.
  watch(() => rows.value, newRows => {
    if (selectAllActive.value && table.isScrollMode.value) {
      const next = new Set(selectedIds.value)

      newRows.forEach(row => {
        if (!previousRowIds.has(row[rowKey]))
          next.add(row[rowKey])
      })

      selectedIds.value = next
    }

    previousRowIds = new Set(newRows.map(row => row[rowKey]))
  })

  watch(showSelectColumn, visible => {
    if (!visible)
      clearSelection()
  })

  const selectedRows = computed(() =>
    sortedLocal.value.filter(row => selectedIds.value.has(row[rowKey])),
  )

  // ---------------------------------------------------------------------------
  // Export
  const columnByKey = computed(() =>
    Object.fromEntries(allHeaders.value.map(column => [column.key, column])))

  const capitalFirstName = name => {
    if (!name)
      return ''

    return name.charAt(0).toUpperCase() + name.slice(1)
  }

  const cellText = (row, key) => {
    const column = columnByKey.value[key]

    if (column?.value)
      return column.value(row)

    if (key === 'status')
      return Number(row.status) === 1 ? 'Active' : 'Inactive'

    if (key === 'modifiedBy')
      return capitalFirstName(row.modified_by?.user_name)

    return row[key] ?? ''
  }

  const exportCellValue = customExportCellValue ?? ((row, key) => cellText(row, key))

  const filterSummary = () => [
    ...(status ? [`Status - ${statusLabel.value}`] : []),
    ...columnFilters.summary(),
  ].join(' | ')

  const generatedByName = () => customGeneratedByName
    ? customGeneratedByName()
    : authStore.user?.name || authStore.user?.user_name || 'Admin'

  const effectiveReportTitle = reportTitle ?? 'Report'

  const {
    putExportShape,
    exportToExcel,
    exportToPdf,
  } = useReportExport({
    visibleHeaders,
    exportCellValue,
    statusLabel: () => statusLabel.value,
    filterSummary,
    generatedByName,
    reportTitle: effectiveReportTitle,
    itemsPerPage,
    toastError: toast.error ?? toastError,
  })

  const exportRows = computed(() => putExportShape(sortedLocal.value))
  const selectedExportRows = computed(() => putExportShape(selectedRows.value))
  const selectedTitle = selectedReportTitle ?? `${effectiveReportTitle} - Selected Records`

  // ---------------------------------------------------------------------------
  // Bulk actions + filter reset
  const deleteSelected = async () => {
    const ids = [...selectedIds.value]

    if (!ids.length)
      return

    const noun = bulkDeleteNoun ?? 'record'
    const base = deleteEndpoint ?? endpoint

    const { isConfirmed } = await Swal.fire({
      zIndex: 100000,
      title: 'Are you sure?',
      text: `Delete ${ids.length} selected ${noun}(s)?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#ffffff',
      cancelButtonColor: '#ffffff',
      confirmButtonText: 'Yes, delete them!',
    })

    if (!isConfirmed)
      return

    const results = await Promise.allSettled(ids.map(id => $api(`${base}/${id}`, { method: 'DELETE' })))
    const failed = results.filter(result => result.status === 'rejected').length
    const deleted = results.length - failed

    clearSelection()

    const notifyError = toast.error ?? toastError
    const notifySuccess = toast.success ?? toastSuccess

    if (failed)
      notifyError(`Deleted ${deleted} ${noun}(s). ${failed} failed.`)
    else
      notifySuccess(`Deleted ${deleted} ${noun}(s) successfully.`)

    await refresh()
  }

  const resetAllFilters = () => {
    columnFilters.clearAll()
    statusFilter.value = status ? defaultStatus : 'all'
  }

  const filterLabel = key => columnFilters.byKey[key]?.label ?? key

  const filterChipText = key => {
    const entry = columnFilters.byKey[key]

    if (!entry)
      return key

    const value = columnFilters.valueLabel(entry)

    return value === '' || value === null || value === undefined
      ? entry.label
      : `${entry.label}: ${value}`
  }

  onBeforeUnmount(() => table.stop())

  return {
    // Engine
    table,
    endpoint,
    rowKey,
    status,

    // Query state (destructured for templates that need it directly)
    search,
    sort,
    setSort,
    itemsPerPage,
    page,
    rows,
    sortedLocal,
    visibleTotal,
    initialLoading,
    refresh,
    stop: table.stop,

    // Columns
    allHeaders,
    visibleHeaders,
    nativeColumns,
    hiddenColumns,
    fixedColumns,
    showSelectColumn,
    colspanCount,
    errorText,
    toggleColumn,
    hideColumn,
    canHideColumn,
    resetColumns,
    toggleFixedColumn,

    // Filters
    statusFilter,
    statusLabel,
    statusOptions: STATUS_OPTIONS,
    filters: columnFilters,
    filterLabel,
    filterChipText,
    resetAllFilters,

    // Selection
    selectedIds,
    selectedRows,
    allSelected,
    someSelected,
    toggleRowSelect,
    toggleSelectAll,
    clearSelection,
    deleteSelected,

    // Row height follows the user's application-level row density setting.
    rowHeight,

    // Preferences
    preferences,
    resetPreferences: preferences.reset,

    // Export
    exportRows,
    selectedExportRows,
    selectedTitle,
    exportToExcel,
    exportToPdf,
  }
}
