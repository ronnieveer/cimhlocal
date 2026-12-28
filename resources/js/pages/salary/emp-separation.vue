<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { employeeLabel } from '@/utils/employeeLabel'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import Swal from 'sweetalert2'
import * as XLSX from 'xlsx-js-style'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

definePage({
  meta: {
    action: 'read',
    subject: 'salary-emp-separation',
  },
})

const statusFilter = ref('active')

const cimhTableWrapRef = ref(null)

const separationTable = useCimhTable({
  endpoint: '/salary-separations',
  primaryKey: 'empSeperationID',
  defaultSort: { key: 'empSeperationID', order: 'desc' },
  sortColumns: {
    empSeperationID: 'empSeperationID',
    empID: 'empID',
    totalSalary: 'totalSalary',
    amountCharged: 'amountCharged',
    isSettled: 'isSettled',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  serverParams: () => ({
    status: statusFilter.value === 'all'
      ? undefined
      : statusFilter.value === 'active' ? 1 : 0,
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
} = separationTable

onBeforeUnmount(() => separationTable.stop())

// 👉 Employee options for the form dropdown (loaded once)
const employeeOptions = ref([])

const employeeTitleById = id => employeeOptions.value.find(option => option.value === Number(id))?.title ?? ''

onMounted(async () => {
  try {
    const payload = await $api('/salary-separations/dependencies')

    employeeOptions.value = (Array.isArray(payload.employees) ? payload.employees : [])
      .filter(employee => Number(employee.status) === 1)
      .map(employee => ({ title: employeeLabel(employee), value: employee.empID }))
  }
  catch {
    employeeOptions.value = []
  }
})

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'empSeperationID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Employee', key: 'employee', sortKey: 'empID', width: 200 },
  { title: 'Total Salary', key: 'totalSalary', align: 'right', width: 120 },
  { title: '%', key: 'percentage', align: 'right', width: 90 },
  { title: 'Amount Charged', key: 'amountCharged', align: 'right', width: 130 },
  { title: 'Settled', key: 'isSettled', align: 'center', width: 100 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110 },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
]

const hiddenColumns = ref(['__select'])

const visibleHeaders = computed(() =>
  allHeaders.filter(h =>
    h.key !== '__select' && !hiddenColumns.value.includes(h.key),
  ),
)

const showSelectColumn = computed(() => !hiddenColumns.value.includes('__select'))


const nativeColumns = computed(() =>
  visibleHeaders.value.map(h => ({
    key: h.key,
    title: h.title,
    sortable: h.sortable !== false,
    ...(h.sortKey ? { sortKey: h.sortKey } : {}),
    ...(h.align ? { align: h.align } : {}),
    ...(h.width ? { width: h.width } : {}),
    ...(h.class ? { class: h.class } : {}),
  })),
)

const toggleColumn = key => {
  hiddenColumns.value = hiddenColumns.value.includes(key)
    ? hiddenColumns.value.filter(k => k !== key)
    : [...hiddenColumns.value, key]
}

// 👉 Row selection (header select-all + per-row checkboxes)
const selectedIds = ref(new Set())

const selectAllActive = ref(false)

const allSelected = computed(() =>
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.empSeperationID)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.empSeperationID)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.empSeperationID))
    next.delete(row.empSeperationID)
  else
    next.add(row.empSeperationID)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.empSeperationID)
    else
      next.delete(r.empSeperationID)
  })

  selectedIds.value = next
}

let previousRowIds = new Set()

watch(() => rows.value, newRows => {
  if (selectAllActive.value && separationTable.isScrollMode.value) {
    const next = new Set(selectedIds.value)

    newRows.forEach(r => {
      if (!previousRowIds.has(r.empSeperationID))
        next.add(r.empSeperationID)
    })

    selectedIds.value = next
  }

  previousRowIds = new Set(newRows.map(r => r.empSeperationID))
})

