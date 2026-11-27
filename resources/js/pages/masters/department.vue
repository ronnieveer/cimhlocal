<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-department',
  },
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'departmentID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Department Name', key: 'departmentName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-department',
  endpoint: '/departments',
  primaryKey: 'departmentID',
  defaultSort: { key: 'departmentName', order: 'asc' },
  sortColumns: {
    departmentID: 'departmentID',
    departmentName: 'departmentName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'departmentID', label: 'ID', type: 'text', opParam: 'departmentIDOp' },
    { key: 'departmentName', label: 'Department', type: 'text', opParam: 'departmentNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Department',
  reportTitle: 'Department Master Report',
  selectedReportTitle: 'Department Master - Selected Records Report',
  bulkDeleteNoun: 'department',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isDepartmentFormDialogVisible = ref(false)
const isSavingDepartment = ref(false)
const departmentBeingEdited = ref(null)
const departmentFormModel = ref({ departmentName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (departmentBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (departmentBeingEdited.value ? `/departments/${departmentBeingEdited.value.departmentID}` : '/departments')),
  data: departmentFormModel,
  payload: () => (departmentBeingEdited.value ? { ...departmentFormModel.value, version: departmentVersion.value } : departmentFormModel.value),
  validationTimeout: 500,
})

const departmentFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const departmentSubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const departmentOriginal = ref(null)
const departmentVersion = ref(null)

const departmentChangedFields = computed(() => {
  if (!departmentOriginal.value)
    return []

  return Object.keys(departmentOriginal.value).filter(key =>
    normalizeForCompare(departmentFormModel.value[key]) !== normalizeForCompare(departmentOriginal.value[key]),
  )
})

const isDepartmentDirty = computed(() => departmentChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a department record - mirrored on the backend
const editableDepartmentFields = ['departmentName', 'status']

const departmentSnapshotOf = record => {
  const snapshot = {}

  editableDepartmentFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddDepartmentForm = () => {
  departmentBeingEdited.value = null
  departmentFormModel.value = { departmentName: '', status: 1 }
  departmentOriginal.value = null
  departmentVersion.value = null
  departmentSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isDepartmentFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditDepartmentForm = async department => {
  try {
    const { department: fresh } = await $api(`/departments/${department.departmentID}`)

    departmentBeingEdited.value = fresh
    departmentFormModel.value = departmentSnapshotOf(fresh)
    departmentOriginal.value = departmentSnapshotOf(fresh)
    departmentVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  departmentSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isDepartmentFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeDepartmentForm = async () => {
  if (isDepartmentDirty.value) {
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

  isDepartmentFormDialogVisible.value = false
  departmentSubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isDepartmentFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    departmentSubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server state,
// otherwise keep the user's local edits untouched.
const handleDepartmentConflict = async latest => {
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
    departmentBeingEdited.value = latest
    departmentFormModel.value = departmentSnapshotOf(latest)
    departmentOriginal.value = departmentSnapshotOf(latest)
    departmentVersion.value = latest.version
    departmentSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveDepartment = async () => {
  if (isSavingDepartment.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (departmentBeingEdited.value && !isDepartmentDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await departmentFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingDepartment.value = true
  try {
    const headers = { 'Idempotency-Key': departmentSubmitKey.value }

    if (departmentBeingEdited.value) {
      const { department: saved } = await $api(`/departments/${departmentBeingEdited.value.departmentID}`, {
        method: 'PUT',
        body: { ...departmentFormModel.value, version: departmentVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      departmentFormModel.value = departmentSnapshotOf(saved)
      departmentOriginal.value = departmentSnapshotOf(saved)
      departmentVersion.value = saved.version
      fireSuccessAlert('Department details updated successfully.')
    }
    else {
      await $api('/departments', { method: 'POST', body: departmentFormModel.value, headers })
      fireSuccessAlert('New department details added successfully.')
    }

    closeDepartmentForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleDepartmentConflict(responseData?.department)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.departmentName?.[0] || responseData?.message || 'Unable to save department details.')
  }
  finally {
    isSavingDepartment.value = false
  }
}

const deleteDepartment = async department => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete department "${department.departmentName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/departments/${department.departmentID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete department.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Department Master"
        subject="masters-department"
        search-placeholder="Search Department"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-department')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddDepartmentForm"
              >
                Add Department
              </VBtn>
            </template>
            <span>Add Department</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-department')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditDepartmentForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-department')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteDepartment(row)"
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

    <!-- Add / Edit department -->
    <VDialog
      v-model="isDepartmentFormDialogVisible"
      max-width="480"
      :persistent="isDepartmentDirty"
    >
      <VCard class="department-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-heartbeat"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ departmentBeingEdited ? 'Edit Department' : 'Add Department' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ departmentBeingEdited ? 'Update the details of this department.' : 'Fill in the details to add a new department.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeDepartmentForm">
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
            ref="departmentFormRef"
            @submit.prevent="saveDepartment"
          >
            <VTextField
              v-model="departmentFormModel.departmentName"
              :error-messages="precogErrors.departmentName"
              label="Department Name"
              placeholder="e.g. Cardiology"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('departmentName')"
              @blur="validatePrecog('departmentName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ departmentFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="departmentFormModel.status"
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
                @click="closeDepartmentForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingDepartment"
              >
                {{ departmentBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.department-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>