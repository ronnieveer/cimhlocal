<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { employeeLabel } from '@/utils/employeeLabel'
import { menuInfo } from '@/utils/menuInfo'
import { formatTableDate } from '@/utils/textCase'
import { useToast } from '@/composables/useToast'
import Swal from 'sweetalert2'
import * as XLSX from 'xlsx-js-style'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

definePage({
  meta: {
    action: 'read',
    subject: 'salary-emp-leave-details',
  },
})

const statusFilter = ref('active')

const cimhTableWrapRef = ref(null)

const leaveApplicationTable = useCimhTable({
  endpoint: '/salary-leave-applications',
  primaryKey: 'leaveAppID',
  defaultSort: { key: 'leaveAppID', order: 'desc' },
  sortColumns: {
    leaveAppID: 'leaveAppID',
    empID: 'empID',
    leaveTypeID: 'leaveTypeID',
    fromDate: 'fromDate',
    toDate: 'toDate',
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
} = leaveApplicationTable

onBeforeUnmount(() => leaveApplicationTable.stop())

// 👉 Employee & leave type options for the form dropdown (loaded once)
const employeeOptions = ref([])
const leaveTypeOptions = ref([])

const employeeTitleById = id => employeeOptions.value.find(option => option.value === Number(id))?.title ?? ''
const leaveTypeTitleById = id => leaveTypeOptions.value.find(option => option.value === Number(id))?.title ?? ''

onMounted(async () => {
  try {
    const payload = await $api('/salary-leave-applications/dependencies')

    employeeOptions.value = (Array.isArray(payload.employees) ? payload.employees : [])
      .filter(employee => Number(employee.status) === 1)
      .map(employee => ({ title: employeeLabel(employee), value: employee.empID }))

    leaveTypeOptions.value = (Array.isArray(payload.leaveTypes) ? payload.leaveTypes : [])
      .filter(leaveType => Number(leaveType.status) === 1)
      .map(leaveType => ({ title: leaveType.leaveTypeName, value: leaveType.leaveTypeID }))
  }
  catch {
    employeeOptions.value = []
    leaveTypeOptions.value = []
  }
})

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'leaveAppID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Employee', key: 'employee', sortKey: 'empID', width: 200 },
  { title: 'Leave Type', key: 'leaveType', sortKey: 'leaveTypeID', width: 140 },
  { title: 'From', key: 'fromDate', width: 120 },
  { title: 'To', key: 'toDate', width: 120 },
  { title: 'Total', key: 'totalLeaves', align: 'center', width: 90 },
  { title: 'Days', key: 'leaveDays', align: 'right', width: 90 },
  { title: 'Pending CL', key: 'pendingCL', align: 'right', width: 100 },
  { title: 'CL Given', key: 'clGiven', align: 'right', width: 100 },
  { title: 'No of Days', key: 'noOfDays', align: 'right', width: 100 },
  { title: 'Remark', key: 'remark', width: 150 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110 },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
]

const hiddenColumns = ref(['__select', 'remark'])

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
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.leaveAppID)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.leaveAppID)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.leaveAppID))
    next.delete(row.leaveAppID)
  else
    next.add(row.leaveAppID)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.leaveAppID)
    else
      next.delete(r.leaveAppID)
  })

  selectedIds.value = next
}

let previousRowIds = new Set()

watch(() => rows.value, newRows => {
  if (selectAllActive.value && leaveApplicationTable.isScrollMode.value) {
    const next = new Set(selectedIds.value)

    newRows.forEach(r => {
      if (!previousRowIds.has(r.leaveAppID))
        next.add(r.leaveAppID)
    })

    selectedIds.value = next
  }

  previousRowIds = new Set(newRows.map(r => r.leaveAppID))
})

watch(showSelectColumn, visible => {
  if (!visible) {
    selectedIds.value = new Set()
    selectAllActive.value = false
    previousRowIds = new Set(rows.value.map(r => r.leaveAppID))
  }
})

const colspanCount = computed(() =>
  visibleHeaders.value.length + (showSelectColumn.value ? 1 : 0),
)

