<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-holiday',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'holidayID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Occasion', key: 'occationName' },
  { title: 'Date', key: 'date', width: 140 },
  { title: 'Remark', key: 'remark' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-holiday',
  endpoint: '/holidays',
  primaryKey: 'holidayID',
  defaultSort: { key: 'holidayID', order: 'desc' },
  sortColumns: {
    holidayID: 'holidayID',
    occationName: 'occationName',
    date: 'date',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'holidayID', label: 'ID', type: 'text', opParam: 'holidayIDOp' },
    { key: 'occationName', label: 'Occasion', type: 'text', opParam: 'occationNameOp' },
    { key: 'date', label: 'Date', type: 'dateRange', fromParam: 'dateFrom', toParam: 'dateTo' },
    { key: 'remark', label: 'Remark', type: 'text', opParam: 'remarkOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Holiday',
  reportTitle: 'Holiday Master Report',
  selectedReportTitle: 'Holiday Master - Selected Records Report',
  bulkDeleteNoun: 'holiday',
})

const { refresh } = table

const isHolidayFormDialogVisible = ref(false)
const isSavingHoliday = ref(false)
const holidayBeingEdited = ref(null)
const holidayFormModel = ref({ occationName: '', date: '', remark: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (holidayBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (holidayBeingEdited.value ? `/holidays/${holidayBeingEdited.value.holidayID}` : '/holidays')),
  data: holidayFormModel,
  payload: () => (holidayBeingEdited.value ? { ...holidayFormModel.value, version: holidayVersion.value } : holidayFormModel.value),
  validationTimeout: 500,
})

const holidayFormRef = ref(null)

const holidaySubmitKey = ref('')

const holidayOriginal = ref(null)
const holidayVersion = ref(null)

const holidayChangedFields = computed(() => {
  if (!holidayOriginal.value)
    return []

  return Object.keys(holidayOriginal.value).filter(key =>
    normalizeForCompare(holidayFormModel.value[key]) !== normalizeForCompare(holidayOriginal.value[key]),
  )
})

const isHolidayDirty = computed(() => holidayChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableHolidayFields = ['occationName', 'date', 'remark', 'status']

const holidaySnapshotOf = record => {
  const snapshot = {}

  editableHolidayFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddHolidayForm = () => {
  holidayBeingEdited.value = null
  holidayFormModel.value = { occationName: '', date: '', remark: '', status: 1 }
  holidayOriginal.value = null
  holidayVersion.value = null
  holidaySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isHolidayFormDialogVisible.value = true
}

const openEditHolidayForm = async holiday => {
  try {
    const { holiday: fresh } = await $api(`/holidays/${holiday.holidayID}`)

    holidayBeingEdited.value = fresh
    holidayFormModel.value = holidaySnapshotOf(fresh)
    holidayOriginal.value = holidaySnapshotOf(fresh)
    holidayVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  holidaySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isHolidayFormDialogVisible.value = true
}

const closeHolidayForm = async () => {
  if (isHolidayDirty.value) {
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

  isHolidayFormDialogVisible.value = false
  holidaySubmitKey.value = ''
}

watch(isHolidayFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    holidaySubmitKey.value = ''
  }
})

const handleHolidayConflict = async latest => {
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
    holidayBeingEdited.value = latest
    holidayFormModel.value = holidaySnapshotOf(latest)
    holidayOriginal.value = holidaySnapshotOf(latest)
    holidayVersion.value = latest.version
    holidaySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveHoliday = async () => {
  if (isSavingHoliday.value)
    return

  if (holidayBeingEdited.value && !isHolidayDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await holidayFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingHoliday.value = true
  try {
    const headers = { 'Idempotency-Key': holidaySubmitKey.value }

    if (holidayBeingEdited.value) {
      const { holiday: saved } = await $api(`/holidays/${holidayBeingEdited.value.holidayID}`, {
        method: 'PUT',
        body: { ...holidayFormModel.value, version: holidayVersion.value },
        headers,
      })

      holidayFormModel.value = holidaySnapshotOf(saved)
      holidayOriginal.value = holidaySnapshotOf(saved)
      holidayVersion.value = saved.version
      fireSuccessAlert('Holiday updated successfully.')
    }
    else {
      await $api('/holidays', { method: 'POST', body: holidayFormModel.value, headers })
      fireSuccessAlert('New holiday added successfully.')
    }

    closeHolidayForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleHolidayConflict(responseData?.holiday)

      return
    }

    fireErrorAlert(responseData?.errors?.occationName?.[0] || responseData?.message || 'Unable to save holiday.')
  }
  finally {
    isSavingHoliday.value = false
  }
}

const deleteHoliday = async holiday => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete holiday "${holiday.occationName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/holidays/${holiday.holidayID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete holiday.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Holiday Master"
        subject="masters-holiday"
        search-placeholder="Search Holiday"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-holiday')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddHolidayForm"
              >
                Add Holiday
              </VBtn>
            </template>
            <span>Add Holiday</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-holiday')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditHolidayForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-holiday')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteHoliday(row)"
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
      v-model="isHolidayFormDialogVisible"
      max-width="480"
      :persistent="isHolidayDirty"
    >
      <VCard class="holiday-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-calendar-event"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ holidayBeingEdited ? 'Edit Holiday' : 'Add Holiday' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ holidayBeingEdited ? 'Update the details of this holiday.' : 'Fill in the details to add a new holiday.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeHolidayForm">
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
            ref="holidayFormRef"
            @submit.prevent="saveHoliday"
          >
            <VTextField
              v-model="holidayFormModel.occationName"
              :error-messages="precogErrors.occationName"
              label="Occasion Name"
              placeholder="e.g. Republic Day"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('occationName')"
              @blur="validatePrecog('occationName', { immediate: true })"
            />

            <VTextField
              v-model="holidayFormModel.date"
              :error-messages="precogErrors.date"
              label="Date"
              type="date"
              autocomplete="off"
              density="comfortable"
              class="mt-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('date')"
              @blur="validatePrecog('date', { immediate: true })"
            />

            <VTextField
              v-model="holidayFormModel.remark"
              :error-messages="precogErrors.remark"
              label="Remark"
              placeholder="Optional remark"
              autocomplete="off"
              density="comfortable"
              class="mt-4"
              @update:model-value="validatePrecog('remark')"
              @blur="validatePrecog('remark', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ holidayFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="holidayFormModel.status"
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
                @click="closeHolidayForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingHoliday"
              >
                {{ holidayBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.holiday-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
