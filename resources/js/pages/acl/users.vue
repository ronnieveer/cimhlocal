<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { computed, nextTick } from 'vue'
import Swal from 'sweetalert2'
import * as XLSX from 'xlsx'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

definePage({
  meta: {
    action: 'read',
    subject: 'acl-users',
  },
})

// Payload keys mirror the backend API (snake_case) - camelcase N/A here.
/* eslint-disable camelcase */

const { success: toastSuccess, error: toastError } = useToast()

const statusFilter = ref('active')

const roles = ref([])
const centers = ref([])

const roleNameById = id => roles.value.find(r => r.userRoleID === id)?.userRoleName || '—'

const centerLabel = user => {
  const ids = user.center_ids || []

  const names = ids
    .map(id => {
      const name = centers.value.find(c => c.centerID === id)?.centerName

      if (!name)
        return null

      return user.main_center_id === id ? `★ ${name} (Main)` : name
    })
    .filter(Boolean)

  return names.length ? names.join(', ') : '—'
}

const fetchUsers = async () => {
  const res = await $api('/users')

  const list = (res.users || [])
    .map(user => ({
      ...user,
      status: Number(user.status),
      role_name: roleNameById(user.role_id),
      centers_text: centerLabel(user),
    }))
    .filter(user => {
      if (statusFilter.value === 'all')
        return true

      return statusFilter.value === 'active' ? user.status === 1 : user.status !== 1
    })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const userTable = useCimhTable({
  endpoint: '/users',
  primaryKey: 'id',
  defaultSort: { key: 'name', order: 'asc' },
  searchMode: 'local',
  localSearchKeys: ['name', 'email', 'user_name', 'role_name', 'centers_text'],
  serverParams: () => ({ status: statusFilter.value }),
  fetchFn: fetchUsers,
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
} = userTable

onBeforeUnmount(() => userTable.stop())

const allHeaders = [
  { title: '#', key: '__select', sortable: false },
  { title: 'Name', key: 'name' },
  { title: 'Email', key: 'email' },
  { title: 'Role', key: 'role_name', width: 160 },
  { title: 'Centers', key: 'centers_text' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 80, class: 'cimh-table__actions-cell' },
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
  rows.value.length > 0 && rows.value.every(r => selectedIds.value.has(r.id)),
)

const someSelected = computed(() =>
  rows.value.some(r => selectedIds.value.has(r.id)),
)

const toggleRowSelect = row => {
  const next = new Set(selectedIds.value)

  if (next.has(row.id))
    next.delete(row.id)
  else
    next.add(row.id)

  selectedIds.value = next
}

const toggleSelectAll = checked => {
  selectAllActive.value = checked

  const next = new Set(selectedIds.value)

  rows.value.forEach(r => {
    if (checked)
      next.add(r.id)
    else
      next.delete(r.id)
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
  const e = userTable.errorMessage.value

  if (!e)
    return ''

  return e?.response?._data?.message || e?.message || String(e || '')
})

// ---------------------------------------------------------------------------
// Add / edit user dialog
// ---------------------------------------------------------------------------
const isUserFormDialogVisible = ref(false)
const isSavingUser = ref(false)
const userBeingEdited = ref(null)
const userFormRef = ref(null)

const emptyForm = () => ({
  name: '',
  email: '',
  user_name: '',
  password: '',
  role_id: null,
  status: 1,
  center_ids: [],
  main_center_id: null,
})

const userFormModel = ref(emptyForm())

const {
  errors: userErrors,
  validating: isValidatingUser,
  validate: validateUserField,
  clearErrors: clearUserErrors,
  setErrors: setUserErrors,
  cancelPending: cancelUserValidation,
} = usePrecognitiveValidation({
  method: computed(() => (userBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (userBeingEdited.value ? `/users/${userBeingEdited.value.id}` : '/users')),
  data: userFormModel,
  validationTimeout: 500,
})

const userOriginal = ref(null)

const isUserDirty = computed(() => {
  if (!userOriginal.value)
    return true

  return JSON.stringify({ ...userFormModel.value, password: '' })
    !== JSON.stringify({ ...userOriginal.value, password: '' })
})

const fetchMeta = async () => {
  try {
    const [rolesRes, centersRes] = await Promise.all([
      $api('/roles'),
      $api('/centers/list'),
    ])

    roles.value = rolesRes.roles
    centers.value = centersRes.centers
    await refresh()
  }
  catch {
    toastError('Failed to load roles and centers.')
  }
}

const openAddUserForm = () => {
  userBeingEdited.value = null
  userFormModel.value = emptyForm()
  userOriginal.value = null
  cancelUserValidation()
  clearUserErrors()
  userFormRef.value?.resetValidation()
  isUserFormDialogVisible.value = true
}

const openEditUserForm = user => {
  userBeingEdited.value = user
  userFormModel.value = {
    name: user.name,
    email: user.email,
    user_name: user.user_name || '',
    password: '',
    role_id: user.role_id,
    status: Number(user.status),
    center_ids: [...(user.center_ids || [])],
    main_center_id: user.main_center_id ?? null,
  }
  userOriginal.value = { ...userFormModel.value }
  cancelUserValidation()
  clearUserErrors()
  isUserFormDialogVisible.value = true
}

const closeUserForm = async () => {
  if (isUserDirty.value && userBeingEdited.value) {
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

  cancelUserValidation()
  clearUserErrors()
  isUserFormDialogVisible.value = false
}

// Main center <-> center access sync
const selectableMainCenters = computed(() =>
  centers.value.filter(c => (userFormModel.value.center_ids || []).includes(c.centerID)))

watch(() => userFormModel.value.main_center_id, val => {
  if (val && !userFormModel.value.center_ids.includes(val))
    userFormModel.value.center_ids.push(val)
})

watch(() => userFormModel.value.center_ids, ids => {
  if (!ids.length) {
    userFormModel.value.main_center_id = null

    return
  }

  if (!ids.includes(userFormModel.value.main_center_id))
    userFormModel.value.main_center_id = ids[0]
}, { deep: true })

const saveUser = async () => {
  if (isSavingUser.value)
    return

  const { valid } = await userFormRef.value?.validate()

  if (!valid)
    return

  cancelUserValidation()
  clearUserErrors()
  isSavingUser.value = true
  try {
    const body = { ...userFormModel.value }
    if (!body.password)
      delete body.password

    if (userBeingEdited.value)
      await $api(`/users/${userBeingEdited.value.id}`, { method: 'PUT', body })
    else
      await $api('/users', { method: 'POST', body })

    toastSuccess(userBeingEdited.value ? 'User updated successfully.' : 'User added successfully.')
    isUserFormDialogVisible.value = false
    await refresh()
  }
  catch (err) {
    const data = err?.response?._data

    setUserErrors(data?.errors || {})
    toastError(data?.message || data?.errors?.email?.[0] || 'Unable to save user.')
  }
  finally {
    isSavingUser.value = false
  }
}

const authStore = useAuthStore()
const router = useRouter()

const impersonateUser = async user => {
  const result = await Swal.fire({
    title: 'Impersonate User',
    text: `You will log in as ${user.name} (${user.user_name}). You can exit impersonation from the logout menu.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Impersonate',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#00BAD1',
    cancelButtonColor: '#ffffff',
  })

  if (!result.isConfirmed)
    return

  try {
    await authStore.impersonate(user.id)
    toastSuccess(`Logged in as ${user.name}.`)
    await nextTick(() => { router.replace('/') })
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Failed to impersonate user.')
  }
}

// ---------------------------------------------------------------------------
// Export (Excel / PDF) - mirrors the master pages
// ---------------------------------------------------------------------------
const exportCellValue = (row, key) => {
  if (key === 'name') return row.name
  if (key === 'email') return row.email
  if (key === 'role_name') return row.role_name
  if (key === 'centers_text') return row.centers_text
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

const selectedExportRows = computed(() => putExportShape(sortedLocal.value.filter(r => selectedIds.value.has(r.id))))

const exportTimestamp = () => {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')

  return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`
}

const exportToExcel = (list = exportRows.value) => {
  const worksheet = XLSX.utils.json_to_sheet(list)
  const workbook = XLSX.utils.book_new()

  XLSX.utils.book_append_sheet(workbook, worksheet, 'Users')
  XLSX.writeFile(workbook, `user_report_${exportTimestamp()}.xlsx`)
}

const exportToPdf = (list = exportRows.value) => {
  const doc = new jsPDF({ orientation: 'landscape' })
  const head = list.length ? [Object.keys(list[0])] : []
  const body = list.map(row => Object.values(row))

  autoTable(doc, { head, body })
  doc.save(`user_report_${exportTimestamp()}.pdf`)
}

fetchMeta()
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
              title="Users"
              :info="menuInfo('acl-users')"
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
                placeholder="Search User"
              />
            </div>

            <!-- 👉 Action buttons on right side of search -->
            <div class="d-flex align-center gap-2">
              <VTooltip
                v-if="$can('create', 'acl-users')"
                location="top"
                open-delay="0"
              >
                <template #activator="{ props: tooltipProps }">
                  <VBtn
                    v-bind="tooltipProps"
                    prepend-icon="tabler-plus"
                    color="primary"
                    @click="openAddUserForm"
                  >
                    Add
                  </VBtn>
                </template>
                <span>Add User</span>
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
                  v-for="user in rows"
                  :key="user.id"
                >
                  <td
                    v-show="showSelectColumn"
                    class="cimh-table__select-cell"
                  >
                    <VCheckboxBtn
                      :model-value="selectedIds.has(user.id)"
                      title="Select Row"
                      @update:model-value="toggleRowSelect(user)"
                    />
                  </td>

                  <template
                    v-for="column in visibleHeaders"
                    :key="column.key"
                  >
                    <td v-if="column.key === 'name'">
                      <div class="d-flex flex-column">
                        <span class="font-weight-medium">{{ user.name }}</span>
                        <span class="text-xs text-disabled">{{ user.user_name }}</span>
                      </div>
                    </td>

                    <td v-else-if="column.key === 'email'">
                      {{ user.email }}
                    </td>

                    <td v-else-if="column.key === 'role_name'">
                      {{ user.role_name }}
                    </td>

                    <td v-else-if="column.key === 'centers_text'">
                      <span class="text-xs">{{ user.centers_text }}</span>
                    </td>

                    <td
                      v-else-if="column.key === 'status'"
                      class="cimh-table__status-cell"
                    >
                      <VIcon
                        v-if="user.is_protected"
                        icon="tabler-lock"
                        size="18"
                        color="disabled"
                        title="This account must always stay active"
                      />
                      <VChip
                        v-else
                        :color="Number(user.status) === 1 ? 'success' : 'error'"
                        size="small"
                      >
                        {{ Number(user.status) === 1 ? 'Active' : 'Inactive' }}
                      </VChip>
                    </td>

                    <td
                      v-else-if="column.key === 'actions'"
                      class="cimh-table__actions-cell"
                    >
                      <div class="d-flex align-center gap-x-1">
                        <IconBtn
                          v-if="$can('update', 'acl-users')"
                          title="Edit User"
                          color="#00BAD1"
                          @click="openEditUserForm(user)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-pencil"
                          />
                        </IconBtn>
                        <IconBtn
                          v-if="$can('manage', 'all') && user.id !== authStore.user?.id"
                          title="Impersonate User"
                          color="#FF4C51"
                          @click="impersonateUser(user)"
                        >
                          <VIcon
                            size="22"
                            icon="tabler-user-check"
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
            v-if="!userTable.isScrollMode.value"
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
                  v-if="$can('export', 'acl-users')"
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
              </VList>
            </VMenu>
          </div>
        </div>
      </VCard>
    </VCol>

    <!-- Add / Edit user -->
    <VDialog
      v-model="isUserFormDialogVisible"
      max-width="720"
      :persistent="isUserDirty && !!userBeingEdited"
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
                icon="tabler-user-plus"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ userBeingEdited ? 'Edit User' : 'Add User' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ userBeingEdited ? userBeingEdited.name : 'Fill in the details to add a new user.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeUserForm">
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
              ref="userFormRef"
              @submit.prevent="saveUser"
            >
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="userFormModel.name"
                    label="Full Name"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    :error-messages="userErrors.name"
                    :loading="isValidatingUser"
                    @update:model-value="validateUserField('name')"
                    @blur="validateUserField('name', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="userFormModel.email"
                    label="Email"
                    type="email"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator, emailValidator]"
                    :error-messages="userErrors.email"
                    :loading="isValidatingUser"
                    @update:model-value="validateUserField('email')"
                    @blur="validateUserField('email', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="userFormModel.user_name"
                    label="Username"
                    autocomplete="off"
                    density="comfortable"
                    :error-messages="userErrors.user_name"
                    :loading="isValidatingUser"
                    @update:model-value="validateUserField('user_name')"
                    @blur="validateUserField('user_name', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="userFormModel.password"
                    :label="userBeingEdited ? 'New password (leave blank to keep)' : 'Password'"
                    type="password"
                    autocomplete="new-password"
                    density="comfortable"
                    :error-messages="userErrors.password"
                    :loading="isValidatingUser"
                    @update:model-value="validateUserField('password')"
                    @blur="validateUserField('password', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VSelect
                    v-model="userFormModel.role_id"
                    label="Role"
                    :items="roles.map(r => ({ title: r.userRoleName, value: r.userRoleID }))"
                    clearable
                    density="comfortable"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VSelect
                    v-model="userFormModel.main_center_id"
                    label="Main Center"
                    :items="selectableMainCenters.map(c => ({ title: c.centerName, value: c.centerID }))"
                    clearable
                    density="comfortable"
                    hint="Must be one of the selected centers - it is added automatically if missing"
                    persistent-hint
                  />
                </VCol>

                <VCol cols="12">
                  <VSelect
                    v-model="userFormModel.center_ids"
                    label="Centers"
                    :items="centers.map(c => ({ title: c.centerName, value: c.centerID }))"
                    multiple
                    clearable
                    density="comfortable"
                  />
                </VCol>
              </VRow>

              <div class="d-flex align-center gap-2 mt-6">
                <div class="text-sm font-weight-medium">
                  Status : {{ userFormModel.status === 1 ? 'Active' : 'Inactive' }}
                </div>
                <VSwitch
                  v-if="!userBeingEdited?.is_protected"
                  v-model="userFormModel.status"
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
                  @click="closeUserForm"
                >
                  Cancel
                </VBtn>
                <VBtn
                  type="submit"
                  :loading="isSavingUser"
                >
                  {{ userBeingEdited ? 'Update' : 'Save' }}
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
