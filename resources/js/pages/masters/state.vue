<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-state',
  },
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'stateID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'State Name', key: 'stateName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-state',
  endpoint: '/states',
  primaryKey: 'stateID',
  defaultSort: { key: 'stateName', order: 'asc' },
  sortColumns: {
    stateID: 'stateID',
    stateName: 'stateName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'stateID', label: 'ID', type: 'text', opParam: 'stateIDOp' },
    { key: 'stateName', label: 'State', type: 'text', opParam: 'stateNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search State',
  reportTitle: 'State Master Report',
  selectedReportTitle: 'State Master - Selected Records Report',
  bulkDeleteNoun: 'state',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isStateFormDialogVisible = ref(false)
const isSavingState = ref(false)
const stateBeingEdited = ref(null)
const stateFormModel = ref({ stateName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (stateBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (stateBeingEdited.value ? `/states/${stateBeingEdited.value.stateID}` : '/states')),
  data: stateFormModel,
  payload: () => (stateBeingEdited.value ? { ...stateFormModel.value, version: stateVersion.value } : stateFormModel.value),
  validationTimeout: 500,
})

const stateFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const stateSubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const stateOriginal = ref(null)
const stateVersion = ref(null)

const stateChangedFields = computed(() => {
  if (!stateOriginal.value)
    return []

  return Object.keys(stateOriginal.value).filter(key =>
    normalizeForCompare(stateFormModel.value[key]) !== normalizeForCompare(stateOriginal.value[key]),
  )
})

const isStateDirty = computed(() => stateChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a state record - mirrored on the backend
const editableStateFields = ['stateName', 'status']

const stateSnapshotOf = record => {
  const snapshot = {}

  editableStateFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddStateForm = () => {
  stateBeingEdited.value = null
  stateFormModel.value = { stateName: '', status: 1 }
  stateOriginal.value = null
  stateVersion.value = null
  stateSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isStateFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditStateForm = async state => {
  try {
    const { state: fresh } = await $api(`/states/${state.stateID}`)

    stateBeingEdited.value = fresh
    stateFormModel.value = stateSnapshotOf(fresh)
    stateOriginal.value = stateSnapshotOf(fresh)
    stateVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  stateSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isStateFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeStateForm = async () => {
  if (isStateDirty.value) {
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

  isStateFormDialogVisible.value = false
  stateSubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isStateFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    stateSubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server state,
// otherwise keep the user's local edits untouched.
const handleStateConflict = async latest => {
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
    stateBeingEdited.value = latest
    stateFormModel.value = stateSnapshotOf(latest)
    stateOriginal.value = stateSnapshotOf(latest)
    stateVersion.value = latest.version
    stateSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveState = async () => {
  if (isSavingState.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (stateBeingEdited.value && !isStateDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await stateFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingState.value = true
  try {
    const headers = { 'Idempotency-Key': stateSubmitKey.value }

    if (stateBeingEdited.value) {
      const { state: saved } = await $api(`/states/${stateBeingEdited.value.stateID}`, {
        method: 'PUT',
        body: { ...stateFormModel.value, version: stateVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      stateFormModel.value = stateSnapshotOf(saved)
      stateOriginal.value = stateSnapshotOf(saved)
      stateVersion.value = saved.version
      fireSuccessAlert('State details updated successfully.')
    }
    else {
      await $api('/states', { method: 'POST', body: stateFormModel.value, headers })
      fireSuccessAlert('New state details added successfully.')
    }

    closeStateForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleStateConflict(responseData?.state)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.stateName?.[0] || responseData?.message || 'Unable to save state details.')
  }
  finally {
    isSavingState.value = false
  }
}

const deleteState = async state => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete state "${state.stateName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/states/${state.stateID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete state.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="State Master"
        subject="masters-state"
        search-placeholder="Search State"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-state')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddStateForm"
              >
                Add State
              </VBtn>
            </template>
            <span>Add State</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-state')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditStateForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-state')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteState(row)"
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

    <!-- Add / Edit state -->
    <VDialog
      v-model="isStateFormDialogVisible"
      max-width="480"
      :persistent="isStateDirty"
    >
      <VCard class="state-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-map-pin"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ stateBeingEdited ? 'Edit State' : 'Add State' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ stateBeingEdited ? 'Update the details of this state.' : 'Fill in the details to add a new state.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeStateForm">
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
            ref="stateFormRef"
            @submit.prevent="saveState"
          >
            <VTextField
              v-model="stateFormModel.stateName"
              :error-messages="precogErrors.stateName"
              label="State Name"
              placeholder="e.g. Maharashtra"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('stateName')"
              @blur="validatePrecog('stateName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ stateFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="stateFormModel.status"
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
                @click="closeStateForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingState"
              >
                {{ stateBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.state-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>