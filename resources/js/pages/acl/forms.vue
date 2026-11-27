<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import Swal from 'sweetalert2'
import * as XLSX from 'xlsx'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

definePage({
  meta: {
    action: 'read',
    subject: 'acl-forms',
  },
})

const { success: toastSuccess, error: toastError } = useToast()

const statusFilter = ref('active')

const menuCatalogue = ref([])

const fetchForms = async () => {
  const res = await $api('/forms')

  const list = (res.forms || [])
    .map(form => ({
      ...form,
      menuLabel: form.menu?.menuName || '—',
    }))
    .filter(form => {
      if (statusFilter.value === 'all')
        return true

      return statusFilter.value === 'active'
        ? Number(form.status) === 1
        : Number(form.status) !== 1
    })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const fetchMenus = async () => {
  try {
    const res = await $api('/menus')

    menuCatalogue.value = res.menus || []
  }
  catch {
    toastError('Failed to load menus.')
  }
}

const formTable = useCimhTable({
  endpoint: '/forms',
  primaryKey: 'formID',
  defaultSort: { key: 'formName', order: 'asc' },
  searchMode: 'local',
  localSearchKeys: ['formName', 'menuLabel'],
  serverParams: () => ({ status: statusFilter.value }),
  fetchFn: fetchForms,
})

const {
  search,
  sort,
  setSort,
  itemsPerPage,
  page,
  rows,
  sortedLocal,
  visibleTotal,
  initialLoading,
  refresh,
} = formTable

onBeforeUnmount(() => formTable.stop())

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'Form', key: 'formName' },
  { title: 'Menu', key: 'menuLabel' },
  { title: 'Allocations', key: 'allocations_count', align: 'center', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 140, class: 'cimh-table__actions-cell' },
]

const hiddenColumns = ref(['__select'])

const visibleHeaders = computed(() =>
  allHeaders.filter(h =>
    h.key !== '__select' && !hiddenColumns.value.includes(h.key),
  ),
)

const showSelectColumn = computed(() => !hiddenColumns.value.includes('__select'))


const nativeColumns = computed(() =>
  visibleHeaders.value.map(h => ({
    key: h.key,
    title: h.title,
    sortable: h.sortable !== false,
    ...(h.align ? { align: h.align } : {}),
    ...(h.width ? { width: h.width } : {}),
    ...(h.class ? { class: h.class } : {}),
  })),
)

const toggleColumn = key => {
  hiddenColumns.value = hiddenColumns.value.includes(key)
    ? hiddenColumns.value.filter(k => k !== key)
    : [...hiddenColumns.value, key]
}

const selectedIds = ref(new Set())

const selectAllActive = ref(false)

const allSelected = computed(() =>
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.formID)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.formID)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.formID))
    next.delete(row.formID)
  else
    next.add(row.formID)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.formID)
    else
      next.delete(r.formID)
  })

  selectedIds.value = next
}

watch(showSelectColumn, visible => {
  if (!visible) {
    selectedIds.value = new Set()
    selectAllActive.value = false
  }
})

const colspanCount = computed(() =>
  visibleHeaders.value.length + (showSelectColumn.value ? 1 : 0),
)

const errorText = computed(() => {
  const e = formTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// ---------------------------------------------------------------------------
// Add / edit form dialog
// ---------------------------------------------------------------------------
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

    toastError(data?.message || data?.errors?.formName?.[0] || 'Unable to save form.')
  }
  finally {
    isSavingForm.value = false
  }
}

