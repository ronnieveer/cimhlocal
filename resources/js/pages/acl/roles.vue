<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import { can } from '@layouts/plugins/casl'
import Swal from 'sweetalert2'
import * as XLSX from 'xlsx'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

definePage({
  meta: {
    action: 'read',
    subject: 'acl-roles',
  },
})

const { success: toastSuccess, error: toastError } = useToast()

const statusFilter = ref('active')

const roleTableWrapRef = ref(null)

// Roles index returns the full lightweight set - the table runs fully in
// local mode (search / sort / paginate in the browser), exactly like the
// master pages; only the active/inactive filter is applied on fetch.
const fetchRoles = async () => {
  const res = await $api('/roles')

  const list = (res.roles || []).filter(role => {
    if (statusFilter.value === 'all')
      return true

    return statusFilter.value === 'active'
      ? Number(role.status) === 1
      : Number(role.status) !== 1
  })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const roleTable = useCimhTable({
  endpoint: '/roles',
  primaryKey: 'userRoleID',
  defaultSort: { key: 'userRoleName', order: 'asc' },
  searchMode: 'local',
  localSearchKeys: ['userRoleName'],
  serverParams: () => ({ status: statusFilter.value }),
  fetchFn: fetchRoles,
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
} = roleTable

onBeforeUnmount(() => roleTable.stop())

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'Role', key: 'userRoleName' },
  { title: 'Type', key: 'ISDefault', align: 'center', width: 120 },
  { title: 'Users', key: 'users_count', align: 'center', width: 100 },
  { title: 'Grants', key: 'allocations_count', align: 'center', width: 110 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 190, class: 'cimh-table__actions-cell' },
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
    ...(h.sortKey ? { sortKey: h.sortKey } : {}),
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
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.userRoleID)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.userRoleID)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.userRoleID))
    next.delete(row.userRoleID)
  else
    next.add(row.userRoleID)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.userRoleID)
    else
      next.delete(r.userRoleID)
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
  const e = roleTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// ---------------------------------------------------------------------------
// Permission matrix catalogue (forms + button allocations + button list)
// ---------------------------------------------------------------------------
const matrixLoading = ref(false)
const permissionForms = ref([])
const buttonList = ref([])
const allocByForm = ref({})
const checked = ref([])
const copyFrom = ref(null)
const matrixSearch = ref('')

const fetchPermissions = async () => {
  matrixLoading.value = true
  try {
    const res = await $api('/roles/permissions')

    permissionForms.value = res.forms
    buttonList.value = res.buttons

    const map = {}
    for (const a of res.allocations) {
      if (!map[a.formID])
        map[a.formID] = {}
      map[a.formID][a.formButtonID] = a.formButtonAllocationID
    }
    allocByForm.value = map
  }
  catch {
    toastError('Failed to load the permission definition.')
  }
  finally {
    matrixLoading.value = false
  }
}

const filteredPermissionForms = computed(() => {
  const query = matrixSearch.value.trim().toLowerCase()

  if (!query)
    return permissionForms.value

  return permissionForms.value.filter(f =>
    String(f.formName || '').toLowerCase().includes(query)
    || String(f.menu?.menuName || '').toLowerCase().includes(query),
  )
})

const totalAllocations = computed(() =>
  Object.values(allocByForm.value).reduce((n, m) => n + Object.keys(m).length, 0),
)

// ---------------------------------------------------------------------------
// Role form view (create / edit / view share one inline form page)
// ---------------------------------------------------------------------------
const showRoleListView = ref(true)
const showRoleFormView = ref(false)
const isSavingRole = ref(false)
const roleMode = ref('create')
const roleBeingEdited = ref(null)
const roleFormRef = ref(null)

const roleFormModel = ref({ userRoleName: '', ISDefault: 'N', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (roleBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (roleBeingEdited.value ? `/roles/${roleBeingEdited.value.userRoleID}` : '/roles')),
  data: roleFormModel,
  payload: () => roleFormModel.value,
  validationTimeout: 500,
})

const roleOriginal = ref(null)

const isViewMode = computed(() => roleMode.value === 'view')

