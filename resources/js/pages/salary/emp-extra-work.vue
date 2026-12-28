<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { employeeLabel } from '@/utils/employeeLabel'
import { menuInfo } from '@/utils/menuInfo'
import { monthOptions, monthTitle, yearOptions, currentMonth, currentYear } from '@/utils/monthYear'
import { useToast } from '@/composables/useToast'
import Swal from 'sweetalert2'
import * as XLSX from 'xlsx-js-style'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

definePage({
  meta: {
    action: 'read',
    subject: 'salary-emp-extra-work',
  },
})

const statusFilter = ref('active')

// Extra work is booked against a month and year, so the grid opens on the period
// being worked in rather than on every record ever entered. Both are still
// clearable back to "All" through their dropdowns.
const monthFilter = ref(currentMonth())
const yearFilter = ref(currentYear())

// Multiple centres. Sent as centerid[]=1&centerid[]=2; undefined when nothing is
// picked, because normalizeParams() strips null/'' but not an empty array - an
// empty [] would still change the params key and cost a pointless refetch.
const centerFilter = ref([])

const isGeneratingReport = ref(false)
const isReportDialogVisible = ref(false)
const reportCompanies = ref([])
const isLoadingReportCompanies = ref(false)

// Defaults to the current month/year, e.g. October-2026, so the dialog opens on
// the period being worked on rather than last one.
const reportForm = reactive({
  companyID: null,
  bankName: '',
  branchName: '',
  month: currentMonth(),
  year: currentYear(),
  format: 'pdf',
})

const reportLayoutFormats = ref(['pdf', 'xlsx', 'docx'])

const REPORT_FORMAT_OPTIONS = [
  { title: 'PDF', value: 'pdf' },
  { title: 'Excel', value: 'xlsx' },
  { title: 'Word', value: 'docx' },
]

const reportFormatOptions = computed(() =>
  REPORT_FORMAT_OPTIONS.filter(option => reportLayoutFormats.value.includes(option.value)),
)

// Live preview of the period line that will be printed in the report header.
const reportPeriodLabel = computed(() => `${monthTitle(reportForm.month)}-${reportForm.year}`)

const selectedReportCompany = computed(() =>
  reportCompanies.value.find(option => option.value === reportForm.companyID) ?? null,
)

const onReportCompanyChanged = companyID => {
  const company = reportCompanies.value.find(option => option.value === Number(companyID))

  reportForm.bankName = company?.bankName ?? ''
  reportForm.branchName = company?.branchName ?? ''
}

const openReportDialog = async () => {
  reportForm.month = currentMonth()
  reportForm.year = currentYear()
  isReportDialogVisible.value = true

  if (reportCompanies.value.length)
    return

  isLoadingReportCompanies.value = true

  try {
    const { companies } = await $api('/salary-extra-works/report-companies')

    reportCompanies.value = companies.map(company => ({
      title: company.companyFullName,
      value: company.companyID,
      bankName: company.bankName,
      branchName: company.branchName,
    }))

    try {
      const { layout } = await $api('/report-layout')
      if (Array.isArray(layout?.allowedFormats) && layout.allowedFormats.length)
        reportLayoutFormats.value = layout.allowedFormats
    }
    catch {}
  }
  catch {
    fireErrorAlert('Unable to load companies. Please try again.')
  }
  finally {
    isLoadingReportCompanies.value = false
  }
}

const cimhTableWrapRef = ref(null)

