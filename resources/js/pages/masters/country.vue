<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-country',
  },
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'countryID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Country Name', key: 'countryName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-country',
  endpoint: '/countries',
  primaryKey: 'countryID',
  defaultSort: { key: 'countryName', order: 'asc' },
  sortColumns: {
    countryID: 'countryID',
    countryName: 'countryName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'countryID', label: 'ID', type: 'text', opParam: 'countryIDOp' },
    { key: 'countryName', label: 'Country', type: 'text', opParam: 'countryNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Country',
  reportTitle: 'Country Master Report',
  selectedReportTitle: 'Country Master - Selected Records Report',
  bulkDeleteNoun: 'country',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isCountryFormDialogVisible = ref(false)
const isSavingCountry = ref(false)
const countryBeingEdited = ref(null)
const countryFormModel = ref({ countryName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (countryBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (countryBeingEdited.value ? `/countries/${countryBeingEdited.value.countryID}` : '/countries')),
  data: countryFormModel,
  payload: () => (countryBeingEdited.value ? { ...countryFormModel.value, version: countryVersion.value } : countryFormModel.value),
  validationTimeout: 500,
})

const countryFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const countrySubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const countryOriginal = ref(null)
const countryVersion = ref(null)

const countryChangedFields = computed(() => {
  if (!countryOriginal.value)
    return []

  return Object.keys(countryOriginal.value).filter(key =>
    normalizeForCompare(countryFormModel.value[key]) !== normalizeForCompare(countryOriginal.value[key]),
  )
})

const isCountryDirty = computed(() => countryChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a country record - mirrored on the backend
const editableCountryFields = ['countryName', 'status']

const countrySnapshotOf = record => {
  const snapshot = {}

  editableCountryFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddCountryForm = () => {
  countryBeingEdited.value = null
  countryFormModel.value = { countryName: '', status: 1 }
  countryOriginal.value = null
  countryVersion.value = null
  countrySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isCountryFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditCountryForm = async country => {
  try {
    const { country: fresh } = await $api(`/countries/${country.countryID}`)

    countryBeingEdited.value = fresh
    countryFormModel.value = countrySnapshotOf(fresh)
    countryOriginal.value = countrySnapshotOf(fresh)
    countryVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  countrySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isCountryFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeCountryForm = async () => {
  if (isCountryDirty.value) {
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

  isCountryFormDialogVisible.value = false
  countrySubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isCountryFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    countrySubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server state,
// otherwise keep the user's local edits untouched.
const handleCountryConflict = async latest => {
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
    countryBeingEdited.value = latest
    countryFormModel.value = countrySnapshotOf(latest)
    countryOriginal.value = countrySnapshotOf(latest)
    countryVersion.value = latest.version
    countrySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveCountry = async () => {
  if (isSavingCountry.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (countryBeingEdited.value && !isCountryDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await countryFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingCountry.value = true
  try {
    const headers = { 'Idempotency-Key': countrySubmitKey.value }

    if (countryBeingEdited.value) {
      const { country: saved } = await $api(`/countries/${countryBeingEdited.value.countryID}`, {
        method: 'PUT',
        body: { ...countryFormModel.value, version: countryVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      countryFormModel.value = countrySnapshotOf(saved)
      countryOriginal.value = countrySnapshotOf(saved)
      countryVersion.value = saved.version
      fireSuccessAlert('Country details updated successfully.')
    }
    else {
      await $api('/countries', { method: 'POST', body: countryFormModel.value, headers })
      fireSuccessAlert('New country details added successfully.')
    }

    closeCountryForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleCountryConflict(responseData?.country)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.countryName?.[0] || responseData?.message || 'Unable to save country details.')
  }
  finally {
    isSavingCountry.value = false
  }
}

const deleteCountry = async country => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete country "${country.countryName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/countries/${country.countryID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete country.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Country Master"
        subject="masters-country"
        search-placeholder="Search Country"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-country')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddCountryForm"
              >
                Add Country
              </VBtn>
            </template>
            <span>Add Country</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-country')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditCountryForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-country')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteCountry(row)"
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

    <!-- Add / Edit country -->
    <VDialog
      v-model="isCountryFormDialogVisible"
      max-width="480"
      :persistent="isCountryDirty"
    >
      <VCard class="country-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-world"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ countryBeingEdited ? 'Edit Country' : 'Add Country' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ countryBeingEdited ? 'Update the details of this country.' : 'Fill in the details to add a new country.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeCountryForm">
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
            ref="countryFormRef"
            @submit.prevent="saveCountry"
          >
            <VTextField
              v-model="countryFormModel.countryName"
              :error-messages="precogErrors.countryName"
              label="Country Name"
              placeholder="e.g. India"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('countryName')"
              @blur="validatePrecog('countryName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ countryFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="countryFormModel.status"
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
                @click="closeCountryForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingCountry"
              >
                {{ countryBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.country-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>