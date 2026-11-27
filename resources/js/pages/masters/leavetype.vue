<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-leavetype',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'leaveTypeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Leave Type', key: 'leaveTypeName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-leavetype',
  endpoint: '/leavetypes',
  primaryKey: 'leaveTypeID',
  defaultSort: { key: 'leaveTypeName', order: 'asc' },
  sortColumns: {
    leaveTypeID: 'leaveTypeID',
    leaveTypeName: 'leaveTypeName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'leaveTypeID', label: 'ID', type: 'text', opParam: 'leaveTypeIDOp' },
    { key: 'leaveTypeName', label: 'Leave Type', type: 'text', opParam: 'leaveTypeNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Leave Type',
  reportTitle: 'Leave Type Master Report',
  selectedReportTitle: 'Leave Type Master - Selected Records Report',
  bulkDeleteNoun: 'leave type',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isLeaveTypeFormDialogVisible = ref(false)
const isSavingLeaveType = ref(false)
const leaveTypeBeingEdited = ref(null)
const leaveTypeFormModel = ref({ leaveTypeName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (leaveTypeBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (leaveTypeBeingEdited.value ? `/leavetypes/${leaveTypeBeingEdited.value.leaveTypeID}` : '/leavetypes')),
  data: leaveTypeFormModel,
  payload: () => (leaveTypeBeingEdited.value ? { ...leaveTypeFormModel.value, version: leaveTypeVersion.value } : leaveTypeFormModel.value),
  validationTimeout: 500,
})

const leaveTypeFormRef = ref(null)

const leaveTypeSubmitKey = ref('')

const leaveTypeOriginal = ref(null)
const leaveTypeVersion = ref(null)

const leaveTypeChangedFields = computed(() => {
  if (!leaveTypeOriginal.value)
    return []

  return Object.keys(leaveTypeOriginal.value).filter(key =>
    normalizeForCompare(leaveTypeFormModel.value[key]) !== normalizeForCompare(leaveTypeOriginal.value[key]),
  )
})

const isLeaveTypeDirty = computed(() => leaveTypeChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableLeaveTypeFields = ['leaveTypeName', 'status']

const leaveTypeSnapshotOf = record => {
  const snapshot = {}

  editableLeaveTypeFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddLeaveTypeForm = () => {
  leaveTypeBeingEdited.value = null
  leaveTypeFormModel.value = { leaveTypeName: '', status: 1 }
  leaveTypeOriginal.value = null
  leaveTypeVersion.value = null
  leaveTypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isLeaveTypeFormDialogVisible.value = true
}

const openEditLeaveTypeForm = async leavetype => {
  try {
    const { leavetype: fresh } = await $api(`/leavetypes/${leavetype.leaveTypeID}`)

    leaveTypeBeingEdited.value = fresh
    leaveTypeFormModel.value = leaveTypeSnapshotOf(fresh)
    leaveTypeOriginal.value = leaveTypeSnapshotOf(fresh)
    leaveTypeVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  leaveTypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isLeaveTypeFormDialogVisible.value = true
}

const closeLeaveTypeForm = async () => {
  if (isLeaveTypeDirty.value) {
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

  isLeaveTypeFormDialogVisible.value = false
  leaveTypeSubmitKey.value = ''
}

watch(isLeaveTypeFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    leaveTypeSubmitKey.value = ''
  }
})

const handleLeaveTypeConflict = async latest => {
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
    leaveTypeBeingEdited.value = latest
    leaveTypeFormModel.value = leaveTypeSnapshotOf(latest)
    leaveTypeOriginal.value = leaveTypeSnapshotOf(latest)
    leaveTypeVersion.value = latest.version
    leaveTypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveLeaveType = async () => {
  if (isSavingLeaveType.value)
    return

  if (leaveTypeBeingEdited.value && !isLeaveTypeDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await leaveTypeFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingLeaveType.value = true
  try {
    const headers = { 'Idempotency-Key': leaveTypeSubmitKey.value }

    if (leaveTypeBeingEdited.value) {
      const { leavetype: saved } = await $api(`/leavetypes/${leaveTypeBeingEdited.value.leaveTypeID}`, {
        method: 'PUT',
        body: { ...leaveTypeFormModel.value, version: leaveTypeVersion.value },
        headers,
      })

      leaveTypeFormModel.value = leaveTypeSnapshotOf(saved)
      leaveTypeOriginal.value = leaveTypeSnapshotOf(saved)
      leaveTypeVersion.value = saved.version
      fireSuccessAlert('Leave type updated successfully.')
    }
    else {
      await $api('/leavetypes', { method: 'POST', body: leaveTypeFormModel.value, headers })
      fireSuccessAlert('New leave type added successfully.')
    }

    closeLeaveTypeForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleLeaveTypeConflict(responseData?.leavetype)

      return
    }

    fireErrorAlert(responseData?.errors?.leaveTypeName?.[0] || responseData?.message || 'Unable to save leave type.')
  }
  finally {
    isSavingLeaveType.value = false
  }
}

const deleteLeaveType = async leavetype => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete leave type "${leavetype.leaveTypeName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/leavetypes/${leavetype.leaveTypeID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete leave type.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Leave Type Master"
        subject="masters-leavetype"
        search-placeholder="Search Leave Type"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-leavetype')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddLeaveTypeForm"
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
              v-if="$can('update', 'masters-leavetype')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditLeaveTypeForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-leavetype')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteLeaveType(row)"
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

    <!-- Add / Edit Leave Type -->
    <VDialog
      v-model="isLeaveTypeFormDialogVisible"
      max-width="480"
      :persistent="isLeaveTypeDirty"
    >
      <VCard class="leavetype-form-card">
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
            {{ leaveTypeBeingEdited ? 'Edit Leave Type' : 'Add Leave Type' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ leaveTypeBeingEdited ? 'Update the details of this leave type.' : 'Fill in the details to add a new leave type.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeLeaveTypeForm">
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
            ref="leaveTypeFormRef"
            @submit.prevent="saveLeaveType"
          >
            <VTextField
              v-model="leaveTypeFormModel.leaveTypeName"
              :error-messages="precogErrors.leaveTypeName"
              label="Leave Type Name"
              placeholder="e.g. Casual Leave"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('leaveTypeName')"
              @blur="validatePrecog('leaveTypeName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ leaveTypeFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="leaveTypeFormModel.status"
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
                @click="closeLeaveTypeForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingLeaveType"
              >
                {{ leaveTypeBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.leavetype-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>