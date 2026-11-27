<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-itemcategory',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'itemCategoryID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Item Category', key: 'itemCategoryName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-itemcategory',
  endpoint: '/itemcategories',
  primaryKey: 'itemCategoryID',
  defaultSort: { key: 'itemCategoryName', order: 'asc' },
  sortColumns: {
    itemCategoryID: 'itemCategoryID',
    itemCategoryName: 'itemCategoryName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'itemCategoryID', label: 'ID', type: 'text', opParam: 'itemCategoryIDOp' },
    { key: 'itemCategoryName', label: 'Item Category', type: 'text', opParam: 'itemCategoryNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Item Category',
  reportTitle: 'Item Category Master Report',
  selectedReportTitle: 'Item Category Master - Selected Records Report',
  bulkDeleteNoun: 'item category',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isCategoryFormDialogVisible = ref(false)
const isSavingCategory = ref(false)
const categoryBeingEdited = ref(null)
const categoryFormModel = ref({ itemCategoryName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (categoryBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (categoryBeingEdited.value ? `/itemcategories/${categoryBeingEdited.value.itemCategoryID}` : '/itemcategories')),
  data: categoryFormModel,
  payload: () => (categoryBeingEdited.value ? { ...categoryFormModel.value, version: categoryVersion.value } : categoryFormModel.value),
  validationTimeout: 500,
})

const categoryFormRef = ref(null)

const categorySubmitKey = ref('')

const categoryOriginal = ref(null)
const categoryVersion = ref(null)

const categoryChangedFields = computed(() => {
  if (!categoryOriginal.value)
    return []

  return Object.keys(categoryOriginal.value).filter(key =>
    normalizeForCompare(categoryFormModel.value[key]) !== normalizeForCompare(categoryOriginal.value[key]),
  )
})

const isCategoryDirty = computed(() => categoryChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableCategoryFields = ['itemCategoryName', 'status']

const categorySnapshotOf = record => {
  const snapshot = {}

  editableCategoryFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddCategoryForm = () => {
  categoryBeingEdited.value = null
  categoryFormModel.value = { itemCategoryName: '', status: 1 }
  categoryOriginal.value = null
  categoryVersion.value = null
  categorySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isCategoryFormDialogVisible.value = true
}

const openEditCategoryForm = async itemcategory => {
  try {
    const { itemcategory: fresh } = await $api(`/itemcategories/${itemcategory.itemCategoryID}`)

    categoryBeingEdited.value = fresh
    categoryFormModel.value = categorySnapshotOf(fresh)
    categoryOriginal.value = categorySnapshotOf(fresh)
    categoryVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  categorySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isCategoryFormDialogVisible.value = true
}

const closeCategoryForm = async () => {
  if (isCategoryDirty.value) {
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

  isCategoryFormDialogVisible.value = false
  categorySubmitKey.value = ''
}

watch(isCategoryFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    categorySubmitKey.value = ''
  }
})

const handleCategoryConflict = async latest => {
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
    categoryBeingEdited.value = latest
    categoryFormModel.value = categorySnapshotOf(latest)
    categoryOriginal.value = categorySnapshotOf(latest)
    categoryVersion.value = latest.version
    categorySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveCategory = async () => {
  if (isSavingCategory.value)
    return

  if (categoryBeingEdited.value && !isCategoryDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await categoryFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingCategory.value = true
  try {
    const headers = { 'Idempotency-Key': categorySubmitKey.value }

    if (categoryBeingEdited.value) {
      const { itemcategory: saved } = await $api(`/itemcategories/${categoryBeingEdited.value.itemCategoryID}`, {
        method: 'PUT',
        body: { ...categoryFormModel.value, version: categoryVersion.value },
        headers,
      })

      categoryFormModel.value = categorySnapshotOf(saved)
      categoryOriginal.value = categorySnapshotOf(saved)
      categoryVersion.value = saved.version
      fireSuccessAlert('Item category updated successfully.')
    }
    else {
      await $api('/itemcategories', { method: 'POST', body: categoryFormModel.value, headers })
      fireSuccessAlert('New item category added successfully.')
    }

    closeCategoryForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleCategoryConflict(responseData?.itemcategory)

      return
    }

    fireErrorAlert(responseData?.errors?.itemCategoryName?.[0] || responseData?.message || 'Unable to save item category.')
  }
  finally {
    isSavingCategory.value = false
  }
}

const deleteCategory = async itemcategory => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete item category "${itemcategory.itemCategoryName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/itemcategories/${itemcategory.itemCategoryID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete item category.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Item Category Master"
        subject="masters-itemcategory"
        search-placeholder="Search Item Category"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-itemcategory')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddCategoryForm"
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
              v-if="$can('update', 'masters-itemcategory')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditCategoryForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-itemcategory')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteCategory(row)"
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

    <!-- Add / Edit Item Category -->
    <VDialog
      v-model="isCategoryFormDialogVisible"
      max-width="480"
      :persistent="isCategoryDirty"
    >
      <VCard class="itemcategory-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-users-group"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ categoryBeingEdited ? 'Edit Item Category' : 'Add Item Category' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ categoryBeingEdited ? 'Update the details of this item category.' : 'Fill in the details to add a new item category.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeCategoryForm">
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
            ref="categoryFormRef"
            @submit.prevent="saveCategory"
          >
            <VTextField
              v-model="categoryFormModel.itemCategoryName"
              :error-messages="precogErrors.itemCategoryName"
              label="Item Category Name"
              placeholder="e.g. Medicines"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('itemCategoryName')"
              @blur="validatePrecog('itemCategoryName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ categoryFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="categoryFormModel.status"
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
                @click="closeCategoryForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingCategory"
              >
                {{ categoryBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.itemcategory-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>