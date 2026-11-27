<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-vouchertype',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'voucherTypeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Voucher Type Name', key: 'voucherTypeName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-vouchertype',
  endpoint: '/vouchertypes',
  primaryKey: 'voucherTypeID',
  defaultSort: { key: 'voucherTypeName', order: 'asc' },
  sortColumns: {
    voucherTypeID: 'voucherTypeID',
    voucherTypeName: 'voucherTypeName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'voucherTypeID', label: 'ID', type: 'text', opParam: 'voucherTypeIDOp' },
    { key: 'voucherTypeName', label: 'Voucher Type', type: 'text', opParam: 'voucherTypeNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Voucher Type',
  reportTitle: 'Voucher Type Master Report',
  selectedReportTitle: 'Voucher Type Master - Selected Records Report',
  bulkDeleteNoun: 'voucher type',
})

const { refresh } = table

const isVoucherTypeFormDialogVisible = ref(false)
const isSavingVoucherType = ref(false)
const vouchertypeBeingEdited = ref(null)
const vouchertypeFormModel = ref({ voucherTypeName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (vouchertypeBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (vouchertypeBeingEdited.value ? `/vouchertypes/${vouchertypeBeingEdited.value.voucherTypeID}` : '/vouchertypes')),
  data: vouchertypeFormModel,
  payload: () => (vouchertypeBeingEdited.value ? { ...vouchertypeFormModel.value, version: vouchertypeVersion.value } : vouchertypeFormModel.value),
  validationTimeout: 500,
})

const vouchertypeFormRef = ref(null)

const vouchertypeSubmitKey = ref('')

const vouchertypeOriginal = ref(null)
const vouchertypeVersion = ref(null)

const vouchertypeChangedFields = computed(() => {
  if (!vouchertypeOriginal.value)
    return []

  return Object.keys(vouchertypeOriginal.value).filter(key =>
    normalizeForCompare(vouchertypeFormModel.value[key]) !== normalizeForCompare(vouchertypeOriginal.value[key]),
  )
})

const isVoucherTypeDirty = computed(() => vouchertypeChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableVoucherTypeFields = ['voucherTypeName', 'status']

const vouchertypeSnapshotOf = record => {
  const snapshot = {}

  editableVoucherTypeFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddVoucherTypeForm = () => {
  vouchertypeBeingEdited.value = null
  vouchertypeFormModel.value = { voucherTypeName: '', status: 1 }
  vouchertypeOriginal.value = null
  vouchertypeVersion.value = null
  vouchertypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isVoucherTypeFormDialogVisible.value = true
}

const openEditVoucherTypeForm = async vouchertype => {
  try {
    const { vouchertype: fresh } = await $api(`/vouchertypes/${vouchertype.voucherTypeID}`)

    vouchertypeBeingEdited.value = fresh
    vouchertypeFormModel.value = vouchertypeSnapshotOf(fresh)
    vouchertypeOriginal.value = vouchertypeSnapshotOf(fresh)
    vouchertypeVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  vouchertypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isVoucherTypeFormDialogVisible.value = true
}

const closeVoucherTypeForm = async () => {
  if (isVoucherTypeDirty.value) {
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

  isVoucherTypeFormDialogVisible.value = false
  vouchertypeSubmitKey.value = ''
}

watch(isVoucherTypeFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    vouchertypeSubmitKey.value = ''
  }
})

const handleVoucherTypeConflict = async latest => {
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
    vouchertypeBeingEdited.value = latest
    vouchertypeFormModel.value = vouchertypeSnapshotOf(latest)
    vouchertypeOriginal.value = vouchertypeSnapshotOf(latest)
    vouchertypeVersion.value = latest.version
    vouchertypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveVoucherType = async () => {
  if (isSavingVoucherType.value)
    return

  if (vouchertypeBeingEdited.value && !isVoucherTypeDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await vouchertypeFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingVoucherType.value = true
  try {
    const headers = { 'Idempotency-Key': vouchertypeSubmitKey.value }

    if (vouchertypeBeingEdited.value) {
      const { vouchertype: saved } = await $api(`/vouchertypes/${vouchertypeBeingEdited.value.voucherTypeID}`, {
        method: 'PUT',
        body: { ...vouchertypeFormModel.value, version: vouchertypeVersion.value },
        headers,
      })

      vouchertypeFormModel.value = vouchertypeSnapshotOf(saved)
      vouchertypeOriginal.value = vouchertypeSnapshotOf(saved)
      vouchertypeVersion.value = saved.version
      fireSuccessAlert('Voucher type updated successfully.')
    }
    else {
      await $api('/vouchertypes', { method: 'POST', body: vouchertypeFormModel.value, headers })
      fireSuccessAlert('New voucher type added successfully.')
    }

    closeVoucherTypeForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleVoucherTypeConflict(responseData?.vouchertype)

      return
    }

    fireErrorAlert(responseData?.errors?.voucherTypeName?.[0] || responseData?.message || 'Unable to save voucher type.')
  }
  finally {
    isSavingVoucherType.value = false
  }
}

const deleteVoucherType = async vouchertype => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete voucher type "${vouchertype.voucherTypeName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/vouchertypes/${vouchertype.voucherTypeID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete voucher type.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Voucher Type Master"
        subject="masters-vouchertype"
        search-placeholder="Search Voucher Type"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-vouchertype')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddVoucherTypeForm"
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
              v-if="$can('update', 'masters-vouchertype')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditVoucherTypeForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-vouchertype')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteVoucherType(row)"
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

    <VDialog
      v-model="isVoucherTypeFormDialogVisible"
      max-width="480"
      :persistent="isVoucherTypeDirty"
    >
      <VCard class="vouchertype-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-file-invoice"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ vouchertypeBeingEdited ? 'Edit Voucher Type' : 'Add Voucher Type' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ vouchertypeBeingEdited ? 'Update the details of this voucher type.' : 'Fill in the details to add a new voucher type.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeVoucherTypeForm">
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
            ref="vouchertypeFormRef"
            @submit.prevent="saveVoucherType"
          >
            <VTextField
              v-model="vouchertypeFormModel.voucherTypeName"
              :error-messages="precogErrors.voucherTypeName"
              label="Voucher Type Name"
              placeholder="e.g. Journal"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('voucherTypeName')"
              @blur="validatePrecog('voucherTypeName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ vouchertypeFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="vouchertypeFormModel.status"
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
                @click="closeVoucherTypeForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingVoucherType"
              >
                {{ vouchertypeBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.vouchertype-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>