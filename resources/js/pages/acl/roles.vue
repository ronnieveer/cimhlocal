<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'acl-roles',
  },
})

const router = useRouter()

const roles = ref([])
const loading = ref(false)

const dialog = ref(false)
const saving = ref(false)
const editing = ref(null)
const form = ref({ userRoleName: '', ISDefault: 'N', status: 1 })

// Permission matrix dialog
const matrixDialog = ref(false)
const matrixLoading = ref(false)
const matrixSaving = ref(false)
const matrixRole = ref(null)
const matrixForms = ref([])
const matrixChecked = ref([])
const buttonLabels = { 1: 'List', 2: 'Add', 3: 'View', 4: 'Edit', 5: 'Delete' }

const snackbar = ref({ show: false, text: '', color: 'success' })

const showToast = (text, color = 'success') => {
  snackbar.value = { show: true, text, color }
}

const fetchRoles = async () => {
  loading.value = true
  try {
    const res = await $api('/roles')
    roles.value = res.roles
  }
  catch {
    showToast('Failed to load roles.', 'error')
  }
  finally {
    loading.value = false
  }
}

const openCreate = () => {
  editing.value = null
  form.value = { userRoleName: '', ISDefault: 'N', status: 1 }
  dialog.value = true
}

const openEdit = role => {
  editing.value = role
  form.value = {
    userRoleName: role.userRoleName,
    ISDefault: role.ISDefault || 'N',
    status: role.status,
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.userRoleName.trim())
    return showToast('Role name is required.', 'error')

  saving.value = true
  try {
    if (editing.value)
      await $api(`/roles/${editing.value.userRoleID}`, { method: 'PUT', body: form.value })
    else
      await $api('/roles', { method: 'POST', body: form.value })

    showToast('Role saved.')
    dialog.value = false
    await fetchRoles()
  }
  catch (err) {
    const data = err?.response?._data
    showToast(data?.message || data?.errors?.userRoleName?.[0] || 'Failed to save role.', 'error')
  }
  finally {
    saving.value = false
  }
}

const remove = async role => {
  if (!window.confirm(`Delete role "${role.userRoleName}"?`))
    return
  try {
    await $api(`/roles/${role.userRoleID}`, { method: 'DELETE' })
    showToast('Role deleted.')
    await fetchRoles()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to delete role.', 'error')
  }
}

const openMatrix = async role => {
  matrixRole.value = role
  matrixDialog.value = true
  matrixLoading.value = true
  matrixChecked.value = []
  try {
    const res = await $api(`/roles/${role.userRoleID}/matrix`)
    const allocByForm = {}
    for (const a of res.allocations) {
      if (!allocByForm[a.formID])
        allocByForm[a.formID] = []
      allocByForm[a.formID].push(a)
    }
    matrixForms.value = res.forms.map(f => ({ ...f, allocations: allocByForm[f.formID] || [] }))
    matrixChecked.value = res.checked
  }
  catch {
    showToast('Failed to load permission matrix.', 'error')
    matrixDialog.value = false
  }
  finally {
    matrixLoading.value = false
  }
}

const saveMatrix = async () => {
  matrixSaving.value = true
  try {
    await $api(`/roles/${matrixRole.value.userRoleID}/matrix`, {
      method: 'POST',
      body: { allocations: matrixChecked.value },
    })
    showToast('Permission matrix saved.')
    matrixDialog.value = false
    await fetchRoles()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to save matrix.', 'error')
  }
  finally {
    matrixSaving.value = false
  }
}

const copyRole = async role => {
  const options = roles.value
    .filter(r => r.userRoleID !== role.userRoleID)
    .map(r => ({ title: r.userRoleName, value: r.userRoleID }))

  if (!options.length)
    return showToast('No other role to copy from.', 'error')

  const selected = await window.prompt(
    'Copy permissions from role (enter role ID):\n' + options.map(o => `${o.value} = ${o.title}`).join('\n'),
    String(options[0].value),
  )

  if (!selected)
    return

  try {
    await $api(`/roles/${role.userRoleID}/copy`, { method: 'POST', body: { fromRoleID: Number(selected) } })
    showToast('Permissions copied.')
    await fetchRoles()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to copy permissions.', 'error')
  }
}

const isCellChecked = (allocationId) => allocationId != null && matrixChecked.value.includes(allocationId)

const toggleCell = (allocationId) => {
  if (allocationId == null)
    return
  const idx = matrixChecked.value.indexOf(allocationId)
  if (idx === -1)
    matrixChecked.value.push(allocationId)
  else
    matrixChecked.value.splice(idx, 1)
}

