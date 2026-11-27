<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-designation',
  },
})

// 👉 Parent-department options for the form dropdown (loaded once - the master is tiny)
const departmentOptions = ref([])

onMounted(async () => {
  try {
    const { data } = await $api('/departments')

    departmentOptions.value = (Array.isArray(data) ? data : [])
      .filter(department => Number(department.status) === 1)
      .map(department => ({ title: department.departmentName, value: department.departmentID }))
  }
  catch {
    departmentOptions.value = []
  }
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const booleanOptions = [
  { title: 'Yes', value: 1 },
  { title: 'No', value: 0 },
]

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'designationID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Designation Name', key: 'designationName' },
  { title: 'Department', key: 'department', sortKey: 'departmentID', width: 150, value: row => row.department?.departmentName ?? '' },
  { title: 'Add CL', key: 'addCLflag', align: 'center', width: 100 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-designation',
  endpoint: '/designations',
  primaryKey: 'designationID',
  defaultSort: { key: 'designationName', order: 'asc' },
  sortColumns: {
    designationID: 'designationID',
    designationName: 'designationName',
    departmentID: 'departmentID',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'designationID', label: 'ID', type: 'text', opParam: 'designationIDOp' },
    { key: 'designationName', label: 'Designation', type: 'text', opParam: 'designationNameOp' },
    { key: 'department', label: 'Department', type: 'select', param: 'departmentID', options: () => departmentOptions.value, accessor: row => row.departmentID },
    { key: 'addCLflag', label: 'Add CL', type: 'select', param: 'addCLflag', options: () => booleanOptions, accessor: row => row.addCLflag },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Designation',
  reportTitle: 'Designation Master Report',
  selectedReportTitle: 'Designation Master - Selected Records Report',
  bulkDeleteNoun: 'designation',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isDesignationFormDialogVisible = ref(false)
const isSavingDesignation = ref(false)
const designationBeingEdited = ref(null)
const designationFormModel = ref({ designationName: '', departmentID: null, addCLflag: 0, status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (designationBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (designationBeingEdited.value ? `/designations/${designationBeingEdited.value.designationID}` : '/designations')),
  data: designationFormModel,
  payload: () => (designationBeingEdited.value ? { ...designationFormModel.value, version: designationVersion.value } : designationFormModel.value),
  validationTimeout: 500,
})

const designationFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const designationSubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const designationOriginal = ref(null)
const designationVersion = ref(null)

const designationChangedFields = computed(() => {
  if (!designationOriginal.value)
    return []

  return Object.keys(designationOriginal.value).filter(key =>
    normalizeForCompare(designationFormModel.value[key]) !== normalizeForCompare(designationOriginal.value[key]),
  )
})

const isDesignationDirty = computed(() => designationChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a designation record - mirrored on the backend
const editableDesignationFields = ['designationName', 'departmentID', 'addCLflag', 'status']

const designationSnapshotOf = record => {
  const snapshot = {}

  editableDesignationFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddDesignationForm = () => {
  designationBeingEdited.value = null
  designationFormModel.value = { designationName: '', departmentID: null, addCLflag: 0, status: 1 }
  designationOriginal.value = null
  designationVersion.value = null
  designationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isDesignationFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditDesignationForm = async designation => {
  try {
    const { designation: fresh } = await $api(`/designations/${designation.designationID}`)

    designationBeingEdited.value = fresh
    designationFormModel.value = designationSnapshotOf(fresh)
    designationOriginal.value = designationSnapshotOf(fresh)
    designationVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  designationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isDesignationFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeDesignationForm = async () => {
  if (isDesignationDirty.value) {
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

  isDesignationFormDialogVisible.value = false
  designationSubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isDesignationFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    designationSubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server department,
// otherwise keep the user's local edits untouched.
const handleDesignationConflict = async latest => {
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
    designationBeingEdited.value = latest
    designationFormModel.value = designationSnapshotOf(latest)
    designationOriginal.value = designationSnapshotOf(latest)
    designationVersion.value = latest.version
    designationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveDesignation = async () => {
  if (isSavingDesignation.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (designationBeingEdited.value && !isDesignationDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await designationFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingDesignation.value = true
  try {
    const headers = { 'Idempotency-Key': designationSubmitKey.value }

    if (designationBeingEdited.value) {
      const { designation: saved } = await $api(`/designations/${designationBeingEdited.value.designationID}`, {
        method: 'PUT',
        body: { ...designationFormModel.value, version: designationVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      designationFormModel.value = designationSnapshotOf(saved)
      designationOriginal.value = designationSnapshotOf(saved)
      designationVersion.value = saved.version
      fireSuccessAlert('Designation details updated successfully.')
    }
    else {
      await $api('/designations', { method: 'POST', body: designationFormModel.value, headers })
      fireSuccessAlert('New designation details added successfully.')
    }

    closeDesignationForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleDesignationConflict(responseData?.designation)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.designationName?.[0] || responseData?.message || 'Unable to save designation details.')
  }
  finally {
    isSavingDesignation.value = false
  }
}

const deleteDesignation = async designation => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete designation "${designation.designationName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/designations/${designation.designationID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete designation.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Designation Master"
        subject="masters-designation"
        search-placeholder="Search Designation"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-designation')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddDesignationForm"
              >
                Add Designation
              </VBtn>
            </template>
            <span>Add Designation</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-designation')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditDesignationForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-designation')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteDesignation(row)"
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

    <!-- Add / Edit designation -->
    <VDialog
      v-model="isDesignationFormDialogVisible"
      max-width="480"
      :persistent="isDesignationDirty"
    >
      <VCard class="designation-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-id-badge-2"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ designationBeingEdited ? 'Edit Designation' : 'Add Designation' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ designationBeingEdited ? 'Update the details of this designation.' : 'Fill in the details to add a new designation.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeDesignationForm">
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
            ref="designationFormRef"
            @submit.prevent="saveDesignation"
          >
            <VTextField
              v-model="designationFormModel.designationName"
              :error-messages="precogErrors.designationName"
              label="Designation Name"
              placeholder="e.g. Cardiologist"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('designationName')"
              @blur="validatePrecog('designationName', { immediate: true })"
            />

            <AppSelect
              v-model="designationFormModel.departmentID"
              :error-messages="precogErrors.departmentID"
              class="mt-4"
              :items="departmentOptions"
              label="Department"
              placeholder="Select a Department"
              density="comfortable"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('departmentID')"
              @blur="validatePrecog('departmentID', { immediate: true })"
            />

            <div class="d-flex align-center justify-space-between mt-6">
              <div class="text-sm font-weight-medium">
                Add CL : {{ designationFormModel.addCLflag === 1 ? 'Yes' : 'No' }}
              </div>
              <VSwitch
                v-model="designationFormModel.addCLflag"
                :error-messages="precogErrors.addCLflag"
                :true-value="1"
                :false-value="0"
                density="compact"
                color="success"
                @update:model-value="validatePrecog('addCLflag')"
                @blur="validatePrecog('addCLflag', { immediate: true })"
              />
            </div>

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ designationFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="designationFormModel.status"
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
                @click="closeDesignationForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingDesignation"
              >
                {{ designationBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.designation-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
