<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-item',
  },
})

// 👉 Item category options for the form dropdown (loaded once - the master is tiny)
const categoryOptions = ref([])

onMounted(async () => {
  try {
    const { data } = await $api('/itemcategories')

    categoryOptions.value = (Array.isArray(data) ? data : [])
      .filter(category => Number(category.status) === 1)
      .map(category => ({ title: category.itemCategoryName, value: category.itemCategoryID }))
  }
  catch {
    categoryOptions.value = []
  }
})

const categoryTitleById = id => categoryOptions.value.find(option => option.value === Number(id))?.title ?? ''

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'itemID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Item Name', key: 'itemName' },
  { title: 'Category', key: 'itemCategory', sortKey: 'itemCategoryID', width: 160, value: row => row.itemCategory?.itemCategoryName ?? '' },
  { title: 'Quantity', key: 'quantity', align: 'right', width: 110 },
  { title: 'Rate', key: 'rate', align: 'right', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-item',
  endpoint: '/items',
  primaryKey: 'itemID',
  defaultSort: { key: 'itemName', order: 'asc' },
  sortColumns: {
    itemID: 'itemID',
    itemName: 'itemName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'itemID', label: 'ID', type: 'text', opParam: 'itemIDOp' },
    { key: 'itemName', label: 'Item', type: 'text', opParam: 'itemNameOp' },
    { key: 'itemCategory', label: 'Category', type: 'select', param: 'itemCategoryID', options: () => categoryOptions.value, accessor: row => row.itemCategoryID },
    { key: 'quantity', label: 'Quantity', type: 'number', opParam: 'quantityOp' },
    { key: 'rate', label: 'Rate', type: 'number', opParam: 'rateOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Item',
  reportTitle: 'Item Master Report',
  selectedReportTitle: 'Item Master - Selected Records Report',
  bulkDeleteNoun: 'item',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isItemFormDialogVisible = ref(false)
const isSavingItem = ref(false)
const itemBeingEdited = ref(null)
const itemFormModel = ref({ itemCategoryID: null, itemName: '', quantity: '', rate: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (itemBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (itemBeingEdited.value ? `/items/${itemBeingEdited.value.itemID}` : '/items')),
  data: itemFormModel,
  payload: () => (itemBeingEdited.value ? { ...itemFormModel.value, version: itemVersion.value } : itemFormModel.value),
  validationTimeout: 500,
})

const itemFormRef = ref(null)

const itemSubmitKey = ref('')

const itemOriginal = ref(null)
const itemVersion = ref(null)

const itemChangedFields = computed(() => {
  if (!itemOriginal.value)
    return []

  return Object.keys(itemOriginal.value).filter(key =>
    normalizeForCompare(itemFormModel.value[key]) !== normalizeForCompare(itemOriginal.value[key]),
  )
})

const isItemDirty = computed(() => itemChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableItemFields = ['itemCategoryID', 'itemName', 'quantity', 'rate', 'status']

const itemSnapshotOf = record => {
  const snapshot = {}

  editableItemFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddItemForm = () => {
  itemBeingEdited.value = null
  itemFormModel.value = { itemCategoryID: null, itemName: '', quantity: '', rate: '', status: 1 }
  itemOriginal.value = null
  itemVersion.value = null
  itemSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isItemFormDialogVisible.value = true
}

const openEditItemForm = async item => {
  try {
    const { item: fresh } = await $api(`/items/${item.itemID}`)

    itemBeingEdited.value = fresh
    itemFormModel.value = itemSnapshotOf(fresh)
    itemOriginal.value = itemSnapshotOf(fresh)
    itemVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  itemSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isItemFormDialogVisible.value = true
}

const closeItemForm = async () => {
  if (isItemDirty.value) {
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

  isItemFormDialogVisible.value = false
  itemSubmitKey.value = ''
}

watch(isItemFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    itemSubmitKey.value = ''
  }
})

const handleItemConflict = async latest => {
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
    itemBeingEdited.value = latest
    itemFormModel.value = itemSnapshotOf(latest)
    itemOriginal.value = itemSnapshotOf(latest)
    itemVersion.value = latest.version
    itemSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveItem = async () => {
  if (isSavingItem.value)
    return

  if (itemBeingEdited.value && !isItemDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await itemFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingItem.value = true
  try {
    const headers = { 'Idempotency-Key': itemSubmitKey.value }

    if (itemBeingEdited.value) {
      const { item: saved } = await $api(`/items/${itemBeingEdited.value.itemID}`, {
        method: 'PUT',
        body: { ...itemFormModel.value, version: itemVersion.value },
        headers,
      })

      itemFormModel.value = itemSnapshotOf(saved)
      itemOriginal.value = itemSnapshotOf(saved)
      itemVersion.value = saved.version
      fireSuccessAlert('Item updated successfully.')
    }
    else {
      await $api('/items', { method: 'POST', body: itemFormModel.value, headers })
      fireSuccessAlert('New item added successfully.')
    }

    closeItemForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleItemConflict(responseData?.item)

      return
    }

    fireErrorAlert(responseData?.errors?.itemName?.[0] || responseData?.message || 'Unable to save item.')
  }
  finally {
    isSavingItem.value = false
  }
}

const deleteItem = async item => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete item "${item.itemName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/items/${item.itemID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete item.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Item Master"
        subject="masters-item"
        search-placeholder="Search Item"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-item')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddItemForm"
              >
                Add Item
              </VBtn>
            </template>
            <span>Add Item</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-item')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditItemForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-item')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteItem(row)"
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

    <!-- Add / Edit Item -->
    <VDialog
      v-model="isItemFormDialogVisible"
      max-width="480"
      :persistent="isItemDirty"
    >
      <VCard class="item-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-package"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ itemBeingEdited ? 'Edit Item' : 'Add Item' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ itemBeingEdited ? 'Update the details of this item.' : 'Fill in the details to add a new item.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeItemForm">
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
            ref="itemFormRef"
            @submit.prevent="saveItem"
          >
            <AppSelect
              v-model="itemFormModel.itemCategoryID"
              :error-messages="precogErrors.itemCategoryID"
              :items="categoryOptions"
              label="Item Category"
              placeholder="Select a Category"
              clearable
              density="comfortable"
              @update:model-value="validatePrecog('itemCategoryID')"
              @blur="validatePrecog('itemCategoryID', { immediate: true })"
            />

            <VTextField
              v-model="itemFormModel.itemName"
              :error-messages="precogErrors.itemName"
              label="Item Name"
              placeholder="e.g. A4 Paper"
              autocomplete="off"
              density="comfortable"
              class="mt-4"
              :rules="[requiredValidator, alphaNumericSpaceValidator]"
              @update:model-value="validatePrecog('itemName')"
              @blur="validatePrecog('itemName', { immediate: true })"
            />

            <div class="d-flex flex-wrap gap-4 mt-4">
              <VTextField
                v-model.number="itemFormModel.quantity"
                :error-messages="precogErrors.quantity"
                label="Quantity"
                type="number"
                min="0"
                placeholder="e.g. 100"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('quantity')"
                @blur="validatePrecog('quantity', { immediate: true })"
              />

              <VTextField
                v-model.number="itemFormModel.rate"
                :error-messages="precogErrors.rate"
                label="Rate"
                type="number"
                min="0"
                step="0.01"
                placeholder="e.g. 245.50"
                density="comfortable"
                class="flex-grow-1"
                @update:model-value="validatePrecog('rate')"
                @blur="validatePrecog('rate', { immediate: true })"
              />
            </div>

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ itemFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="itemFormModel.status"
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
                @click="closeItemForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingItem"
              >
                {{ itemBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.item-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
