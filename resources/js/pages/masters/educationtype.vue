<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-educationtype',
  },
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'educationTypeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Education Type Name', key: 'educationTypeName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-educationtype',
  endpoint: '/educationtypes',
  primaryKey: 'educationTypeID',
  defaultSort: { key: 'educationTypeName', order: 'asc' },
  sortColumns: {
    educationTypeID: 'educationTypeID',
    educationTypeName: 'educationTypeName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'educationTypeID', label: 'ID', type: 'text', opParam: 'educationTypeIDOp' },
    { key: 'educationTypeName', label: 'Education Type', type: 'text', opParam: 'educationTypeNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Education Type',
  reportTitle: 'Education Type Master Report',
  selectedReportTitle: 'Education Type Master - Selected Records Report',
  bulkDeleteNoun: 'education type',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isRelationFormDialogVisible = ref(false)
const isSavingRelation = ref(false)
const relationBeingEdited = ref(null)
const relationFormModel = ref({ educationTypeName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (relationBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (relationBeingEdited.value ? `/educationtypes/${relationBeingEdited.value.educationTypeID}` : '/educationtypes')),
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

// What can actually be edited on a educationType record - mirrored on the backend
const editableRelationFields = ['educationTypeName', 'status']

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
  relationFormModel.value = { educationTypeName: '', status: 1 }
  relationOriginal.value = null
  relationVersion.value = null
  relationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isRelationFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditRelationForm = async educationType => {
  try {
    const { educationType: fresh } = await $api(`/educationtypes/${educationType.educationTypeID}`)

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
      const { educationType: saved } = await $api(`/educationtypes/${relationBeingEdited.value.educationTypeID}`, {
        method: 'PUT',
        body: { ...relationFormModel.value, version: relationVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      relationFormModel.value = relationSnapshotOf(saved)
      relationOriginal.value = relationSnapshotOf(saved)
      relationVersion.value = saved.version
      fireSuccessAlert('Education Type details updated successfully.')
    }
    else {
      await $api('/educationtypes', { method: 'POST', body: relationFormModel.value, headers })
      fireSuccessAlert('New educationType details added successfully.')
    }

    closeRelationForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleRelationConflict(responseData?.educationType)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.educationTypeName?.[0] || responseData?.message || 'Unable to save educationType details.')
  }
  finally {
    isSavingRelation.value = false
  }
}

const deleteRelation = async educationType => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete educationType "${educationType.educationTypeName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/educationtypes/${educationType.educationTypeID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete educationType.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Education Type Master"
        subject="masters-educationtype"
        search-placeholder="Search Education Type"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-educationtype')"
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
              v-if="$can('update', 'masters-educationtype')"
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
              v-if="$can('delete', 'masters-educationtype')"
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

    <!-- Add / Edit educationType -->
    <VDialog
      v-model="isRelationFormDialogVisible"
      max-width="480"
      :persistent="isRelationDirty"
    >
      <VCard class="educationType-form-card">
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
            {{ relationBeingEdited ? 'Edit Education Type' : 'Add Education Type' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ relationBeingEdited ? 'Update the details of this educationType.' : 'Fill in the details to add a new educationType.' }}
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
              v-model="relationFormModel.educationTypeName"
              :error-messages="precogErrors.educationTypeName"
              label="Education Type Name"
              placeholder="e.g. Father"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('educationTypeName')"
              @blur="validatePrecog('educationTypeName', { immediate: true })"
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
.educationType-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>