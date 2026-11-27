<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-referenceby',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'referenceByID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Reference By', key: 'referenceByName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-referenceby',
  endpoint: '/referencebys',
  primaryKey: 'referenceByID',
  defaultSort: { key: 'referenceByName', order: 'asc' },
  sortColumns: {
    referenceByID: 'referenceByID',
    referenceByName: 'referenceByName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'referenceByID', label: 'ID', type: 'text', opParam: 'referenceByIDOp' },
    { key: 'referenceByName', label: 'Reference By', type: 'text', opParam: 'referenceByNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Reference By',
  reportTitle: 'Reference By Master Report',
  selectedReportTitle: 'Reference By Master - Selected Records Report',
  bulkDeleteNoun: 'reference by',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isReferenceByFormDialogVisible = ref(false)
const isSavingReferenceBy = ref(false)
const referenceByBeingEdited = ref(null)
const referenceByFormModel = ref({ referenceByName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (referenceByBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (referenceByBeingEdited.value ? `/referencebys/${referenceByBeingEdited.value.referenceByID}` : '/referencebys')),
  data: referenceByFormModel,
  payload: () => (referenceByBeingEdited.value ? { ...referenceByFormModel.value, version: referenceByVersion.value } : referenceByFormModel.value),
  validationTimeout: 500,
})

const referenceByFormRef = ref(null)

const referenceBySubmitKey = ref('')

const referenceByOriginal = ref(null)
const referenceByVersion = ref(null)

const referenceByChangedFields = computed(() => {
  if (!referenceByOriginal.value)
    return []

  return Object.keys(referenceByOriginal.value).filter(key =>
    normalizeForCompare(referenceByFormModel.value[key]) !== normalizeForCompare(referenceByOriginal.value[key]),
  )
})

const isReferenceByDirty = computed(() => referenceByChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableReferenceByFields = ['referenceByName', 'status']

const referenceBySnapshotOf = record => {
  const snapshot = {}

  editableReferenceByFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddReferenceByForm = () => {
  referenceByBeingEdited.value = null
  referenceByFormModel.value = { referenceByName: '', status: 1 }
  referenceByOriginal.value = null
  referenceByVersion.value = null
  referenceBySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isReferenceByFormDialogVisible.value = true
}

const openEditReferenceByForm = async referenceby => {
  try {
    const { referenceby: fresh } = await $api(`/referencebys/${referenceby.referenceByID}`)

    referenceByBeingEdited.value = fresh
    referenceByFormModel.value = referenceBySnapshotOf(fresh)
    referenceByOriginal.value = referenceBySnapshotOf(fresh)
    referenceByVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  referenceBySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isReferenceByFormDialogVisible.value = true
}

const closeReferenceByForm = async () => {
  if (isReferenceByDirty.value) {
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

  isReferenceByFormDialogVisible.value = false
  referenceBySubmitKey.value = ''
}

watch(isReferenceByFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    referenceBySubmitKey.value = ''
  }
})

const handleReferenceByConflict = async latest => {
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
    referenceByBeingEdited.value = latest
    referenceByFormModel.value = referenceBySnapshotOf(latest)
    referenceByOriginal.value = referenceBySnapshotOf(latest)
    referenceByVersion.value = latest.version
    referenceBySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveReferenceBy = async () => {
  if (isSavingReferenceBy.value)
    return

  if (referenceByBeingEdited.value && !isReferenceByDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await referenceByFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingReferenceBy.value = true
  try {
    const headers = { 'Idempotency-Key': referenceBySubmitKey.value }

    if (referenceByBeingEdited.value) {
      const { referenceby: saved } = await $api(`/referencebys/${referenceByBeingEdited.value.referenceByID}`, {
        method: 'PUT',
        body: { ...referenceByFormModel.value, version: referenceByVersion.value },
        headers,
      })

      referenceByFormModel.value = referenceBySnapshotOf(saved)
      referenceByOriginal.value = referenceBySnapshotOf(saved)
      referenceByVersion.value = saved.version
      fireSuccessAlert('Reference by updated successfully.')
    }
    else {
      await $api('/referencebys', { method: 'POST', body: referenceByFormModel.value, headers })
      fireSuccessAlert('New reference by added successfully.')
    }

    closeReferenceByForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleReferenceByConflict(responseData?.referenceby)

      return
    }

    fireErrorAlert(responseData?.errors?.referenceByName?.[0] || responseData?.message || 'Unable to save reference by.')
  }
  finally {
    isSavingReferenceBy.value = false
  }
}

const deleteReferenceBy = async referenceby => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete reference "${referenceby.referenceByName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/referencebys/${referenceby.referenceByID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete reference by.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Reference By Master"
        subject="masters-referenceby"
        search-placeholder="Search Reference By"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-referenceby')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddReferenceByForm"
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
              v-if="$can('update', 'masters-referenceby')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditReferenceByForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-referenceby')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteReferenceBy(row)"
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

    <!-- Add / Edit Reference By -->
    <VDialog
      v-model="isReferenceByFormDialogVisible"
      max-width="480"
      :persistent="isReferenceByDirty"
    >
      <VCard class="referenceby-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-user-plus"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ referenceByBeingEdited ? 'Edit Reference By' : 'Add Reference By' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ referenceByBeingEdited ? 'Update the details of this reference.' : 'Fill in the details to add a new reference.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeReferenceByForm">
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
            ref="referenceByFormRef"
            @submit.prevent="saveReferenceBy"
          >
            <VTextField
              v-model="referenceByFormModel.referenceByName"
              :error-messages="precogErrors.referenceByName"
              label="Reference By Name"
              placeholder="e.g. Walk In"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('referenceByName')"
              @blur="validatePrecog('referenceByName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ referenceByFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="referenceByFormModel.status"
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
                @click="closeReferenceByForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingReferenceBy"
              >
                {{ referenceByBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.referenceby-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>