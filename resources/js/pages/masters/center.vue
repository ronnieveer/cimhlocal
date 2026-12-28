<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { formatTableCellText } from '@/utils/textCase'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-center',
  },
})

// 👉 Filter option sources (users + locations are tiny masters loaded once)
const usersList = ref([])
const locationOptions = ref([])

const fetchUsers = async () => {
  try {
    const { users } = await $api('/users')

    usersList.value = (users || []).map(user => ({
      title: user.user_name || user.name || user.email,
      value: user.id,
    }))
  }
  catch {
    usersList.value = []
  }
}

onMounted(async () => {
  fetchUsers()

  try {
    const { data } = await $api('/locations')

    locationOptions.value = (Array.isArray(data) ? data : [])
      .filter(location => Number(location.status) === 1)
      .map(location => ({ title: location.locationName, value: location.locationID }))
  }
  catch {
    locationOptions.value = []
  }
})

// 👉 Table columns - toggleable / pinnable through the shared DataTable bar.
const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'centerID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Center Name', key: 'centerName', width: '16%' },
  { title: 'Location', key: 'location', sortKey: 'locationID', width: '12%', value: row => row.location?.locationName ?? '' },
  { title: 'Capacity', key: 'maxCapacity', align: 'center', width: '8%', class: 'cimh-table__cell-number', value: row => row.maxCapacity ?? '' },
  { title: 'Address', key: 'centerAddr', width: '23%', value: row => row.centerAddr ?? '' },
  { title: 'Pin', key: 'centerPincode', align: 'center', width: '8%', class: 'cimh-table__cell-number', value: row => row.centerPincode ?? '' },
  { title: 'Status', key: 'status', align: 'center', width: '9%', minWidth: '100px', maxWidth: '130px', class: 'cimh-table__status-cell' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: '9%', minWidth: '100px', maxWidth: '130px', class: 'cimh-table__user-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: '7%', minWidth: '100px', maxWidth: '130px', class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'masters-center',
  endpoint: '/centers',
  primaryKey: 'centerID',
  defaultSort: { key: 'centerName', order: 'asc' },
  sortColumns: {
    centerID: 'centerID',
    centerName: 'centerName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'centerID', label: 'ID', type: 'text', opParam: 'centerIDOp' },
    { key: 'centerName', label: 'Center Name', type: 'text', opParam: 'centerNameOp' },
    {
      key: 'location',
      label: 'Location',
      type: 'select',
      param: 'locationID',
      options: () => locationOptions.value,
      accessor: row => row.locationID,
      placeholder: 'Filter by location',
    },
    {
      key: 'maxCapacity',
      label: 'Capacity',
      type: 'number',
      opParam: 'maxCapacityOp',
      toParam: 'maxCapacityTo',
      placeholder: 'Filter by capacity',
    },
    { key: 'centerAddr', label: 'Address', type: 'text', opParam: 'centerAddrOp' },
    {
      key: 'centerPincode',
      label: 'Pin',
      type: 'number',
      opParam: 'centerPincodeOp',
      toParam: 'centerPincodeTo',
      placeholder: 'Filter by pin',
    },
    {
      key: 'modifiedBy',
      label: 'User',
      type: 'multiSelect',
      param: 'modifiedUser',
      options: () => usersList.value,
      accessor: row => row.modifiedUser,
    },
  ],
  searchPlaceholder: 'Search Center',
  reportTitle: 'Center Master Report',
  selectedReportTitle: 'Center Master - Selected Records Report',
  bulkDeleteNoun: 'center',
})

const { refresh } = table

// 👉 Add / Edit dialog
const showCenterListView = ref(true)
const showCenterFormView = ref(false)
const isViewingCenter = ref(false)
const isSavingCenter = ref(false)
const centerBeingEdited = ref(null)
const centerFormModel = ref({ centerName: '', locationID: null, maxCapacity: '', centerAddr: '', centerPincode: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (centerBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (centerBeingEdited.value ? `/centers/${centerBeingEdited.value.centerID}` : '/centers')),
  data: centerFormModel,
  payload: () => (centerBeingEdited.value ? { ...centerFormModel.value, version: centerVersion.value } : centerFormModel.value),
  validationTimeout: 500,
})

const centerFormRef = ref(null)

const centerSubmitKey = ref('')

const centerOriginal = ref(null)
const centerVersion = ref(null)

const centerChangedFields = computed(() => {
  if (!centerOriginal.value)
    return []

  return Object.keys(centerOriginal.value).filter(key =>
    normalizeForCompare(centerFormModel.value[key]) !== normalizeForCompare(centerOriginal.value[key]),
  )
})

