<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-receiptpaymentmode',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'paymentModeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Payment Mode', key: 'paymentModeName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-receiptpaymentmode',
  endpoint: '/receipt-payment-modes',
  primaryKey: 'paymentModeID',
  defaultSort: { key: 'paymentModeName', order: 'asc' },
  sortColumns: {
    paymentModeID: 'paymentModeID',
    paymentModeName: 'paymentModeName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'paymentModeID', label: 'ID', type: 'text', opParam: 'paymentModeIDOp' },
    { key: 'paymentModeName', label: 'Payment Mode', type: 'text', opParam: 'paymentModeNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Payment Mode',
  reportTitle: 'Receipt Payment Mode Master Report',
  selectedReportTitle: 'Receipt Payment Mode Master - Selected Records Report',
  bulkDeleteNoun: 'payment mode',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const formModel = ref({ paymentModeName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/receipt-payment-modes/${recordBeingEdited.value.paymentModeID}` : '/receipt-payment-modes')),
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
  formModel.value = { paymentModeName: '', status: 1 }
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
    const { mode } = await $api(`/receipt-payment-modes/${row.paymentModeID}`)

    recordBeingEdited.value = mode
    formModel.value = { paymentModeName: mode.paymentModeName, status: mode.status }
    original.value = { paymentModeName: mode.paymentModeName, status: mode.status }
    version.value = mode.version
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
      await $api(`/receipt-payment-modes/${recordBeingEdited.value.paymentModeID}`, { method: 'PUT', body })
      fireSuccessAlert('Payment mode updated successfully.')
    } else {
      await $api('/receipt-payment-modes', { method: 'POST', body })
      fireSuccessAlert('Payment mode saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save payment mode.')
  } finally {
    isSaving.value = false
  }
}

const deleteMode = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete payment mode "${row.paymentModeName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/receipt-payment-modes/${row.paymentModeID}`, { method: 'DELETE' })
    fireSuccessAlert('Payment mode deleted.')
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
      :title="recordBeingEdited ? 'Edit Payment Mode' : 'Add Payment Mode'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Receipt Payment Mode Master"
          subject="masters-receiptpaymentmode"
          search-placeholder="Search Payment Mode"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'masters-receiptpaymentmode')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Payment Mode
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
                v-if="$can('update', 'masters-receiptpaymentmode')"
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
                v-if="$can('delete', 'masters-receiptpaymentmode')"
                title="Delete"
                color="#FF4C51"
                @click="deleteMode(row)"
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
                  icon="tabler-credit-card"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Payment Mode' : 'Add Payment Mode' }}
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
                v-model="formModel.paymentModeName"
                :error-messages="precogErrors.paymentModeName"
                label="Payment Mode Name"
                density="comfortable"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('paymentModeName')"
                @blur="validatePrecog('paymentModeName', { immediate: true })"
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
