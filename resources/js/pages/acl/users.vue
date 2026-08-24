<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'acl-users',
  },
})

const users = ref([])
const roles = ref([])
const centers = ref([])
const loading = ref(false)

const dialog = ref(false)
const saving = ref(false)
const editing = ref(null)
const form = ref({ name: '', email: '', user_name: '', password: '', role_id: null, status: 1, center_ids: [] })

const snackbar = ref({ show: false, text: '', color: 'success' })

const showToast = (text, color = 'success') => {
  snackbar.value = { show: false, text, color }
  requestAnimationFrame(() => {
    snackbar.value = { show: true, text, color }
  })
}

const fetchUsers = async () => {
  loading.value = true
  try {
    const res = await $api('/users')
    users.value = res.users
  }
  catch {
    showToast('Failed to load users.', 'error')
  }
  finally {
    loading.value = false
  }
}

const fetchMeta = async () => {
  const [rolesRes, centersRes] = await Promise.all([
    $api('/roles'),
    $api('/centers'),
  ])
  roles.value = rolesRes.roles
  centers.value = centersRes.centers
}

const openCreate = () => {
  editing.value = null
  form.value = { name: '', email: '', user_name: '', password: '', role_id: null, status: 1, center_ids: [] }
  dialog.value = true
}

const openEdit = user => {
  editing.value = user
  form.value = {
    name: user.name,
    email: user.email,
    user_name: user.user_name || '',
    password: '',
    role_id: user.role_id,
    status: user.status,
    center_ids: user.center_ids || [],
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.name.trim() || !form.value.email.trim())
    return showToast('Name and email are required.', 'error')

  saving.value = true
  try {
    const body = { ...form.value }
    if (!body.password)
      delete body.password

    if (editing.value)
      await $api(`/users/${editing.value.id}`, { method: 'PUT', body })
    else
      await $api('/users', { method: 'POST', body })

    showToast('User saved.')
    dialog.value = false
    await fetchUsers()
  }
  catch (err) {
    const data = err?.response?._data
    showToast(data?.message || data?.errors?.email?.[0] || 'Failed to save user.', 'error')
  }
  finally {
    saving.value = false
  }
}

const toggleStatus = async user => {
  try {
    await $api(`/users/${user.id}/status`, { method: 'POST', body: { status: user.status === 1 ? 0 : 1 } })
    await fetchUsers()
  }
  catch {
    showToast('Failed to update user status.', 'error')
  }
}

const centerName = (user) => {
  const ids = user.center_ids || []
  return ids.map(id => centers.value.find(c => c.centerID === id)?.centerName).filter(Boolean).join(', ') || '—'
}

fetchMeta()
fetchUsers()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="d-flex align-center justify-space-between flex-wrap gap-3">
        <div>
          <h4 class="text-h4 mb-1">
            Users
          </h4>
          <p class="text-body-1 mb-0">
            Manage users, their role and center access.
          </p>
        </div>
        <VBtn
          v-if="$can('create', 'acl-users')"
          prepend-icon="tabler-plus"
          @click="openCreate"
        >
          Add User
        </VBtn>
      </div>
    </VCol>

    <VCol cols="12">
      <VCard>
        <VCardText>
          <VDataTable
            :items="users"
            :headers="[
              { title: 'Name', key: 'name' },
              { title: 'Email', key: 'email' },
              { title: 'Role', key: 'role_name' },
              { title: 'Centers', key: 'centers' },
              { title: 'Status', key: 'status' },
              { title: 'Actions', key: 'actions', sortable: false },
            ]"
            :loading="loading"
            density="compact"
          >
            <template #item.name="{ item }">
              <div class="d-flex flex-column">
                <span class="font-weight-medium">{{ item.name }}</span>
                <span class="text-xs text-disabled">{{ item.user_name }}</span>
              </div>
            </template>

            <template #item.centers="{ item }">
              <span class="text-xs">{{ centerName(item) }}</span>
            </template>

            <template #item.status="{ item }">
              <VSwitch
                :model-value="item.status === 1"
                color="success"
                hide-details
                :disabled="!$can('update', 'acl-users')"
                @update:model-value="toggleStatus(item)"
              />
            </template>

            <template #item.actions="{ item }">
              <VBtn
                v-if="$can('update', 'acl-users')"
                icon
                size="x-small"
                title="Edit user"
                @click="openEdit(item)"
              >
                <VIcon icon="tabler-pencil" />
              </VBtn>
            </template>
          </VDataTable>
        </VCardText>
      </VCard>
    </VCol>

    <!-- Add / Edit user -->
    <VDialog
      v-model="dialog"
      max-width="560"
    >
      <VCard :title="editing ? 'Edit User' : 'Add User'">
        <VCardText>
          <VForm @submit.prevent="save">
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="form.name"
                  label="Full name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="form.email"
                  label="Email"
                  type="email"
                  :rules="[requiredValidator, emailValidator]"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="form.user_name"
                  label="Username"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.password"
                  :label="editing ? 'New password (leave blank to keep)' : 'Password'"
                  :type="'password'"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.role_id"
                  label="Role"
                  :items="roles.map(r => ({ title: r.userRoleName, value: r.userRoleID }))"
                  clearable
                />
              </VCol>
              <VCol cols="12">
                <VSelect
                  v-model="form.center_ids"
                  label="Centers"
                  :items="centers.map(c => ({ title: c.centerName, value: c.centerID }))"
                  multiple
                  clearable
                />
              </VCol>
              <VCol cols="12">
                <VSwitch
                  v-model="form.status"
                  label="Active"
                  :true-value="1"
                  :false-value="0"
                />
              </VCol>
            </VRow>
            <div class="d-flex justify-end gap-2 mt-4">
              <VBtn
                type="button"
                variant="tonal"
                @click="dialog = false"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="saving"
              >
                Save
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>

    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      location="bottom"
    >
      {{ snackbar.text }}
    </VSnackbar>
  </VRow>
</template>