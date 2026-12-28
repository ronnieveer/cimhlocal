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
    subject: 'acl-forms',
  },
})

const { success: toastSuccess, error: toastError } = useToast()
const statusFilter = ref('active')
const menuCatalogue = ref([])

const fetchMenus = async () => {
  try {
    const res = await $api('/menus')

    menuCatalogue.value = res.menus || []
  }
  catch {
    toastError('Failed to load menus.')
  }
}

const fetchForms = async () => {
  const res = await $api('/forms')
  const activeStatus = table?.statusFilter?.value ?? statusFilter.value

  const list = (res.forms || [])
    .map(form => ({
      ...form,
      menuLabel: form.menu?.menuName || '—',
    }))
    .filter(form => {
      if (activeStatus === 'all')
        return true

      return activeStatus === 'active'
        ? Number(form.status) === 1
        : Number(form.status) !== 1
    })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const table = useDataTable({
  tableId: 'acl-forms',
  endpoint: '/forms',
  primaryKey: 'formID',
  defaultSort: { key: 'formName', order: 'asc' },
  searchMode: 'local',
  localSearchKeys: ['formName', 'menuLabel'],
  fetchFn: fetchForms,
  status: true,
  defaultStatus: 'active',
  columns: [
    { title: '#', key: '__select', sortable: false },
    { title: 'Form', key: 'formName', width: 260 },
    { title: 'Menu', key: 'menuLabel', width: 220 },
    { title: 'Allocations', key: 'allocations_count', align: 'center', width: 120 },
    { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
  ],
  filters: [
    { key: 'formName', label: 'Form', type: 'text', accessor: row => row.formName },
    { key: 'menuLabel', label: 'Menu', type: 'text', accessor: row => row.menuLabel },
  ],
  searchPlaceholder: 'Search Form',
  reportTitle: 'Form Report',
  selectedReportTitle: 'Form - Selected Records Report',
  exportCellValue: (row, key) => {
    if (key === 'formName') return row.formName || ''
    if (key === 'menuLabel') return row.menuLabel || ''
    if (key === 'allocations_count') return row.allocations_count ?? 0
    if (key === 'status') return Number(row.status) === 1 ? 'Active' : 'Inactive'
    
    return row[key] ?? ''
  },
})

const { refresh } = table

watch(table.statusFilter, value => { statusFilter.value = value }, { immediate: true })
onBeforeUnmount(() => table.table.stop())

const isFormDialogVisible = ref(false)
const isSavingForm = ref(false)
const formBeingEdited = ref(null)
const formRef = ref(null)
const emptyForm = () => ({ formName: '', menuID: null, status: 1 })
const formModel = ref(emptyForm())

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (formBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (formBeingEdited.value ? `/forms/${formBeingEdited.value.formID}` : '/forms')),
  data: formModel,
  payload: () => formModel.value,
  validationTimeout: 500,
})

watch(isFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
  }
})

const formOriginal = ref(null)

const isFormDirty = computed(() => {
  if (!formOriginal.value)
    return false

  return JSON.stringify(formModel.value) !== JSON.stringify(formOriginal.value)
})

const menuOptions = computed(() =>
  menuCatalogue.value
    .filter(m => m.hrefAction || !m.parentMenuID)
    .map(m => ({ title: m.menuName, value: m.menuID })),
)

const openAddForm = () => {
  formBeingEdited.value = null
  formModel.value = emptyForm()
  formOriginal.value = null
  formRef.value?.resetValidation()
  isFormDialogVisible.value = true
}

const openEditForm = formItem => {
  formBeingEdited.value = formItem
  formModel.value = {
    formName: formItem.formName,
    menuID: formItem.menuID,
    status: Number(formItem.status) === 1 ? 1 : 0,
  }
  formOriginal.value = { ...formModel.value }
  isFormDialogVisible.value = true
}

const closeForm = async () => {
  if (isFormDirty.value) {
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

  isFormDialogVisible.value = false
}

const saveForm = async () => {
  if (isSavingForm.value)
    return

  const { valid } = await formRef.value?.validate()
  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingForm.value = true
  try {
    if (formBeingEdited.value)
      await $api(`/forms/${formBeingEdited.value.formID}`, { method: 'PUT', body: formModel.value })
    else
      await $api('/forms', { method: 'POST', body: formModel.value })

    toastSuccess(formBeingEdited.value
      ? 'Form updated successfully.'
      : 'Form added successfully. Button allocations were auto-granted to the default role.')
    isFormDialogVisible.value = false
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const data = err?.response?._data

    toastError(data?.message || 'Unable to save form.')
  }
  finally {
    isSavingForm.value = false
  }
}

const removeForm = async formItem => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete form "${formItem.formName}" and its button allocations?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/forms/${formItem.formID}`, { method: 'DELETE' })
    toastSuccess('Form deleted successfully.')
    await refresh()
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Unable to delete form.')
  }
}

fetchMenus()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Forms"
        subject="acl-forms"
        search-placeholder="Search Form"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'acl-forms')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddForm"
              >
                Add Form
              </VBtn>
            </template>
            <span>Add Form</span>
          </VTooltip>
        </template>

        <template #cell-formName="{ row }">
          <div class="d-flex flex-column">
            <span class="font-weight-medium">{{ row.formName }}</span>
            <span class="text-xs text-disabled">ID: {{ row.formID }}</span>
          </div>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'acl-forms')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'acl-forms')"
              title="Delete Row"
              color="#FF4C51"
              @click="removeForm(row)"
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
      v-model="isFormDialogVisible"
      max-width="600"
      :persistent="isFormDirty"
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
                icon="tabler-window"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ formBeingEdited ? 'Edit Form' : 'Add Form' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ formBeingEdited ? formBeingEdited.formName : 'Map a form (route name) to a menu.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeForm">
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
            ref="formRef"
            @submit.prevent="saveForm"
          >
            <VTextField
              v-model="formModel.formName"
              :error-messages="precogErrors.formName"
              label="Form Name (route name)"
              placeholder="e.g. acl-roles"
              autocomplete="off"
              density="comfortable"
              class="mb-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('formName')"
              @blur="validatePrecog('formName', { immediate: true })"
            />

            <VSelect
              v-model="formModel.menuID"
              :error-messages="precogErrors.menuID"
              label="Menu"
              :items="menuOptions"
              density="comfortable"
              class="mb-4"
              :rules="[requiredValidator]"
              @update:model-value="validatePrecog('menuID')"
              @blur="validatePrecog('menuID', { immediate: true })"
            />

            <div class="d-flex align-center justify-space-between mt-2">
              <div class="text-sm font-weight-medium">
                Status : {{ formModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="formModel.status"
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
                @click="closeForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingForm"
              >
                {{ formBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>