const isCenterDirty = computed(() => centerChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableCenterFields = ['centerName', 'locationID', 'maxCapacity', 'centerAddr', 'centerPincode', 'status']

const centerSnapshotOf = record => {
  const snapshot = {}

  editableCenterFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddCenterForm = () => {
  centerBeingEdited.value = null
  centerFormModel.value = { centerName: '', locationID: null, maxCapacity: '', centerAddr: '', centerPincode: '', status: 1 }
  centerOriginal.value = null
  centerVersion.value = null
  centerSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isViewingCenter.value = false
  showCenterListView.value = false
  showCenterFormView.value = true
}

const openEditCenterForm = async center => {
  try {
    const { center: fresh } = await $api(`/centers/${center.centerID}`)

    centerBeingEdited.value = fresh
    centerFormModel.value = centerSnapshotOf(fresh)
    centerOriginal.value = centerSnapshotOf(fresh)
    centerVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  centerSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  showCenterListView.value = false
  showCenterFormView.value = true
  isViewingCenter.value = false
}

const closeCenterForm = async () => {
  if (isCenterDirty.value) {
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

  showCenterFormView.value = false
  showCenterListView.value = true
  centerSubmitKey.value = ''
}

watch(showCenterFormView, visible => {
  if (!visible)
    centerSubmitKey.value = ''
})

const handleCenterConflict = async latest => {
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
    centerBeingEdited.value = latest
    centerFormModel.value = centerSnapshotOf(latest)
    centerOriginal.value = centerSnapshotOf(latest)
    centerVersion.value = latest.version
    centerSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveCenter = async () => {
  if (isSavingCenter.value)
    return

  if (centerBeingEdited.value && !isCenterDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await centerFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingCenter.value = true
  try {
    const headers = { 'Idempotency-Key': centerSubmitKey.value }

    if (centerBeingEdited.value) {
      const { center: saved } = await $api(`/centers/${centerBeingEdited.value.centerID}`, {
        method: 'PUT',
        body: { ...centerFormModel.value, version: centerVersion.value },
        headers,
      })

      centerFormModel.value = centerSnapshotOf(saved)
      centerOriginal.value = centerSnapshotOf(saved)
      centerVersion.value = saved.version
      fireSuccessAlert('Center details updated successfully.')
    }
    else {
      await $api('/centers', { method: 'POST', body: centerFormModel.value, headers })
      fireSuccessAlert('New center details added successfully.')
    }

    closeCenterForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleCenterConflict(responseData?.center)

      return
    }

    fireErrorAlert(responseData?.errors?.centerName?.[0] || responseData?.message || 'Unable to save center details.')
  }
  finally {
    isSavingCenter.value = false
  }
}

const deleteCenter = async center => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete center "${center.centerName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/centers/${center.centerID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete center.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        v-if="showCenterListView"
        key="center-list"
        :table="table"
        title="Center Master"
        subject="masters-center"
        search-placeholder="Search Center"
        header-title-case
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-center')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddCenterForm"
              >
                Add Center
              </VBtn>
            </template>
            <span>Add Center</span>
          </VTooltip>
        </template>

        <template #cell-location="{ row }">
          <div class="text-truncate">
            {{ formatTableCellText(row.location?.locationName ?? '—') }}
          </div>
        </template>

        <template #cell-centerAddr="{ row }">
          <div class="cimh-table__cell-wrap-3">
            {{ formatTableCellText(row.centerAddr ?? '—') }}
          </div>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-center')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditCenterForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>

            <IconBtn
              v-if="$can('delete', 'masters-center')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteCenter(row)"
            >
              <VIcon
                size="22"
                icon="tabler-trash"
              />
            </IconBtn>
          </div>
        </template>
      </CimhDataTable>

      <VCard
        v-else-if="showCenterFormView"
        key="center-form"
        class="center-form-card"
      >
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
            {{ centerBeingEdited ? 'Edit Center' : 'Add Center' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ centerBeingEdited ? 'Update the details of this center.' : 'Fill in the details to add a new center.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeCenterForm">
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
            ref="centerFormRef"
            @submit.prevent="saveCenter"
          >
            <VTextField
              v-model="centerFormModel.centerName"
              :error-messages="precogErrors.centerName"
              label="Center Name"
              placeholder="e.g. CIMH Port Blair"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('centerName')"
              @blur="validatePrecog('centerName', { immediate: true })"
            />

            <VRow class="mt-4">
              <VCol
                cols="12"
                sm="4"
              >
                <div class="text-body-2 font-weight-medium mb-1">
                  Location
                </div>
                <AppSelect
                  v-model="centerFormModel.locationID"
                  :error-messages="precogErrors.locationID"
                  :items="locationOptions"
                  placeholder="Select a Location"
                  clearable
                  density="comfortable"
                  :rules="[requiredValidator]"
                  @update:model-value="validatePrecog('locationID')"
                  @blur="validatePrecog('locationID', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                sm="4"
              >
                <div class="text-body-2 font-weight-medium mb-1">
                  Max Capacity
                </div>
                <VTextField
                  v-model.number="centerFormModel.maxCapacity"
                  :error-messages="precogErrors.maxCapacity"
                  type="number"
                  min="0"
                  max="9999"
                  density="comfortable"
                  :rules="[requiredValidator, integerValidator, betweenValidator(centerFormModel.maxCapacity, 0, 9999)]"
                  @update:model-value="validatePrecog('maxCapacity')"
                  @blur="validatePrecog('maxCapacity', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                sm="4"
              >
                <div class="text-body-2 font-weight-medium mb-1">
                  Pincode
                </div>
                <VTextField
                  v-model.number="centerFormModel.centerPincode"
                  :error-messages="precogErrors.centerPincode"
                  type="number"
                  min="100000"
                  max="999999"
                  density="comfortable"
                  :rules="[requiredValidator, integerValidator, betweenValidator(centerFormModel.centerPincode, 100000, 999999)]"
                  @update:model-value="validatePrecog('centerPincode')"
                  @blur="validatePrecog('centerPincode', { immediate: true })"
                />
              </VCol>
            </VRow>

            <VTextarea
              v-model="centerFormModel.centerAddr"
              :error-messages="precogErrors.centerAddr"
              label="Address"
              placeholder="e.g. CIMH Annex, Port Blair"
              autocomplete="off"
              density="comfortable"
              rows="3"
              auto-grow
              class="mt-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('centerAddr')"
              @blur="validatePrecog('centerAddr', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ centerFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="centerFormModel.status"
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
                @click="closeCenterForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingCenter"
              >
                {{ centerBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.center-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>



