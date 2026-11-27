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
    subject: 'acl-menus',
  },
})

const { success: toastSuccess, error: toastError } = useToast()

const statusFilter = ref('active')

// Full catalogue (active + inactive) used by the dialog's parent picker; the
// table itself only renders the status-filtered slice.
const menuCatalogue = ref([])

const fetchMenus = async () => {
  const res = await $api('/menus')

  menuCatalogue.value = res.menus || []

  const list = menuCatalogue.value
    .map(menu => ({
      ...menu,
      parentLabel: menu.parent?.menuName || '—',
    }))
    .filter(menu => {
      if (statusFilter.value === 'all')
        return true

      return statusFilter.value === 'active'
        ? Number(menu.status) === 1
        : Number(menu.status) !== 1
    })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const menuTable = useCimhTable({
  endpoint: '/menus',
  primaryKey: 'menuID',
  defaultSort: { key: 'menuID', order: 'desc' },
  searchMode: 'local',
  localSearchKeys: ['menuName', 'parentLabel', 'headingName', 'iconClass', 'hrefAction'],
  serverParams: () => ({ status: statusFilter.value }),
  fetchFn: fetchMenus,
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
} = menuTable

onBeforeUnmount(() => menuTable.stop())

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'Menu', key: 'menuName' },
  { title: 'Parent', key: 'parentLabel' },
  { title: 'Heading', key: 'headingName' },
  { title: 'Icon', key: 'iconClass', sortable: false, align: 'center', width: 80 },
  { title: 'Route / Action', key: 'hrefAction' },
  { title: 'Index', key: 'indexNo', align: 'center', width: 90 },
  { title: 'Children', key: 'children_count', align: 'center', width: 100 },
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
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.menuID)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.menuID)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.menuID))
    next.delete(row.menuID)
  else
    next.add(row.menuID)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.menuID)
    else
      next.delete(r.menuID)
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
  const e = menuTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// ---------------------------------------------------------------------------
// Add / edit menu dialog
// ---------------------------------------------------------------------------
const isMenuFormDialogVisible = ref(false)
const isSavingMenu = ref(false)
const menuBeingEdited = ref(null)
const menuFormRef = ref(null)

const emptyForm = () => ({
  menuName: '',
  headingName: '',
  parentMenuID: null,
  iconClass: '',
  hrefAction: '',
  description: '',
  indexNo: 0,
  status: 1,
})

const menuFormModel = ref(emptyForm())

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (menuBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (menuBeingEdited.value ? `/menus/${menuBeingEdited.value.menuID}` : '/menus')),
  data: menuFormModel,
  payload: () => menuFormModel.value,
  validationTimeout: 500,
})

watch(isMenuFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
  }
})

const menuOriginal = ref(null)

const isMenuDirty = computed(() => {
  if (!menuOriginal.value)
    return false

  return JSON.stringify(menuFormModel.value) !== JSON.stringify(menuOriginal.value)
})

const parentOptions = computed(() =>
  menuCatalogue.value
    .filter(m => m.parentMenuID === null && m.menuID !== menuBeingEdited.value?.menuID)
    .map(m => ({ title: m.menuName, value: m.menuID })),
)

const openAddMenuForm = () => {
  menuBeingEdited.value = null
  menuFormModel.value = { ...emptyForm(), indexNo: menuCatalogue.value.length + 1 }
  menuOriginal.value = null
  menuFormRef.value?.resetValidation()
  isMenuFormDialogVisible.value = true
}

const openEditMenuForm = menu => {
  menuBeingEdited.value = menu
  menuFormModel.value = {
    menuName: menu.menuName,
    headingName: menu.headingName || '',
    parentMenuID: menu.parentMenuID || null,
    iconClass: menu.iconClass || '',
    hrefAction: menu.hrefAction || '',
    description: menu.description || '',
    indexNo: menu.indexNo ?? 0,
    status: Number(menu.status) === 1 ? 1 : 0,
  }
  menuOriginal.value = { ...menuFormModel.value }
  isMenuFormDialogVisible.value = true
}

