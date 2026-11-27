<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-patientreceiptamountbifurcationtype',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'receiptTypeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Receipt Type', key: 'receiptTypeName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-patientreceiptamountbifurcationtype',
  endpoint: '/patient-receipt-amount-bifurcation-types',
  primaryKey: 'receiptTypeID',
  defaultSort: { key: 'receiptTypeName', order: 'asc' },
  sortColumns: {
    receiptTypeID: 'receiptTypeID',
    receiptTypeName: 'receiptTypeName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'receiptTypeID', label: 'ID', type: 'text', opParam: 'receiptTypeIDOp' },
    { key: 'receiptTypeName', label: 'Receipt Type', type: 'text', opParam: 'receiptTypeNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Receipt Type',
  reportTitle: 'Patient Receipt Amount Bifurcation Type Master Report',
  selectedReportTitle: 'Patient Receipt Amount Bifurcation Type Master - Selected Records Report',
  bulkDeleteNoun: 'receipt type',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const formModel = ref({ receiptTypeName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/patient-receipt-amount-bifurcation-types/${recordBeingEdited.value.receiptTypeID}` : '/patient-receipt-amount-bifurcation-types')),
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

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const resetForm = () => {
  formModel.value = { receiptTypeName: '', status: 1 }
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
    const { type } = await $api(`/patient-receipt-amount-bifurcation-types/${row.receiptTypeID}`)

    recordBeingEdited.value = type
    formModel.value = { receiptTypeName: type.receiptTypeName, status: type.status }
    original.value = { receiptTypeName: type.receiptTypeName, status: type.status }
    version.value = type.version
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
      await $api(`/patient-receipt-amount-bifurcation-types/${recordBeingEdited.value.receiptTypeID}`, { method: 'PUT', body })
      fireSuccessAlert('Receipt type updated successfully.')
    } else {
      await $api('/patient-receipt-amount-bifurcation-types', { method: 'POST', body })
      fireSuccessAlert('Receipt type saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save receipt type.')
  } finally {
    isSaving.value = false
  }
}

const deleteType = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete receipt type "${row.receiptTypeName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/patient-receipt-amount-bifurcation-types/${row.receiptTypeID}`, { method: 'DELETE' })
    fireSuccessAlert('Receipt type deleted.')
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete.')
  }
}
</script>

<template>
  <div>
    <PageTitle
      v-if="viewMode === 'form'"
      :title="recordBeingEdited ? 'Edit Patient Receipt Amount Bifurcation Type' : 'Add Patient Receipt Amount Bifurcation Type'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Patient Receipt Amount Bifurcation Type Master"
          subject="masters-patientreceiptamountbifurcationtype"
          search-placeholder="Search Receipt Type"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'masters-patientreceiptamountbifurcationtype')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Receipt Type
            </VBtn>
          </template>
          <template #cell-status="{ row }">
            <VChip
              :color="row.status === 1 ? 'success' : 'error'"
              size="small"
              label
            >
              {{ row.status === 1 ? 'Active' : 'Inactive' }}
            </VChip>
          </template>
          <template #cell-actions="{ row }">
            <div class="d-flex align-center gap-x-1">
              <IconBtn
                v-if="$can('update', 'masters-patientreceiptamountbifurcationtype')"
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
                v-if="$can('delete', 'masters-patientreceiptamountbifurcationtype')"
                title="Delete"
                color="#FF4C51"
                @click="deleteType(row)"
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
        md="6"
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
                  icon="tabler-receipt"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Patient Receipt Amount Bifurcation Type' : 'Add Patient Receipt Amount Bifurcation Type' }}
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
              <VTextField
                v-model="formModel.receiptTypeName"
                :error-messages="precogErrors.receiptTypeName"
                label="Receipt Type Name"
                density="comfortable"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('receiptTypeName')"
                @blur="validatePrecog('receiptTypeName', { immediate: true })"
              />
              <div class="d-flex align-center gap-2 mt-6">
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
      </VCol>
    </VRow>
  </div>
</template>

<style scoped>
.agency-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>
