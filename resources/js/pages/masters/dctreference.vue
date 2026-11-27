<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-dctreference',
  },
})

const doctorOptions = ref([])

onMounted(async () => {
  try {
    const { data } = await $api('/doctors?items=-1')

    doctorOptions.value = (Array.isArray(data) ? data : [])
      .filter(d => Number(d.status) === 1)
      .map(d => ({ title: d.doctorName, value: d.doctorID }))
  }
  catch {
    doctorOptions.value = []
  }
})

const doctorTitleById = id => doctorOptions.value.find(o => o.value === Number(id))?.title ?? ''

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'dctReferenceListID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Doctor', key: 'doctorID', sortKey: 'doctorID', width: 180, value: row => row.doctor?.doctorName ?? '' },
  { title: 'SR No', key: 'srno' },
  { title: 'Amount', key: 'amount', align: 'right', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-dctreference',
  endpoint: '/dctreferences',
  primaryKey: 'dctReferenceListID',
  defaultSort: { key: 'srno', order: 'asc' },
  sortColumns: {
    dctReferenceListID: 'dctReferenceListID',
    doctorID: 'doctorID',
    srno: 'srno',
    amount: 'amount',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'dctReferenceListID', label: 'ID', type: 'text', opParam: 'dctReferenceListIDOp' },
    { key: 'doctorID', label: 'Doctor', type: 'select', param: 'doctorID', options: () => doctorOptions.value, accessor: row => row.doctorID },
    { key: 'srno', label: 'SR No', type: 'text', opParam: 'srnoOp' },
    { key: 'amount', label: 'Amount', type: 'number', opParam: 'amountOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search DCT Reference',
  reportTitle: 'DCT Reference Master Report',
  selectedReportTitle: 'DCT Reference Master - Selected Records Report',
  bulkDeleteNoun: 'dct reference',
})

const { refresh } = table

const isDctreferenceFormDialogVisible = ref(false)
const isSavingDctreference = ref(false)
const dctreferenceBeingEdited = ref(null)
const dctreferenceFormModel = ref({ doctorID: null, srno: '', amount: 0, status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (dctreferenceBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (dctreferenceBeingEdited.value ? `/dctreferences/${dctreferenceBeingEdited.value.dctReferenceListID}` : '/dctreferences')),
  data: dctreferenceFormModel,
  payload: () => (dctreferenceBeingEdited.value ? { ...dctreferenceFormModel.value, version: dctreferenceVersion.value } : dctreferenceFormModel.value),
  validationTimeout: 500,
})

const dctreferenceFormRef = ref(null)

const dctreferenceSubmitKey = ref('')

const dctreferenceOriginal = ref(null)
const dctreferenceVersion = ref(null)

const dctreferenceChangedFields = computed(() => {
  if (!dctreferenceOriginal.value)
    return []

  return Object.keys(dctreferenceOriginal.value).filter(key =>
    normalizeForCompare(dctreferenceFormModel.value[key]) !== normalizeForCompare(dctreferenceOriginal.value[key]),
  )
})

