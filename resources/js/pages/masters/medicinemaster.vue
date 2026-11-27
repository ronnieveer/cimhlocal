<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-medicinemaster',
  },
})

// 👉 Medicine category & type options for the form dropdowns (loaded once)
const categoryOptions = ref([])
const typeOptions = ref([])

onMounted(async () => {
  try {
    const payload = await $api('/medicines/dependencies')

    categoryOptions.value = (Array.isArray(payload.medicineCategories) ? payload.medicineCategories : [])
      .filter(category => Number(category.status) === 1)
      .map(category => ({ title: category.medicineCategoryName, value: category.medicineCategoryID }))

    typeOptions.value = (Array.isArray(payload.medicineTypes) ? payload.medicineTypes : [])
      .filter(type => Number(type.status) === 1)
      .map(type => ({ title: type.medicineTypeName, value: type.medicineTypeID }))
  }
  catch {
    categoryOptions.value = []
    typeOptions.value = []
  }
})

const categoryTitleById = id => categoryOptions.value.find(option => option.value === Number(id))?.title ?? ''
const typeTitleById = id => typeOptions.value.find(option => option.value === Number(id))?.title ?? ''

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'medicineMasterID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Category', key: 'medicineCategory', sortKey: 'medicineCategoryID', width: 120, value: row => row.medicineCategory?.medicineCategoryName ?? '' },
  { title: 'Type', key: 'medicineType', sortKey: 'medicineTypeID', width: 120, value: row => row.medicineType?.medicineTypeName ?? '' },
  { title: 'Medicine Name', key: 'medicineName' },
  { title: 'Volume', key: 'medicineVolume', align: 'center', width: 90 },
  { title: 'Package', key: 'medicinePackage', align: 'center', width: 90 },
  { title: 'Qty', key: 'medicineQty', align: 'right', width: 80 },
  { title: 'Rate', key: 'medicineRate', align: 'right', width: 100 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-medicinemaster',
  endpoint: '/medicines',
  primaryKey: 'medicineMasterID',
  defaultSort: { key: 'medicineName', order: 'asc' },
  sortColumns: {
    medicineMasterID: 'medicineMasterID',
    medicineName: 'medicineName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'medicineMasterID', label: 'ID', type: 'text', opParam: 'medicineMasterIDOp' },
    { key: 'medicineCategory', label: 'Category', type: 'select', param: 'medicineCategoryID', options: () => categoryOptions.value, accessor: row => row.medicineCategoryID },
    { key: 'medicineType', label: 'Type', type: 'select', param: 'medicineTypeID', options: () => typeOptions.value, accessor: row => row.medicineTypeID },
    { key: 'medicineName', label: 'Medicine Name', type: 'text', opParam: 'medicineNameOp' },
    { key: 'medicineVolume', label: 'Volume', type: 'text', opParam: 'medicineVolumeOp' },
    { key: 'medicinePackage', label: 'Package', type: 'text', opParam: 'medicinePackageOp' },
    { key: 'medicineQty', label: 'Qty', type: 'number', opParam: 'medicineQtyOp' },
    { key: 'medicineRate', label: 'Rate', type: 'number', opParam: 'medicineRateOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Medicine',
  reportTitle: 'Medicine Master Report',
  selectedReportTitle: 'Medicine Master - Selected Records Report',
  bulkDeleteNoun: 'medicine',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isMedicineFormDialogVisible = ref(false)
const isSavingMedicine = ref(false)
const medicineBeingEdited = ref(null)
const medicineFormModel = ref({ medicineCategoryID: null, medicineTypeID: null, medicineName: '', medicineVolume: '', medicinePackage: '', medicineQty: '', medicineRate: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (medicineBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (medicineBeingEdited.value ? `/medicines/${medicineBeingEdited.value.medicineMasterID}` : '/medicines')),
  data: medicineFormModel,
  payload: () => (medicineBeingEdited.value ? { ...medicineFormModel.value, version: medicineVersion.value } : medicineFormModel.value),
  validationTimeout: 500,
})

const medicineFormRef = ref(null)

const medicineSubmitKey = ref('')

const medicineOriginal = ref(null)
const medicineVersion = ref(null)

const medicineChangedFields = computed(() => {
  if (!medicineOriginal.value)
    return []

  return Object.keys(medicineOriginal.value).filter(key =>
    normalizeForCompare(medicineFormModel.value[key]) !== normalizeForCompare(medicineOriginal.value[key]),
  )
})

const isMedicineDirty = computed(() => medicineChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableMedicineFields = ['medicineCategoryID', 'medicineTypeID', 'medicineName', 'medicineVolume', 'medicinePackage', 'medicineQty', 'medicineRate', 'status']

const medicineSnapshotOf = record => {
  const snapshot = {}

  editableMedicineFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddMedicineForm = () => {
  medicineBeingEdited.value = null
  medicineFormModel.value = { medicineCategoryID: null, medicineTypeID: null, medicineName: '', medicineVolume: '', medicinePackage: '', medicineQty: '', medicineRate: '', status: 1 }
  medicineOriginal.value = null
  medicineVersion.value = null
  medicineSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isMedicineFormDialogVisible.value = true
}

const openEditMedicineForm = async medicine => {
  try {
    const { medicine: fresh } = await $api(`/medicines/${medicine.medicineMasterID}`)

    medicineBeingEdited.value = fresh
    medicineFormModel.value = medicineSnapshotOf(fresh)
    medicineOriginal.value = medicineSnapshotOf(fresh)
    medicineVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  medicineSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isMedicineFormDialogVisible.value = true
}

const closeMedicineForm = async () => {
  if (isMedicineDirty.value) {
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

  isMedicineFormDialogVisible.value = false
  medicineSubmitKey.value = ''
}

watch(isMedicineFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    medicineSubmitKey.value = ''
  }
})

const handleMedicineConflict = async latest => {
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
    medicineBeingEdited.value = latest
    medicineFormModel.value = medicineSnapshotOf(latest)
    medicineOriginal.value = medicineSnapshotOf(latest)
    medicineVersion.value = latest.version
    medicineSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveMedicine = async () => {
  if (isSavingMedicine.value)
    return

  if (medicineBeingEdited.value && !isMedicineDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await medicineFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingMedicine.value = true
  try {
    const headers = { 'Idempotency-Key': medicineSubmitKey.value }

    if (medicineBeingEdited.value) {
      const { medicine: saved } = await $api(`/medicines/${medicineBeingEdited.value.medicineMasterID}`, {
        method: 'PUT',
        body: { ...medicineFormModel.value, version: medicineVersion.value },
        headers,
      })

      medicineFormModel.value = medicineSnapshotOf(saved)
      medicineOriginal.value = medicineSnapshotOf(saved)
      medicineVersion.value = saved.version
      fireSuccessAlert('Medicine updated successfully.')
    }
    else {
      await $api('/medicines', { method: 'POST', body: medicineFormModel.value, headers })
      fireSuccessAlert('New medicine added successfully.')
    }

    closeMedicineForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleMedicineConflict(responseData?.medicine)

      return
    }

    fireErrorAlert(responseData?.errors?.medicineName?.[0] || responseData?.errors?.medicineCategoryID?.[0] || responseData?.errors?.medicineTypeID?.[0] || responseData?.message || 'Unable to save medicine.')
  }
  finally {
    isSavingMedicine.value = false
  }
}

const deleteMedicine = async medicine => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete medicine "${medicine.medicineName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/medicines/${medicine.medicineMasterID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete medicine.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Medicine Master"
        subject="masters-medicinemaster"
        search-placeholder="Search Medicine"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-medicinemaster')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddMedicineForm"
              >
                Add Medicine
              </VBtn>
            </template>
            <span>Add Medicine</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-medicinemaster')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditMedicineForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-medicinemaster')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteMedicine(row)"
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

    <!-- Add / Edit Medicine -->
    <VDialog
      v-model="isMedicineFormDialogVisible"
      max-width="560"
      :persistent="isMedicineDirty"
    >
      <VCard class="medicine-form-card">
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
            {{ medicineBeingEdited ? 'Edit Medicine' : 'Add Medicine' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ medicineBeingEdited ? 'Update the details of this medicine.' : 'Fill in the details to add a new medicine.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeMedicineForm">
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
            ref="medicineFormRef"
            @submit.prevent="saveMedicine"
          >
            <div class="d-flex flex-wrap gap-4">
              <AppSelect
                v-model="medicineFormModel.medicineCategoryID"
                :error-messages="precogErrors.medicineCategoryID"
                :items="categoryOptions"
                label="Medicine Category"
                placeholder="Select a Category"
                :rules="[requiredValidator]"
                clearable
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('medicineCategoryID')"
                @blur="validatePrecog('medicineCategoryID', { immediate: true })"
              />

              <AppSelect
                v-model="medicineFormModel.medicineTypeID"
                :error-messages="precogErrors.medicineTypeID"
                :items="typeOptions"
                label="Medicine Type"
                placeholder="Select a Type"
                :rules="[requiredValidator]"
                clearable
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('medicineTypeID')"
                @blur="validatePrecog('medicineTypeID', { immediate: true })"
              />
            </div>

            <VTextField
              v-model="medicineFormModel.medicineName"
              :error-messages="precogErrors.medicineName"
              label="Medicine Name"
              placeholder="e.g. 5HTPN 50 MG"
              autocomplete="off"
              density="comfortable"
              class="mt-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('medicineName')"
              @blur="validatePrecog('medicineName', { immediate: true })"
            />

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model="medicineFormModel.medicineVolume"
                :error-messages="precogErrors.medicineVolume"
                label="Medicine Volume"
                placeholder="e.g. 500 ml"
                autocomplete="off"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('medicineVolume')"
                @blur="validatePrecog('medicineVolume', { immediate: true })"
              />

              <VTextField
                v-model="medicineFormModel.medicinePackage"
                :error-messages="precogErrors.medicinePackage"
                label="Package"
                placeholder="e.g. 10.00"
                autocomplete="off"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('medicinePackage')"
                @blur="validatePrecog('medicinePackage', { immediate: true })"
              />
            </div>

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model.number="medicineFormModel.medicineQty"
                :error-messages="precogErrors.medicineQty"
                label="Medicine Quantity"
                type="number"
                min="0"
                placeholder="e.g. 1"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('medicineQty')"
                @blur="validatePrecog('medicineQty', { immediate: true })"
              />

              <VTextField
                v-model.number="medicineFormModel.medicineRate"
                :error-messages="precogErrors.medicineRate"
                label="Medicine Rate"
                type="number"
                min="0"
                step="0.01"
                placeholder="e.g. 15.50"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('medicineRate')"
                @blur="validatePrecog('medicineRate', { immediate: true })"
              />
            </div>

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ medicineFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="medicineFormModel.status"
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
                @click="closeMedicineForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingMedicine"
              >
                {{ medicineBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.medicine-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