const removeForm = async formItem => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete form "${formItem.formName}"?`,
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

const deleteSelected = async () => {
  const ids = [...selectedIds.value]

  if (!ids.length)
    return

  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete ${ids.length} selected form(s)?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete them!',
  })

  if (!isConfirmed)
    return

  const results = await Promise.allSettled(ids.map(id => $api(`/forms/${id}`, { method: 'DELETE' })))
  const failed = results.filter(r => r.status === 'rejected').length
  const deleted = results.length - failed

  selectedIds.value = new Set()
  selectAllActive.value = false

  if (failed)
    toastError(`Deleted ${deleted} form(s). ${failed} failed.`)
  else
    toastSuccess(`Deleted ${deleted} form(s) successfully.`)

  await refresh()
}

// ---------------------------------------------------------------------------
// Export (Excel / PDF) - mirrors the master pages
// ---------------------------------------------------------------------------
const exportCellValue = (row, key) => {
  if (key === 'formName') return row.formName
  if (key === 'menuLabel') return row.menuLabel
  if (key === 'allocations_count') return row.allocations_count ?? 0
  if (key === 'status') return Number(row.status) === 1 ? 'Active' : 'Inactive'

  return row[key] ?? ''
}

const putExportShape = list => list.map(row => {
  const shape = {}

  visibleHeaders.value.forEach(header => {
    if (header.key === 'actions') return
    shape[header.title] = exportCellValue(row, header.key)
  })

  return shape
})

const exportRows = computed(() => putExportShape(sortedLocal.value))

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.formID))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (list = exportRows.value) => {
  const worksheet = XLSX.utils.json_to_sheet(list)
  const workbook = XLSX.utils.book_new()

  XLSX.utils.book_append_sheet(workbook, worksheet, 'Forms')
  XLSX.writeFile(workbook, `form_report_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (list = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const head = list.length ? [Object.keys(list[0])] : []
  const body = list.map(row => Object.values(row))

  autoTable(doc, { head, body })
  doc.save(`form_report_${exportTimestamp()}.pdf`)
}

