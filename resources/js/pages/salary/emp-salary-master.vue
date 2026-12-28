<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'
import { employeeLabel } from '@/utils/employeeLabel'
import { useToast } from '@/composables/useToast'
import Swal from 'sweetalert2'
import * as XLSX from 'xlsx-js-style'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

definePage({
  meta: {
    action: 'read',
    subject: 'salary-emp-salary-master',
  },
})

const statusFilter = ref('active')

// Salary mode is stored as a small integer rather than a lookup table, matching
// chaitanyadb where salaryMode carries 1 and 2 in practice. 1 = Bank, 2 = Cash.
// 0 means "not chosen yet" - rows the salary provisioner creates start there, and
// it is deliberately shown as a dash rather than being guessed at.
const salaryModeOptions = [
  { title: 'Bank', value: 1 },
  { title: 'Cash', value: 2 },
]

const salaryModeTitle = value => {
  if (Number(value) === 1) return 'Bank'
  if (Number(value) === 2) return 'Cash'

  return '—'
}

// CSV carries the word rather than the number, so it maps back to the stored value.
const salaryModeFromCsv = value => {
  const raw = String(value ?? '').trim().toLowerCase()

  if (raw === 'bank' || raw === '1') return 1
  if (raw === 'cash' || raw === '2') return 2

  return 0
}

// Multiple centres. Sent as centerid[]=1&centerid[]=2; undefined when nothing is
// picked, because normalizeParams() strips null/'' but not an empty array - an
// empty [] would change the params key and cost a pointless refetch.
const centerFilter = ref([])

const cimhTableWrapRef = ref(null)

const empSalaryTable = useCimhTable({
  endpoint: '/salary-emp-salaries',
  primaryKey: 'empSalMasterID',
  defaultSort: { key: 'empSalMasterID', order: 'desc' },
  sortColumns: {
    empSalMasterID: 'empSalMasterID',
    empID: 'empID',
    gradeID: 'gradeID',
    basicSalAmt: 'basicSalAmt',
    DA: 'DA',
    CONV: 'CONV',
    PF: 'PF',
    PT: 'PT',
    ESI: 'ESI',
    cut25: 'cut25',
    LWF: 'LWF',
    totalSalAmt: 'totalSalAmt',
    salaryMode: 'salaryMode',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  serverParams: () => ({
    status: statusFilter.value === 'all'
      ? undefined
      : statusFilter.value === 'active' ? 1 : 0,
    centerid: centerFilter.value.length ? [...centerFilter.value] : undefined,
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
} = empSalaryTable

onBeforeUnmount(() => empSalaryTable.stop())

// 👉 Employee, grade & centre options for the form dropdown and the centre filter
const employeeOptions = ref([])
const gradeOptions = ref([])
const centerOptions = ref([])

const employeeTitleById = id => employeeOptions.value.find(option => option.value === Number(id))?.title ?? ''
const gradeTitleById = id => gradeOptions.value.find(option => option.value === Number(id))?.title ?? ''

onMounted(async () => {
  try {
    const payload = await $api('/salary-emp-salaries/dependencies')

    employeeOptions.value = (Array.isArray(payload.employees) ? payload.employees : [])
      .filter(employee => Number(employee.status) === 1)
      .map(employee => ({ title: employeeLabel(employee), value: employee.empID }))

    gradeOptions.value = (Array.isArray(payload.grades) ? payload.grades : [])
      .filter(grade => Number(grade.status) === 1)
      .map(grade => ({ title: grade.gradeName, value: grade.gradeID }))

    centerOptions.value = (Array.isArray(payload.centers) ? payload.centers : [])
      .filter(center => Number(center.status) === 1)
      .map(center => ({ title: center.centerName, value: center.centerID }))
  }
  catch {
    employeeOptions.value = []
    gradeOptions.value = []
    centerOptions.value = []
  }
})

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'empSalMasterID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Employee', key: 'employee', sortKey: 'empID', width: 200 },
  { title: 'Grade', key: 'grade', sortKey: 'gradeID', width: 130 },
  { title: 'Basic', key: 'basicSalAmt', align: 'right', width: 110 },
  { title: 'DA', key: 'DA', align: 'right', width: 90 },
  { title: 'CONV', key: 'CONV', align: 'right', width: 90 },
  { title: 'PF', key: 'PF', align: 'center', width: 70 },
  { title: 'PT', key: 'PT', align: 'center', width: 70 },
  { title: 'ESI', key: 'ESI', align: 'center', width: 70 },
  { title: 'Cut25', key: 'cut25', align: 'center', width: 80 },
  { title: 'LWF', key: 'LWF', align: 'center', width: 70 },
  { title: 'Total', key: 'totalSalAmt', align: 'right', width: 120 },
  { title: 'Mode', key: 'salaryMode', align: 'center', width: 80 },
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
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.empSalMasterID)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.empSalMasterID)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.empSalMasterID))
    next.delete(row.empSalMasterID)
  else
    next.add(row.empSalMasterID)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.empSalMasterID)
    else
      next.delete(r.empSalMasterID)
  })

  selectedIds.value = next
}