const closeMenuForm = async () => {
  if (isMenuDirty.value) {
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

  isMenuFormDialogVisible.value = false
}

const saveMenu = async () => {
  if (isSavingMenu.value)
    return

  const { valid } = await menuFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingMenu.value = true
  try {
    if (menuBeingEdited.value)
      await $api(`/menus/${menuBeingEdited.value.menuID}`, { method: 'PUT', body: menuFormModel.value })
    else
      await $api('/menus', { method: 'POST', body: menuFormModel.value })

    toastSuccess(menuBeingEdited.value ? 'Menu updated successfully.' : 'Menu added successfully. Button allocations were auto-granted to the default role.')
    isMenuFormDialogVisible.value = false
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    toastError(err?.response?._data?.message || 'Unable to save menu.')
  }
  finally {
    isSavingMenu.value = false
  }
}

const removeMenu = async menu => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete menu "${menu.menuName}" and its forms?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/menus/${menu.menuID}`, { method: 'DELETE' })
    toastSuccess('Menu deleted successfully.')
    await refresh()
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Unable to delete menu.')
  }
}

const deleteSelected = async () => {
  const ids = [...selectedIds.value]

  if (!ids.length)
    return

  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete ${ids.length} selected menu(s)?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete them!',
  })

  if (!isConfirmed)
    return

  const results = await Promise.allSettled(ids.map(id => $api(`/menus/${id}`, { method: 'DELETE' })))
  const failed = results.filter(r => r.status === 'rejected').length
  const deleted = results.length - failed

  selectedIds.value = new Set()
  selectAllActive.value = false

  if (failed)
    toastError(`Deleted ${deleted} menu(s). ${failed} failed.`)
  else
    toastSuccess(`Deleted ${deleted} menu(s) successfully.`)

  await refresh()
}

// ---------------------------------------------------------------------------
// Export (Excel / PDF) - mirrors the master pages
// ---------------------------------------------------------------------------
const exportCellValue = (row, key) => {
  if (key === 'menuName') return row.menuName
  if (key === 'parentLabel') return row.parentLabel
  if (key === 'headingName') return row.headingName || ''
  if (key === 'iconClass') return row.iconClass || ''
  if (key === 'hrefAction') return row.hrefAction || ''
  if (key === 'indexNo') return row.indexNo ?? ''
  if (key === 'children_count') return row.children_count ?? 0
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

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.menuID))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (list = exportRows.value) => {
  const worksheet = XLSX.utils.json_to_sheet(list)
  const workbook = XLSX.utils.book_new()

  XLSX.utils.book_append_sheet(workbook, worksheet, 'Menus')
  XLSX.writeFile(workbook, `menu_report_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (list = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const head = list.length ? [Object.keys(list[0])] : []
  const body = list.map(row => Object.values(row))

  autoTable(doc, { head, body })
  doc.save(`menu_report_${exportTimestamp()}.pdf`)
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
              title="Menus"
              :info="menuInfo('acl-menus')"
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
                placeholder="Search Menu"
              />
            </div>

            <!-- 👉 Action buttons on right side of search -->
            <div class="d-flex align-center gap-2">
              <VTooltip
                v-if="$can('create', 'acl-menus')"
                location="top"
                open-delay="0"
              >
                <template #activator="{ props: tooltipProps }">
                  <VBtn
                    v-bind="tooltipProps"
                    prepend-icon="tabler-plus"
                    color="primary"
                    @click="openAddMenuForm"
                  >
                    Add
                  </VBtn>
                </template>
                <span>Add Menu</span>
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
                  v-for="menu in rows"
                  :key="menu.menuID"
                >
                  <td
                    v-show="showSelectColumn"
                    class="cimh-table__select-cell"
                  >
                    <VCheckboxBtn
                      :model-value="selectedIds.has(menu.menuID)"
                      title="Select Row"
                      @update:model-value="toggleRowSelect(menu)"
                    />
                  </td>

                  <template
                    v-for="column in visibleHeaders"
                    :key="column.key"
                  >
                    <td v-if="column.key === 'menuName'">
                      <span class="font-weight-medium">{{ menu.menuName }}</span>
                    </td>

                    <td v-else-if="column.key === 'parentLabel'">
                      <span class="text-xs">{{ menu.parentLabel }}</span>
                    </td>

                    <td v-else-if="column.key === 'headingName'">
                      <VChip
                        v-if="menu.headingName"
                        color="primary"
                        variant="tonal"
                        size="small"
                      >
                        {{ menu.headingName }}
                      </VChip>
                      <span v-else>&mdash;</span>
                    </td>

                    <td
                      v-else-if="column.key === 'iconClass'"
                      class="text-center"
                    >
                      <VIcon
                        v-if="menu.iconClass"
                        :icon="menu.iconClass"
                        size="18"
                      />
                      <span v-else>&mdash;</span>
                    </td>

                    <td v-else-if="column.key === 'hrefAction'">
                      <code class="text-xs">{{ menu.hrefAction || '—' }}</code>
                    </td>

                    <td
                      v-else-if="column.key === 'indexNo'"
                      class="text-center"
                    >
                      {{ menu.indexNo }}
                    </td>

                    <td
                      v-else-if="column.key === 'children_count'"
                      class="text-center"
                    >
                      {{ menu.children_count ?? 0 }}
                    </td>

                    <td
                      v-else-if="column.key === 'status'"
                      class="cimh-table__status-cell"
                    >
                      <VChip
                        :color="Number(menu.status) === 1 ? 'success' : 'error'"
                        size="small"
                      >
                        {{ Number(menu.status) === 1 ? 'Active' : 'Inactive' }}
                      </VChip>
                    </td>

                    <td
                      v-else-if="column.key === 'actions'"
                      class="cimh-table__actions-cell"
                    >
                      <div class="d-flex align-center gap-x-1">
                        <IconBtn
                          v-if="$can('update', 'acl-menus')"
                          title="Edit Menu"
                          color="#00BAD1"
                          @click="openEditMenuForm(menu)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-pencil"
                          />
                        </IconBtn>

                        <IconBtn
                          v-if="$can('delete', 'acl-menus')"
                          title="Delete Menu"
                          color="#FF4C51"
                          @click="removeMenu(menu)"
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
            v-if="!menuTable.isScrollMode.value"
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
                  v-if="$can('export', 'acl-menus')"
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
                  v-if="$can('delete', 'acl-menus')"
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

    <!-- Add / Edit menu -->
    <VDialog
      v-model="isMenuFormDialogVisible"
      max-width="720"
      :persistent="isMenuDirty"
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
                icon="tabler-layout-list"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ menuBeingEdited ? 'Edit Menu' : 'Add Menu' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ menuBeingEdited ? menuBeingEdited.menuName : 'Fill in the details to add a new menu.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeMenuForm">
              <VIcon
                icon="tabler-x"
                size="22"
              />
            </IconBtn>
          </template>
        </VCardItem>

        <VDivider />

        <PerfectScrollbar style="max-block-size: 68vh;">
          <VCardText class="pa-6">
            <VForm
              ref="menuFormRef"
              @submit.prevent="saveMenu"
            >
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.menuName"
                    :error-messages="precogErrors.menuName"
                    label="Menu Name"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('menuName')"
                    @blur="validatePrecog('menuName', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VSelect
                    v-model="menuFormModel.parentMenuID"
                    :error-messages="precogErrors.parentMenuID"
                    label="Parent Menu"
                    :items="parentOptions"
                    clearable
                    density="comfortable"
                    hint="Leave empty for a top-level menu"
                    persistent-hint
                    @update:model-value="validatePrecog('parentMenuID')"
                    @blur="validatePrecog('parentMenuID', { immediate: true })"
                  />
                </VCol>

                <VCol
                  v-if="!menuFormModel.parentMenuID"
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.headingName"
                    :error-messages="precogErrors.headingName"
                    label="Heading Name (optional)"
                    placeholder="e.g. Masters"
                    density="comfortable"
                    hint="Shown as a section title above this menu in the sidebar"
                    persistent-hint
                    @update:model-value="validatePrecog('headingName')"
                    @blur="validatePrecog('headingName', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.iconClass"
                    :error-messages="precogErrors.iconClass"
                    label="Icon Class"
                    placeholder="e.g. tabler-home"
                    density="comfortable"
                    @update:model-value="validatePrecog('iconClass')"
                    @blur="validatePrecog('iconClass', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.hrefAction"
                    :error-messages="precogErrors.hrefAction"
                    label="Route Name / Action"
                    placeholder="e.g. dashboard"
                    density="comfortable"
                    :rules="menuFormModel.parentMenuID ? [requiredValidator] : []"
                    @update:model-value="validatePrecog('hrefAction')"
                    @blur="validatePrecog('hrefAction', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model.number="menuFormModel.indexNo"
                    :error-messages="precogErrors.indexNo"
                    label="Sort Index"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('indexNo')"
                    @blur="validatePrecog('indexNo', { immediate: true })"
                  />
                </VCol>

                <VCol cols="12">
                  <VTextarea
                    v-model="menuFormModel.description"
                    :error-messages="precogErrors.description"
                    label="Description"
                    placeholder="Shown as the (i) hover tooltip on this menu's page header"
                    rows="3"
                    auto-grow
                    density="comfortable"
                    :counter="1000"
                    :rules="[v => !v || v.length <= 1000 || 'Maximum 1000 characters']"
                    @update:model-value="validatePrecog('description')"
                    @blur="validatePrecog('description', { immediate: true })"
                  />
                </VCol>
              </VRow>

              <div class="d-flex align-center gap-2 mt-6">
                <div class="text-sm font-weight-medium">
                  Status : {{ menuFormModel.status === 1 ? 'Active' : 'Inactive' }}
                </div>
                <VSwitch
                  v-model="menuFormModel.status"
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
                  @click="closeMenuForm"
                >
                  Cancel
                </VBtn>
                <VBtn
                  type="submit"
                  :loading="isSavingMenu"
                >
                  {{ menuBeingEdited ? 'Update' : 'Save' }}
                </VBtn>
              </div>
            </VForm>
          </VCardText>
        </PerfectScrollbar>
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
