<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-medicinecategory',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'medicineCategoryID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Medicine Category', key: 'medicineCategoryName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-medicinecategory',
  endpoint: '/medicinecategories',
  primaryKey: 'medicineCategoryID',
  defaultSort: { key: 'medicineCategoryName', order: 'asc' },
  sortColumns: {
    medicineCategoryID: 'medicineCategoryID',
    medicineCategoryName: 'medicineCategoryName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'medicineCategoryID', label: 'ID', type: 'text', opParam: 'medicineCategoryIDOp' },
    { key: 'medicineCategoryName', label: 'Medicine Category', type: 'text', opParam: 'medicineCategoryNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Medicine Category',
  reportTitle: 'Medicine Category Master Report',
  selectedReportTitle: 'Medicine Category Master - Selected Records Report',
  bulkDeleteNoun: 'medicine category',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isFormDialogVisible = ref(false)
const isSavingForm = ref(false)
const recordBeingEdited = ref(null)
const formModel = ref({ medicineCategoryName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/medicinecategories/${recordBeingEdited.value.medicineCategoryID}` : '/medicinecategories')),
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

const editableFields = ['medicineCategoryName', 'status']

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
  formModel.value = { medicineCategoryName: '', status: 1 }
  originalSnapshot.value = null
  recordVersion.value = null
  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isFormDialogVisible.value = true
}

const openEditForm = async record => {
  try {
    const { medicinecategory: fresh } = await $api(`/medicinecategories/${record.medicineCategoryID}`)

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
      const { medicinecategory: saved } = await $api(`/medicinecategories/${recordBeingEdited.value.medicineCategoryID}`, {
        method: 'PUT',
        body: { ...formModel.value, version: recordVersion.value },
        headers,
      })

      formModel.value = snapshotOf(saved)
      originalSnapshot.value = snapshotOf(saved)
      recordVersion.value = saved.version
      fireSuccessAlert('Medicine category updated successfully.')
    }
    else {
      await $api('/medicinecategories', { method: 'POST', body: formModel.value, headers })
      fireSuccessAlert('New medicine category added successfully.')
    }

    closeForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleConflict(responseData?.medicinecategory)

      return
    }

    fireErrorAlert(responseData?.errors?.medicineCategoryName?.[0] || responseData?.message || 'Unable to save medicine category.')
  }
  finally {
    isSavingForm.value = false
  }
}

const deleteRecord = async record => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete medicine category "${record.medicineCategoryName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/medicinecategories/${record.medicineCategoryID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete medicine category.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Medicine Category Master"
        subject="masters-medicinecategory"
        search-placeholder="Search Medicine Category"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-medicinecategory')"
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
              v-if="$can('update', 'masters-medicinecategory')"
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
              v-if="$can('delete', 'masters-medicinecategory')"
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

    <!-- Add / Edit Medicine Category -->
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
                icon="tabler-pill"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ recordBeingEdited ? 'Edit Medicine Category' : 'Add Medicine Category' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ recordBeingEdited ? 'Update the details of this medicine category.' : 'Fill in the details to add a new medicine category.' }}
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
              v-model="formModel.medicineCategoryName"
              :error-messages="precogErrors.medicineCategoryName"
              label="Medicine Category Name"
              placeholder="e.g. Antibiotics"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('medicineCategoryName')"
              @blur="validatePrecog('medicineCategoryName', { immediate: true })"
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
