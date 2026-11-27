<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'
import { employeeLabel } from '@/utils/employeeLabel'
import { monthOptions, monthTitle, yearOptions, currentMonth, currentYear } from '@/utils/monthYear'

definePage({
  meta: {
    action: 'read',
    subject: 'salary-monthly-salary',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const formatMoney = value => Number(value || 0).toFixed(2)

const salaryModeTitle = value => {
  if (Number(value) === 1) return 'Bank'
  if (Number(value) === 2) return 'Cash'

  return '—'
}

const salaryModeOptions = [
  { title: 'Bank', value: 1 },
  { title: 'Cash', value: 2 },
  { title: 'Not set', value: 0 },
]

const pfFilterOptions = [
  { title: 'With PF', value: 1 },
  { title: 'Without PF', value: 0 },
]

const esiFilterOptions = [
  { title: 'With ESI', value: 1 },
  { title: 'Without ESI', value: 0 },
]

const columns = [
  { title: 'ID', key: 'salTransactionID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Emp Code', key: 'empCode', sortKey: 'empID', width: 110, value: row => row.employee?.empCode ?? '-' },
  { title: 'Employee', key: 'employeeName', sortKey: 'empID', width: 200, value: row => employeeLabel(row.employee) || '-' },
  {
    title: 'Company',
    key: 'company',
    sortable: false,
    width: 170,
    value: row => row.workDetail?.company?.companyShortName || row.workDetail?.company?.companyFullName || '-',
  },
  { title: 'Centre', key: 'center', sortable: false, width: 130, value: row => row.workDetail?.center?.centerName ?? '-' },
  { title: 'Month', key: 'month', align: 'center', width: 90, value: row => monthTitle(row.month) || '-' },
  { title: 'Year', key: 'year', align: 'center', width: 80 },
  { title: 'Mode', key: 'salaryMode', sortable: false, align: 'center', width: 90, value: row => salaryModeTitle(row.salary?.salaryMode) },
  { title: 'Gross', key: 'grossSal', align: 'end', width: 110, value: row => formatMoney(row.grossSal) },
  { title: 'PF', key: 'PFAmt', align: 'end', width: 90, value: row => formatMoney(row.PFAmt) },
  { title: 'PT', key: 'PTAmt', align: 'end', width: 80, value: row => formatMoney(row.PTAmt) },
  { title: 'ESI', key: 'esic', align: 'end', width: 80, value: row => formatMoney(row.esic) },
  { title: 'Advance', key: 'AdvCuttingAmt', align: 'end', width: 100, value: row => formatMoney(row.AdvCuttingAmt) },
  { title: 'Other', key: 'otherDeduction', align: 'end', width: 90, value: row => formatMoney(row.otherDeduction) },
  { title: 'Net Salary', key: 'netSal', align: 'end', width: 120, value: row => formatMoney(row.netSal) },
  { title: 'Bank', key: 'bankName', sortable: false, width: 140, value: row => row.bankDetail?.bank?.bankName ?? row.bankDetail?.bankName ?? '-' },
  { title: 'A/C No', key: 'bankAccNo', sortable: false, width: 140, value: row => row.bankDetail?.bankAccNo ?? '-' },
  { title: 'IFSC', key: 'IFSCCode', sortable: false, width: 110, value: row => row.bankDetail?.IFSCCode ?? '-' },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const companyOptions = ref([])
const centerOptions = ref([])
const employees = ref([])
const employeeOptions = ref([])

const table = useDataTable({
  tableId: 'monthly-salary',
  endpoint: '/monthly-salaries',
  primaryKey: 'salTransactionID',
  defaultSort: { key: 'salTransactionID', order: 'desc' },
  sortColumns: {
    salTransactionID: 'salTransactionID',
    empID: 'empID',
    month: 'month',
    year: 'year',
    grossSal: 'grossSal',
    netSal: 'netSal',
    status: 'status',
  },
  columns,
  filters: [
    {
      key: 'month',
      label: 'Month',
      type: 'select',
      options: () => monthOptions(),
      accessor: row => row.month,
      placeholder: 'Filter by month',
    },
    {
      key: 'year',
      label: 'Year',
      type: 'select',
      options: () => yearOptions(),
      accessor: row => row.year,
      placeholder: 'Filter by year',
    },
    {
      key: 'companyMasterID',
      label: 'Company',
      type: 'select',
      options: () => companyOptions.value,
      accessor: row => row.workDetail?.companyMasterID,
      placeholder: 'Filter by company',
    },
    {
      key: 'centerID',
      label: 'Centre',
      type: 'select',
      options: () => centerOptions.value,
      accessor: row => row.workDetail?.centerID,
      placeholder: 'Filter by centre',
    },
    {
      key: 'salaryMode',
      label: 'Salary Mode',
      type: 'select',
      options: salaryModeOptions,
      accessor: row => row.salary?.salaryMode,
      placeholder: 'Bank or cash',
    },
    {
      key: 'hasPF',
      label: 'PF',
      type: 'select',
      options: pfFilterOptions,
      accessor: row => (Number(row.salary?.PF) > 0 ? 1 : 0),
      placeholder: 'With or without PF',
    },
    {
      key: 'hasESI',
      label: 'ESI',
      type: 'select',
      options: esiFilterOptions,
      accessor: row => (Number(row.salary?.ESI) === 1 ? 1 : 0),
      placeholder: 'With or without ESI',
    },
  ],
  searchPlaceholder: 'Search employee, code or remark',
  reportTitle: 'Monthly Salary Report',
  selectedReportTitle: 'Monthly Salary - Selected Records Report',
  bulkDeleteNoun: 'monthly salary',
})

const { refresh, sortedLocal, rows } = table

const reportRows = computed(() => (sortedLocal.value.length ? sortedLocal.value : rows.value))

const totals = computed(() => reportRows.value.reduce((totals, row) => {
  const net = Number(row.netSal || 0)

  totals.gross += Number(row.grossSal || 0)
  totals.net += net

  if (Number(row.salary?.salaryMode) === 1) totals.bank += net
  if (Number(row.salary?.salaryMode) === 2) totals.cash += net

  return totals
}, { gross: 0, net: 0, bank: 0, cash: 0 }))

const genMonth = ref(currentMonth())
const genYear = ref(currentYear())
const genEmpCode = ref('')
const genCompanyID = ref(null)
const genCenterID = ref(null)
const isGenerating = ref(false)

const genCenterOptions = computed(() =>
  centerOptions.value.filter(center => !genCompanyID.value || center.companyMasterID === genCompanyID.value),
)

const matchedEmployee = computed(() => {
  const code = genEmpCode.value.trim().toLowerCase()

  if (!code) return null

  return employees.value.find(employee => String(employee.empCode ?? '').toLowerCase() === code) ?? null
})

const empCodeHint = computed(() => {
  if (!genEmpCode.value.trim()) return 'Enter an EMP code, or leave blank to generate for all employees.'

  return matchedEmployee.value
    ? employeeLabel(matchedEmployee.value)
    : 'No active employee matches this EMP code.'
})

watch(genCompanyID, () => {
  if (genCenterID.value && !genCenterOptions.value.some(center => center.value === genCenterID.value))
    genCenterID.value = null
})

onMounted(async () => {
  try {
    const payload = await $api('/monthly-salaries/dependencies')

    employees.value = Array.isArray(payload.employees) ? payload.employees : []

    employeeOptions.value = employees.value
      .filter(employee => Number(employee.status) === 1)
      .map(employee => ({ title: employeeLabel(employee), value: employee.empID }))

    companyOptions.value = (Array.isArray(payload.companies) ? payload.companies : [])
      .filter(company => Number(company.status) === 1)
      .map(company => ({
        title: company.companyShortName || company.companyFullName,
        value: company.companyID,
      }))

    centerOptions.value = (Array.isArray(payload.centers) ? payload.centers : [])
      .filter(center => Number(center.status) === 1)
      .map(center => ({
        title: center.centerName,
        value: center.centerID,
        companyMasterID: Number(center.companyMasterID),
      }))
  } catch {
    fireErrorAlert('Unable to load salary generation options.')
  }
})

const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;',
}[character]))

const showGenerationSummary = async result => {
  const generated = Array.isArray(result.employees) ? result.employees : []

  if (!generated.length) {
    toastInfo(result.message || 'No salary records were generated.')

    return
  }

  const rowsHtml = generated.map(employee => `
    <tr>
      <td style="padding:4px 8px;text-align:left;">${escapeHtml(employee.empCode)}</td>
      <td style="padding:4px 8px;text-align:left;">${escapeHtml(employee.employeeName)}</td>
      <td style="padding:4px 8px;text-align:right;">${formatMoney(employee.netSal)}</td>
    </tr>
  `).join('')

  await Swal.fire({
    title: 'Salary Generated',
    html: `
      <div style="max-height:320px;overflow:auto;">
        <table style="width:100%;font-size:13px;">
          <thead>
            <tr>
              <th style="padding:4px 8px;text-align:left;">Emp Code</th>
              <th style="padding:4px 8px;text-align:left;">Employee</th>
              <th style="padding:4px 8px;text-align:right;">Net Salary</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>
    `,
    icon: 'success',
    confirmButtonText: 'Done',
  })
}

const generateSalary = async ({ empCode = '' } = {}) => {
  const month = genMonth.value
  const year = genYear.value
  const periodLabel = `${monthTitle(month)} ${year}`
  const singleEmployee = empCode.trim()

  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: singleEmployee ? 'Regenerate employee salary?' : 'Generate salary for all?',
    text: singleEmployee
      ? `Any existing salary for ${singleEmployee} in ${periodLabel} will be replaced.`
      : `Eligible employees without a salary for ${periodLabel} will be generated. Already generated employees are skipped.`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: singleEmployee ? 'Regenerate' : 'Generate',
  })

  if (!isConfirmed) return

  isGenerating.value = true

  try {
    const body = { month, year }

    if (singleEmployee) {
      body.empCode = singleEmployee
    } else {
      if (genCompanyID.value) body.companyMasterID = genCompanyID.value
      if (genCenterID.value) body.centerID = genCenterID.value
    }

    const result = await $api('/monthly-salaries/generate', { method: 'POST', body })

    await refresh()
    await showGenerationSummary(result)
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to generate salary.')
  } finally {
    isGenerating.value = false
  }
}