const roleFormTitle = computed(() => {
  if (roleMode.value === 'create')
    return 'Add Role'

  return roleMode.value === 'edit' ? 'Edit Role' : 'View Role'
})

const roleFormSubtitle = computed(() => {
  if (roleMode.value === 'create')
    return 'Create a role and grant its form button permissions.'

  return roleBeingEdited.value?.userRoleName || ''
})

const isRoleDirty = computed(() => {
  if (isViewMode.value || !roleOriginal.value)
    return false

  return roleFormModel.value.userRoleName !== roleOriginal.value.userRoleName
    || String(roleFormModel.value.ISDefault) !== String(roleOriginal.value.ISDefault)
    || Number(roleFormModel.value.status) !== Number(roleOriginal.value.status)
    || [...checked.value].sort().join(',') !== (roleOriginal.value.checked || []).sort().join(',')
})

const matrixEditable = computed(() =>
  !isViewMode.value
  && roleFormModel.value.ISDefault !== 'Y'
  && (roleMode.value === 'edit' ? can('update', 'acl-roles') : can('create', 'acl-roles')),
)

const copyOptions = computed(() =>
  sortedLocal.value
    .filter(r => r.userRoleID !== roleBeingEdited.value?.userRoleID && r.ISDefault !== 'Y')
    .map(r => ({ title: r.userRoleName, value: r.userRoleID })),
)

const resetRoleForm = () => {
  roleFormModel.value = { userRoleName: '', ISDefault: 'N', status: 1 }
  roleOriginal.value = null
  checked.value = []
  copyFrom.value = null
  matrixSearch.value = ''
}

const openAddRoleForm = () => {
  roleMode.value = 'create'
  roleBeingEdited.value = null
  resetRoleForm()
  roleFormRef.value?.resetValidation()
  showRoleListView.value = false
  showRoleFormView.value = true
}

const loadRoleMatrix = async roleId => {
  matrixLoading.value = true
  try {
    const res = await $api(`/roles/${roleId}/matrix`)

    checked.value = res.checked
  }
  catch {
    toastError('Failed to load the role permissions.')
  }
  finally {
    matrixLoading.value = false
  }
}

const openEditRoleForm = async role => {
  roleMode.value = 'edit'
  roleBeingEdited.value = role
  resetRoleForm()
  roleFormModel.value = {
    userRoleName: role.userRoleName,
    ISDefault: role.ISDefault === 'Y' ? 'Y' : 'N',
    status: role.status,
  }
  showRoleListView.value = false
  showRoleFormView.value = true

  if (roleFormModel.value.ISDefault === 'Y') {
    roleOriginal.value = { ...roleFormModel.value, checked: [] }

    return
  }

  await loadRoleMatrix(role.userRoleID)
  roleOriginal.value = { ...roleFormModel.value, checked: [...checked.value] }
}

const openViewRoleForm = async role => {
  roleMode.value = 'view'
  roleBeingEdited.value = role
  resetRoleForm()
  roleFormModel.value = {
    userRoleName: role.userRoleName,
    ISDefault: role.ISDefault === 'Y' ? 'Y' : 'N',
    status: role.status,
  }
  showRoleListView.value = false
  showRoleFormView.value = true

  if (roleFormModel.value.ISDefault !== 'Y')
    await loadRoleMatrix(role.userRoleID)
}

const closeRoleForm = async () => {
  if (isRoleDirty.value) {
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

  showRoleFormView.value = false
  showRoleListView.value = true
}

const saveRole = async () => {
  if (isSavingRole.value || isViewMode.value)
    return

  const { valid } = await roleFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingRole.value = true
  try {
    const body = {
      ...roleFormModel.value,
      allocations: roleFormModel.value.ISDefault === 'Y' ? [] : checked.value,
    }

    if (roleMode.value === 'edit')
      await $api(`/roles/${roleBeingEdited.value.userRoleID}`, { method: 'PUT', body })
    else
      await $api('/roles', { method: 'POST', body })

    toastSuccess(roleMode.value === 'edit' ? 'Role updated successfully.' : 'Role added successfully.')
    showRoleFormView.value = false
    showRoleListView.value = true
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const data = err?.response?._data

    toastError(data?.message || data?.errors?.userRoleName?.[0] || 'Unable to save role.')
  }
  finally {
    isSavingRole.value = false
  }
}

const removeRole = async role => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete role "${role.userRoleName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/roles/${role.userRoleID}`, { method: 'DELETE' })
    toastSuccess('Role deleted successfully.')
    await refresh()
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Unable to delete role.')
  }
}

