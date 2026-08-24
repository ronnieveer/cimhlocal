<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'acl-menus',
  },
})

const menus = ref([])
const loading = ref(false)

const dialog = ref(false)
const saving = ref(false)
const editing = ref(null)
const form = ref({ menuName: '', parentMenuID: null, iconClass: '', hrefAction: '', indexNo: 0, status: 1 })

const snackbar = ref({ show: false, text: '', color: 'success' })

const showToast = (text, color = 'success') => {
  snackbar.value = { show: false, text, color }
  requestAnimationFrame(() => {
    snackbar.value = { show: true, text, color }
  })
}

const fetchMenus = async () => {
  loading.value = true
  try {
    const res = await $api('/menus')
    menus.value = res.menus
  }
  catch {
    showToast('Failed to load menus.', 'error')
  }
  finally {
    loading.value = false
  }
}

const parentOptions = computed(() =>
  menus.value
    .filter(m => m.parentMenuID === null && m.menuID !== editing.value?.menuID)
    .map(m => ({ title: m.menuName, value: m.menuID })),
)

const openCreate = () => {
  editing.value = null
  form.value = { menuName: '', parentMenuID: null, iconClass: '', hrefAction: '', indexNo: menus.value.length + 1, status: 1 }
  dialog.value = true
}

const openEdit = menu => {
  editing.value = menu
  form.value = {
    menuName: menu.menuName,
    parentMenuID: menu.parentMenuID || null,
    iconClass: menu.iconClass || '',
    hrefAction: menu.hrefAction || '',
    indexNo: menu.indexNo ?? 0,
    status: menu.status,
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.menuName.trim())
    return showToast('Menu name is required.', 'error')

  saving.value = true
  try {
    if (editing.value)
      await $api(`/menus/${editing.value.menuID}`, { method: 'PUT', body: form.value })
    else
      await $api('/menus', { method: 'POST', body: form.value })

    showToast('Menu saved.')
    dialog.value = false
    await fetchMenus()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to save menu.', 'error')
  }
  finally {
    saving.value = false
  }
}

const toggleStatus = async menu => {
  try {
    await $api(`/menus/${menu.menuID}/status`, { method: 'POST', body: { status: menu.status === 1 ? 0 : 1 } })
    await fetchMenus()
  }
  catch {
    showToast('Failed to update menu status.', 'error')
  }
}

const remove = async menu => {
  if (!window.confirm(`Delete menu "${menu.menuName}" and its forms?`))
    return
  try {
    await $api(`/menus/${menu.menuID}`, { method: 'DELETE' })
    showToast('Menu deleted.')
    await fetchMenus()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to delete menu.', 'error')
  }
}

fetchMenus()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="d-flex align-center justify-space-between flex-wrap gap-3">
        <div>
          <h4 class="text-h4 mb-1">
            Menus
          </h4>
          <p class="text-body-1 mb-0">
            Sidebar menu structure. Forms attach to leaf menus.
          </p>
        </div>
        <VBtn
          v-if="$can('create', 'acl-menus')"
          prepend-icon="tabler-plus"
          @click="openCreate"
        >
          Add Menu
        </VBtn>
      </div>
    </VCol>

    <VCol cols="12">
      <VCard>
        <VCardText>
          <VDataTable
            :items="menus"
            :headers="[
              { title: 'Menu', key: 'menuName' },
              { title: 'Parent', key: 'parent' },
              { title: 'Icon', key: 'iconClass' },
              { title: 'Route / Action', key: 'hrefAction' },
              { title: 'Index', key: 'indexNo' },
              { title: 'Children', key: 'children_count' },
              { title: 'Status', key: 'status' },
              { title: 'Actions', key: 'actions', sortable: false },
            ]"
            :loading="loading"
            density="compact"
          >
            <template #item.menuName="{ item }">
              <span class="font-weight-medium">{{ item.menuName }}</span>
            </template>

            <template #item.parent="{ item }">
              <span class="text-xs">{{ item.parent?.menuName || '—' }}</span>
            </template>

            <template #item.iconClass="{ item }">
              <VIcon
                v-if="item.iconClass"
                :icon="item.iconClass"
                size="18"
              />
              <span v-else>—</span>
            </template>

            <template #item.hrefAction="{ item }">
              <code class="text-xs">{{ item.hrefAction || '—' }}</code>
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
                  v-if="$can('update', 'acl-menus')"
                  icon
                  size="x-small"
                  title="Toggle status"
                  @click="toggleStatus(item)"
                >
                  <VIcon :icon="item.status === 1 ? 'tabler-circle-x' : 'tabler-circle-check'" />
                </VBtn>
                <VBtn
                  v-if="$can('update', 'acl-menus')"
                  icon
                  size="x-small"
                  title="Edit menu"
                  @click="openEdit(item)"
                >
                  <VIcon icon="tabler-pencil" />
                </VBtn>
                <VBtn
                  v-if="$can('delete', 'acl-menus')"
                  icon
                  size="x-small"
                  title="Delete menu"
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

    <!-- Add / Edit menu -->
    <VDialog
      v-model="dialog"
      max-width="560"
    >
      <VCard :title="editing ? 'Edit Menu' : 'Add Menu'">
        <VCardText>
          <VForm @submit.prevent="save">
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="form.menuName"
                  label="Menu name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol cols="12">
                <VSelect
                  v-model="form.parentMenuID"
                  label="Parent menu (leave empty for top level)"
                  :items="parentOptions"
                  clearable
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="form.iconClass"
                  label="Icon class (e.g. tabler-home)"
                />
              </VCol>
              <VCol
                cols="12"
                md="8"
              >
                <VTextField
                  v-model="form.hrefAction"
                  label="Route name / action"
                  placeholder="e.g. dashboards-crm"
                />
              </VCol>
              <VCol
                cols="12"
                md="4"
              >
                <VTextField
                  v-model.number="form.indexNo"
                  label="Sort index"
                  type="number"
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