const buildReportRows = (mode, includeBankColumns) => reportRows.value
  .filter(row => Number(row.salary?.salaryMode) === mode)
  .map(row => {
    const reportRow = {
      'Emp Code': row.employee?.empCode ?? '',
      Employee: employeeLabel(row.employee),
      Company: row.workDetail?.company?.companyShortName || row.workDetail?.company?.companyFullName || '',
      Centre: row.workDetail?.center?.centerName ?? '',
      Month: monthTitle(row.month),
      Year: row.year,
    }

    if (includeBankColumns) {
      reportRow['Bank Name'] = row.bankDetail?.bank?.bankName ?? row.bankDetail?.bankName ?? ''
      reportRow.Branch = row.bankDetail?.bankBranch ?? ''
      reportRow['A/C No'] = row.bankDetail?.bankAccNo ?? ''
      reportRow.IFSC = row.bankDetail?.IFSCCode ?? ''
    }

    reportRow.Gross = Number(row.grossSal || 0)
    reportRow.PF = Number(row.PFAmt || 0)
    reportRow.PT = Number(row.PTAmt || 0)
    reportRow.ESI = Number(row.esic || 0)
    reportRow.Advance = Number(row.AdvCuttingAmt || 0)
    reportRow.Other = Number(row.otherDeduction || 0)
    reportRow['Net Salary'] = Number(row.netSal || 0)

    return reportRow
  })

