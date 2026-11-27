<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-location',
  },
})

// 👉 Parent-state options for the form dropdown (loaded once - the master is tiny)
const stateOptions = ref([])

onMounted(async () => {
  try {
    const { data } = await $api('/states')

    stateOptions.value = (Array.isArray(data) ? data : [])
      .filter(state => Number(state.status) === 1)
      .map(state => ({ title: state.stateName, value: state.stateID }))
  }
  catch {
    stateOptions.value = []
  }
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'locationID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Location Name', key: 'locationName' },
  { title: 'State', key: 'state', sortKey: 'stateID', width: 150, value: row => row.state?.stateName ?? '' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-location',
  endpoint: '/locations',
  primaryKey: 'locationID',
  defaultSort: { key: 'locationName', order: 'asc' },
  sortColumns: {
    locationID: 'locationID',
    locationName: 'locationName',
    stateID: 'stateID',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'locationID', label: 'ID', type: 'text', opParam: 'locationIDOp' },
    { key: 'locationName', label: 'Location', type: 'text', opParam: 'locationNameOp' },
    { key: 'state', label: 'State', type: 'select', param: 'stateID', options: () => stateOptions.value, accessor: row => row.stateID },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Location',
  reportTitle: 'Location Master Report',
  selectedReportTitle: 'Location Master - Selected Records Report',
  bulkDeleteNoun: 'location',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isLocationFormDialogVisible = ref(false)
const isSavingLocation = ref(false)
const locationBeingEdited = ref(null)
const locationFormModel = ref({ locationName: '', stateID: null, status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (locationBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (locationBeingEdited.value ? `/locations/${locationBeingEdited.value.locationID}` : '/locations')),
  data: locationFormModel,
  payload: () => (locationBeingEdited.value ? { ...locationFormModel.value, version: locationVersion.value } : locationFormModel.value),
  validationTimeout: 500,
})

const locationFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const locationSubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const locationOriginal = ref(null)
const locationVersion = ref(null)

const locationChangedFields = computed(() => {
  if (!locationOriginal.value)
    return []

  return Object.keys(locationOriginal.value).filter(key =>
    normalizeForCompare(locationFormModel.value[key]) !== normalizeForCompare(locationOriginal.value[key]),
  )
})

const isLocationDirty = computed(() => locationChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a location record - mirrored on the backend
const editableLocationFields = ['locationName', 'stateID', 'status']

const locationSnapshotOf = record => {
  const snapshot = {}

  editableLocationFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddLocationForm = () => {
  locationBeingEdited.value = null
  locationFormModel.value = { locationName: '', stateID: null, status: 1 }
  locationOriginal.value = null
  locationVersion.value = null
  locationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isLocationFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditLocationForm = async location => {
  try {
    const { location: fresh } = await $api(`/locations/${location.locationID}`)

    locationBeingEdited.value = fresh
    locationFormModel.value = locationSnapshotOf(fresh)
    locationOriginal.value = locationSnapshotOf(fresh)
    locationVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  locationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isLocationFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeLocationForm = async () => {
  if (isLocationDirty.value) {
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

  isLocationFormDialogVisible.value = false
  locationSubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isLocationFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    locationSubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server state,
// otherwise keep the user's local edits untouched.
const handleLocationConflict = async latest => {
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
    locationBeingEdited.value = latest
    locationFormModel.value = locationSnapshotOf(latest)
    locationOriginal.value = locationSnapshotOf(latest)
    locationVersion.value = latest.version
    locationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveLocation = async () => {
  if (isSavingLocation.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (locationBeingEdited.value && !isLocationDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await locationFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingLocation.value = true
  try {
    const headers = { 'Idempotency-Key': locationSubmitKey.value }

    if (locationBeingEdited.value) {
      const { location: saved } = await $api(`/locations/${locationBeingEdited.value.locationID}`, {
        method: 'PUT',
        body: { ...locationFormModel.value, version: locationVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      locationFormModel.value = locationSnapshotOf(saved)
      locationOriginal.value = locationSnapshotOf(saved)
      locationVersion.value = saved.version
      fireSuccessAlert('Location details updated successfully.')
    }
    else {
      await $api('/locations', { method: 'POST', body: locationFormModel.value, headers })
      fireSuccessAlert('New location details added successfully.')
    }

    closeLocationForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleLocationConflict(responseData?.location)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.locationName?.[0] || responseData?.message || 'Unable to save location details.')
  }
  finally {
    isSavingLocation.value = false
  }
}

const deleteLocation = async location => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete location "${location.locationName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/locations/${location.locationID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete location.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Location Master"
        subject="masters-location"
        search-placeholder="Search Location"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-location')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddLocationForm"
              >
                Add Location
              </VBtn>
            </template>
            <span>Add Location</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-location')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditLocationForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-location')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteLocation(row)"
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

    <!-- Add / Edit location -->
    <VDialog
      v-model="isLocationFormDialogVisible"
      max-width="480"
      :persistent="isLocationDirty"
    >
      <VCard class="location-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-building-store"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ locationBeingEdited ? 'Edit Location' : 'Add Location' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ locationBeingEdited ? 'Update the details of this location.' : 'Fill in the details to add a new location.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeLocationForm">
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
            ref="locationFormRef"
            @submit.prevent="saveLocation"
          >
            <VTextField
              v-model="locationFormModel.locationName"
              :error-messages="precogErrors.locationName"
              label="Location Name"
              placeholder="e.g. Pune Branch"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('locationName')"
              @blur="validatePrecog('locationName', { immediate: true })"
            />

            <AppSelect
              v-model="locationFormModel.stateID"
              :error-messages="precogErrors.stateID"
              class="mt-4"
              :items="stateOptions"
              label="State"
              placeholder="Select a State"
              density="comfortable"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('stateID')"
              @blur="validatePrecog('stateID', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ locationFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="locationFormModel.status"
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
                @click="closeLocationForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingLocation"
              >
                {{ locationBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.location-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
