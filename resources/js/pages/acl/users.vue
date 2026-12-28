<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'acl-users',
  },
})

// Payload keys mirror the backend API (snake_case) - camelcase N/A here.
/* eslint-disable camelcase */

const { success: toastSuccess, error: toastError } = useToast()
const authStore = useAuthStore()
const router = useRouter()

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

const statusFilter = ref('active')

const fetchUsers = async () => {
  const activeStatus = table?.statusFilter?.value ?? statusFilter.value
  const res = await $api('/users')

  const list = (res.users || [])
    .map(user => ({
      ...user,
      status: Number(user.status),
      role_name: roleNameById(user.role_id),
      centers_text: centerLabel(user),
    }))
    .filter(user => {
      if (activeStatus === 'all')
        return true

      return activeStatus === 'active' ? user.status === 1 : user.status !== 1
    })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const exportCellValue = (row, key) => {
  if (key === 'name') return row.name || ''
  if (key === 'email') return row.email || ''
  if (key === 'role_name') return row.role_name || ''
  if (key === 'centers_text') return row.centers_text || ''
  if (key === 'status') return Number(row.status) === 1 ? 'Active' : 'Inactive'

  return row[key] ?? ''
}

const table = useDataTable({
  tableId: 'acl-users',
  endpoint: '/users',
  primaryKey: 'id',
  defaultSort: { key: 'name', order: 'asc' },
  searchMode: 'local',
  localSearchKeys: ['name', 'email', 'user_name', 'role_name', 'centers_text'],
  fetchFn: fetchUsers,
  status: true,
  defaultStatus: 'active',
  exportCellValue,
  columns: [
    { title: '#', key: '__select', sortable: false },
    { title: 'Name', key: 'name', width: 220 },
    { title: 'Email', key: 'email', width: 240 },
    { title: 'Role', key: 'role_name', width: 160 },
    { title: 'Centers', key: 'centers_text', width: 280, wrap: true },
    { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
  ],
  filters: [
    { key: 'name', label: 'Name', type: 'text', accessor: row => row.name },
    { key: 'email', label: 'Email', type: 'text', accessor: row => row.email },
    { key: 'role_name', label: 'Role', type: 'text', accessor: row => row.role_name },
    { key: 'centers_text', label: 'Centers', type: 'text', accessor: row => row.centers_text },
  ],
  searchPlaceholder: 'Search Users',
  reportTitle: 'Users Report',
  selectedReportTitle: 'Users - Selected Records Report',
})

const { refresh } = table
const { sortedLocal } = table

watch(table.statusFilter, value => {
  statusFilter.value = value
}, { immediate: true })

onBeforeUnmount(() => table.table.stop())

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

    roles.value = rolesRes.roles || []
    centers.value = centersRes.centers || []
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

const selectableMainCenters = computed(() =>
  centers.value.filter(c => (userFormModel.value.center_ids || []).includes(c.centerID)),
)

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

fetchMeta()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Users"
        subject="acl-users"
        search-placeholder="Search Users"
      >
        <template #toolbar-actions>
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
                Add User
              </VBtn>
            </template>
            <span>Add User</span>
          </VTooltip>
        </template>

        <template #cell-name="{ row }">
          <div class="d-flex flex-column">
            <span class="font-weight-medium">{{ row.name }}</span>
            <span class="text-xs text-disabled">{{ row.user_name || '—' }}</span>
          </div>
        </template>

        <template #cell-centers_text="{ row }">
          <span class="text-xs">{{ row.centers_text || '—' }}</span>
        </template>

        <template #cell-status="{ row }">
          <VIcon
            v-if="row.is_protected"
            icon="tabler-lock"
            size="18"
            color="disabled"
            title="This account must always stay active"
          />
          <VChip
            v-else
            :color="Number(row.status) === 1 ? 'success' : 'error'"
            size="small"
          >
            {{ Number(row.status) === 1 ? 'Active' : 'Inactive' }}
          </VChip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'acl-users')"
              title="Edit User"
              color="#00BAD1"
              @click="openEditUserForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('manage', 'all') && row.id !== authStore.user?.id"
              title="Impersonate User"
              color="#FF4C51"
              @click="impersonateUser(row)"
            >
              <VIcon
                size="22"
                icon="tabler-user-check"
              />
            </IconBtn>
          </div>
        </template>
      </CimhDataTable>
    </VCol>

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