let previousRowIds = new Set()

watch(() => rows.value, newRows => {
  if (selectAllActive.value && empSalaryTable.isScrollMode.value) {
    const next = new Set(selectedIds.value)

    newRows.forEach(r => {
      if (!previousRowIds.has(r.empSalMasterID))
        next.add(r.empSalMasterID)
    })

    selectedIds.value = next
  }

  previousRowIds = new Set(newRows.map(r => r.empSalMasterID))
})

watch(showSelectColumn, visible => {
  if (!visible) {
    selectedIds.value = new Set()
    selectAllActive.value = false
    previousRowIds = new Set(rows.value.map(r => r.empSalMasterID))
  }
})

const colspanCount = computed(() =>
  visibleHeaders.value.length + (showSelectColumn.value ? 1 : 0),
)

const errorText = computed(() => {
  const e = empSalaryTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// 👉 List / Edit view
//
// Editing is a full view rather than a dialog, matching Employee Details: the
// salary form is long, and a modal either scrolls badly or overflows on a laptop
// screen. There is no Add path - a salary row is created automatically when the
// employee is added, seeded from their grade's template.
const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)
const formModel = ref({ empID: null, gradeID: null, basicSalAmt: '', DA: '', CONV: '', PF: 0, PT: 0, ESI: 0, cut25: 0, LWF: 0, salaryMode: '', effectiveFrom: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/salary-emp-salaries/${recordBeingEdited.value.empSalMasterID}` : '/salary-emp-salaries')),
  data: formModel,
  payload: () => (recordBeingEdited.value ? { ...formModel.value, version: version.value } : formModel.value),
  validationTimeout: 500,
})

const formRef = ref(null)

const submitKey = ref('')

const original = ref(null)
const version = ref(null)

const totalSalAmt = computed(() => {
  const basic = Number(formModel.value.basicSalAmt || 0)
  const da = Number(formModel.value.DA || 0)
  const conv = Number(formModel.value.CONV || 0)

  return (basic + da + conv).toFixed(2)
})

const changedFields = computed(() => {
  if (!original.value)
    return []

  return Object.keys(original.value).filter(key =>
    normalizeForCompare(formModel.value[key]) !== normalizeForCompare(original.value[key]),
  )
})

const isDirty = computed(() => changedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableFields = ['empID', 'gradeID', 'basicSalAmt', 'DA', 'CONV', 'PF', 'PT', 'ESI', 'cut25', 'LWF', 'salaryMode', 'effectiveFrom', 'status']

const snapshotOf = record => {
  const snapshot = {}

  editableFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openEditForm = async record => {
  try {
    const { empSalary: fresh } = await $api(`/salary-emp-salaries/${record.empSalMasterID}`)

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
  viewMode.value = 'form'
}

const goBackToList = async () => {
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

  viewMode.value = 'list'
  submitKey.value = ''
}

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

    const { empSalary: saved } = await $api(`/salary-emp-salaries/${recordBeingEdited.value.empSalMasterID}`, {
      method: 'PUT',
      body: { ...formModel.value, version: version.value },
      headers,
    })

    formModel.value = snapshotOf(saved)
    original.value = snapshotOf(saved)
    version.value = saved.version

    fireSuccessAlert('Record updated successfully.')

    viewMode.value = 'list'
    submitKey.value = ''
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleConflict(responseData?.empSalary)

      return
    }

    fireErrorAlert(responseData?.errors?.empID?.[0] || responseData?.errors?.gradeID?.[0] || responseData?.errors?.basicSalAmt?.[0] || responseData?.errors?.DA?.[0] || responseData?.errors?.CONV?.[0] || responseData?.message || 'Unable to save record.')
  }
  finally {
    isSaving.value = false
  }
}

const deleteRecord = async record => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete salary record for "${employeeTitleById(record.empID)}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/salary-emp-salaries/${record.empSalMasterID}`, { method: 'DELETE' })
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
  if (key === 'empSalMasterID') return row.empSalMasterID
  if (key === 'employee') return row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empID)
  if (key === 'grade') return row.grade?.gradeName ?? gradeTitleById(row.gradeID)
  if (key === 'basicSalAmt') return formatMoney(row.basicSalAmt)
  if (key === 'DA') return formatMoney(row.DA)
  if (key === 'CONV') return formatMoney(row.CONV)
  if (key === 'PF') return Number(row.PF) === 1 ? 'Yes' : 'No'
  if (key === 'PT') return Number(row.PT) === 1 ? 'Yes' : 'No'
  if (key === 'ESI') return Number(row.ESI) === 1 ? 'Yes' : 'No'
  if (key === 'cut25') return Number(row.cut25) === 1 ? 'Yes' : 'No'
  if (key === 'LWF') return Number(row.LWF) === 1 ? 'Yes' : 'No'
  if (key === 'totalSalAmt') return formatMoney(row.totalSalAmt)
  if (key === 'salaryMode') return salaryModeTitle(row.salaryMode)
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

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.empSalMasterID))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (rows = exportRows.value) => {
  const title = 'Employee Salary Master Report'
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

  XLSX.utils.book_append_sheet(workbook, worksheet, 'EmpSalary')
  XLSX.writeFile(workbook, `emp_salary_master_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (rows = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const title = 'Employee Salary Master Report'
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
  doc.save(`emp_salary_master_${exportTimestamp()}.pdf`)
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

  const results = await Promise.allSettled(ids.map(id => $api(`/salary-emp-salaries/${id}`, { method: 'DELETE' })))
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
  const flag = String(value ?? 0).trim().toLowerCase()

  return flag === 'yes' || flag === 'true' || flag === '1' ? 1 : 0
}

const capitalFirstName = name => {
  if (!name) return '—'

  return name.charAt(0).toUpperCase() + name.slice(1)
}
</script>

<template>
  <VRow>
    <VCol
      v-if="viewMode === 'list'"
      cols="12"
    >
      <VCard>
        <VCardText class="d-flex flex-column gap-4">
          <!-- 👉 Row 1: page identity on the left, actions on the right -->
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
              title="Employee Salary Master"
              :info="menuInfo('salary-emp-salary-master')"
            />

            <VSpacer />

            <!-- 👉 Action buttons -->
            <div class="d-flex align-center gap-2" />
          </div>

          <!-- Rows-per-page left, the four record filters centred in the free space between it and the search, search right. -->
          <div class="d-flex align-center flex-wrap gap-4">
            <AppSelect
              v-model="itemsPerPage"
              :items="[5, 10, 25, 50, 100, { title: 'All', value: -1 }]"
              hide-details
              density="compact"
              style="inline-size: 5.5rem;"
            />

            <div class="mx-auto d-flex align-center flex-wrap justify-center gap-4">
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

              <AppSelect
                v-model="centerFilter"
                :items="centerOptions"
                placeholder="Centers"
                multiple
                chips
                closable-chips
                clearable
                hide-details
                density="compact"
                style="min-inline-size: 13rem;"
              />
            </div>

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
              v-if="empSalaryTable.isScrollMode.value"
              :loading="empSalaryTable.loadingEarlier.value"
              :error="empSalaryTable.loadEarlierError.value"
              :has-earlier="empSalaryTable.hasEarlier.value"
              :prefix-count="empSalaryTable.droppedPrefix.value"
              :colspan="colspanCount"
              @load-earlier="empSalaryTable.loadEarlier()"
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
                :virtual="empSalaryTable.isScrollMode.value"
                :prefix-rows="empSalaryTable.droppedPrefix.value"
                :container="cimhTableWrapRef"
                :colspan="colspanCount"
                row-key="empSalMasterID"
                :overscan="12"
              >
                <template #default="{ row }">
                  <tr>
                    <td
                      v-show="showSelectColumn"
                      class="cimh-table__select-cell"
                    >
                      <VCheckboxBtn
                        :model-value="selectedIds.has(row.empSalMasterID)"
                        title="Select Row"
                        @update:model-value="toggleRowSelect(row)"
                      />
                    </td>

                    <template
                      v-for="column in visibleHeaders"
                      :key="column.key"
                    >
                      <td
                        v-if="column.key === 'empSalMasterID'"
                        class="cimh-table__cell-fixed"
                      >
                        {{ row.empSalMasterID }}
                      </td>

                      <td v-else-if="column.key === 'employee'">
                        {{ row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empID) }}
                      </td>

                      <td v-else-if="column.key === 'grade'">
                        {{ row.grade?.gradeName ?? gradeTitleById(row.gradeID) }}
                      </td>

                      <td
                        v-else-if="column.key === 'basicSalAmt'"
                        align="right"
                      >
                        {{ formatMoney(row.basicSalAmt) }}
                      </td>

                      <td
                        v-else-if="column.key === 'DA'"
                        align="right"
                      >
                        {{ formatMoney(row.DA) }}
                      </td>

                      <td
                        v-else-if="column.key === 'CONV'"
                        align="right"
                      >
                        {{ formatMoney(row.CONV) }}
                      </td>

                      <td
                        v-else-if="column.key === 'PF'"
                        align="center"
                      >
                        {{ Number(row.PF) === 1 ? 'Yes' : 'No' }}
                      </td>

                      <td
                        v-else-if="column.key === 'PT'"
                        align="center"
                      >
                        {{ Number(row.PT) === 1 ? 'Yes' : 'No' }}
                      </td>

                      <td
                        v-else-if="column.key === 'ESI'"
                        align="center"
                      >
                        {{ Number(row.ESI) === 1 ? 'Yes' : 'No' }}
                      </td>

                      <td
                        v-else-if="column.key === 'cut25'"
                        align="center"
                      >
                        {{ Number(row.cut25) === 1 ? 'Yes' : 'No' }}
                      </td>

                      <td
                        v-else-if="column.key === 'LWF'"
                        align="center"
                      >
                        {{ Number(row.LWF) === 1 ? 'Yes' : 'No' }}
                      </td>

                      <td
                        v-else-if="column.key === 'totalSalAmt'"
                        align="right"
                        class="font-weight-medium"
                      >
                        {{ formatMoney(row.totalSalAmt) }}
                      </td>

                      <td
                        v-else-if="column.key === 'salaryMode'"
                        align="center"
                      >
                        {{ salaryModeTitle(row.salaryMode) }}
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
                            v-if="$can('update', 'salary-emp-salary-master')"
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
                            v-if="$can('delete', 'salary-emp-salary-master')"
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

            <tbody v-if="empSalaryTable.isScrollMode.value">
              <tr>
                <td :colspan="colspanCount">
                  <CimhTableInfiniteLoader
                    :loading="empSalaryTable.loadingMore.value"
                    :has-more="empSalaryTable.hasMore.value"
                    :error="empSalaryTable.loadMoreError.value"
                    :scroll-container="cimhTableWrapRef"
                    :trigger-fraction="0.65"
                    root-margin="400px 0px"
                    @load-more="empSalaryTable.loadMore()"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="position-relative">
          <TablePagination
            v-if="!empSalaryTable.isScrollMode.value"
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
                  v-if="$can('export', 'salary-emp-salary-master')"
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

    <!-- Edit record - a full view, not a modal, matching Employee Details -->
    <VCol
      v-else
      cols="12"
    >
      <VCard>
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-report-money"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            Edit Salary Record
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            Update the salary record for this employee.
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="goBackToList">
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
            <!-- Row 1: employee, grade and effective date, in equal thirds and read-only. -->
            <div class="d-flex flex-wrap gap-4">
              <AppSelect
                v-model="formModel.empID"
                :error-messages="precogErrors.empID"
                :items="employeeOptions"
                label="Employee"
                placeholder="Select an Employee"
                readonly
                density="comfortable"
                class="flex-1-1-0"
                @update:model-value="validatePrecog('empID')"
                @blur="validatePrecog('empID', { immediate: true })"
              />

              <AppSelect
                v-model="formModel.gradeID"
                :error-messages="precogErrors.gradeID"
                :items="gradeOptions"
                label="Grade"
                placeholder="Select a Grade"
                readonly
                density="comfortable"
                class="flex-1-1-0"
                @update:model-value="validatePrecog('gradeID')"
                @blur="validatePrecog('gradeID', { immediate: true })"
              />

              <!-- Prefilled from the employee's joining date when their salary was first created. -->
              <AppTextField
                v-model="formModel.effectiveFrom"
                :error-messages="precogErrors.effectiveFrom"
                label="Effective From"
                type="date"
                readonly
                density="comfortable"
                class="flex-1-1-0"
                @update:model-value="validatePrecog('effectiveFrom')"
                @blur="validatePrecog('effectiveFrom', { immediate: true })"
              />
            </div>

            <!-- Three labelled columns: Basic 25%, Allowances 25%, Deductions 33.3333% so its five switches have room. -->
            <div class="d-flex flex-wrap ga-6 mt-6">
              <div style="flex: 0 0 25%;">
                <div class="cimh-form-column-title mb-3">
                  Basic
                </div>

                <VTextField
                  v-model.number="formModel.basicSalAmt"
                  :error-messages="precogErrors.basicSalAmt"
                  label="Basic Salary Amount"
                  class="cimh-number-field"
                  type="number"
                  min="0"
                  step="0.01"
                  placeholder="e.g. 6000"
                  density="comfortable"
                  :rules="[requiredValidator]"
                  @update:model-value="validatePrecog('basicSalAmt')"
                  @blur="validatePrecog('basicSalAmt', { immediate: true })"
                />
              </div>

              <div style="flex: 0 0 25%;">
                <div class="cimh-form-column-title mb-3">
                  Allowances
                </div>

                <VTextField
                  v-model.number="formModel.DA"
                  :error-messages="precogErrors.DA"
                  label="DA"
                  class="cimh-number-field"
                  type="number"
                  min="0"
                  step="0.01"
                  placeholder="e.g. 2000"
                  density="comfortable"
                  @update:model-value="validatePrecog('DA')"
                  @blur="validatePrecog('DA', { immediate: true })"
                />

                <VTextField
                  v-model.number="formModel.CONV"
                  :error-messages="precogErrors.CONV"
                  label="CONV"
                  class="cimh-number-field mt-3"
                  type="number"
                  min="0"
                  step="0.01"
                  placeholder="e.g. 0"
                  density="comfortable"
                  @update:model-value="validatePrecog('CONV')"
                  @blur="validatePrecog('CONV', { immediate: true })"
                />
              </div>

              <div style="flex: 0 0 33.3333%;">
                <div class="cimh-form-column-title mb-3">
                  Deductions
                </div>

                <div class="d-flex flex-wrap ga-4">
                  <div class="flex-1-1-0">
                    <div class="d-flex align-center justify-start ga-3">
                      <div class="text-sm font-weight-medium">
                        PF
                      </div>
                      <VSwitch
                        v-model="formModel.PF"
                        :error-messages="precogErrors.PF"
                        :true-value="1"
                        :false-value="0"
                        density="compact"
                        color="success"
                        @update:model-value="validatePrecog('PF')"
                        @blur="validatePrecog('PF', { immediate: true })"
                      />
                    </div>

                    <div class="d-flex align-center justify-start ga-3 mt-3">
                      <div class="text-sm font-weight-medium">
                        PT
                      </div>
                      <VSwitch
                        v-model="formModel.PT"
                        :error-messages="precogErrors.PT"
                        :true-value="1"
                        :false-value="0"
                        density="compact"
                        color="success"
                        @update:model-value="validatePrecog('PT')"
                        @blur="validatePrecog('PT', { immediate: true })"
                      />
                    </div>
                  </div>

                  <div class="flex-1-1-0">
                    <div class="d-flex align-center justify-start ga-3">
                      <div class="text-sm font-weight-medium">
                        ESI
                      </div>
                      <VSwitch
                        v-model="formModel.ESI"
                        :error-messages="precogErrors.ESI"
                        :true-value="1"
                        :false-value="0"
                        density="compact"
                        color="success"
                        @update:model-value="validatePrecog('ESI')"
                        @blur="validatePrecog('ESI', { immediate: true })"
                      />
                    </div>

                    <div class="d-flex align-center justify-start ga-3 mt-3">
                      <div class="text-sm font-weight-medium">
                        LWF
                      </div>
                      <VSwitch
                        v-model="formModel.LWF"
                        :error-messages="precogErrors.LWF"
                        :true-value="1"
                        :false-value="0"
                        density="compact"
                        color="success"
                        @update:model-value="validatePrecog('LWF')"
                        @blur="validatePrecog('LWF', { immediate: true })"
                      />
                    </div>
                  </div>

                  <div class="flex-1-1-0">
                    <div class="d-flex align-center justify-start ga-3">
                      <div class="text-sm font-weight-medium">
                        Cut 25%
                      </div>
                      <VSwitch
                        v-model="formModel.cut25"
                        :error-messages="precogErrors.cut25"
                        :true-value="1"
                        :false-value="0"
                        density="compact"
                        color="success"
                        @update:model-value="validatePrecog('cut25')"
                        @blur="validatePrecog('cut25', { immediate: true })"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Gross salary in the centre column, Salary Mode on the right; the leading spacer is a third wide so both line up under the block above. -->
            <VDivider class="mt-6" />

            <div class="d-flex flex-wrap gap-4 mt-6">
              <div
                style="flex: 0 0 33.3333%;"
                aria-hidden="true"
              />

              <div style="flex: 0 0 25%;">
                <div class="text-sm font-weight-medium text-disabled mb-2">
                  Gross Salary
                </div>

                <div class="d-flex align-center justify-space-between pa-3 rounded-lg bg-surface">
                  <div class="text-h6 font-weight-medium">
                    {{ totalSalAmt }}
                  </div>
                </div>
              </div>

              <div style="flex: 0 0 33.3333%;">
                <!-- Label sits above the field rather than floating in it, matching the Gross Salary heading beside it. -->
                <div class="text-sm font-weight-medium text-disabled mb-2">
                  Salary Mode
                </div>

                <AppSelect
                  v-model="formModel.salaryMode"
                  :error-messages="precogErrors.salaryMode"
                  :items="salaryModeOptions"
                  placeholder="Select Bank or Cash"
                  clearable
                  density="comfortable"
                  @update:model-value="validatePrecog('salaryMode')"
                  @blur="validatePrecog('salaryMode', { immediate: true })"
                />
              </div>
            </div>

            <VDivider class="mt-6" />

            <div class="d-flex justify-center gap-2 mt-4">
              <VBtn
                type="button"
                color="error"
                @click="goBackToList"
              >
                Back to List
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSaving"
              >
                Update
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
/* Basic / Allowances / Deductions headings: bold, full-strength on-surface
   (near-black in the light theme) and centred over their column. Theme colour
   rather than a hard-coded black so dark mode still reads correctly. */
.cimh-form-column-title {
  color: rgb(var(--v-theme-on-surface));
  font-size: 0.9375rem;
  font-weight: 700;
  text-align: center;
}

/* Money fields read right-aligned so the decimal points line up down the column
   and a long figure is scanned from the same edge. :deep() is needed because the
   input is rendered by VTextField and carries no scope attribute of its own. */
.cimh-number-field :deep(input) {
  text-align: right;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
