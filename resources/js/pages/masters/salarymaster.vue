<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-salarymaster',
  },
})

// 👉 Grade options for the form dropdown (loaded once)
const gradeOptions = ref([])

onMounted(async () => {
  try {
    const payload = await $api('/salaries/dependencies')

    gradeOptions.value = (Array.isArray(payload.grades) ? payload.grades : [])
      .filter(grade => Number(grade.status) === 1)
      .map(grade => ({ title: grade.gradeName, value: grade.gradeID }))
  }
  catch {
    gradeOptions.value = []
  }
})

const gradeTitleById = id => gradeOptions.value.find(option => option.value === Number(id))?.title ?? ''

const usersList = useUserFilterOptions()

const booleanOptions = [
  { title: 'Yes', value: 1 },
  { title: 'No', value: 0 },
]

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'salaryMasterID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Grade', key: 'grade', sortKey: 'gradeID', width: 160, value: row => row.grade?.gradeName ?? '' },
  { title: 'Basic', key: 'basicSalAmt', align: 'right', width: 120 },
  { title: 'DA', key: 'DA', align: 'right', width: 110 },
  { title: 'CONV', key: 'CONV', align: 'right', width: 110 },
  { title: 'PF', key: 'PF', align: 'center', width: 80 },
  { title: 'PT', key: 'PT', align: 'center', width: 80 },
  { title: 'Total', key: 'totalSalAmt', align: 'right', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-salarymaster',
  endpoint: '/salaries',
  primaryKey: 'salaryMasterID',
  defaultSort: { key: 'salaryMasterID', order: 'desc' },
  sortColumns: {
    salaryMasterID: 'salaryMasterID',
    gradeID: 'gradeID',
    basicSalAmt: 'basicSalAmt',
    DA: 'DA',
    CONV: 'CONV',
    totalSalAmt: 'totalSalAmt',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'salaryMasterID', label: 'ID', type: 'text', opParam: 'salaryMasterIDOp' },
    { key: 'grade', label: 'Grade', type: 'select', param: 'gradeID', options: () => gradeOptions.value, accessor: row => row.gradeID },
    { key: 'basicSalAmt', label: 'Basic', type: 'number', opParam: 'basicSalAmtOp' },
    { key: 'DA', label: 'DA', type: 'number', opParam: 'DAOp' },
    { key: 'CONV', label: 'CONV', type: 'number', opParam: 'CONVOp' },
    { key: 'PF', label: 'PF', type: 'select', param: 'PF', options: () => booleanOptions, accessor: row => row.PF },
    { key: 'PT', label: 'PT', type: 'select', param: 'PT', options: () => booleanOptions, accessor: row => row.PT },
    { key: 'totalSalAmt', label: 'Total', type: 'number', opParam: 'totalSalAmtOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Grade',
  reportTitle: 'Salary Master Report',
  selectedReportTitle: 'Salary Master - Selected Records Report',
  bulkDeleteNoun: 'salary',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isSalaryFormDialogVisible = ref(false)
const isSavingSalary = ref(false)
const salaryBeingEdited = ref(null)
const salaryFormModel = ref({ gradeID: null, basicSalAmt: '', DA: '', CONV: '', PF: 0, PT: 0, status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (salaryBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (salaryBeingEdited.value ? `/salaries/${salaryBeingEdited.value.salaryMasterID}` : '/salaries')),
  data: salaryFormModel,
  payload: () => (salaryBeingEdited.value ? { ...salaryFormModel.value, version: salaryVersion.value } : salaryFormModel.value),
  validationTimeout: 500,
})

const salaryFormRef = ref(null)

const salarySubmitKey = ref('')

const salaryOriginal = ref(null)
const salaryVersion = ref(null)

const totalSalAmt = computed(() => {
  const basic = Number(salaryFormModel.value.basicSalAmt || 0)
  const da = Number(salaryFormModel.value.DA || 0)
  const conv = Number(salaryFormModel.value.CONV || 0)

  return (basic + da + conv).toFixed(2)
})

const salaryChangedFields = computed(() => {
  if (!salaryOriginal.value)
    return []

  return Object.keys(salaryOriginal.value).filter(key =>
    normalizeForCompare(salaryFormModel.value[key]) !== normalizeForCompare(salaryOriginal.value[key]),
  )
})

const isSalaryDirty = computed(() => salaryChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableSalaryFields = ['gradeID', 'basicSalAmt', 'DA', 'CONV', 'PF', 'PT', 'status']

const salarySnapshotOf = record => {
  const snapshot = {}

  editableSalaryFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddSalaryForm = () => {
  salaryBeingEdited.value = null
  salaryFormModel.value = { gradeID: null, basicSalAmt: '', DA: '', CONV: '', PF: 0, PT: 0, status: 1 }
  salaryOriginal.value = null
  salaryVersion.value = null
  salarySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isSalaryFormDialogVisible.value = true
}

const openEditSalaryForm = async salary => {
  try {
    const { salary: fresh } = await $api(`/salaries/${salary.salaryMasterID}`)

    salaryBeingEdited.value = fresh
    salaryFormModel.value = salarySnapshotOf(fresh)
    salaryOriginal.value = salarySnapshotOf(fresh)
    salaryVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  salarySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isSalaryFormDialogVisible.value = true
}

const closeSalaryForm = async () => {
  if (isSalaryDirty.value) {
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

  isSalaryFormDialogVisible.value = false
  salarySubmitKey.value = ''
}

watch(isSalaryFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    salarySubmitKey.value = ''
  }
})

const handleSalaryConflict = async latest => {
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
    salaryBeingEdited.value = latest
    salaryFormModel.value = salarySnapshotOf(latest)
    salaryOriginal.value = salarySnapshotOf(latest)
    salaryVersion.value = latest.version
    salarySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveSalary = async () => {
  if (isSavingSalary.value)
    return

  if (salaryBeingEdited.value && !isSalaryDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await salaryFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingSalary.value = true
  try {
    const headers = { 'Idempotency-Key': salarySubmitKey.value }

    if (salaryBeingEdited.value) {
      const { salary: saved } = await $api(`/salaries/${salaryBeingEdited.value.salaryMasterID}`, {
        method: 'PUT',
        body: { ...salaryFormModel.value, version: salaryVersion.value },
        headers,
      })

      salaryFormModel.value = salarySnapshotOf(saved)
      salaryOriginal.value = salarySnapshotOf(saved)
      salaryVersion.value = saved.version
      fireSuccessAlert('Salary updated successfully.')
    }
    else {
      await $api('/salaries', { method: 'POST', body: salaryFormModel.value, headers })
      fireSuccessAlert('New salary added successfully.')
    }

    closeSalaryForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleSalaryConflict(responseData?.salary)

      return
    }

    fireErrorAlert(responseData?.errors?.basicSalAmt?.[0] || responseData?.errors?.gradeID?.[0] || responseData?.errors?.DA?.[0] || responseData?.errors?.CONV?.[0] || responseData?.message || 'Unable to save salary.')
  }
  finally {
    isSavingSalary.value = false
  }
}

const deleteSalary = async salary => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete salary for grade "${gradeTitleById(salary.gradeID)}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/salaries/${salary.salaryMasterID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete salary.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Salary Master"
        subject="masters-salarymaster"
        search-placeholder="Search Grade"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-salarymaster')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddSalaryForm"
              >
                Add Salary
              </VBtn>
            </template>
            <span>Add Salary</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-salarymaster')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditSalaryForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-salarymaster')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteSalary(row)"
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

    <!-- Add / Edit Salary -->
    <VDialog
      v-model="isSalaryFormDialogVisible"
      max-width="620"
      :persistent="isSalaryDirty"
    >
      <VCard class="salary-form-card">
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
            {{ salaryBeingEdited ? 'Edit Salary' : 'Add Salary' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ salaryBeingEdited ? 'Update the salary details for this grade.' : 'Fill in the details to add a new salary record.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeSalaryForm">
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
            ref="salaryFormRef"
            @submit.prevent="saveSalary"
          >
            <AppSelect
              v-model="salaryFormModel.gradeID"
              :error-messages="precogErrors.gradeID"
              :items="gradeOptions"
              label="Grade"
              placeholder="Select a Grade"
              :rules="[requiredValidator]"
              clearable
              density="comfortable"
              @update:model-value="validatePrecog('gradeID')"
              @blur="validatePrecog('gradeID', { immediate: true })"
            />

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model.number="salaryFormModel.basicSalAmt"
                :error-messages="precogErrors.basicSalAmt"
                label="Basic Salary Amount"
                type="number"
                min="0"
                step="0.01"
                placeholder="e.g. 6000"
                density="comfortable"
                class="flex-grow-1"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('basicSalAmt')"
                @blur="validatePrecog('basicSalAmt', { immediate: true })"
              />

              <VTextField
                v-model.number="salaryFormModel.DA"
                :error-messages="precogErrors.DA"
                label="DA"
                type="number"
                min="0"
                step="0.01"
                placeholder="e.g. 2000"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('DA')"
                @blur="validatePrecog('DA', { immediate: true })"
              />
            </div>

            <VTextField
              v-model.number="salaryFormModel.CONV"
              :error-messages="precogErrors.CONV"
              label="CONV"
              type="number"
              min="0"
              step="0.01"
              placeholder="e.g. 0"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('CONV')"
              @blur="validatePrecog('CONV', { immediate: true })"
            />

            <div class="d-flex flex-wrap gap-8 mt-4">
              <div class="d-flex align-center justify-space-between flex-grow-1">
                <div class="text-sm font-weight-medium">
                  PF
                </div>
                <VSwitch
                  v-model="salaryFormModel.PF"
                  :error-messages="precogErrors.PF"
                  :true-value="1"
                  :false-value="0"
                  density="compact"
                  color="success"
                  @update:model-value="validatePrecog('PF')"
                  @blur="validatePrecog('PF', { immediate: true })"
                />
              </div>

              <div class="d-flex align-center justify-space-between flex-grow-1">
                <div class="text-sm font-weight-medium">
                  PT
                </div>
                <VSwitch
                  v-model="salaryFormModel.PT"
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

            <div class="d-flex align-center justify-space-between mt-4 pa-3 rounded-lg bg-surface">
              <div class="text-sm font-weight-medium text-disabled">
                Total Salary
              </div>
              <div class="text-h6 font-weight-medium">
                {{ totalSalAmt }}
              </div>
            </div>

            <div class="d-flex align-center justify-space-between mt-4">
              <div class="text-sm font-weight-medium">
                Status : {{ salaryFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="salaryFormModel.status"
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
                @click="closeSalaryForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingSalary"
              >
                {{ salaryBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.salary-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
