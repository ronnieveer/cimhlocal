<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import Swal from 'sweetalert2'
import { computed, onBeforeUnmount, ref, watch } from 'vue'

definePage({
  meta: {
    action: 'read',
    subject: 'acl-buttons',
  },
})

const { success: toastSuccess, error: toastError } = useToast()
const statusFilter = ref('active')

const fetchButtons = async () => {
  const res = await $api('/buttons')
  const activeStatus = table?.statusFilter?.value ?? statusFilter.value

  const list = (res.buttons || []).filter(button => {
    if (activeStatus === 'all')
      return true

    return activeStatus === 'active'
      ? Number(button.status) === 1
      : Number(button.status) !== 1
  })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const table = useDataTable({
  tableId: 'acl-buttons',
  endpoint: '/buttons',
  primaryKey: 'formButtonID',
  defaultSort: { key: 'formButtonID', order: 'asc' },
  searchMode: 'local',
  localSearchKeys: ['formButtonName', 'buttonIDName'],
  fetchFn: fetchButtons,
  status: true,
  defaultStatus: 'active',
  columns: [
    { title: '#', key: '__select', sortable: false },
    { title: 'Button', key: 'formButtonName', width: 260 },
    { title: 'CSS / ID Name', key: 'buttonIDName', width: 260 },
    { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
  ],
  filters: [
    { key: 'formButtonName', label: 'Button', type: 'text', accessor: row => row.formButtonName },
    { key: 'buttonIDName', label: 'CSS / ID Name', type: 'text', accessor: row => row.buttonIDName },
  ],
  searchPlaceholder: 'Search Button',
  reportTitle: 'Button Report',
  selectedReportTitle: 'Button - Selected Records Report',
  exportCellValue: (row, key) => {
    if (key === 'formButtonName') return row.formButtonName || ''
    if (key === 'buttonIDName') return row.buttonIDName || ''
    if (key === 'status') return Number(row.status) === 1 ? 'Active' : 'Inactive'
    
    return row[key] ?? ''
  },
})

const { refresh } = table

watch(table.statusFilter, value => { statusFilter.value = value }, { immediate: true })
onBeforeUnmount(() => table.table.stop())

const isButtonDialogVisible = ref(false)
const isSavingButton = ref(false)
const buttonBeingEdited = ref(null)
const buttonFormRef = ref(null)
const emptyForm = () => ({ formButtonName: '', buttonIDName: '', status: 1 })
const buttonFormModel = ref(emptyForm())

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (buttonBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (buttonBeingEdited.value ? `/buttons/${buttonBeingEdited.value.formButtonID}` : '/buttons')),
  data: buttonFormModel,
  payload: () => buttonFormModel.value,
  validationTimeout: 500,
})

watch(isButtonDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
  }
})

const buttonOriginal = ref(null)

const isButtonDirty = computed(() => {
  if (!buttonOriginal.value)
    return false

  return JSON.stringify(buttonFormModel.value) !== JSON.stringify(buttonOriginal.value)
})

const openAddButtonForm = () => {
  buttonBeingEdited.value = null
  buttonFormModel.value = emptyForm()
  buttonOriginal.value = null
  buttonFormRef.value?.resetValidation()
  isButtonDialogVisible.value = true
}

const openEditButtonForm = button => {
  buttonBeingEdited.value = button
  buttonFormModel.value = {
    formButtonName: button.formButtonName,
    buttonIDName: button.buttonIDName || '',
    status: Number(button.status) === 1 ? 1 : 0,
  }
  buttonOriginal.value = { ...buttonFormModel.value }
  isButtonDialogVisible.value = true
}

const closeButtonForm = async () => {
  if (isButtonDirty.value) {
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

  isButtonDialogVisible.value = false
}

const saveButton = async () => {
  if (isSavingButton.value)
    return

  const { valid } = await buttonFormRef.value?.validate()
  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingButton.value = true
  try {
    if (buttonBeingEdited.value)
      await $api(`/buttons/${buttonBeingEdited.value.formButtonID}`, { method: 'PUT', body: buttonFormModel.value })
    else
      await $api('/buttons', { method: 'POST', body: buttonFormModel.value })

    toastSuccess(buttonBeingEdited.value ? 'Button updated successfully.' : 'Button added successfully.')
    isButtonDialogVisible.value = false
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    toastError(err?.response?._data?.message || 'Unable to save button.')
  }
  finally {
    isSavingButton.value = false
  }
}

const removeButton = async button => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete button "${button.formButtonName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/buttons/${button.formButtonID}`, { method: 'DELETE' })
    toastSuccess('Button deleted successfully.')
    await refresh()
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Unable to delete button.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Buttons"
        subject="acl-buttons"
        search-placeholder="Search Button"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'acl-buttons')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddButtonForm"
              >
                Add Button
              </VBtn>
            </template>
            <span>Add Button</span>
          </VTooltip>
        </template>

        <template #cell-formButtonName="{ row }">
          <div class="d-flex flex-column">
            <span class="font-weight-medium">{{ row.formButtonName }}</span>
            <span class="text-xs text-disabled">ID: {{ row.formButtonID }}</span>
          </div>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'acl-buttons')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditButtonForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'acl-buttons')"
              title="Delete Row"
              color="#FF4C51"
              @click="removeButton(row)"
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
      v-model="isButtonDialogVisible"
      max-width="520"
      :persistent="isButtonDirty"
    >
      <VCard>
        <VCardItem>
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-click"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ buttonBeingEdited ? 'Edit Button' : 'Add Button' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ buttonBeingEdited ? buttonBeingEdited.formButtonName : 'Define a form button action.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeButtonForm">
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
            ref="buttonFormRef"
            @submit.prevent="saveButton"
          >
            <VTextField
              v-model="buttonFormModel.formButtonName"
              :error-messages="precogErrors.formButtonName"
              label="Button Name"
              placeholder="e.g. List"
              autocomplete="off"
              density="comfortable"
              class="mb-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('formButtonName')"
              @blur="validatePrecog('formButtonName', { immediate: true })"
            />

            <VTextField
              v-model="buttonFormModel.buttonIDName"
              :error-messages="precogErrors.buttonIDName"
              label="CSS / ID Name"
              placeholder="e.g. btn-list"
              autocomplete="off"
              density="comfortable"
              class="mb-4"
              @update:model-value="validatePrecog('buttonIDName')"
              @blur="validatePrecog('buttonIDName', { immediate: true })"
            />

            <div class="d-flex align-center justify-space-between mt-2">
              <div class="text-sm font-weight-medium">
                Status : {{ buttonFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="buttonFormModel.status"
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
                @click="closeButtonForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingButton"
              >
                {{ buttonBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>