fetchMenus()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex align-center flex-wrap gap-4">
          <!-- 👉 Left: show/hide columns + rows per page + status filter -->
          <div class="d-flex align-center flex-wrap gap-4">
            <VMenu :close-on-content-click="false">
              <template #activator="{ props: menuProps }">
                <VTooltip
                  location="top"
                  open-delay="0"
                >
                  <template #activator="{ props: tooltipProps }">
                    <IconBtn v-bind="{ ...menuProps, ...tooltipProps }">
                      <VIcon
                        size="22"
                        icon="tabler-filter"
                      />
                    </IconBtn>
                  </template>
                  <span>Show / hide columns</span>
                </VTooltip>
              </template>

              <PerfectScrollbar
                :options="{ wheelPropagation: false }"
                style="max-block-size: 12.5rem;"
              >
                <VList class="py-1">
                  <VListItem
                    v-for="header in allHeaders"
                    :key="header.key"
                    :title="header.title"
                    :class="{ 'text-disabled': hiddenColumns.includes(header.key) }"
                  >
                    <template #prepend>
                      <VCheckboxBtn
                        :model-value="!hiddenColumns.includes(header.key)"
                        @click.stop
                        @update:model-value="toggleColumn(header.key)"
                      />
                    </template>
                  </VListItem>
                </VList>
              </PerfectScrollbar>
            </VMenu>

            <PageTitle
              no-margin
              title="Forms"
              :info="menuInfo('acl-forms')"
            />
          </div>

          <VSpacer />

          <div class="d-flex align-center flex-wrap gap-4 ms-auto">
            <AppSelect
              v-model="itemsPerPage"
              :items="[5, 10, 25, 50, 100, { title: 'All', value: -1 }]"
              hide-details
              density="compact"
              style="inline-size: 5.5rem;"
            />

            <AppSelect
              v-model="statusFilter"
              :items="[
                { title: 'Active', value: 'active' },
                { title: 'Inactive', value: 'inactive' },
                { title: 'All', value: 'all' },
              ]"
              hide-details
              density="compact"
              style="inline-size: 7rem;"
            />

            <div
              class="search-field"
              style="inline-size: 17rem;"
            >
              <AppTextField
                v-model="search"
                density="compact"
                prepend-inner-icon="tabler-search"
                placeholder="Search Form"
              />
            </div>

            <!-- 👉 Action buttons on right side of search -->
            <div class="d-flex align-center gap-2">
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
                    Add
                  </VBtn>
                </template>
                <span>Add Form</span>
              </VTooltip>
            </div>
          </div>
        </VCardText>



        <VDivider />

        <div class="cimh-table-wrap">
          <table class="cimh-table">
            <CimhTableHeader
              :columns="nativeColumns"
              :sort="sort"
              :selectable="showSelectColumn"
              :select-all-model="allSelected"
              :select-all-indeterminate="someSelected && !allSelected"
              @update:sort="setSort"
              @update:select-all="toggleSelectAll"
            />

            <CimhTableBody
              :empty="!rows.length && !initialLoading"
              :error="errorText"
              :colspan="colspanCount"
              :columns="visibleHeaders"
              :select-column="showSelectColumn"
              @retry="refresh"
            >
              <template #default>
                <tr
                  v-for="formItem in rows"
                  :key="formItem.formID"
                >
                  <td
                    v-show="showSelectColumn"
                    class="cimh-table__select-cell"
                  >
                    <VCheckboxBtn
                      :model-value="selectedIds.has(formItem.formID)"
                      title="Select Row"
                      @update:model-value="toggleRowSelect(formItem)"
                    />
                  </td>

                  <template
                    v-for="column in visibleHeaders"
                    :key="column.key"
                  >
                    <td v-if="column.key === 'formName'">
                      <code class="text-xs font-weight-medium">{{ formItem.formName }}</code>
                    </td>

                    <td v-else-if="column.key === 'menuLabel'">
                      <span class="text-xs">{{ formItem.menuLabel }}</span>
                    </td>

                    <td
                      v-else-if="column.key === 'allocations_count'"
                      class="text-center"
                    >
                      {{ formItem.allocations_count ?? 0 }}
                    </td>

                    <td
                      v-else-if="column.key === 'status'"
                      class="cimh-table__status-cell"
                    >
                      <VChip
                        :color="Number(formItem.status) === 1 ? 'success' : 'error'"
                        size="small"
                      >
                        {{ Number(formItem.status) === 1 ? 'Active' : 'Inactive' }}
                      </VChip>
                    </td>

                    <td
                      v-else-if="column.key === 'actions'"
                      class="cimh-table__actions-cell"
                    >
                      <div class="d-flex align-center gap-x-1">
                        <IconBtn
                          v-if="$can('update', 'acl-forms')"
                          title="Edit Form"
                          color="#00BAD1"
                          @click="openEditForm(formItem)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-pencil"
                          />
                        </IconBtn>

                        <IconBtn
                          v-if="$can('delete', 'acl-forms')"
                          title="Delete Form"
                          color="#FF4C51"
                          @click="removeForm(formItem)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-trash"
                          />
                        </IconBtn>
                      </div>
                    </td>
                  </template>
                </tr>
              </template>
            </CimhTableBody>
          </table>
        </div>

        <div class="position-relative">
          <TablePagination
            v-if="!formTable.isScrollMode.value"
            v-model:page="page"
            compact
            :items-per-page="itemsPerPage"
            :total-items="visibleTotal"
          />

          <div
            v-if="showSelectColumn && selectedIds.size"
            class="position-absolute top-0 bottom-0 left-0 right-0 d-flex align-center justify-center flex-wrap gap-x-4 gap-y-2 px-4 pointer-events-none"
          >
            <VIcon
              icon="tabler-checkbox-checked"
              color="#545CD8"
              size="20"
            />

            <span class="text-body-2 font-weight-medium">
              {{ selectedIds.size }} selected
            </span>

            <VMenu
              location="top"
              :close-on-content-click="false"
            >
              <template #activator="{ props: menuProps }">
                <VBtn
                  v-bind="menuProps"
                  color="#545CD8"
                  style="pointer-events: auto"
                  prepend-icon="tabler-list-details"
                  append-icon="tabler-chevron-down"
                >
                  Actions
                </VBtn>
              </template>

              <VList class="py-1">
                <VMenu
                  v-if="$can('export', 'acl-forms')"
                  location="right"
                  open-on-hover
                >
                  <template #activator="{ props: subMenuProps }">
                    <VListItem
                      v-bind="subMenuProps"
                      prepend-icon="tabler-file-export"
                      title="Export"
                    >
                      <template #append>
                        <VIcon
                          icon="tabler-chevron-right"
                          size="18"
                        />
                      </template>
                    </VListItem>
                  </template>

                  <VList class="py-1">
                    <VListItem
                      prepend-icon="tabler-file-spreadsheet"
                      title="Excel"
                      @click="exportToExcel(selectedExportRows)"
                    />
                    <VListItem
                      prepend-icon="tabler-file-type-pdf"
                      title="PDF"
                      @click="exportToPdf(selectedExportRows)"
                    />
                  </VList>
                </VMenu>

                <VListItem
                  v-if="$can('delete', 'acl-forms')"
                  @click="deleteSelected"
                >
                  <template #prepend>
                    <VIcon
                      icon="tabler-trash"
                      color="#FF4C51"
                    />
                  </template>
                  Delete
                </VListItem>
              </VList>
            </VMenu>
          </div>
        </div>
      </VCard>
    </VCol>

    <!-- Add / Edit form -->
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

<style scoped>
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