const extraWorkTable = useCimhTable({
  endpoint: '/salary-extra-works',
  primaryKey: 'empextraworkid',
  defaultSort: { key: 'empextraworkid', order: 'desc' },
  sortColumns: {
    empextraworkid: 'empextraworkid',
    empid: 'empid',
    centerid: 'centerid',
    month: 'month',
    year: 'year',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  serverParams: () => ({
    status: statusFilter.value === 'all'
      ? undefined
      : statusFilter.value === 'active' ? 1 : 0,
    month: monthFilter.value ?? undefined,
    year: yearFilter.value ?? undefined,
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
} = extraWorkTable

onBeforeUnmount(() => extraWorkTable.stop())

// ?? Employee & center options for the form dropdown (loaded once)
const employeeOptions = ref([])
const centerOptions = ref([])

const employeeTitleById = id => employeeOptions.value.find(option => option.value === Number(id))?.title ?? ''
const centerTitleById = id => centerOptions.value.find(option => option.value === Number(id))?.title ?? ''

onMounted(async () => {
  try {
    const payload = await $api('/salary-extra-works/dependencies')

    employeeOptions.value = (Array.isArray(payload.employees) ? payload.employees : [])
      .filter(employee => Number(employee.status) === 1)
      .map(employee => ({ title: employeeLabel(employee), value: employee.empID }))

    centerOptions.value = (Array.isArray(payload.centers) ? payload.centers : [])
      .filter(center => Number(center.status) === 1)
      .map(center => ({ title: center.centerName, value: center.centerID }))
  }
  catch {
    employeeOptions.value = []
    centerOptions.value = []
  }
})

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'empextraworkid', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Employee', key: 'employee', sortKey: 'empid', width: 200 },
  { title: 'Center', key: 'center', sortKey: 'centerid', width: 160 },
  { title: 'Month', key: 'month', align: 'center', width: 90 },
  { title: 'Year', key: 'year', align: 'center', width: 90 },
  { title: 'Gross Sal', key: 'grosssal', align: 'right', width: 120 },
  { title: 'Extra Days', key: 'extraworkdays', align: 'right', width: 110 },
  { title: 'Extra Amt', key: 'extraworkamount', align: 'right', width: 120 },
  { title: 'Remark', key: 'remarks', width: 160 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110 },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
]

const hiddenColumns = ref(['__select', 'remarks'])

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

// ?? Row selection (header select-all + per-row checkboxes)
const selectedIds = ref(new Set())

const selectAllActive = ref(false)

const allSelected = computed(() =>
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.empextraworkid)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.empextraworkid)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.empextraworkid))
    next.delete(row.empextraworkid)
  else
    next.add(row.empextraworkid)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.empextraworkid)
    else
      next.delete(r.empextraworkid)
  })

  selectedIds.value = next
}

let previousRowIds = new Set()

watch(() => rows.value, newRows => {
  if (selectAllActive.value && extraWorkTable.isScrollMode.value) {
    const next = new Set(selectedIds.value)

    newRows.forEach(r => {
      if (!previousRowIds.has(r.empextraworkid))
        next.add(r.empextraworkid)
    })

    selectedIds.value = next
  }

  previousRowIds = new Set(newRows.map(r => r.empextraworkid))
})

watch(showSelectColumn, visible => {
  if (!visible) {
    selectedIds.value = new Set()
    selectAllActive.value = false
    previousRowIds = new Set(rows.value.map(r => r.empextraworkid))
  }
})

const colspanCount = computed(() =>
  visibleHeaders.value.length + (showSelectColumn.value ? 1 : 0),
)

