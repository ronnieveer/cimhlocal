<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-bloodgroup',
  },
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'bloodGroupID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Blood Group Name', key: 'bloodGroupName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-bloodgroup',
  endpoint: '/bloodgroups',
  primaryKey: 'bloodGroupID',
  defaultSort: { key: 'bloodGroupName', order: 'asc' },
  sortColumns: {
    bloodGroupID: 'bloodGroupID',
    bloodGroupName: 'bloodGroupName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'bloodGroupID', label: 'ID', type: 'text', opParam: 'bloodGroupIDOp' },
    { key: 'bloodGroupName', label: 'Blood Group', type: 'text', opParam: 'bloodGroupNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Blood Group',
  reportTitle: 'Blood Group Master Report',
  selectedReportTitle: 'Blood Group Master - Selected Records Report',
  bulkDeleteNoun: 'blood group',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isRelationFormDialogVisible = ref(false)
const isSavingRelation = ref(false)
const relationBeingEdited = ref(null)
const relationFormModel = ref({ bloodGroupName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (relationBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (relationBeingEdited.value ? `/bloodgroups/${relationBeingEdited.value.bloodGroupID}` : '/bloodgroups')),
  data: relationFormModel,
  payload: () => (relationBeingEdited.value ? { ...relationFormModel.value, version: relationVersion.value } : relationFormModel.value),
  validationTimeout: 500,
})

const relationFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const relationSubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const relationOriginal = ref(null)
const relationVersion = ref(null)

const relationChangedFields = computed(() => {
  if (!relationOriginal.value)
    return []

  return Object.keys(relationOriginal.value).filter(key =>
    normalizeForCompare(relationFormModel.value[key]) !== normalizeForCompare(relationOriginal.value[key]),
  )
})

const isRelationDirty = computed(() => relationChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a bloodGroup record - mirrored on the backend
const editableRelationFields = ['bloodGroupName', 'status']

const relationSnapshotOf = record => {
  const snapshot = {}

  editableRelationFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddRelationForm = () => {
  relationBeingEdited.value = null
  relationFormModel.value = { bloodGroupName: '', status: 1 }
  relationOriginal.value = null
  relationVersion.value = null
  relationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isRelationFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditRelationForm = async bloodGroup => {
  try {
    const { bloodGroup: fresh } = await $api(`/bloodgroups/${bloodGroup.bloodGroupID}`)

    relationBeingEdited.value = fresh
    relationFormModel.value = relationSnapshotOf(fresh)
    relationOriginal.value = relationSnapshotOf(fresh)
    relationVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  relationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isRelationFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeRelationForm = async () => {
  if (isRelationDirty.value) {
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

  isRelationFormDialogVisible.value = false
  relationSubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isRelationFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    relationSubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server state,
// otherwise keep the user's local edits untouched.
const handleRelationConflict = async latest => {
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
    relationBeingEdited.value = latest
    relationFormModel.value = relationSnapshotOf(latest)
    relationOriginal.value = relationSnapshotOf(latest)
    relationVersion.value = latest.version
    relationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveRelation = async () => {
  if (isSavingRelation.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (relationBeingEdited.value && !isRelationDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await relationFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingRelation.value = true
  try {
    const headers = { 'Idempotency-Key': relationSubmitKey.value }

    if (relationBeingEdited.value) {
      const { bloodGroup: saved } = await $api(`/bloodgroups/${relationBeingEdited.value.bloodGroupID}`, {
        method: 'PUT',
        body: { ...relationFormModel.value, version: relationVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      relationFormModel.value = relationSnapshotOf(saved)
      relationOriginal.value = relationSnapshotOf(saved)
      relationVersion.value = saved.version
      fireSuccessAlert('Blood Group details updated successfully.')
    }
    else {
      await $api('/bloodgroups', { method: 'POST', body: relationFormModel.value, headers })
      fireSuccessAlert('New bloodGroup details added successfully.')
    }

    closeRelationForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleRelationConflict(responseData?.bloodGroup)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.bloodGroupName?.[0] || responseData?.message || 'Unable to save bloodGroup details.')
  }
  finally {
    isSavingRelation.value = false
  }
}

const deleteRelation = async bloodGroup => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete bloodGroup "${bloodGroup.bloodGroupName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/bloodgroups/${bloodGroup.bloodGroupID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete bloodGroup.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Blood Group Master"
        subject="masters-bloodgroup"
        search-placeholder="Search Blood Group"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-bloodgroup')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddRelationForm"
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
              v-if="$can('update', 'masters-bloodgroup')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditRelationForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-bloodgroup')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteRelation(row)"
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

    <!-- Add / Edit bloodGroup -->
    <VDialog
      v-model="isRelationFormDialogVisible"
      max-width="480"
      :persistent="isRelationDirty"
    >
      <VCard class="bloodGroup-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-users-group"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ relationBeingEdited ? 'Edit Blood Group' : 'Add Blood Group' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ relationBeingEdited ? 'Update the details of this bloodGroup.' : 'Fill in the details to add a new bloodGroup.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeRelationForm">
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
            ref="relationFormRef"
            @submit.prevent="saveRelation"
          >
            <VTextField
              v-model="relationFormModel.bloodGroupName"
              :error-messages="precogErrors.bloodGroupName"
              label="Blood Group Name"
              placeholder="e.g. Father"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('bloodGroupName')"
              @blur="validatePrecog('bloodGroupName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ relationFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="relationFormModel.status"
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
                @click="closeRelationForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingRelation"
              >
                {{ relationBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.bloodGroup-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>