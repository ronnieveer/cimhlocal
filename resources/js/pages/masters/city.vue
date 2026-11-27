<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-city',
  },
})

// 👉 Table columns - toggleable through the "columns" filter menu.
//    The "__select" pseudo-column only controls the checkbox column
//    (rendered separately, never part of the native column loop)

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'cityID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'City Name', key: 'cityName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-city',
  endpoint: '/cities',
  primaryKey: 'cityID',
  defaultSort: { key: 'cityName', order: 'asc' },
  sortColumns: {
    cityID: 'cityID',
    cityName: 'cityName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'cityID', label: 'ID', type: 'text', opParam: 'cityIDOp' },
    { key: 'cityName', label: 'City', type: 'text', opParam: 'cityNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search City',
  reportTitle: 'City Master Report',
  selectedReportTitle: 'City Master - Selected Records Report',
  bulkDeleteNoun: 'city',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isCityFormDialogVisible = ref(false)
const isSavingCity = ref(false)
const cityBeingEdited = ref(null)
const cityFormModel = ref({ cityName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (cityBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (cityBeingEdited.value ? `/cities/${cityBeingEdited.value.cityID}` : '/cities')),
  data: cityFormModel,
  payload: () => (cityBeingEdited.value ? { ...cityFormModel.value, version: cityVersion.value } : cityFormModel.value),
  validationTimeout: 500,
})

const cityFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const citySubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const cityOriginal = ref(null)
const cityVersion = ref(null)

const cityChangedFields = computed(() => {
  if (!cityOriginal.value)
    return []

  return Object.keys(cityOriginal.value).filter(key =>
    normalizeForCompare(cityFormModel.value[key]) !== normalizeForCompare(cityOriginal.value[key]),
  )
})

const isCityDirty = computed(() => cityChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a city record - mirrored on the backend
const editableCityFields = ['cityName', 'status']

const citySnapshotOf = record => {
  const snapshot = {}

  editableCityFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddCityForm = () => {
  cityBeingEdited.value = null
  cityFormModel.value = { cityName: '', status: 1 }
  cityOriginal.value = null
  cityVersion.value = null
  citySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isCityFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditCityForm = async city => {
  try {
    const { city: fresh } = await $api(`/cities/${city.cityID}`)

    cityBeingEdited.value = fresh
    cityFormModel.value = citySnapshotOf(fresh)
    cityOriginal.value = citySnapshotOf(fresh)
    cityVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  citySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isCityFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeCityForm = async () => {
  if (isCityDirty.value) {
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

  isCityFormDialogVisible.value = false
  citySubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isCityFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    citySubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server state,
// otherwise keep the user's local edits untouched.
const handleCityConflict = async latest => {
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
    cityBeingEdited.value = latest
    cityFormModel.value = citySnapshotOf(latest)
    cityOriginal.value = citySnapshotOf(latest)
    cityVersion.value = latest.version
    citySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveCity = async () => {
  if (isSavingCity.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (cityBeingEdited.value && !isCityDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await cityFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingCity.value = true
  try {
    const headers = { 'Idempotency-Key': citySubmitKey.value }

    if (cityBeingEdited.value) {
      const { city: saved } = await $api(`/cities/${cityBeingEdited.value.cityID}`, {
        method: 'PUT',
        body: { ...cityFormModel.value, version: cityVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      cityFormModel.value = citySnapshotOf(saved)
      cityOriginal.value = citySnapshotOf(saved)
      cityVersion.value = saved.version
      fireSuccessAlert('City details updated successfully.')
    }
    else {
      await $api('/cities', { method: 'POST', body: cityFormModel.value, headers })
      fireSuccessAlert('New city details added successfully.')
    }

    closeCityForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleCityConflict(responseData?.city)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.cityName?.[0] || responseData?.message || 'Unable to save city details.')
  }
  finally {
    isSavingCity.value = false
  }
}

const deleteCity = async city => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete city "${city.cityName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/cities/${city.cityID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete city.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="City Master"
        subject="masters-city"
        search-placeholder="Search City"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-city')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddCityForm"
              >
                Add City
              </VBtn>
            </template>
            <span>Add City</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-city')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditCityForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-city')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteCity(row)"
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

    <!-- Add / Edit city -->
    <VDialog
      v-model="isCityFormDialogVisible"
      max-width="480"
      :persistent="isCityDirty"
    >
      <VCard class="city-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-pin"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ cityBeingEdited ? 'Edit City' : 'Add City' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ cityBeingEdited ? 'Update the details of this city.' : 'Fill in the details to add a new city.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeCityForm">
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
            ref="cityFormRef"
            @submit.prevent="saveCity"
          >
            <VTextField
              v-model="cityFormModel.cityName"
              :error-messages="precogErrors.cityName"
              label="City Name"
              placeholder="e.g. Mumbai"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('cityName')"
              @blur="validatePrecog('cityName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ cityFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="cityFormModel.status"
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
                @click="closeCityForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingCity"
              >
                {{ cityBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.city-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>