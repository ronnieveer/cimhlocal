<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-vehicle',
  },
})

// 👉 Center options for the form dropdown (loaded once - the master is tiny)
const centerOptions = ref([])

const centerTitleById = id => centerOptions.value.find(option => option.value === Number(id))?.title ?? ''

onMounted(async () => {
  try {
    const { centers } = await $api('/vehicles/centers')

    centerOptions.value = (Array.isArray(centers) ? centers : [])
      .filter(center => Number(center.status) === 1)
      .map(center => ({ title: center.centerName, value: center.centerID }))
  }
  catch {
    centerOptions.value = []
  }
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'vehicleID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Vehicle Number', key: 'vehicleNumber' },
  { title: 'Center', key: 'center', sortKey: 'centerID', width: 160, value: row => row.center?.centerName ?? '' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-vehicle',
  endpoint: '/vehicles',
  primaryKey: 'vehicleID',
  defaultSort: { key: 'vehicleNumber', order: 'asc' },
  sortColumns: {
    vehicleID: 'vehicleID',
    vehicleNumber: 'vehicleNumber',
    centerID: 'centerID',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'vehicleID', label: 'ID', type: 'text', opParam: 'vehicleIDOp' },
    { key: 'vehicleNumber', label: 'Vehicle Number', type: 'text', opParam: 'vehicleNumberOp' },
    { key: 'center', label: 'Center', type: 'select', param: 'centerID', options: () => centerOptions.value, accessor: row => row.centerID },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Vehicle Number',
  reportTitle: 'Vehicle Master Report',
  selectedReportTitle: 'Vehicle Master - Selected Records Report',
  bulkDeleteNoun: 'vehicle',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isVehicleFormDialogVisible = ref(false)
const isSavingVehicle = ref(false)
const vehicleBeingEdited = ref(null)
const vehicleFormModel = ref({ centerID: null, vehicleNumber: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (vehicleBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (vehicleBeingEdited.value ? `/vehicles/${vehicleBeingEdited.value.vehicleID}` : '/vehicles')),
  data: vehicleFormModel,
  payload: () => (vehicleBeingEdited.value ? { ...vehicleFormModel.value, version: vehicleVersion.value } : vehicleFormModel.value),
  validationTimeout: 500,
})

const vehicleFormRef = ref(null)

const vehicleSubmitKey = ref('')

const vehicleOriginal = ref(null)
const vehicleVersion = ref(null)

const vehicleChangedFields = computed(() => {
  if (!vehicleOriginal.value)
    return []

  return Object.keys(vehicleOriginal.value).filter(key =>
    normalizeForCompare(vehicleFormModel.value[key]) !== normalizeForCompare(vehicleOriginal.value[key]),
  )
})

const isVehicleDirty = computed(() => vehicleChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableVehicleFields = ['centerID', 'vehicleNumber', 'status']

const vehicleSnapshotOf = record => {
  const snapshot = {}

  editableVehicleFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddVehicleForm = () => {
  vehicleBeingEdited.value = null
  vehicleFormModel.value = { centerID: null, vehicleNumber: '', status: 1 }
  vehicleOriginal.value = null
  vehicleVersion.value = null
  vehicleSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isVehicleFormDialogVisible.value = true
}

const openEditVehicleForm = async vehicle => {
  try {
    const { vehicle: fresh } = await $api(`/vehicles/${vehicle.vehicleID}`)

    vehicleBeingEdited.value = fresh
    vehicleFormModel.value = vehicleSnapshotOf(fresh)
    vehicleOriginal.value = vehicleSnapshotOf(fresh)
    vehicleVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  vehicleSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isVehicleFormDialogVisible.value = true
}

const closeVehicleForm = async () => {
  if (isVehicleDirty.value) {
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

  isVehicleFormDialogVisible.value = false
  vehicleSubmitKey.value = ''
}

watch(isVehicleFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    vehicleSubmitKey.value = ''
  }
})

const handleVehicleConflict = async latest => {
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
    vehicleBeingEdited.value = latest
    vehicleFormModel.value = vehicleSnapshotOf(latest)
    vehicleOriginal.value = vehicleSnapshotOf(latest)
    vehicleVersion.value = latest.version
    vehicleSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveVehicle = async () => {
  if (isSavingVehicle.value)
    return

  if (vehicleBeingEdited.value && !isVehicleDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await vehicleFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingVehicle.value = true
  try {
    const headers = { 'Idempotency-Key': vehicleSubmitKey.value }

    if (vehicleBeingEdited.value) {
      const { vehicle: saved } = await $api(`/vehicles/${vehicleBeingEdited.value.vehicleID}`, {
        method: 'PUT',
        body: { ...vehicleFormModel.value, version: vehicleVersion.value },
        headers,
      })

      vehicleFormModel.value = vehicleSnapshotOf(saved)
      vehicleOriginal.value = vehicleSnapshotOf(saved)
      vehicleVersion.value = saved.version
      fireSuccessAlert('Vehicle updated successfully.')
    }
    else {
      await $api('/vehicles', { method: 'POST', body: vehicleFormModel.value, headers })
      fireSuccessAlert('New vehicle added successfully.')
    }

    closeVehicleForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleVehicleConflict(responseData?.vehicle)

      return
    }

    fireErrorAlert(responseData?.errors?.vehicleNumber?.[0] || responseData?.message || 'Unable to save vehicle.')
  }
  finally {
    isSavingVehicle.value = false
  }
}

const deleteVehicle = async vehicle => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete vehicle "${vehicle.vehicleNumber}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/vehicles/${vehicle.vehicleID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete vehicle.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Vehicle Master"
        subject="masters-vehicle"
        search-placeholder="Search Vehicle Number"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-vehicle')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddVehicleForm"
              >
                Add Vehicle
              </VBtn>
            </template>
            <span>Add Vehicle</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-vehicle')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditVehicleForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-vehicle')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteVehicle(row)"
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

    <!-- Add / Edit Vehicle -->
    <VDialog
      v-model="isVehicleFormDialogVisible"
      max-width="480"
      :persistent="isVehicleDirty"
    >
      <VCard class="vehicle-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-truck"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ vehicleBeingEdited ? 'Edit Vehicle' : 'Add Vehicle' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ vehicleBeingEdited ? 'Update the details of this vehicle.' : 'Fill in the details to add a new vehicle.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeVehicleForm">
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
            ref="vehicleFormRef"
            @submit.prevent="saveVehicle"
          >
            <AppSelect
              v-model="vehicleFormModel.centerID"
              :error-messages="precogErrors.centerID"
              :items="centerOptions"
              label="Center"
              placeholder="Select a Center"
              density="comfortable"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('centerID')"
              @blur="validatePrecog('centerID', { immediate: true })"
            />

            <VTextField
              v-model="vehicleFormModel.vehicleNumber"
              :error-messages="precogErrors.vehicleNumber"
              label="Vehicle Number"
              placeholder="e.g. MH-12-AB-1234"
              autocomplete="off"
              density="comfortable"
              class="mt-4"
              :rules="[requiredValidator, value => regexValidator(value, /^[A-Za-z0-9 -]+$/)]"
              @update:model-value="validatePrecog('vehicleNumber')"
              @blur="validatePrecog('vehicleNumber', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ vehicleFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="vehicleFormModel.status"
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
                @click="closeVehicleForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingVehicle"
              >
                {{ vehicleBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.vehicle-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
