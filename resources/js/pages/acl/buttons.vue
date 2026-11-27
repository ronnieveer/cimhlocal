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
    subject: 'acl-buttons',
  },
})

const { success: toastSuccess, error: toastError } = useToast()

const statusFilter = ref('active')

const fetchButtons = async () => {
  const res = await $api('/buttons')

  const list = (res.buttons || []).filter(button => {
    if (statusFilter.value === 'all')
      return true

    return statusFilter.value === 'active'
      ? Number(button.status) === 1
      : Number(button.status) !== 1
  })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const buttonTable = useCimhTable({
  endpoint: '/buttons',
  primaryKey: 'formButtonID',
  defaultSort: { key: 'formButtonID', order: 'asc' },
  searchMode: 'local',
  localSearchKeys: ['formButtonName', 'buttonIDName'],
  serverParams: () => ({ status: statusFilter.value }),
  fetchFn: fetchButtons,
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
} = buttonTable

onBeforeUnmount(() => buttonTable.stop())

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'Button', key: 'formButtonName' },
  { title: 'CSS / ID Name', key: 'buttonIDName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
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
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.formButtonID)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.formButtonID)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.formButtonID))
    next.delete(row.formButtonID)
  else
    next.add(row.formButtonID)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.formButtonID)
    else
      next.delete(r.formButtonID)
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
  const e = buttonTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// ---------------------------------------------------------------------------
// Add / edit button dialog
// ---------------------------------------------------------------------------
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

const deleteSelected = async () => {
  const ids = [...selectedIds.value]

  if (!ids.length)
    return

  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete ${ids.length} selected button(s)?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete them!',
  })

  if (!isConfirmed)
    return

  const results = await Promise.allSettled(ids.map(id => $api(`/buttons/${id}`, { method: 'DELETE' })))
  const failed = results.filter(r => r.status === 'rejected').length
  const deleted = results.length - failed

  selectedIds.value = new Set()
  selectAllActive.value = false

  if (failed)
    toastError(`Deleted ${deleted} button(s). ${failed} failed.`)
  else
    toastSuccess(`Deleted ${deleted} button(s) successfully.`)

  await refresh()
}

// ---------------------------------------------------------------------------
// Export (Excel / PDF) - mirrors the master pages
// ---------------------------------------------------------------------------
const exportCellValue = (row, key) => {
  if (key === 'formButtonID') return row.formButtonID
  if (key === 'formButtonName') return row.formButtonName
  if (key === 'buttonIDName') return row.buttonIDName || ''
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

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.formButtonID))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (list = exportRows.value) => {
  const worksheet = XLSX.utils.json_to_sheet(list)
  const workbook = XLSX.utils.book_new()

  XLSX.utils.book_append_sheet(workbook, worksheet, 'Buttons')
  XLSX.writeFile(workbook, `button_report_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (list = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const head = list.length ? [Object.keys(list[0])] : []
  const body = list.map(row => Object.values(row))

  autoTable(doc, { head, body })
  doc.save(`button_report_${exportTimestamp()}.pdf`)
}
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
              title="Buttons"
              :info="menuInfo('acl-buttons')"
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
                placeholder="Search Button"
              />
            </div>

            <!-- 👉 Action buttons on right side of search -->
            <div class="d-flex align-center gap-2">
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
                    Add
                  </VBtn>
                </template>
                <span>Add Button</span>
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
                  v-for="button in rows"
                  :key="button.formButtonID"
                >
                  <td
                    v-show="showSelectColumn"
                    class="cimh-table__select-cell"
                  >
                    <VCheckboxBtn
                      :model-value="selectedIds.has(button.formButtonID)"
                      title="Select Row"
                      @update:model-value="toggleRowSelect(button)"
                    />
                  </td>

                  <template
                    v-for="column in visibleHeaders"
                    :key="column.key"
                  >
                    <td v-if="column.key === 'formButtonID'">
                      <VChip size="small">
                        {{ button.formButtonID }}
                      </VChip>
                    </td>

                    <td v-else-if="column.key === 'formButtonName'">
                      <span class="font-weight-medium">{{ button.formButtonName }}</span>
                    </td>

                    <td v-else-if="column.key === 'buttonIDName'">
                      <code class="text-xs">{{ button.buttonIDName || '—' }}</code>
                    </td>

                    <td
                      v-else-if="column.key === 'status'"
                      class="cimh-table__status-cell"
                    >
                      <VChip
                        :color="Number(button.status) === 1 ? 'success' : 'error'"
                        size="small"
                      >
                        {{ Number(button.status) === 1 ? 'Active' : 'Inactive' }}
                      </VChip>
                    </td>

                    <td
                      v-else-if="column.key === 'actions'"
                      class="cimh-table__actions-cell"
                    >
                      <div class="d-flex align-center gap-x-1">
                        <IconBtn
                          v-if="$can('update', 'acl-buttons')"
                          title="Edit Button"
                          color="#00BAD1"
                          @click="openEditButtonForm(button)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-pencil"
                          />
                        </IconBtn>

                        <IconBtn
                          v-if="$can('delete', 'acl-buttons')"
                          title="Delete Button"
                          color="#FF4C51"
                          @click="removeButton(button)"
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
            v-if="!buttonTable.isScrollMode.value"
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
                  v-if="$can('export', 'acl-buttons')"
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
                  v-if="$can('delete', 'acl-buttons')"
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

    <!-- Add / Edit button -->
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

<style scoped>
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