const errorText = computed(() => {
  const e = extraWorkTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// ?? Add / Edit dialog
const isFormDialogVisible = ref(false)
const isSaving = ref(false)
const recordBeingEdited = ref(null)
const formModel = ref({ empid: null, centerid: null, month: '', year: '', grosssal: '', extraworkdays: '', extraworkamount: '', remarks: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/salary-extra-works/${recordBeingEdited.value.empextraworkid}` : '/salary-extra-works')),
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

const editableFields = ['empid', 'centerid', 'month', 'year', 'grosssal', 'extraworkdays', 'extraworkamount', 'remarks', 'status']

const snapshotOf = record => {
  const snapshot = {}

  editableFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

// --- Add form: employee type-ahead, auto-fill and amount calculation ---------

// Employee lookups go to the server rather than filtering a full list in the
// browser: the payroll roster runs to thousands and the form only needs the few
// the user is typing. Nothing is requested until the term is worth searching.
const EMPLOYEE_SEARCH_MIN_CHARS = 3
const EMPLOYEE_SEARCH_DEBOUNCE_MS = 200

const employeeSearchInput = ref('')
const employeeSearchOptions = ref([])
const isSearchingEmployees = ref(false)

let employeeSearchTimer = null
let employeeSearchSeq = 0

// Extra work is paid per day at gross/days-in-month. chaitanyadb's own figures
// match round(gross / daysInMonth) * days exactly (23000 over 31 days is 742 a
// day, so 5 days is 3710), so the daily wage is rounded before multiplying.
const daysInMonth = (month, year) => {
  const m = Number(month)
  const y = Number(year)

  if (!m || m < 1 || m > 12 || !y) return 0

  // Day 0 of the next month is the last day of this one, and Date handles
  // February in a leap year for us.
  return new Date(y, m, 0).getDate()
}

const calculateExtraWorkAmount = () => {
  const gross = Number(formModel.value.grosssal || 0)
  const days = Number(formModel.value.extraworkdays || 0)
  const total = daysInMonth(formModel.value.month, formModel.value.year)

  if (gross <= 0 || days <= 0 || !total)
    return

  formModel.value.extraworkamount = (Math.round(gross / total) * days).toFixed(2)
}

// Picking an employee fills their centre and gross salary, then recalculates the
// amount so the form is consistent immediately rather than after a second edit.
// Takes the employee id, not the option. The field is NOT bound with
// return-object on purpose: that would put the whole option object into
// formModel.empid, and the API validates empid as an integer - the record would
// never save. Looking the option back up from the search results keeps the posted
// value a plain id.
const onEmployeeSelected = empID => {
  const employee = employeeSearchOptions.value.find(option => option.value === Number(empID))

  if (!employee)
    return

  formModel.value.centerid = employee.centerID ?? formModel.value.centerid
  formModel.value.grosssal = employee.grossSal ?? formModel.value.grosssal

  calculateExtraWorkAmount()
}

const runEmployeeSearch = async () => {
  const term = employeeSearchInput.value.trim()

  if (term.length < EMPLOYEE_SEARCH_MIN_CHARS) {
    employeeSearchOptions.value = []

    return
  }

  const seq = ++employeeSearchSeq

  isSearchingEmployees.value = true

  try {
    const payload = await $api('/salary-extra-works/search-employees', { query: { search: term } })
    const rows = Array.isArray(payload.employees) ? payload.employees : []

    // A slower earlier request must not overwrite a newer result.
    if (seq !== employeeSearchSeq)
      return

    employeeSearchOptions.value = rows.map(employee => ({
      title: employeeLabel(employee),
      value: employee.empID,
      centerID: employee.centerID,
      grossSal: employee.grossSal,
    }))
  }
  catch {
    if (seq === employeeSearchSeq)
      employeeSearchOptions.value = []
  }
  finally {
    if (seq === employeeSearchSeq)
      isSearchingEmployees.value = false
  }
}

// Debounced so a fast typist triggers one request, not one per keystroke.
watch(employeeSearchInput, () => {
  clearTimeout(employeeSearchTimer)
  employeeSearchTimer = setTimeout(runEmployeeSearch, EMPLOYEE_SEARCH_DEBOUNCE_MS)
})

// Changing the period re-derives the amount: a different month has a different
// number of days, so the daily rate changes with it.
watch(() => [formModel.value.month, formModel.value.year], calculateExtraWorkAmount)
watch(() => formModel.value.extraworkdays, calculateExtraWorkAmount)

onBeforeUnmount(() => clearTimeout(employeeSearchTimer))

const openAddForm = () => {
  recordBeingEdited.value = null

  // Extra work is almost always booked for the period being worked in, so the
  // form opens on the current month and year rather than blank.
  formModel.value = {
    empid: null,
    centerid: null,
    month: currentMonth(),
    year: currentYear(),
    grosssal: '',
    extraworkdays: '',
    extraworkamount: '',
    remarks: '',
    status: 1,
  }
  employeeSearchInput.value = ''
  employeeSearchOptions.value = []
  original.value = null
  version.value = null
  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isFormDialogVisible.value = true
}

const openEditForm = async record => {
  try {
    const { extraWork: fresh } = await $api(`/salary-extra-works/${record.empextraworkid}`)

    recordBeingEdited.value = fresh
    formModel.value = snapshotOf(fresh)
    original.value = snapshotOf(fresh)
    version.value = fresh.version

    // The employee list is fetched per search term, so on an existing record the
    // autocomplete has nothing to label the stored id with and would render a bare
    // number. Seed the option from the record's own employee so it shows a name.
    const employee = fresh.employee

    if (employee?.empID) {
      employeeSearchOptions.value = [{
        title: employeeLabel(employee),
        value: employee.empID,
        centerID: fresh.centerid,
        grossSal: fresh.grosssal,
      }]
    }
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
      const { extraWork: saved } = await $api(`/salary-extra-works/${recordBeingEdited.value.empextraworkid}`, {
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
      await $api('/salary-extra-works', { method: 'POST', body: formModel.value, headers })
      fireSuccessAlert('New record added successfully.')
    }

    closeForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleConflict(responseData?.extraWork)

      return
    }

    fireErrorAlert(responseData?.errors?.empid?.[0] || responseData?.errors?.centerid?.[0] || responseData?.errors?.month?.[0] || responseData?.errors?.year?.[0] || responseData?.message || 'Unable to save record.')
  }
  finally {
    isSaving.value = false
  }
}

const deleteRecord = async record => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete extra work record for "${employeeTitleById(record.empid)}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/salary-extra-works/${record.empextraworkid}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete record.')
  }
}

// ?? Export (Excel / PDF) - exports the currently visible columns
const formatMoney = value => Number(value || 0).toFixed(2)

const exportCellValue = (row, key) => {
  if (key === 'empextraworkid') return row.empextraworkid
  if (key === 'employee') return row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empid)
  if (key === 'center') return row.center?.centerName ?? centerTitleById(row.centerid)
  if (key === 'month') return monthTitle(row.month)
  if (key === 'year') return row.year
  if (key === 'grosssal') return formatMoney(row.grosssal)
  if (key === 'extraworkdays') return formatMoney(row.extraworkdays)
  if (key === 'extraworkamount') return formatMoney(row.extraworkamount)
  if (key === 'remarks') return row.remarks ?? ''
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

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.empextraworkid))))

const downloadBlob = (blob, filename) => {
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')

  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (rows = exportRows.value) => {
  const title = 'Employee Extra Work Report'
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

  XLSX.utils.book_append_sheet(workbook, worksheet, 'ExtraWork')
  XLSX.writeFile(workbook, `emp_extra_work_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (rows = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const title = 'Employee Extra Work Report'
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
  doc.save(`emp_extra_work_${exportTimestamp()}.pdf`)
}

const REPORT_EXTENSIONS = { pdf: 'pdf', xlsx: 'xlsx', docx: 'docx' }

/**
 * Generates the report server-side from the rows the current filters select.
 *
 * Deliberately not the exportToXxx helpers above: those read sortedLocal, which
 * only holds what the grid has loaded (capped by local_mode_max_records), so on a
 * larger result they would quietly write a short report. This asks the backend for
 * the same filtered set and streams the file back.
 */
const generateReport = async () => {
  isGeneratingReport.value = true

  try {
    const format = reportForm.format

    // The dialog's month/year drive the report, so the heading and the rows can
    // never disagree. Status and centre still come from the page filters.
    const query = {
      format,
      ...(statusFilter.value === 'all'
        ? {}
        : { status: statusFilter.value === 'active' ? 1 : 0 }),
      ...(reportForm.month ? { month: reportForm.month } : {}),
      ...(reportForm.year ? { year: reportForm.year } : {}),
      ...(centerFilter.value.length ? { 'centerid[]': [...centerFilter.value] } : {}),
      ...(selectedReportCompany.value ? { companyName: selectedReportCompany.value.title } : {}),
      ...(reportForm.bankName ? { bankName: reportForm.bankName } : {}),
      ...(reportForm.branchName ? { branchName: reportForm.branchName } : {}),
    }

    const blob = await $api('/salary-extra-works/report', {
      query,
      responseType: 'blob',
    })

    downloadBlob(blob, `salary_transfer_report.${REPORT_EXTENSIONS[format] ?? 'pdf'}`)

    isReportDialogVisible.value = false
    toastSuccess(`Salary Transfer Report generated for ${reportPeriodLabel.value}.`)
  }
  catch (err) {
    // A blob response carries no readable JSON, so the status is all there is.
    const status = err?.response?.status

    fireErrorAlert(status === 403
      ? 'You do not have permission to generate reports.'
      : 'Unable to generate the report. Please try again.')
  }
  finally {
    isGeneratingReport.value = false
  }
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

  const results = await Promise.allSettled(ids.map(id => $api(`/salary-extra-works/${id}`, { method: 'DELETE' })))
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
  if (!name) return '�'

  return name.charAt(0).toUpperCase() + name.slice(1)
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex align-center flex-wrap gap-4">
          <!-- ?? Left: show/hide columns + rows per page + status filter -->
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
              title="Employee Extra Work"
              :info="menuInfo('salary-emp-extra-work')"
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

            <AppSelect
              v-model="monthFilter"
              :items="monthOptions(true)"
              placeholder="Month"
              clearable
              hide-details
              density="compact"
              style="inline-size: 8.5rem;"
            />

            <AppSelect
              v-model="yearFilter"
              :items="yearOptions(true)"
              placeholder="Year"
              clearable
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

            <!-- ?? Action buttons on right side of search -->
            <div class="d-flex align-center gap-2">
              <VTooltip
                v-if="$can('export', 'salary-emp-extra-work')"
                location="top"
                open-delay="0"
              >
                <template #activator="{ props: tooltipProps }">
                  <VBtn
                    v-bind="tooltipProps"
                    prepend-icon="tabler-file-report"
                    color="primary"
                    variant="tonal"
                    @click="openReportDialog"
                  >
                    Report
                  </VBtn>
                </template>
                <span>Generate Salary Transfer Report</span>
              </VTooltip>
              <VTooltip
                v-if="$can('create', 'salary-emp-extra-work')"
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
              v-if="extraWorkTable.isScrollMode.value"
              :loading="extraWorkTable.loadingEarlier.value"
              :error="extraWorkTable.loadEarlierError.value"
              :has-earlier="extraWorkTable.hasEarlier.value"
              :prefix-count="extraWorkTable.droppedPrefix.value"
              :colspan="colspanCount"
              @load-earlier="extraWorkTable.loadEarlier()"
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
                :virtual="extraWorkTable.isScrollMode.value"
                :prefix-rows="extraWorkTable.droppedPrefix.value"
                :container="cimhTableWrapRef"
                :colspan="colspanCount"
                row-key="empextraworkid"
                :overscan="12"
              >
                <template #default="{ row }">
                  <tr>
                    <td
                      v-show="showSelectColumn"
                      class="cimh-table__select-cell"
                    >
                      <VCheckboxBtn
                        :model-value="selectedIds.has(row.empextraworkid)"
                        title="Select Row"
                        @update:model-value="toggleRowSelect(row)"
                      />
                    </td>

                    <template
                      v-for="column in visibleHeaders"
                      :key="column.key"
                    >
                      <td
                        v-if="column.key === 'empextraworkid'"
                        class="cimh-table__cell-fixed"
                      >
                        {{ row.empextraworkid }}
                      </td>

                      <td v-else-if="column.key === 'employee'">
                        {{ row.employee ? employeeLabel(row.employee) : employeeTitleById(row.empid) }}
                      </td>

                      <td v-else-if="column.key === 'center'">
                        {{ row.center?.centerName ?? centerTitleById(row.centerid) }}
                      </td>

                      <td
                        v-else-if="column.key === 'month'"
                        align="center"
                      >
                        {{ monthTitle(row.month) }}
                      </td>

                      <td
                        v-else-if="column.key === 'year'"
                        align="center"
                      >
                        {{ row.year }}
                      </td>

                      <td
                        v-else-if="column.key === 'grosssal'"
                        align="right"
                      >
                        {{ formatMoney(row.grosssal) }}
                      </td>

                      <td
                        v-else-if="column.key === 'extraworkdays'"
                        align="right"
                      >
                        {{ formatMoney(row.extraworkdays) }}
                      </td>

                      <td
                        v-else-if="column.key === 'extraworkamount'"
                        align="right"
                      >
                        {{ formatMoney(row.extraworkamount) }}
                      </td>

                      <td v-else-if="column.key === 'remarks'">
                        {{ row.remarks }}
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
                            v-if="$can('update', 'salary-emp-extra-work')"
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
                            v-if="$can('delete', 'salary-emp-extra-work')"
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

            <tbody v-if="extraWorkTable.isScrollMode.value">
              <tr>
                <td :colspan="colspanCount">
                  <CimhTableInfiniteLoader
                    :loading="extraWorkTable.loadingMore.value"
                    :has-more="extraWorkTable.hasMore.value"
                    :error="extraWorkTable.loadMoreError.value"
                    :scroll-container="cimhTableWrapRef"
                    :trigger-fraction="0.65"
                    root-margin="400px 0px"
                    @load-more="extraWorkTable.loadMore()"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="position-relative">
          <TablePagination
            v-if="!extraWorkTable.isScrollMode.value"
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
                  v-if="$can('export', 'salary-emp-extra-work')"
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
                icon="tabler-clock-hour-4"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ recordBeingEdited ? 'Edit Record' : 'Add Record' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ recordBeingEdited ? 'Update the extra work details for this employee.' : 'Fill in the details to add an extra work record.' }}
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
            <!-- Row 1: employee and centre side by side; the centre fills from the employee. -->
            <div class="d-flex flex-wrap gap-4">
              <AppAutocomplete
                v-model="formModel.empid"
                v-model:search="employeeSearchInput"
                :error-messages="precogErrors.empid"
                :items="employeeSearchOptions"
                item-title="title"
                item-value="value"
                label="Employee"
                :placeholder="`Type at least ${EMPLOYEE_SEARCH_MIN_CHARS} characters`"
                :loading="isSearchingEmployees"
                :rules="[requiredValidator]"
                clearable
                density="comfortable"
                no-filter
                class="flex-1-1-0"
                @blur="validatePrecog('empid', { immediate: true })"
                @update:model-value="empID => { onEmployeeSelected(empID); validatePrecog('empid') }"
              />

              <AppSelect
                v-model="formModel.centerid"
                :error-messages="precogErrors.centerid"
                :items="centerOptions"
                label="Center"
                placeholder="Select a Center"
                :rules="[requiredValidator]"
                clearable
                density="comfortable"
                class="flex-1-1-0"
                @update:model-value="validatePrecog('centerid')"
                @blur="validatePrecog('centerid', { immediate: true })"
              />
            </div>

            <div class="d-flex flex-wrap gap-4 mt-4">
              <!-- Month by name: "10" is easy to misread, and the stored value stays the 1-12 integer. -->
              <AppSelect
                v-model="formModel.month"
                :error-messages="precogErrors.month"
                :items="monthOptions()"
                placeholder="Select a Month"
                density="comfortable"
                class="flex-1-1-0"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('month')"
                @blur="validatePrecog('month', { immediate: true })"
              />

              <VTextField
                v-model.number="formModel.year"
                :error-messages="precogErrors.year"
                label="Year"
                type="number"
                min="2000"
                max="2100"
                placeholder="e.g. 2026"
                density="comfortable"
                class="flex-1-1-0"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('year')"
                @blur="validatePrecog('year', { immediate: true })"
              />
            </div>

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model.number="formModel.grosssal"
                :error-messages="precogErrors.grosssal"
                label="Gross Salary"
                type="number"
                min="0"
                step="0.01"
                placeholder="e.g. 14500"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('grosssal')"
                @blur="validatePrecog('grosssal', { immediate: true })"
              />

              <VTextField
                v-model.number="formModel.extraworkdays"
                :error-messages="precogErrors.extraworkdays"
                label="Extra Work Days"
                type="number"
                min="0"
                step="0.01"
                placeholder="e.g. 2"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('extraworkdays')"
                @blur="validatePrecog('extraworkdays', { immediate: true })"
              />
            </div>

            <VTextField
              v-model.number="formModel.extraworkamount"
              :error-messages="precogErrors.extraworkamount"
              label="Extra Work Amount"
              type="number"
              min="0"
              step="0.01"
              placeholder="e.g. 800"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('extraworkamount')"
              @blur="validatePrecog('extraworkamount', { immediate: true })"
            />

            <VTextarea
              v-model="formModel.remarks"
              :error-messages="precogErrors.remarks"
              label="Remarks"
              placeholder="Optional remarks"
              rows="2"
              auto-grow
              max-rows="2"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('remarks')"
              @blur="validatePrecog('remarks', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-4">
              <div class="text-sm font-weight-medium">
                Status : {{ formModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="formModel.status"
                :true-value="1"
                :false-value="0"
                density="compact"
                hide-details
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

    <!-- ?? Salary Transfer Report dialog: the report button opens this instead of a format menu. -->
    <VDialog
      v-model="isReportDialogVisible"
      max-width="620"
    >
      <VCard>
        <VCardTitle class="d-flex align-center ga-2">
          <VIcon
            size="22"
            icon="tabler-file-report"
          />
          Generate Salary Transfer Report
        </VCardTitle>

        <VDivider />

        <VCardText class="pa-6">
          <VForm
            ref="reportFormRef"
            @submit.prevent="generateReport"
          >
            <AppSelect
              v-model="reportForm.companyID"
              :items="reportCompanies"
              label="Company Name"
              placeholder="Select a Company"
              :loading="isLoadingReportCompanies"
              :rules="[requiredValidator]"
              clearable
              density="comfortable"
              @update:model-value="onReportCompanyChanged"
            />

            <!-- Bank and branch come from the chosen company and are shown, not retyped. -->
            <div class="d-flex flex-wrap gap-4 mt-4">
              <AppTextField
                v-model="reportForm.bankName"
                label="Bank Name"
                density="comfortable"
                readonly
                placeholder="Select a company"
                class="flex-1-1-0"
              />

              <AppTextField
                v-model="reportForm.branchName"
                label="Branch Name"
                density="comfortable"
                readonly
                placeholder="Select a company"
                class="flex-1-1-0"
              />
            </div>

            <div class="d-flex flex-wrap gap-4 mt-4">
              <AppSelect
                v-model="reportForm.month"
                :items="monthOptions()"
                label="Salary Month"
                placeholder="Select a Month"
                density="comfortable"
                class="flex-1-1-0"
                :rules="[requiredValidator]"
              />

              <AppSelect
                v-model="reportForm.year"
                :items="yearOptions()"
                label="Year"
                density="comfortable"
                class="flex-1-1-0"
                :rules="[requiredValidator]"
              />
            </div>

            <AppSelect
              v-model="reportForm.format"
              :items="reportFormatOptions"
              label="Export Format"
              density="comfortable"
              class="mt-4"
              :rules="[requiredValidator]"
            />

            <div class="text-caption text-medium-emphasis mt-4">
              Report period: <strong>{{ reportPeriodLabel }}</strong>
            </div>

            <VDivider class="mt-6" />

            <div class="d-flex justify-center gap-2 mt-4">
              <VBtn
                type="button"
                color="error"
                variant="tonal"
                @click="isReportDialogVisible = false"
              >
                Cancel
              </VBtn>

              <VBtn
                type="submit"
                color="primary"
                :loading="isGeneratingReport"
              >
                Generate Report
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