const deleteSelected = async () => {
  const ids = [...selectedIds.value]

  if (!ids.length)
    return

  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete ${ids.length} selected role(s)?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete them!',
  })

  if (!isConfirmed)
    return

  const results = await Promise.allSettled(ids.map(id => $api(`/roles/${id}`, { method: 'DELETE' })))
  const failed = results.filter(r => r.status === 'rejected').length
  const deleted = results.length - failed

  selectedIds.value = new Set()
  selectAllActive.value = false

  if (failed)
    toastError(`Deleted ${deleted} role(s). ${failed} failed.`)
  else
    toastSuccess(`Deleted ${deleted} role(s) successfully.`)

  await refresh()
}

// ---------------------------------------------------------------------------
// Permission matrix helpers (chaitanya dependency rules)
// ---------------------------------------------------------------------------
const allocationId = (formRow, buttonId) => allocByForm.value[formRow.formID]?.[buttonId] ?? null

const isCellChecked = (formRow, buttonId) => {
  const id = allocationId(formRow, buttonId)

  return id != null && checked.value.includes(id)
}

const presentButtons = formRow => buttonList.value.filter(b => allocationId(formRow, b.formButtonID) != null)
const presentForms = buttonId => permissionForms.value.filter(f => allocationId(f, buttonId) != null)

const isRowAll = formRow => {
  const buttons = presentButtons(formRow)

  return buttons.length > 0 && buttons.every(b => isCellChecked(formRow, b.formButtonID))
}

const isRowSome = formRow => !isRowAll(formRow) && presentButtons(formRow).some(b => isCellChecked(formRow, b.formButtonID))

const isColumnAll = buttonId => {
  const forms = presentForms(buttonId)

  return forms.length > 0 && forms.every(f => isCellChecked(f, buttonId))
}

const isColumnSome = buttonId => !isColumnAll(buttonId) && presentForms(buttonId).some(f => isCellChecked(f, buttonId))

const mutateChecked = mutator => {
  const set = new Set(checked.value)

  mutator(set)
  checked.value = [...set]
}

const applyCell = (set, formRow, buttonId, on) => {
  const id = allocationId(formRow, buttonId)

  if (id == null)
    return

  if (on) {
    set.add(id)

    // Add / View / Edit / Delete all require List.
    if ([2, 3, 4, 5].includes(buttonId)) {
      const list = allocationId(formRow, 1)

      if (list != null)
        set.add(list)
    }

    // Edit / Delete require View.
    if ([4, 5].includes(buttonId)) {
      const view = allocationId(formRow, 3)

      if (view != null)
        set.add(view)
    }
  }
  else {
    set.delete(id)

    // Removing List removes Add / View / Edit / Delete.
    if (buttonId === 1)
      [2, 3, 4, 5].forEach(b => set.delete(allocationId(formRow, b)))

    // Removing View removes Edit / Delete.
    if (buttonId === 3)
      [4, 5].forEach(b => set.delete(allocationId(formRow, b)))
  }
}

const toggleCell = (formRow, buttonId, value) => mutateChecked(set => applyCell(set, formRow, buttonId, value))
const toggleRow = (formRow, value) => mutateChecked(set => presentButtons(formRow).forEach(b => applyCell(set, formRow, b.formButtonID, value)))
const togglePermissionColumn = (buttonId, value) => mutateChecked(set => presentForms(buttonId).forEach(f => applyCell(set, f, buttonId, value)))

watch(copyFrom, async sourceId => {
  if (sourceId == null || isViewMode.value)
    return

  matrixLoading.value = true
  try {
    const res = await $api(`/roles/${sourceId}/matrix`)

    checked.value = res.checked
    toastSuccess('Permissions copied into the form. Save to apply.')
  }
  catch {
    toastError('Failed to copy the role permissions.')
  }
  finally {
    matrixLoading.value = false
  }
})

