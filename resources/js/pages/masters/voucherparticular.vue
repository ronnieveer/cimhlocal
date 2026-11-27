<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-voucherparticular',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'voucherParticularID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Voucher Particular', key: 'voucherParticularName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-voucherparticular',
  endpoint: '/voucherparticulars',
  primaryKey: 'voucherParticularID',
  defaultSort: { key: 'voucherParticularName', order: 'asc' },
  sortColumns: {
    voucherParticularID: 'voucherParticularID',
    voucherParticularName: 'voucherParticularName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'voucherParticularID', label: 'ID', type: 'text', opParam: 'voucherParticularIDOp' },
    { key: 'voucherParticularName', label: 'Voucher Particular', type: 'text', opParam: 'voucherParticularNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Voucher Particular',
  reportTitle: 'Voucher Particular Master Report',
  selectedReportTitle: 'Voucher Particular Master - Selected Records Report',
  bulkDeleteNoun: 'voucher particular',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isFormDialogVisible = ref(false)
const isSavingForm = ref(false)
const recordBeingEdited = ref(null)
const formModel = ref({ voucherParticularName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/voucherparticulars/${recordBeingEdited.value.voucherParticularID}` : '/voucherparticulars')),
  data: formModel,
  payload: () => (recordBeingEdited.value ? { ...formModel.value, version: recordVersion.value } : formModel.value),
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

const originalSnapshot = ref(null)
const recordVersion = ref(null)

const changedFields = computed(() => {
  if (!originalSnapshot.value)
    return []

  return Object.keys(originalSnapshot.value).filter(key =>
    normalizeForCompare(formModel.value[key]) !== normalizeForCompare(originalSnapshot.value[key]),
  )
})

const isFormDirty = computed(() => changedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableFields = ['voucherParticularName', 'status']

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
  formModel.value = { voucherParticularName: '', status: 1 }
  originalSnapshot.value = null
  recordVersion.value = null
  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isFormDialogVisible.value = true
}

const openEditForm = async record => {
  try {
    const { voucherparticular: fresh } = await $api(`/voucherparticulars/${record.voucherParticularID}`)

    recordBeingEdited.value = fresh
    formModel.value = snapshotOf(fresh)
    originalSnapshot.value = snapshotOf(fresh)
    recordVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isFormDialogVisible.value = true
}

const closeForm = async () => {
  if (isFormDirty.value) {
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
    originalSnapshot.value = snapshotOf(latest)
    recordVersion.value = latest.version
    submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveForm = async () => {
  if (isSavingForm.value)
    return

  if (recordBeingEdited.value && !isFormDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await formRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingForm.value = true
  try {
    const headers = { 'Idempotency-Key': submitKey.value }

    if (recordBeingEdited.value) {
      const { voucherparticular: saved } = await $api(`/voucherparticulars/${recordBeingEdited.value.voucherParticularID}`, {
        method: 'PUT',
        body: { ...formModel.value, version: recordVersion.value },
        headers,
      })

      formModel.value = snapshotOf(saved)
      originalSnapshot.value = snapshotOf(saved)
      recordVersion.value = saved.version
      fireSuccessAlert('Voucher particular updated successfully.')
    }
    else {
      await $api('/voucherparticulars', { method: 'POST', body: formModel.value, headers })
      fireSuccessAlert('New voucher particular added successfully.')
    }

    closeForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleConflict(responseData?.voucherparticular)

      return
    }

    fireErrorAlert(responseData?.errors?.voucherParticularName?.[0] || responseData?.message || 'Unable to save voucher particular.')
  }
  finally {
    isSavingForm.value = false
  }
}

const deleteRecord = async record => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete voucher particular "${record.voucherParticularName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/voucherparticulars/${record.voucherParticularID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete voucher particular.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Voucher Particular Master"
        subject="masters-voucherparticular"
        search-placeholder="Search Voucher Particular"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-voucherparticular')"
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
                Add
              </VBtn>
            </template>
            <span>Add</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-voucherparticular')"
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
              v-if="$can('delete', 'masters-voucherparticular')"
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
        </template>
      </CimhDataTable>
    </VCol>

    <!-- Add / Edit Voucher Particular -->
    <VDialog
      v-model="isFormDialogVisible"
      max-width="480"
      :persistent="isFormDirty"
    >
      <VCard class="form-card">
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
            {{ recordBeingEdited ? 'Edit Voucher Particular' : 'Add Voucher Particular' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ recordBeingEdited ? 'Update the details of this voucher particular.' : 'Fill in the details to add a new voucher particular.' }}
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
            @submit.prevent="saveForm"
          >
            <VTextField
              v-model="formModel.voucherParticularName"
              :error-messages="precogErrors.voucherParticularName"
              label="Voucher Particular Name"
              placeholder="e.g. Lab Charges"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('voucherParticularName')"
              @blur="validatePrecog('voucherParticularName', { immediate: true })"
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
                :loading="isSavingForm"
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
.form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