const errorText = computed(() => {
  const e = leaveApplicationTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// 👉 Add / Edit dialog
const isFormDialogVisible = ref(false)
const isSaving = ref(false)
const recordBeingEdited = ref(null)
const formModel = ref({ empID: null, leaveTypeID: null, fromDate: '', toDate: '', totalLeaves: '', leaveDays: '', pendingCL: '', clGiven: '', noOfDays: '', remark: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/salary-leave-applications/${recordBeingEdited.value.leaveAppID}` : '/salary-leave-applications')),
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

const editableFields = ['empID', 'leaveTypeID', 'fromDate', 'toDate', 'totalLeaves', 'leaveDays', 'pendingCL', 'clGiven', 'noOfDays', 'remark', 'status']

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
  formModel.value = { empID: null, leaveTypeID: null, fromDate: '', toDate: '', totalLeaves: '', leaveDays: '', pendingCL: '', clGiven: '', noOfDays: '', remark: '', status: 1 }
  original.value = null
  version.value = null
  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isFormDialogVisible.value = true
}

const openEditForm = async record => {
  try {
    const { leaveApplication: fresh } = await $api(`/salary-leave-applications/${record.leaveAppID}`)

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
      const { leaveApplication: saved } = await $api(`/salary-leave-applications/${recordBeingEdited.value.leaveAppID}`, {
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
      await $api('/salary-leave-applications', { method: 'POST', body: formModel.value, headers })
      fireSuccessAlert('New record added successfully.')
    }

    closeForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleConflict(responseData?.leaveApplication)

      return
    }

    fireErrorAlert(responseData?.errors?.empID?.[0] || responseData?.errors?.leaveTypeID?.[0] || responseData?.errors?.fromDate?.[0] || responseData?.errors?.toDate?.[0] || responseData?.message || 'Unable to save record.')
  }
  finally {
    isSaving.value = false
  }
}

const deleteRecord = async record => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete leave application for "${employeeTitleById(record.empID)}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/salary-leave-applications/${record.leaveAppID}`, { method: 'DELETE' })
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
  if (key === 'leaveAppID') return row.leaveAppID
  if (key === 'employee') return row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empID)
  if (key === 'leaveType') return row.leaveType?.leaveTypeName ?? leaveTypeTitleById(row.leaveTypeID)
  if (key === 'fromDate') return formatTableDate(row.fromDate)
  if (key === 'toDate') return formatTableDate(row.toDate)
  if (key === 'totalLeaves') return row.totalLeaves
  if (key === 'leaveDays') return formatMoney(row.leaveDays)
  if (key === 'pendingCL') return formatMoney(row.pendingCL)
  if (key === 'clGiven') return formatMoney(row.clGiven)
  if (key === 'noOfDays') return formatMoney(row.noOfDays)
  if (key === 'remark') return row.remark ?? ''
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

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.leaveAppID))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (rows = exportRows.value) => {
  const title = 'Employee Leave Details Report'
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

  XLSX.utils.book_append_sheet(workbook, worksheet, 'LeaveDetails')
  XLSX.writeFile(workbook, `emp_leave_details_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (rows = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const title = 'Employee Leave Details Report'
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
  doc.save(`emp_leave_details_${exportTimestamp()}.pdf`)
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

  const results = await Promise.allSettled(ids.map(id => $api(`/salary-leave-applications/${id}`, { method: 'DELETE' })))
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
              title="Employee Leave Details"
              :info="menuInfo('salary-emp-leave-details')"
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
                v-if="$can('create', 'salary-emp-leave-details')"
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
              v-if="leaveApplicationTable.isScrollMode.value"
              :loading="leaveApplicationTable.loadingEarlier.value"
              :error="leaveApplicationTable.loadEarlierError.value"
              :has-earlier="leaveApplicationTable.hasEarlier.value"
              :prefix-count="leaveApplicationTable.droppedPrefix.value"
              :colspan="colspanCount"
              @load-earlier="leaveApplicationTable.loadEarlier()"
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
                :virtual="leaveApplicationTable.isScrollMode.value"
                :prefix-rows="leaveApplicationTable.droppedPrefix.value"
                :container="cimhTableWrapRef"
                :colspan="colspanCount"
                row-key="leaveAppID"
                :overscan="12"
              >
                <template #default="{ row }">
                  <tr>
                    <td
                      v-show="showSelectColumn"
                      class="cimh-table__select-cell"
                    >
                      <VCheckboxBtn
                        :model-value="selectedIds.has(row.leaveAppID)"
                        title="Select Row"
                        @update:model-value="toggleRowSelect(row)"
                      />
                    </td>

                    <template
                      v-for="column in visibleHeaders"
                      :key="column.key"
                    >
                      <td
                        v-if="column.key === 'leaveAppID'"
                        class="cimh-table__cell-fixed"
                      >
                        {{ row.leaveAppID }}
                      </td>

                      <td v-else-if="column.key === 'employee'">
                        {{ row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empID) }}
                      </td>

                      <td v-else-if="column.key === 'leaveType'">
                        {{ row.leaveType?.leaveTypeName ?? leaveTypeTitleById(row.leaveTypeID) }}
                      </td>

                      <td v-else-if="column.key === 'fromDate'">
                        {{ formatTableDate(row.fromDate) }}
                      </td>

                      <td v-else-if="column.key === 'toDate'">
                        {{ formatTableDate(row.toDate) }}
                      </td>

                      <td
                        v-else-if="column.key === 'totalLeaves'"
                        align="center"
                      >
                        {{ row.totalLeaves }}
                      </td>

                      <td
                        v-else-if="column.key === 'leaveDays'"
                        align="right"
                      >
                        {{ formatMoney(row.leaveDays) }}
                      </td>

                      <td
                        v-else-if="column.key === 'pendingCL'"
                        align="right"
                      >
                        {{ formatMoney(row.pendingCL) }}
                      </td>

                      <td
                        v-else-if="column.key === 'clGiven'"
                        align="right"
                      >
                        {{ formatMoney(row.clGiven) }}
                      </td>

                      <td
                        v-else-if="column.key === 'noOfDays'"
                        align="right"
                      >
                        {{ formatMoney(row.noOfDays) }}
                      </td>

                      <td v-else-if="column.key === 'remark'">
                        {{ row.remark }}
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
                            v-if="$can('update', 'salary-emp-leave-details')"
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
                            v-if="$can('delete', 'salary-emp-leave-details')"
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

            <tbody v-if="leaveApplicationTable.isScrollMode.value">
              <tr>
                <td :colspan="colspanCount">
                  <CimhTableInfiniteLoader
                    :loading="leaveApplicationTable.loadingMore.value"
                    :has-more="leaveApplicationTable.hasMore.value"
                    :error="leaveApplicationTable.loadMoreError.value"
                    :scroll-container="cimhTableWrapRef"
                    :trigger-fraction="0.65"
                    root-margin="400px 0px"
                    @load-more="leaveApplicationTable.loadMore()"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="position-relative">
          <TablePagination
            v-if="!leaveApplicationTable.isScrollMode.value"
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
                  v-if="$can('export', 'salary-emp-leave-details')"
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
                icon="tabler-calendar-stats"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ recordBeingEdited ? 'Edit Record' : 'Add Record' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ recordBeingEdited ? 'Update the leave application for this employee.' : 'Fill in the details to add a leave application.' }}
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

            <AppSelect
              v-model="formModel.leaveTypeID"
              :error-messages="precogErrors.leaveTypeID"
              :items="leaveTypeOptions"
              label="Leave Type"
              placeholder="Select a Leave Type"
              :rules="[requiredValidator]"
              clearable
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('leaveTypeID')"
              @blur="validatePrecog('leaveTypeID', { immediate: true })"
            />

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model="formModel.fromDate"
                :error-messages="precogErrors.fromDate"
                label="From"
                type="date"
                density="comfortable"
                class="flex-grow-1"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('fromDate')"
                @blur="validatePrecog('fromDate', { immediate: true })"
              />

              <VTextField
                v-model="formModel.toDate"
                :error-messages="precogErrors.toDate"
                label="To"
                type="date"
                density="comfortable"
                class="flex-grow-1"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('toDate')"
                @blur="validatePrecog('toDate', { immediate: true })"
              />
            </div>

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model.number="formModel.totalLeaves"
                :error-messages="precogErrors.totalLeaves"
                label="Total Leaves"
                type="number"
                min="0"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('totalLeaves')"
                @blur="validatePrecog('totalLeaves', { immediate: true })"
              />

              <VTextField
                v-model.number="formModel.leaveDays"
                :error-messages="precogErrors.leaveDays"
                label="Leave Days"
                type="number"
                min="0"
                step="0.1"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('leaveDays')"
                @blur="validatePrecog('leaveDays', { immediate: true })"
              />
            </div>

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model.number="formModel.pendingCL"
                :error-messages="precogErrors.pendingCL"
                label="Pending CL"
                type="number"
                min="0"
                step="0.1"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('pendingCL')"
                @blur="validatePrecog('pendingCL', { immediate: true })"
              />

              <VTextField
                v-model.number="formModel.clGiven"
                :error-messages="precogErrors.clGiven"
                label="CL Given"
                type="number"
                min="0"
                step="0.1"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('clGiven')"
                @blur="validatePrecog('clGiven', { immediate: true })"
              />
            </div>

            <VTextField
              v-model.number="formModel.noOfDays"
              :error-messages="precogErrors.noOfDays"
              label="No of Days"
              type="number"
              min="0"
              step="0.1"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('noOfDays')"
              @blur="validatePrecog('noOfDays', { immediate: true })"
            />

            <VTextField
              v-model="formModel.remark"
              :error-messages="precogErrors.remark"
              label="Remark"
              placeholder="Optional remark"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('remark')"
              @blur="validatePrecog('remark', { immediate: true })"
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