// ---------------------------------------------------------------------------
// Export (Excel / PDF) - mirrors the master pages
// ---------------------------------------------------------------------------
const exportCellValue = (row, key) => {
  if (key === 'userRoleName') return row.userRoleName
  if (key === 'ISDefault') return row.ISDefault === 'Y' ? 'Default' : ''
  if (key === 'users_count') return row.users_count ?? 0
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

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.userRoleID))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (list = exportRows.value) => {
  const worksheet = XLSX.utils.json_to_sheet(list)
  const workbook = XLSX.utils.book_new()

  XLSX.utils.book_append_sheet(workbook, worksheet, 'Roles')
  XLSX.writeFile(workbook, `role_report_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (list = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const head = list.length ? [Object.keys(list[0])] : []
  const body = list.map(row => Object.values(row))

  autoTable(doc, { head, body })
  doc.save(`role_report_${exportTimestamp()}.pdf`)
}

fetchPermissions()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <VCard
        v-if="showRoleListView"
        key="role-list"
      >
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
              title="Roles"
              :info="menuInfo('acl-roles')"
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
                placeholder="Search Role"
              />
            </div>

            <!-- 👉 Action buttons on right side of search -->
            <div class="d-flex align-center gap-2">
              <VTooltip
                v-if="$can('create', 'acl-roles')"
                location="top"
                open-delay="0"
              >
                <template #activator="{ props: tooltipProps }">
                  <VBtn
                    v-bind="tooltipProps"
                    prepend-icon="tabler-plus"
                    color="primary"
                    @click="openAddRoleForm"
                  >
                    Add
                  </VBtn>
                </template>
                <span>Add Role</span>
              </VTooltip>
            </div>
          </div>
        </VCardText>



        <VDivider />

        <div
          ref="roleTableWrapRef"
          class="cimh-table-wrap"
        >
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
                  v-for="role in rows"
                  :key="role.userRoleID"
                >
                  <td
                    v-show="showSelectColumn"
                    class="cimh-table__select-cell"
                  >
                    <VCheckboxBtn
                      :model-value="selectedIds.has(role.userRoleID)"
                      title="Select Row"
                      @update:model-value="toggleRowSelect(role)"
                    />
                  </td>

                  <template
                    v-for="column in visibleHeaders"
                    :key="column.key"
                  >
                    <td v-if="column.key === 'userRoleName'">
                      <div class="d-flex flex-column">
                        <span class="font-weight-medium">{{ role.userRoleName }}</span>
                        <span class="text-xs text-disabled">ID: {{ role.userRoleID }}</span>
                      </div>
                    </td>

                    <td
                      v-else-if="column.key === 'ISDefault'"
                      class="text-center"
                    >
                      <VChip
                        v-if="role.ISDefault === 'Y'"
                        color="primary"
                        size="small"
                      >
                        Default
                      </VChip>
                      <span v-else>&mdash;</span>
                    </td>

                    <td
                      v-else-if="column.key === 'users_count'"
                      class="text-center"
                    >
                      {{ role.users_count ?? 0 }}
                    </td>

                    <td
                      v-else-if="column.key === 'allocations_count'"
                      class="text-center"
                    >
                      {{ role.allocations_count ?? 0 }}
                    </td>

                    <td
                      v-else-if="column.key === 'status'"
                      class="cimh-table__status-cell"
                    >
                      <VChip
                        :color="Number(role.status) === 1 ? 'success' : 'error'"
                        size="small"
                      >
                        {{ Number(role.status) === 1 ? 'Active' : 'Inactive' }}
                      </VChip>
                    </td>

                    <td
                      v-else-if="column.key === 'actions'"
                      class="cimh-table__actions-cell"
                    >
                      <div class="d-flex align-center gap-x-1">
                        <IconBtn
                          title="View Role"
                          color="#00BAD1"
                          @click="openViewRoleForm(role)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-eye"
                          />
                        </IconBtn>

                        <IconBtn
                          v-if="$can('update', 'acl-roles')"
                          title="Edit Role"
                          color="#00BAD1"
                          @click="openEditRoleForm(role)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-pencil"
                          />
                        </IconBtn>

                        <IconBtn
                          v-if="$can('delete', 'acl-roles') && role.ISDefault !== 'Y'"
                          title="Delete Role"
                          color="#FF4C51"
                          @click="removeRole(role)"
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
            v-if="!roleTable.isScrollMode.value"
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
                  v-if="$can('export', 'acl-roles')"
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
                  v-if="$can('delete', 'acl-roles')"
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

      <VCard
        v-else-if="showRoleFormView"
        key="role-form"
        class="role-form-card"
      >
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-shield-lock"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ roleFormTitle }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ roleFormSubtitle }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeRoleForm">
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
            ref="roleFormRef"
            @submit.prevent="saveRole"
          >
            <VRow class="align-center">
              <VCol
                cols="12"
                md="4"
              >
                <VTextField
                  v-model="roleFormModel.userRoleName"
                  :error-messages="precogErrors.userRoleName"
                  label="Role Name"
                  placeholder="e.g. Ward Clerk"
                  autocomplete="off"
                  density="comfortable"
                  :disabled="isViewMode || roleFormModel.ISDefault === 'Y'"
                  :rules="[requiredValidator]"
                  @update:model-value="validatePrecog('userRoleName')"
                  @blur="validatePrecog('userRoleName', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="4"
              >
                <VSelect
                  v-model="copyFrom"
                  label="Copy permissions from"
                  :items="copyOptions"
                  clearable
                  density="comfortable"
                  :disabled="isViewMode || roleFormModel.ISDefault === 'Y'"
                />
              </VCol>

              <VCol
                cols="6"
                md="2"
              >
                <VSwitch
                  v-model="roleFormModel.ISDefault"
                  :error-messages="precogErrors.ISDefault"
                  label="Default Role"
                  true-value="Y"
                  false-value="N"
                  density="compact"
                  color="primary"
                  :disabled="isViewMode || !$can('manage', 'all') || roleBeingEdited?.ISDefault === 'Y'"
                  @update:model-value="validatePrecog('ISDefault')"
                  @blur="validatePrecog('ISDefault', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="6"
                md="2"
              >
                <VSwitch
                  v-model="roleFormModel.status"
                  label="Active"
                  :true-value="1"
                  :false-value="0"
                  density="compact"
                  color="success"
                  :disabled="isViewMode"
                />
              </VCol>
            </VRow>

            <VDivider class="my-6" />

            <VAlert
              v-if="roleFormModel.ISDefault === 'Y'"
              type="info"
              variant="tonal"
            >
              The default role always has full access. Its permissions cannot be restricted.
            </VAlert>

            <template v-else>
              <div class="d-flex align-center flex-wrap gap-4 mb-4">
                <div>
                  <h6 class="text-h6 mb-0">
                    Permissions
                  </h6>
                  <p class="text-body-2 text-disabled mb-0">
                    Tick the buttons each form should grant. Selecting Add, View, Edit or
                    Delete also grants List; Edit and Delete also grant View.
                  </p>
                </div>

                <VSpacer />

                <div
                  class="search-field"
                  style="inline-size: 16rem;"
                >
                  <AppTextField
                    v-model="matrixSearch"
                    density="compact"
                    prepend-inner-icon="tabler-search"
                    placeholder="Search forms"
                    hide-details
                  />
                </div>

                <VChip
                  color="primary"
                  variant="tonal"
                  size="small"
                >
                  {{ checked.length }} of {{ totalAllocations }} selected
                </VChip>
              </div>

              <div class="perm-matrix">
                <table class="perm-table">
                  <thead>
                    <tr>
                      <th class="perm-form-col">
                        <div class="d-flex align-center gap-3">
                          <VCheckboxBtn
                            :model-value="permissionForms.length > 0 && permissionForms.every(f => isRowAll(f))"
                            :indeterminate="permissionForms.some(f => isRowSome(f)) && !permissionForms.every(f => isRowAll(f))"
                            :disabled="!matrixEditable"
                            title="Select all forms"
                            @update:model-value="value => permissionForms.forEach(f => toggleRow(f, value))"
                          />
                          <span>Menu / Form</span>
                        </div>
                      </th>

                      <th
                        v-for="b in buttonList"
                        :key="b.formButtonID"
                        class="perm-btn-col"
                      >
                        <div class="d-flex flex-column gap-1">
                          <span>{{ b.formButtonName }}</span>
                          <VCheckboxBtn
                            :model-value="isColumnAll(b.formButtonID)"
                            :indeterminate="isColumnSome(b.formButtonID)"
                            :disabled="!matrixEditable"
                            :title="`Select all ${b.formButtonName}`"
                            @update:model-value="value => togglePermissionColumn(b.formButtonID, value)"
                          />
                        </div>
                      </th>
                    </tr>
                  </thead>

                  <tbody>
                    <tr
                      v-for="f in filteredPermissionForms"
                      :key="f.formID"
                    >
                      <td class="perm-form-col">
                        <div class="d-flex align-center gap-3">
                          <VCheckboxBtn
                            :model-value="isRowAll(f)"
                            :indeterminate="isRowSome(f)"
                            :disabled="!matrixEditable"
                            title="Select whole form"
                            @update:model-value="value => toggleRow(f, value)"
                          />
                          <div class="d-flex flex-column">
                            <span class="font-weight-medium">{{ f.menu?.menuName || '—' }}</span>
                            <span class="text-xs text-disabled">{{ f.formName }}</span>
                          </div>
                        </div>
                      </td>

                      <td
                        v-for="b in buttonList"
                        :key="b.formButtonID"
                        class="perm-cell"
                      >
                        <VCheckboxBtn
                          :model-value="isCellChecked(f, b.formButtonID)"
                          :disabled="!matrixEditable || allocationId(f, b.formButtonID) == null"
                          :title="`${b.formButtonName} — ${f.formName}`"
                          @update:model-value="value => toggleCell(f, b.formButtonID, value)"
                        />
                      </td>
                    </tr>

                    <tr v-if="!filteredPermissionForms.length">
                      <td
                        :colspan="buttonList.length + 1"
                        class="text-center text-disabled py-6"
                      >
                        No forms match your search.
                      </td>
                    </tr>
                  </tbody>
                </table>

                <VProgressLinear
                  v-if="matrixLoading"
                  indeterminate
                  class="mt-2"
                />
              </div>
            </template>
          </VForm>
        </VCardText>

        <VDivider />

        <VCardActions class="justify-center pa-4 gap-2">
          <VBtn
            color="error"
            @click="closeRoleForm"
          >
            {{ isViewMode ? 'Close' : 'Cancel' }}
          </VBtn>
          <VBtn
            v-if="!isViewMode"
            :loading="isSavingRole"
            color="success"
            @click="saveRole"
          >
            {{ roleMode === 'edit' ? 'Update' : 'Save' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}

.perm-matrix {
  max-block-size: calc(100dvh - 27rem);
  min-block-size: 12rem;
  overflow: auto;
  border: 1px solid rgba(var(--v-theme-on-surface), 0.12);
  border-radius: 8px;
}

 .perm-table {
   inline-size: 100%;
   border-collapse: separate;
   border-spacing: 0;
   font-size: 0.9375rem;
 }

 .perm-table th,
 .perm-table td {
   border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.1);
   padding: 8px 12px;
   text-align: center;
   vertical-align: middle;
 }

 .perm-table thead th {
   position: sticky;
   inset-block-start: 0;
   z-index: 2;
   background-color: rgb(var(--v-theme-surface));
   border-bottom: 2px solid rgba(var(--v-theme-on-surface), 0.18);
   padding: 8px 12px;
   text-align: start;
 }

.perm-table tbody tr:hover {
  background-color: rgba(var(--v-theme-primary), 0.04);
}

.perm-form-col,
.perm-form-col * {
  text-align: left;
}

.perm-form-col {
  text-align: left;
  min-inline-size: 16rem;
}

.perm-btn-col {
  min-inline-size: 5rem;
  white-space: nowrap;
}

.perm-cell {
  min-inline-size: 5rem;
}

.perm-table td.perm-form-col {
  position: sticky;
  inset-inline-start: 0;
  z-index: 1;
  background-color: rgb(var(--v-theme-surface));
}

.perm-table thead th.perm-form-col {
  z-index: 3;
}
</style>