fetchRoles()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="d-flex align-center justify-space-between flex-wrap gap-3">
        <div>
          <h4 class="text-h4 mb-1">
            Roles
          </h4>
          <p class="text-body-1 mb-0">
            Roles control which menus, forms and buttons each user can access.
          </p>
        </div>
        <VBtn
          v-if="$can('create', 'acl-roles')"
          prepend-icon="tabler-plus"
          @click="openCreate"
        >
          Add Role
        </VBtn>
      </div>
    </VCol>

    <VCol cols="12">
      <VCard>
        <VCardText>
          <VDataTable
            :items="roles"
            :headers="[
              { title: 'Role', key: 'userRoleName' },
              { title: 'Default', key: 'ISDefault' },
              { title: 'Users', key: 'users_count' },
              { title: 'Grants', key: 'allocations_count' },
              { title: 'Status', key: 'status' },
              { title: 'Actions', key: 'actions', sortable: false },
            ]"
            :loading="loading"
            density="compact"
          >
            <template #item.userRoleName="{ item }">
              <div class="d-flex align-center gap-3">
                <div class="d-flex flex-column">
                  <span class="font-weight-medium">{{ item.userRoleName }}</span>
                  <span class="text-xs text-disabled">ID: {{ item.userRoleID }}</span>
                </div>
              </div>
            </template>

            <template #item.ISDefault="{ item }">
              <VChip
                v-if="item.ISDefault === 'Y'"
                color="primary"
                size="small"
              >
                Default
              </VChip>
              <span v-else>—</span>
            </template>

            <template #item.status="{ item }">
              <VChip
                :color="item.status === 1 ? 'success' : 'error'"
                size="small"
              >
                {{ item.status === 1 ? 'Active' : 'Inactive' }}
              </VChip>
            </template>

            <template #item.actions="{ item }">
              <div class="d-flex gap-2">
                <VBtn
                  v-if="$can('read', 'acl-roles')"
                  icon
                  size="x-small"
                  title="Permission matrix"
                  @click="openMatrix(item)"
                >
                  <VIcon icon="tabler-shield-check" />
                </VBtn>
                <VBtn
                  v-if="$can('create', 'acl-roles')"
                  icon
                  size="x-small"
                  title="Copy permissions from another role"
                  @click="copyRole(item)"
                >
                  <VIcon icon="tabler-copy" />
                </VBtn>
                <VBtn
                  v-if="$can('update', 'acl-roles')"
                  icon
                  size="x-small"
                  title="Edit role"
                  @click="openEdit(item)"
                >
                  <VIcon icon="tabler-pencil" />
                </VBtn>
                <VBtn
                  v-if="$can('delete', 'acl-roles')"
                  icon
                  size="x-small"
                  title="Delete role"
                  color="error"
                  @click="remove(item)"
                >
                  <VIcon icon="tabler-trash" />
                </VBtn>
              </div>
            </template>
          </VDataTable>
        </VCardText>
      </VCard>
    </VCol>

    <!-- Add / Edit role -->
    <VDialog
      v-model="dialog"
      max-width="480"
    >
      <VCard title="Role">
        <VCardText>
          <VForm @submit.prevent="save">
            <VTextField
              v-model="form.userRoleName"
              label="Role name"
              :rules="[requiredValidator]"
              class="mb-4"
            />
            <VSelect
              v-model="form.ISDefault"
              label="Default role"
              :items="[{ title: 'No', value: 'N' }, { title: 'Yes', value: 'Y' }]"
              class="mb-4"
            />
            <VSwitch
              v-model="form.status"
              label="Active"
              :true-value="1"
              :false-value="0"
            />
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

    <!-- Permission matrix -->
    <VDialog
      v-model="matrixDialog"
      max-width="1100"
      scrollable
    >
      <VCard :title="`Permissions — ${matrixRole?.userRoleName ?? ''}`">
        <VCardText>
          <p class="text-body-2 text-disabled mb-4">
            Tick the buttons each form should grant. The default (Admin) role is
            always granted everything and cannot be edited here.
          </p>
          <VDataTable
            v-if="!matrixLoading"
            :items="matrixForms"
            :headers="[
              { title: 'Form', key: 'formName' },
              ...Object.entries(buttonLabels).map(([id, label]) => ({ title: label, key: `btn_${id}`, sortable: false })),
            ]"
            density="compact"
          >
            <template #item.formName="{ item }">
              <div class="d-flex flex-column">
                <span class="font-weight-medium">{{ item.formName }}</span>
                <span class="text-xs text-disabled">{{ item.menu?.menuName }}</span>
              </div>
            </template>

            <template
              v-for="(label, id) in buttonLabels"
              :key="id"
              #[`item.btn_${id}`]="{ item }"
            >
              <VCheckbox
                :model-value="isCellChecked(item.allocations?.find(a => a.formButtonID === Number(id))?.formButtonAllocationID)"
                :disabled="!$can('update', 'acl-roles')"
                @update:model-value="toggleCell(item.allocations?.find(a => a.formButtonID === Number(id))?.formButtonAllocationID)"
              />
            </template>
          </VDataTable>
          <VProgressCircular
            v-else
            indeterminate
            class="ma-auto"
          />
        </VCardText>
        <template #actions>
          <VBtn
            variant="tonal"
            @click="matrixDialog = false"
          >
            Cancel
          </VBtn>
          <VBtn
            :disabled="!$can('update', 'acl-roles')"
            :loading="matrixSaving"
            @click="saveMatrix"
          >
            Save Permissions
          </VBtn>
        </template>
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