watch(showSelectColumn, visible => {
  if (!visible) {
    selectedIds.value = new Set()
    selectAllActive.value = false
    previousRowIds = new Set(rows.value.map(r => r.empSeperationID))
  }
})

const colspanCount = computed(() =>
  visibleHeaders.value.length + (showSelectColumn.value ? 1 : 0),
)

const errorText = computed(() => {
  const e = separationTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// 👉 Add / Edit dialog
const isFormDialogVisible = ref(false)
const isSaving = ref(false)
const recordBeingEdited = ref(null)
const formModel = ref({ empID: null, totalSalary: '', percentage: '', amountCharged: '', isSettled: 0, remarks: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/salary-separations/${recordBeingEdited.value.empSeperationID}` : '/salary-separations')),
  data: formModel,
  payload: () => (recordBeingEdited.value ? { ...formModel.value, version: version.value } : formModel.value),
  validationTimeout: 500,
})

watch(isFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
  }
})

const formRef = ref(null)

const submitKey = ref('')

const original = ref(null)
const version = ref(null)

const changedFields = computed(() => {
  if (!original.value)
    return []

  return Object.keys(original.value).filter(key =>
    normalizeForCompare(formModel.value[key]) !== normalizeForCompare(original.value[key]),
  )
})

const isDirty = computed(() => changedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableFields = ['empID', 'totalSalary', 'percentage', 'amountCharged', 'isSettled', 'remarks', 'status']

const snapshotOf = record => {
  const snapshot = {}

  editableFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddForm = () => {
  recordBeingEdited.value = null
  formModel.value = { empID: null, totalSalary: '', percentage: '', amountCharged: '', isSettled: 0, remarks: '', status: 1 }
  original.value = null
  version.value = null
  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isFormDialogVisible.value = true
}

const openEditForm = async record => {
  try {
    const { separation: fresh } = await $api(`/salary-separations/${record.empSeperationID}`)

    recordBeingEdited.value = fresh
    formModel.value = snapshotOf(fresh)
    original.value = snapshotOf(fresh)
    version.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isFormDialogVisible.value = true
}

const closeForm = async () => {
  if (isDirty.value) {
    const { isConfirmed } = await Swal.fire({
      zIndex: 100000,
      icon: 'warning',
      title: 'Unsaved changes',
      text: 'You have unsaved changes. Leave without saving?',
      showCancelButton: true,
      confirmButtonText: 'Leave',
      cancelButtonText: 'Stay',
      confirmButtonColor: '#FF4C51',
      cancelButtonColor: '#28C76F',
    })

    if (!isConfirmed)
      return
  }

  isFormDialogVisible.value = false
  submitKey.value = ''
}

watch(isFormDialogVisible, visible => {
  if (!visible)
    submitKey.value = ''
})

const handleConflict = async latest => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    icon: 'warning',
    title: 'Record modified by another user',
    text: 'This record was modified by another user while you were editing it. Your changes were not saved.',
    showCancelButton: true,
    confirmButtonText: 'Reload Latest Record',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
  })

  if (isConfirmed && latest) {
    recordBeingEdited.value = latest
    formModel.value = snapshotOf(latest)
    original.value = snapshotOf(latest)
    version.value = latest.version
    submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const save = async () => {
  if (isSaving.value)
    return

  if (recordBeingEdited.value && !isDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await formRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSaving.value = true
  try {
    const headers = { 'Idempotency-Key': submitKey.value }

    if (recordBeingEdited.value) {
      const { separation: saved } = await $api(`/salary-separations/${recordBeingEdited.value.empSeperationID}`, {
        method: 'PUT',
        body: { ...formModel.value, version: version.value },
        headers,
      })

      formModel.value = snapshotOf(saved)
      original.value = snapshotOf(saved)
      version.value = saved.version
      fireSuccessAlert('Record updated successfully.')
    }
    else {
      await $api('/salary-separations', { method: 'POST', body: formModel.value, headers })
      fireSuccessAlert('New record added successfully.')
    }

    closeForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleConflict(responseData?.separation)

      return
    }

    fireErrorAlert(responseData?.errors?.empID?.[0] || responseData?.errors?.totalSalary?.[0] || responseData?.errors?.percentage?.[0] || responseData?.errors?.amountCharged?.[0] || responseData?.message || 'Unable to save record.')
  }
  finally {
    isSaving.value = false
  }
}

const deleteRecord = async record => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete separation record for "${employeeTitleById(record.empID)}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/salary-separations/${record.empSeperationID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete record.')
  }
}

// 👉 Export (Excel / PDF) - exports the currently visible columns
const formatMoney = value => Number(value || 0).toFixed(2)

const exportCellValue = (row, key) => {
  if (key === 'empSeperationID') return row.empSeperationID
  if (key === 'employee') return row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empID)
  if (key === 'totalSalary') return formatMoney(row.totalSalary)
  if (key === 'percentage') return formatMoney(row.percentage)
  if (key === 'amountCharged') return formatMoney(row.amountCharged)
  if (key === 'isSettled') return Number(row.isSettled) === 1 ? 'Yes' : 'No'
  if (key === 'status') return Number(row.status) === 1 ? 'Active' : 'Inactive'
  if (key === 'modifiedBy') return row.modified_by?.user_name ?? ''

  return row[key] ?? ''
}

const putExportShape = rows => rows.map(row => {
  const shape = {}

  visibleHeaders.value.forEach(header => {
    if (header.key === 'actions') return
    shape[header.title] = exportCellValue(row, header.key)
  })

  return shape
})

const exportRows = computed(() => putExportShape(sortedLocal.value))

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.empSeperationID))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (rows = exportRows.value) => {
  const title = 'Employee Separation Report'
  const headers = rows.length ? Object.keys(rows[0]) : []
  const data = rows.map(row => headers.map(h => row[h]))
  const aoa = [[title], headers, ...data]
  const worksheet = XLSX.utils.aoa_to_sheet(aoa)

  if (headers.length) {
    worksheet['!merges'] = [{ s: { r: 0, c: 0 }, e: { r: 0, c: Math.max(headers.length - 1, 0) } }]

    const titleCell = XLSX.utils.encode_cell({ r: 0, c: 0 })
    if (worksheet[titleCell])
      worksheet[titleCell].s = { font: { bold: true, sz: 14 }, alignment: { horizontal: 'center', vertical: 'center' } }
  }

  worksheet['!cols'] = headers.map((header, ci) => {
    const t = String(header || '').trim().toLowerCase()
    if (t === 'status' || t === 'user')
      return { wch: 10 }

    let maxLen = header.length
    data.forEach(row => {
      const len = row[ci] == null ? 0 : String(row[ci]).length
      if (len > maxLen) maxLen = len
    })

    return { wch: Math.min(Math.max(maxLen + 3, 10), 45) }
  })

  const workbook = XLSX.utils.book_new()

  XLSX.utils.book_append_sheet(workbook, worksheet, 'Separation')
  XLSX.writeFile(workbook, `emp_separation_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (rows = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const title = 'Employee Separation Report'
  const head = rows.length ? [Object.keys(rows[0])] : []
  const body = rows.map(row => Object.values(row))
  const pageWidth = doc.internal.pageSize.getWidth()

  doc.setFontSize(14)
  doc.setFont('helvetica', 'bold')
  doc.text(title, pageWidth / 2, 12, { align: 'center' })
  doc.setFontSize(8)

  const headers = head[0] || []
  const char10Width = doc.getTextWidth('0000000000') + 4
  const isFixed = h => ['status', 'user'].includes(String(h || '').trim().toLowerCase())

  const colWidths = headers.map((h, ci) => {
    const hw = doc.getTextWidth(String(h)) + 4
    if (isFixed(h))
      return Math.min(Math.max(hw, 12), char10Width)

    let maxW = hw
    body.forEach(row => {
      const w = doc.getTextWidth(String(row[ci] ?? '')) + 4
      if (w > maxW) maxW = w
    })

    return Math.min(Math.max(maxW, 12), 60)
  })

  const printableWidth = pageWidth - 20
  const fixed = new Set()

  colWidths.forEach((w, i) => { if (isFixed(headers[i])) fixed.add(i) })

  const fixedTotal = [...fixed].reduce((s, i) => s + colWidths[i], 0)
  const flexTotal = colWidths.reduce((s, w, i) => s + (fixed.has(i) ? 0 : w), 0)
  const remainingWidth = printableWidth - fixedTotal
  const flexScale = flexTotal > 0 && remainingWidth > 0 ? remainingWidth / flexTotal : 1
  const columnStyles = {}

  colWidths.forEach((w, i) => {
    columnStyles[i] = { cellWidth: fixed.has(i) ? w : w * flexScale, halign: isFixed(headers[i]) ? 'center' : 'left' }
  })

  autoTable(doc, { head, body, startY: 18, styles: { fontSize: 8, cellPadding: 1.5, overflow: 'linebreak' }, headStyles: { halign: 'center' }, columnStyles, margin: { left: 10, right: 10 } })
  doc.save(`emp_separation_${exportTimestamp()}.pdf`)
}

const deleteSelected = async () => {
  const ids = [...selectedIds.value]

  if (!ids.length)
    return

  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete ${ids.length} selected record(s)?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete them!',
  })

  if (!isConfirmed)
    return

  const results = await Promise.allSettled(ids.map(id => $api(`/salary-separations/${id}`, { method: 'DELETE' })))
  const failed = results.filter(r => r.status === 'rejected').length
  const deleted = results.length - failed

  selectedIds.value = new Set()
  selectAllActive.value = false

  if (failed)
    fireErrorAlert(`Deleted ${deleted} record(s). ${failed} failed.`)
  else
    fireSuccessAlert(`Deleted ${deleted} record(s) successfully.`)

  await refresh()
}

const normalizeFlag = value => {
  const flag = String(value ?? '').trim().toLowerCase()

  return ['yes', 'true', '1'].includes(flag) ? 1 : 0
}

const capitalFirstName = name => {
  if (!name) return '—'

  return name.charAt(0).toUpperCase() + name.slice(1)
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex align-center flex-wrap gap-4">
          <!-- 👉 Left: show/hide columns + rows per page + status filter -->
          <div class="d-flex align-center flex-wrap gap-4">
            <VMenu :close-on-content-click="false">
              <template #activator="{ props: menuProps }">
                <VTooltip
                  location="top"
                  open-delay="0"
                >
                  <template #activator="{ props: tooltipProps }">
                    <IconBtn v-bind="{ ...menuProps, ...tooltipProps }">
                      <VIcon
                        size="22"
                        icon="tabler-filter"
                      />
                    </IconBtn>
                  </template>
                  <span>Show / hide columns</span>
                </VTooltip>
              </template>

              <PerfectScrollbar
                :options="{ wheelPropagation: false }"
                style="max-block-size: 12.5rem;"
              >
                <VList class="py-1">
                  <VListItem
                    v-for="header in allHeaders"
                    :key="header.key"
                    :title="header.title"
                    :class="{ 'text-disabled': hiddenColumns.includes(header.key) }"
                  >
                    <template #prepend>
                      <VCheckboxBtn
                        :model-value="!hiddenColumns.includes(header.key)"
                        @click.stop
                        @update:model-value="toggleColumn(header.key)"
                      />
                    </template>
                  </VListItem>
                </VList>
              </PerfectScrollbar>
            </VMenu>

            <PageTitle
              no-margin
              title="Employee Separation"
              :info="menuInfo('salary-emp-separation')"
            />
          </div>

          <VSpacer />

          <div class="d-flex align-center flex-wrap gap-4 ms-auto">
            <AppSelect
              v-model="itemsPerPage"
              :items="[5, 10, 25, 50, 100, { title: 'All', value: -1 }]"
              hide-details
              density="compact"
              style="inline-size: 5.5rem;"
            />

            <AppSelect
              v-model="statusFilter"
              :items="[
                { title: 'Active', value: 'active' },
                { title: 'Inactive', value: 'inactive' },
                { title: 'All', value: 'all' },
              ]"
              hide-details
              density="compact"
              style="inline-size: 7rem;"
            />

            <div
              class="search-field"
              style="inline-size: 17rem;"
            >
              <AppTextField
                v-model="search"
                density="compact"
                prepend-inner-icon="tabler-search"
                placeholder="Search Employee"
                :color="search.length >= 3 ? 'success' : 'primary'"
              />
            </div>

            <!-- 👉 Action buttons on right side of search -->
            <div class="d-flex align-center gap-2">
              <VTooltip
                v-if="$can('create', 'salary-emp-separation')"
                location="top"
                open-delay="0"
              >
                <template #activator="{ props: tooltipProps }">
                  <VBtn
                    v-bind="tooltipProps"
                    prepend-icon="tabler-plus"
                    color="primary"
                    @click="openAddForm"
                  >
                    Add Record
                  </VBtn>
                </template>
                <span>Add Record</span>
              </VTooltip>
            </div>
          </div>
        </VCardText>



        <VDivider />

        <div
          ref="cimhTableWrapRef"
          class="cimh-table-wrap"
        >
          <table class="cimh-table">
            <CimhTableHeader
              :columns="nativeColumns"
              :sort="sort"
              :selectable="showSelectColumn"
              :select-all-model="allSelected"
              :select-all-indeterminate="someSelected && !allSelected"
              @update:sort="setSort"
              @update:select-all="toggleSelectAll"
            />

            <CimhTableEarlier
              v-if="separationTable.isScrollMode.value"
              :loading="separationTable.loadingEarlier.value"
              :error="separationTable.loadEarlierError.value"
              :has-earlier="separationTable.hasEarlier.value"
              :prefix-count="separationTable.droppedPrefix.value"
              :colspan="colspanCount"
              @load-earlier="separationTable.loadEarlier()"
            />

            <CimhTableBody
              :empty="!rows.length && !initialLoading"
              :error="errorText"
              :colspan="colspanCount"
              :columns="visibleHeaders"
              :select-column="showSelectColumn"
              @retry="refresh"
            >
              <CimhTableVirtualRows
                :rows="rows"
                :virtual="separationTable.isScrollMode.value"
                :prefix-rows="separationTable.droppedPrefix.value"
                :container="cimhTableWrapRef"
                :colspan="colspanCount"
                row-key="empSeperationID"
                :overscan="12"
              >
                <template #default="{ row }">
                  <tr>
                    <td
                      v-show="showSelectColumn"
                      class="cimh-table__select-cell"
                    >
                      <VCheckboxBtn
                        :model-value="selectedIds.has(row.empSeperationID)"
                        title="Select Row"
                        @update:model-value="toggleRowSelect(row)"
                      />
                    </td>

                    <template
                      v-for="column in visibleHeaders"
                      :key="column.key"
                    >
                      <td
                        v-if="column.key === 'empSeperationID'"
                        class="cimh-table__cell-fixed"
                      >
                        {{ row.empSeperationID }}
                      </td>

                      <td v-else-if="column.key === 'employee'">
                        {{ row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empID) }}
                      </td>

                      <td
                        v-else-if="column.key === 'totalSalary'"
                        align="right"
                      >
                        {{ formatMoney(row.totalSalary) }}
                      </td>

                      <td
                        v-else-if="column.key === 'percentage'"
                        align="right"
                      >
                        {{ formatMoney(row.percentage) }}
                      </td>

                      <td
                        v-else-if="column.key === 'amountCharged'"
                        align="right"
                      >
                        {{ formatMoney(row.amountCharged) }}
                      </td>

                      <td
                        v-else-if="column.key === 'isSettled'"
                        align="center"
                      >
                        {{ Number(row.isSettled) === 1 ? 'Yes' : 'No' }}
                      </td>

                      <td
                        v-else-if="column.key === 'status'"
                        class="cimh-table__status-cell"
                      >
                        <VChip
                          :color="Number(row.status) === 1 ? 'success' : 'error'"
                          size="small"
                        >
                          {{ Number(row.status) === 1 ? 'Active' : 'Inactive' }}
                        </VChip>
                      </td>

                      <td
                        v-else-if="column.key === 'modifiedBy'"
                        class="cimh-table__user-cell"
                      >
                        <div class="text-truncate">
                          {{ capitalFirstName(row.modified_by?.user_name) }}
                        </div>
                      </td>

                      <td
                        v-else-if="column.key === 'actions'"
                        class="cimh-table__actions-cell"
                      >
                        <div class="d-flex align-center gap-x-1">
                          <IconBtn
                            v-if="$can('update', 'salary-emp-separation')"
                            title="Edit Row"
                            color="#00BAD1"
                            @click="openEditForm(row)"
                          >
                            <VIcon
                              size="22"
                              icon="tabler-pencil"
                            />
                          </IconBtn>

                          <IconBtn
                            v-if="$can('delete', 'salary-emp-separation')"
                            title="Delete Row"
                            color="#FF4C51"
                            @click="deleteRecord(row)"
                          >
                            <VIcon
                              size="22"
                              icon="tabler-trash"
                            />
                          </IconBtn>
                        </div>
                      </td>
                    </template>
                  </tr>
                </template>
              </CimhTableVirtualRows>
            </CimhTableBody>

            <tbody v-if="separationTable.isScrollMode.value">
              <tr>
                <td :colspan="colspanCount">
                  <CimhTableInfiniteLoader
                    :loading="separationTable.loadingMore.value"
                    :has-more="separationTable.hasMore.value"
                    :error="separationTable.loadMoreError.value"
                    :scroll-container="cimhTableWrapRef"
                    :trigger-fraction="0.65"
                    root-margin="400px 0px"
                    @load-more="separationTable.loadMore()"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="position-relative">
          <TablePagination
            v-if="!separationTable.isScrollMode.value"
            v-model:page="page"
            compact
            :items-per-page="itemsPerPage"
            :total-items="visibleTotal"
          />

          <div
            v-if="showSelectColumn && selectedIds.size"
            class="position-absolute top-0 bottom-0 left-0 right-0 d-flex align-center justify-center flex-wrap gap-x-4 gap-y-2 px-4 pointer-events-none"
          >
            <VIcon
              icon="tabler-checkbox-checked"
              color="#545CD8"
              size="20"
            />

            <span class="text-body-2 font-weight-medium">
              {{ selectedIds.size }} selected
            </span>

            <VMenu
              location="top"
              :close-on-content-click="false"
            >
              <template #activator="{ props: menuProps }">
                <VBtn
                  v-bind="menuProps"
                  color="#545CD8"
                  style="pointer-events: auto"
                  prepend-icon="tabler-list-details"
                  append-icon="tabler-chevron-down"
                >
                  Actions
                </VBtn>
              </template>

              <VList class="py-1">
                <VMenu
                  v-if="$can('export', 'salary-emp-separation')"
                  location="right"
                  open-on-hover
                >
                  <template #activator="{ props: subMenuProps }">
                    <VListItem
                      v-bind="subMenuProps"
                      prepend-icon="tabler-file-export"
                      title="Export"
                      base-color="success"
                    >
                      <template #append>
                        <VIcon
                          icon="tabler-chevron-right"
                          size="18"
                        />
                      </template>
                    </VListItem>
                  </template>

                  <VList class="py-1">
                    <VListItem
                      prepend-icon="tabler-file-spreadsheet"
                      title="Excel"
                      @click="exportToExcel(selectedExportRows.value)"
                    />
                    <VListItem
                      prepend-icon="tabler-file-type-pdf"
                      title="PDF"
                      @click="exportToPdf(selectedExportRows.value)"
                    />
                  </VList>
                </VMenu>

                <VListItem @click="deleteSelected">
                  <template #prepend>
                    <VIcon
                      icon="tabler-trash"
                      color="#FF4C51"
                    />
                  </template>
                  Delete
                </VListItem>
              </VList>
            </VMenu>
          </div>
        </div>
      </VCard>
    </VCol>

    <!-- Add / Edit record -->
    <VDialog
      v-model="isFormDialogVisible"
      max-width="620"
      :persistent="isDirty"
    >
      <VCard class="record-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-user-off"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ recordBeingEdited ? 'Edit Record' : 'Add Record' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ recordBeingEdited ? 'Update the separation details for this employee.' : 'Fill in the details to add a separation record.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeForm">
              <VIcon
                icon="tabler-x"
                size="22"
              />
            </IconBtn>
          </template>
        </VCardItem>

        <VDivider />

        <VCardText class="pa-6">
          <VForm
            ref="formRef"
            @submit.prevent="save"
          >
            <AppSelect
              v-model="formModel.empID"
              :error-messages="precogErrors.empID"
              :items="employeeOptions"
              label="Employee"
              placeholder="Select an Employee"
              :rules="[requiredValidator]"
              clearable
              density="comfortable"
              @update:model-value="validatePrecog('empID')"
              @blur="validatePrecog('empID', { immediate: true })"
            />

            <VTextField
              v-model.number="formModel.totalSalary"
              :error-messages="precogErrors.totalSalary"
              label="Total Salary"
              type="number"
              min="0"
              step="0.01"
              placeholder="e.g. 14500"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('totalSalary')"
              @blur="validatePrecog('totalSalary', { immediate: true })"
            />

            <VTextField
              v-model.number="formModel.percentage"
              :error-messages="precogErrors.percentage"
              label="Percentage (%)"
              type="number"
              min="0"
              max="100"
              step="0.1"
              placeholder="e.g. 10"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('percentage')"
              @blur="validatePrecog('percentage', { immediate: true })"
            />

            <VTextField
              v-model.number="formModel.amountCharged"
              :error-messages="precogErrors.amountCharged"
              label="Amount Charged"
              type="number"
              min="0"
              step="0.01"
              placeholder="e.g. 800"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('amountCharged')"
              @blur="validatePrecog('amountCharged', { immediate: true })"
            />

            <div class="d-flex align-center justify-space-between mt-4">
              <div class="text-sm font-weight-medium">
                Settled
              </div>
              <VSwitch
                v-model="formModel.isSettled"
                :error-messages="precogErrors.isSettled"
                :true-value="1"
                :false-value="0"
                density="compact"
                color="success"
                @update:model-value="validatePrecog('isSettled')"
                @blur="validatePrecog('isSettled', { immediate: true })"
              />
            </div>

            <VTextarea
              v-model="formModel.remarks"
              :error-messages="precogErrors.remarks"
              label="Remarks"
              placeholder="Optional remarks"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('remarks')"
              @blur="validatePrecog('remarks', { immediate: true })"
            />

            <div class="d-flex align-center justify-space-between mt-4">
              <div class="text-sm font-weight-medium">
                Status : {{ formModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="formModel.status"
                :true-value="1"
                :false-value="0"
                density="compact"
                color="success"
              />
            </div>

            <VDivider class="mt-6" />

            <div class="d-flex justify-center gap-2 mt-4">
              <VBtn
                type="button"
                color="error"
                @click="closeForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSaving"
              >
                {{ recordBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.record-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
