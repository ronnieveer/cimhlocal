<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-patientexpenses',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'patientExpensesID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Expenses Name', key: 'expensesName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-patientexpenses',
  endpoint: '/patientexpenses',
  primaryKey: 'patientExpensesID',
  defaultSort: { key: 'expensesName', order: 'asc' },
  sortColumns: {
    patientExpensesID: 'patientExpensesID',
    expensesName: 'expensesName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'patientExpensesID', label: 'ID', type: 'text', opParam: 'patientExpensesIDOp' },
    { key: 'expensesName', label: 'Expenses', type: 'text', opParam: 'expensesNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Expense',
  reportTitle: 'Patient Expenses Master Report',
  selectedReportTitle: 'Patient Expenses Master - Selected Records Report',
  bulkDeleteNoun: 'patient expenses',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isPatientExpenseFormDialogVisible = ref(false)
const isSavingPatientExpense = ref(false)
const patientExpenseBeingEdited = ref(null)
const patientExpenseFormModel = ref({ expensesName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (patientExpenseBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (patientExpenseBeingEdited.value ? `/patientexpenses/${patientExpenseBeingEdited.value.patientExpensesID}` : '/patientexpenses')),
  data: patientExpenseFormModel,
  payload: () => (patientExpenseBeingEdited.value ? { ...patientExpenseFormModel.value, version: patientExpenseVersion.value } : patientExpenseFormModel.value),
  validationTimeout: 500,
})

const patientExpenseFormRef = ref(null)

const patientExpenseSubmitKey = ref('')

const patientExpenseOriginal = ref(null)
const patientExpenseVersion = ref(null)

const patientExpenseChangedFields = computed(() => {
  if (!patientExpenseOriginal.value)
    return []

  return Object.keys(patientExpenseOriginal.value).filter(key =>
    normalizeForCompare(patientExpenseFormModel.value[key]) !== normalizeForCompare(patientExpenseOriginal.value[key]),
  )
})

const isPatientExpenseDirty = computed(() => patientExpenseChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editablePatientExpenseFields = ['expensesName', 'status']

const patientExpenseSnapshotOf = record => {
  const snapshot = {}

  editablePatientExpenseFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddPatientExpenseForm = () => {
  patientExpenseBeingEdited.value = null
  patientExpenseFormModel.value = { expensesName: '', status: 1 }
  patientExpenseOriginal.value = null
  patientExpenseVersion.value = null
  patientExpenseSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isPatientExpenseFormDialogVisible.value = true
}

const openEditPatientExpenseForm = async patientexpense => {
  try {
    const { patientexpense: fresh } = await $api(`/patientexpenses/${patientexpense.patientExpensesID}`)

    patientExpenseBeingEdited.value = fresh
    patientExpenseFormModel.value = patientExpenseSnapshotOf(fresh)
    patientExpenseOriginal.value = patientExpenseSnapshotOf(fresh)
    patientExpenseVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  patientExpenseSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isPatientExpenseFormDialogVisible.value = true
}

const closePatientExpenseForm = async () => {
  if (isPatientExpenseDirty.value) {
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

  isPatientExpenseFormDialogVisible.value = false
  patientExpenseSubmitKey.value = ''
}

watch(isPatientExpenseFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    patientExpenseSubmitKey.value = ''
  }
})

const handlePatientExpenseConflict = async latest => {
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
    patientExpenseBeingEdited.value = latest
    patientExpenseFormModel.value = patientExpenseSnapshotOf(latest)
    patientExpenseOriginal.value = patientExpenseSnapshotOf(latest)
    patientExpenseVersion.value = latest.version
    patientExpenseSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const savePatientExpense = async () => {
  if (isSavingPatientExpense.value)
    return

  if (patientExpenseBeingEdited.value && !isPatientExpenseDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await patientExpenseFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingPatientExpense.value = true
  try {
    const headers = { 'Idempotency-Key': patientExpenseSubmitKey.value }

    if (patientExpenseBeingEdited.value) {
      const { patientexpense: saved } = await $api(`/patientexpenses/${patientExpenseBeingEdited.value.patientExpensesID}`, {
        method: 'PUT',
        body: { ...patientExpenseFormModel.value, version: patientExpenseVersion.value },
        headers,
      })

      patientExpenseFormModel.value = patientExpenseSnapshotOf(saved)
      patientExpenseOriginal.value = patientExpenseSnapshotOf(saved)
      patientExpenseVersion.value = saved.version
      fireSuccessAlert('Patient expense updated successfully.')
    }
    else {
      await $api('/patientexpenses', { method: 'POST', body: patientExpenseFormModel.value, headers })
      fireSuccessAlert('New patient expense added successfully.')
    }

    closePatientExpenseForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handlePatientExpenseConflict(responseData?.patientexpense)

      return
    }

    fireErrorAlert(responseData?.errors?.expensesName?.[0] || responseData?.message || 'Unable to save patient expense.')
  }
  finally {
    isSavingPatientExpense.value = false
  }
}

const deletePatientExpense = async patientexpense => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete patient expense "${patientexpense.expensesName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/patientexpenses/${patientexpense.patientExpensesID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete patient expense.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Patient Expenses Master"
        subject="masters-patientexpenses"
        search-placeholder="Search Expense"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-patientexpenses')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddPatientExpenseForm"
              >
                Add
              </VBtn>
            </template>
            <span>Add</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-patientexpenses')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditPatientExpenseForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-patientexpenses')"
              title="Delete Row"
              color="#FF4C51"
              @click="deletePatientExpense(row)"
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

    <!-- Add / Edit Patient Expense -->
    <VDialog
      v-model="isPatientExpenseFormDialogVisible"
      max-width="480"
      :persistent="isPatientExpenseDirty"
    >
      <VCard class="patientexpense-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-coins"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ patientExpenseBeingEdited ? 'Edit Patient Expense' : 'Add Patient Expense' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ patientExpenseBeingEdited ? 'Update the details of this patient expense.' : 'Fill in the details to add a new patient expense.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closePatientExpenseForm">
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
            ref="patientExpenseFormRef"
            @submit.prevent="savePatientExpense"
          >
            <VTextField
              v-model="patientExpenseFormModel.expensesName"
              :error-messages="precogErrors.expensesName"
              label="Expenses Name"
              placeholder="e.g. Psychiatric Treatment"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('expensesName')"
              @blur="validatePrecog('expensesName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ patientExpenseFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="patientExpenseFormModel.status"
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
                @click="closePatientExpenseForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingPatientExpense"
              >
                {{ patientExpenseBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.patientexpense-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>