const isDctreferenceDirty = computed(() => dctreferenceChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableDctreferenceFields = ['doctorID', 'srno', 'amount', 'status']

const dctreferenceSnapshotOf = record => {
  const snapshot = {}

  editableDctreferenceFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddDctreferenceForm = () => {
  dctreferenceBeingEdited.value = null
  dctreferenceFormModel.value = { doctorID: null, srno: '', amount: 0, status: 1 }
  dctreferenceOriginal.value = null
  dctreferenceVersion.value = null
  dctreferenceSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isDctreferenceFormDialogVisible.value = true
}

const openEditDctreferenceForm = async dctreference => {
  try {
    const { dctreference: fresh } = await $api(`/dctreferences/${dctreference.dctReferenceListID}`)

    dctreferenceBeingEdited.value = fresh
    dctreferenceFormModel.value = dctreferenceSnapshotOf(fresh)
    dctreferenceOriginal.value = dctreferenceSnapshotOf(fresh)
    dctreferenceVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  dctreferenceSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isDctreferenceFormDialogVisible.value = true
}

const closeDctreferenceForm = async () => {
  if (isDctreferenceDirty.value) {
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

  isDctreferenceFormDialogVisible.value = false
  dctreferenceSubmitKey.value = ''
}

watch(isDctreferenceFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    dctreferenceSubmitKey.value = ''
  }
})

const handleDctreferenceConflict = async latest => {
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
    dctreferenceBeingEdited.value = latest
    dctreferenceFormModel.value = dctreferenceSnapshotOf(latest)
    dctreferenceOriginal.value = dctreferenceSnapshotOf(latest)
    dctreferenceVersion.value = latest.version
    dctreferenceSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveDctreference = async () => {
  if (isSavingDctreference.value)
    return

  if (dctreferenceBeingEdited.value && !isDctreferenceDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await dctreferenceFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingDctreference.value = true
  try {
    const headers = { 'Idempotency-Key': dctreferenceSubmitKey.value }

    if (dctreferenceBeingEdited.value) {
      const { dctreference: saved } = await $api(`/dctreferences/${dctreferenceBeingEdited.value.dctReferenceListID}`, {
        method: 'PUT',
        body: { ...dctreferenceFormModel.value, version: dctreferenceVersion.value },
        headers,
      })

      dctreferenceFormModel.value = dctreferenceSnapshotOf(saved)
      dctreferenceOriginal.value = dctreferenceSnapshotOf(saved)
      dctreferenceVersion.value = saved.version
      fireSuccessAlert('DCT Reference updated successfully.')
    }
    else {
      await $api('/dctreferences', { method: 'POST', body: dctreferenceFormModel.value, headers })
      fireSuccessAlert('New DCT Reference added successfully.')
    }

    closeDctreferenceForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleDctreferenceConflict(responseData?.dctreference)

      return
    }

    fireErrorAlert(responseData?.errors?.srno?.[0] || responseData?.message || 'Unable to save DCT Reference.')
  }
  finally {
    isSavingDctreference.value = false
  }
}

const deleteDctreference = async dctreference => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete DCT Reference "${dctreference.srno}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/dctreferences/${dctreference.dctReferenceListID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete DCT Reference.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="DCT Reference Master"
        subject="masters-dctreference"
        search-placeholder="Search DCT Reference"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-dctreference')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddDctreferenceForm"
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
              v-if="$can('update', 'masters-dctreference')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditDctreferenceForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-dctreference')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteDctreference(row)"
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

    <VDialog
      v-model="isDctreferenceFormDialogVisible"
      max-width="480"
      :persistent="isDctreferenceDirty"
    >
      <VCard class="dctreference-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-user-plus"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ dctreferenceBeingEdited ? 'Edit DCT Reference' : 'Add DCT Reference' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ dctreferenceBeingEdited ? 'Update the details of this DCT Reference.' : 'Fill in the details to add a new DCT Reference.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeDctreferenceForm">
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
            ref="dctreferenceFormRef"
            @submit.prevent="saveDctreference"
          >
            <AppSelect
              v-model="dctreferenceFormModel.doctorID"
              :error-messages="precogErrors.doctorID"
              label="Doctor"
              :items="doctorOptions"
              item-title="title"
              item-value="value"
              placeholder="Select Doctor"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('doctorID')"
              @blur="validatePrecog('doctorID', { immediate: true })"
            />

            <VTextField
              v-model="dctreferenceFormModel.srno"
              :error-messages="precogErrors.srno"
              label="SR No"
              placeholder="e.g. REF001"
              autocomplete="off"
              density="comfortable"
              class="mt-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('srno')"
              @blur="validatePrecog('srno', { immediate: true })"
            />

            <VTextField
              v-model.number="dctreferenceFormModel.amount"
              :error-messages="precogErrors.amount"
              label="Amount"
              type="number"
              placeholder="0.00"
              autocomplete="off"
              density="comfortable"
              class="mt-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('amount')"
              @blur="validatePrecog('amount', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ dctreferenceFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="dctreferenceFormModel.status"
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
                @click="closeDctreferenceForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingDctreference"
              >
                {{ dctreferenceBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.dctreference-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
