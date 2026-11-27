<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-medicinetype',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'medicineTypeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Medicine Type', key: 'medicineTypeName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-medicinetype',
  endpoint: '/medicinetypes',
  primaryKey: 'medicineTypeID',
  defaultSort: { key: 'medicineTypeName', order: 'asc' },
  sortColumns: {
    medicineTypeID: 'medicineTypeID',
    medicineTypeName: 'medicineTypeName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'medicineTypeID', label: 'ID', type: 'text', opParam: 'medicineTypeIDOp' },
    { key: 'medicineTypeName', label: 'Medicine Type', type: 'text', opParam: 'medicineTypeNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Medicine Type',
  reportTitle: 'Medicine Type Master Report',
  selectedReportTitle: 'Medicine Type Master - Selected Records Report',
  bulkDeleteNoun: 'medicine type',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isMedicineTypeFormDialogVisible = ref(false)
const isSavingMedicineType = ref(false)
const medicineTypeBeingEdited = ref(null)
const medicineTypeFormModel = ref({ medicineTypeName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (medicineTypeBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (medicineTypeBeingEdited.value ? `/medicinetypes/${medicineTypeBeingEdited.value.medicineTypeID}` : '/medicinetypes')),
  data: medicineTypeFormModel,
  payload: () => (medicineTypeBeingEdited.value ? { ...medicineTypeFormModel.value, version: medicineTypeVersion.value } : medicineTypeFormModel.value),
  validationTimeout: 500,
})

const medicineTypeFormRef = ref(null)

const medicineTypeSubmitKey = ref('')

const medicineTypeOriginal = ref(null)
const medicineTypeVersion = ref(null)

const medicineTypeChangedFields = computed(() => {
  if (!medicineTypeOriginal.value)
    return []

  return Object.keys(medicineTypeOriginal.value).filter(key =>
    normalizeForCompare(medicineTypeFormModel.value[key]) !== normalizeForCompare(medicineTypeOriginal.value[key]),
  )
})

const isMedicineTypeDirty = computed(() => medicineTypeChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableMedicineTypeFields = ['medicineTypeName', 'status']

const medicineTypeSnapshotOf = record => {
  const snapshot = {}

  editableMedicineTypeFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddMedicineTypeForm = () => {
  medicineTypeBeingEdited.value = null
  medicineTypeFormModel.value = { medicineTypeName: '', status: 1 }
  medicineTypeOriginal.value = null
  medicineTypeVersion.value = null
  medicineTypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isMedicineTypeFormDialogVisible.value = true
}

const openEditMedicineTypeForm = async medicinetype => {
  try {
    const { medicinetype: fresh } = await $api(`/medicinetypes/${medicinetype.medicineTypeID}`)

    medicineTypeBeingEdited.value = fresh
    medicineTypeFormModel.value = medicineTypeSnapshotOf(fresh)
    medicineTypeOriginal.value = medicineTypeSnapshotOf(fresh)
    medicineTypeVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  medicineTypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isMedicineTypeFormDialogVisible.value = true
}

const closeMedicineTypeForm = async () => {
  if (isMedicineTypeDirty.value) {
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

  isMedicineTypeFormDialogVisible.value = false
  medicineTypeSubmitKey.value = ''
}

watch(isMedicineTypeFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    medicineTypeSubmitKey.value = ''
  }
})

const handleMedicineTypeConflict = async latest => {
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
    medicineTypeBeingEdited.value = latest
    medicineTypeFormModel.value = medicineTypeSnapshotOf(latest)
    medicineTypeOriginal.value = medicineTypeSnapshotOf(latest)
    medicineTypeVersion.value = latest.version
    medicineTypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveMedicineType = async () => {
  if (isSavingMedicineType.value)
    return

  if (medicineTypeBeingEdited.value && !isMedicineTypeDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await medicineTypeFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingMedicineType.value = true
  try {
    const headers = { 'Idempotency-Key': medicineTypeSubmitKey.value }

    if (medicineTypeBeingEdited.value) {
      const { medicinetype: saved } = await $api(`/medicinetypes/${medicineTypeBeingEdited.value.medicineTypeID}`, {
        method: 'PUT',
        body: { ...medicineTypeFormModel.value, version: medicineTypeVersion.value },
        headers,
      })

      medicineTypeFormModel.value = medicineTypeSnapshotOf(saved)
      medicineTypeOriginal.value = medicineTypeSnapshotOf(saved)
      medicineTypeVersion.value = saved.version
      fireSuccessAlert('Medicine type updated successfully.')
    }
    else {
      await $api('/medicinetypes', { method: 'POST', body: medicineTypeFormModel.value, headers })
      fireSuccessAlert('New medicine type added successfully.')
    }

    closeMedicineTypeForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleMedicineTypeConflict(responseData?.medicinetype)

      return
    }

    fireErrorAlert(responseData?.errors?.medicineTypeName?.[0] || responseData?.message || 'Unable to save medicine type.')
  }
  finally {
    isSavingMedicineType.value = false
  }
}

const deleteMedicineType = async medicinetype => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete medicine type "${medicinetype.medicineTypeName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/medicinetypes/${medicinetype.medicineTypeID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete medicine type.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Medicine Type Master"
        subject="masters-medicinetype"
        search-placeholder="Search Medicine Type"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-medicinetype')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddMedicineTypeForm"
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
              v-if="$can('update', 'masters-medicinetype')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditMedicineTypeForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-medicinetype')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteMedicineType(row)"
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

    <!-- Add / Edit Medicine Type -->
    <VDialog
      v-model="isMedicineTypeFormDialogVisible"
      max-width="480"
      :persistent="isMedicineTypeDirty"
    >
      <VCard class="medicintype-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-pills"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ medicineTypeBeingEdited ? 'Edit Medicine Type' : 'Add Medicine Type' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ medicineTypeBeingEdited ? 'Update the details of this medicine type.' : 'Fill in the details to add a new medicine type.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeMedicineTypeForm">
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
            ref="medicineTypeFormRef"
            @submit.prevent="saveMedicineType"
          >
            <VTextField
              v-model="medicineTypeFormModel.medicineTypeName"
              :error-messages="precogErrors.medicineTypeName"
              label="Medicine Type Name"
              placeholder="e.g. Tablets"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('medicineTypeName')"
              @blur="validatePrecog('medicineTypeName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ medicineTypeFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="medicineTypeFormModel.status"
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
                @click="closeMedicineTypeForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingMedicineType"
              >
                {{ medicineTypeBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.medicintype-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>