const exportSalaryReport = mode => {
  const isBank = mode === 'bank'
  const reportRows = buildReportRows(isBank ? 1 : 2, isBank)

  if (!reportRows.length) {
    toastInfo(`No ${mode} salary records match the current filters.`)

    return
  }

  table.exportToExcel(reportRows, `${isBank ? 'Bank' : 'Cash'} Salary Report`)
}

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const formModel = ref({
  empID: null,
  empSalMasterID: null,
  month: currentMonth(),
  year: currentYear(),
  salaryDate: new Date().toISOString().slice(0, 10),
  basicSalAmt: 0,
  grossSal: 0,
  netSal: 0,
  status: 1,
})

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/monthly-salaries/${recordBeingEdited.value.salTransactionID}` : '/monthly-salaries')),
  data: formModel,
  payload: () => (recordBeingEdited.value ? { ...formModel.value, version: version.value } : formModel.value),
  validationTimeout: 500,
})

const formRef = ref(null)
const original = ref(null)
const version = ref(null)

const isDirty = computed(() => {
  if (!original.value) return true

  return JSON.stringify(formModel.value) !== JSON.stringify(original.value)
})

const resetForm = () => {
  formModel.value = {
    empID: null,
    empSalMasterID: null,
    month: currentMonth(),
    year: currentYear(),
    salaryDate: new Date().toISOString().slice(0, 10),
    basicSalAmt: 0,
    grossSal: 0,
    netSal: 0,
    status: 1,
  }
}

const openAdd = () => {
  recordBeingEdited.value = null
  resetForm()
  original.value = null
  version.value = null
  viewMode.value = 'form'
}

const openEdit = async row => {
  try {
    const { transaction } = await $api(`/monthly-salaries/${row.salTransactionID}`)

    recordBeingEdited.value = transaction
    formModel.value = {
      empID: transaction.empID,
      empSalMasterID: transaction.empSalMasterID,
      month: transaction.month,
      year: transaction.year,
      salaryDate: transaction.salaryDate?.slice?.(0, 10) ?? transaction.salaryDate,
      basicSalAmt: transaction.basicSalAmt,
      grossSal: transaction.grossSal,
      netSal: transaction.netSal,
      status: transaction.status,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = transaction.version
  } catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  viewMode.value = 'form'
}

const closeForm = async () => {
  if (isDirty.value) {
    const ok = await confirmLeave()

    if (!ok) return
  }

  viewMode.value = 'list'
}

const save = async () => {
  if (isSaving.value) return
  const { valid } = await formRef.value?.validate()

  if (!valid) return
  cancelPrecog()
  clearPrecogErrors()
  isSaving.value = true

  try {
    const body = { ...formModel.value }

    if (recordBeingEdited.value) body.version = version.value

    if (recordBeingEdited.value) {
      await $api(`/monthly-salaries/${recordBeingEdited.value.salTransactionID}`, { method: 'PUT', body })
      fireSuccessAlert('Monthly salary updated successfully.')
    } else {
      await $api('/monthly-salaries', { method: 'POST', body })
      fireSuccessAlert('Monthly salary saved successfully.')
    }

    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save monthly salary.')
  } finally {
    isSaving.value = false
  }
}

const deleteTxn = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete monthly salary #${row.salTransactionID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return

  try {
    await $api(`/monthly-salaries/${row.salTransactionID}`, { method: 'DELETE' })
    fireSuccessAlert('Monthly salary deleted.')
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete.')
  }
}

const statusLabel = v => (v === 1 ? 'Active' : v === 0 ? 'Inactive' : 'Deleted')
</script>

<template>
  <div>
    <PageTitle
      v-if="viewMode === 'form'"
      :title="recordBeingEdited ? 'Edit Monthly Salary' : 'Add Monthly Salary'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <VCard class="mb-4">
          <VCardItem class="pb-2">
            <template #prepend>
              <VAvatar
                color="primary"
                variant="tonal"
                size="42"
                rounded
              >
                <VIcon
                  icon="tabler-player-play"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              Generate Monthly Salary
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Calculates leave, late-mark, advance and statutory deductions for the selected month.
            </VCardSubtitle>
          </VCardItem>

          <VCardText class="pt-2">
            <VRow class="align-end">
              <VCol
                cols="12"
                sm="6"
                md="2"
              >
                <AppSelect
                  v-model="genMonth"
                  label="Month"
                  :items="monthOptions()"
                  density="comfortable"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="2"
              >
                <AppSelect
                  v-model="genYear"
                  label="Year"
                  :items="yearOptions()"
                  density="comfortable"
                />
              </VCol>
              <VCol
                cols="12"
                md="3"
              >
                <AppSelect
                  v-model="genCompanyID"
                  label="Company (bulk)"
                  :items="companyOptions"
                  clearable
                  density="comfortable"
                />
              </VCol>
              <VCol
                cols="12"
                md="3"
              >
                <AppSelect
                  v-model="genCenterID"
                  label="Centre (bulk)"
                  :items="genCenterOptions"
                  clearable
                  density="comfortable"
                />
              </VCol>
              <VCol
                cols="12"
                md="2"
              >
                <VBtn
                  color="primary"
                  block
                  prepend-icon="tabler-users"
                  :loading="isGenerating"
                  @click="generateSalary"
                >
                  Generate All
                </VBtn>
              </VCol>

              <VCol
                cols="12"
                md="4"
              >
                <AppTextField
                  v-model="genEmpCode"
                  label="EMP Code"
                  placeholder="e.g. DM0001"
                  density="comfortable"
                  prepend-inner-icon="tabler-id-badge-2"
                  :hint="empCodeHint"
                  persistent-hint
                  clearable
                />
              </VCol>
              <VCol
                cols="12"
                md="2"
              >
                <VBtn
                  color="primary"
                  variant="tonal"
                  block
                  prepend-icon="tabler-user-check"
                  :disabled="!genEmpCode.trim()"
                  :loading="isGenerating"
                  @click="generateSalary({ empCode: genEmpCode })"
                >
                  Generate Employee
                </VBtn>
              </VCol>
              <VCol
                cols="12"
                md="6"
                class="d-flex align-center text-body-2 text-medium-emphasis"
              >
                <VIcon
                  icon="tabler-info-circle"
                  size="18"
                  class="me-2"
                />
                Regenerating one employee replaces that employee's existing salary for the month. Bulk generation skips employees who already have one.
              </VCol>
            </VRow>
          </VCardText>
        </VCard>

        <VCard class="mb-4">
          <VCardText class="d-flex flex-wrap gap-6">
            <div>
              <div class="text-caption text-medium-emphasis">
                Filtered records
              </div>
              <div class="text-h6">
                {{ reportRows.length }}
              </div>
            </div>
            <div>
              <div class="text-caption text-medium-emphasis">
                Gross total
              </div>
              <div class="text-h6">
                {{ formatMoney(totals.gross) }}
              </div>
            </div>
            <div>
              <div class="text-caption text-medium-emphasis">
                Net total
              </div>
              <div class="text-h6">
                {{ formatMoney(totals.net) }}
              </div>
            </div>
            <div>
              <div class="text-caption text-medium-emphasis">
                Bank net
              </div>
              <div class="text-h6">
                {{ formatMoney(totals.bank) }}
              </div>
            </div>
            <div>
              <div class="text-caption text-medium-emphasis">
                Cash net
              </div>
              <div class="text-h6">
                {{ formatMoney(totals.cash) }}
              </div>
            </div>
          </VCardText>
        </VCard>

        <CimhDataTable
          :table="table"
          title="Monthly Salary Generation"
          subject="salary-monthly-salary"
          search-placeholder="Search Monthly Salary"
        >
          <template #toolbar-actions>
            <VMenu>
              <template #activator="{ props: menuProps }">
                <VBtn
                  v-bind="menuProps"
                  variant="tonal"
                  prepend-icon="tabler-file-analytics"
                >
                  Reports
                </VBtn>
              </template>

              <VList class="py-1">
                <VListSubheader>CA Salary Reports (Excel)</VListSubheader>
                <VListItem
                  prepend-icon="tabler-building-bank"
                  title="Bank Salary Report"
                  @click="exportSalaryReport('bank')"
                />
                <VListItem
                  prepend-icon="tabler-cash"
                  title="Cash Salary Report"
                  @click="exportSalaryReport('cash')"
                />
              </VList>
            </VMenu>

            <VBtn
              v-if="$can('create', 'salary-monthly-salary')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add
            </VBtn>
          </template>

          <template #cell-status="{ row }">
            <VChip
              :color="row.status === 1 ? 'success' : 'error'"
              size="small"
              label
            >
              {{ statusLabel(row.status) }}
            </VChip>
          </template>

          <template #cell-actions="{ row }">
            <div class="d-flex align-center gap-x-1">
              <IconBtn
                v-if="$can('update', 'salary-monthly-salary')"
                title="Edit"
                color="#00BAD1"
                @click="openEdit(row)"
              >
                <VIcon
                  size="22"
                  icon="tabler-pencil"
                />
              </IconBtn>
              <IconBtn
                v-if="$can('delete', 'salary-monthly-salary')"
                title="Delete"
                color="#FF4C51"
                @click="deleteTxn(row)"
              >
                <VIcon
                  size="22"
                  icon="tabler-trash"
                />
              </IconBtn>
            </div>
          </template>
        </CimhDataTable>
      </VCol>
    </VRow>

    <VRow v-else>
      <VCol
        cols="12"
        md="8"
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
                  icon="tabler-wallet"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Monthly Salary' : 'Add Monthly Salary' }}
            </VCardTitle>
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
              <VRow>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.empID"
                    :error-messages="precogErrors.empID"
                    label="Employee"
                    :items="employeeOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('empID')"
                    @blur="validatePrecog('empID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.month"
                    :error-messages="precogErrors.month"
                    label="Month"
                    :items="monthOptions()"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('month')"
                    @blur="validatePrecog('month', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.year"
                    :error-messages="precogErrors.year"
                    label="Year"
                    :items="yearOptions()"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('year')"
                    @blur="validatePrecog('year', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.salaryDate"
                    :error-messages="precogErrors.salaryDate"
                    label="Salary Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('salaryDate')"
                    @blur="validatePrecog('salaryDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.basicSalAmt"
                    :error-messages="precogErrors.basicSalAmt"
                    label="Basic Salary"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('basicSalAmt')"
                    @blur="validatePrecog('basicSalAmt', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.grossSal"
                    :error-messages="precogErrors.grossSal"
                    label="Gross Salary"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('grossSal')"
                    @blur="validatePrecog('grossSal', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.netSal"
                    :error-messages="precogErrors.netSal"
                    label="Net Salary"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('netSal')"
                    @blur="validatePrecog('netSal', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.status"
                    label="Status"
                    :items="[{title:'Inactive',value:0},{title:'Active',value:1}]"
                    density="comfortable"
                  />
                </VCol>
              </VRow>

              <template v-if="recordBeingEdited">
                <VDivider class="my-6" />
                <div class="text-subtitle-1 mb-3">
                  Calculation Breakdown
                </div>
                <VTable
                  density="compact"
                  class="cimh-salary-breakdown"
                >
                  <tbody>
                    <tr>
                      <th>Month days</th>
                      <td>{{ recordBeingEdited.monthDays }}</td>
                      <th>Working days</th>
                      <td>{{ recordBeingEdited.workingDays }}</td>
                    </tr>
                    <tr>
                      <th>Leaves</th>
                      <td>{{ recordBeingEdited.totalLeaves }}</td>
                      <th>CL given</th>
                      <td>{{ recordBeingEdited.clGiven }}</td>
                    </tr>
                    <tr>
                      <th>Leave deduction</th>
                      <td>{{ formatMoney(recordBeingEdited.leaveDeduction) }}</td>
                      <th>Late marks</th>
                      <td>{{ recordBeingEdited.totalLateMarks }} ({{ formatMoney(recordBeingEdited.lateMarksDeduction) }})</td>
                    </tr>
                    <tr>
                      <th>PF</th>
                      <td>{{ formatMoney(recordBeingEdited.PFAmt) }}</td>
                      <th>PT</th>
                      <td>{{ formatMoney(recordBeingEdited.PTAmt) }}</td>
                    </tr>
                    <tr>
                      <th>ESI</th>
                      <td>{{ formatMoney(recordBeingEdited.esic) }}</td>
                      <th>Advance</th>
                      <td>{{ formatMoney(recordBeingEdited.AdvCuttingAmt) }}</td>
                    </tr>
                    <tr>
                      <th>Other deduction</th>
                      <td>{{ formatMoney(recordBeingEdited.otherDeduction) }}</td>
                      <th>LWF</th>
                      <td>{{ formatMoney(recordBeingEdited.LWF) }}</td>
                    </tr>
                  </tbody>
                </VTable>
              </template>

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
      </VCol>
    </VRow>
  </div>
</template>

<style scoped>
.cimh-salary-breakdown th {
  font-weight: 500;
  color: rgba(var(--v-theme-on-surface), 0.7);
  inline-size: 28%;
}

.cimh-salary-breakdown td {
  font-weight: 600;
}
</style>
