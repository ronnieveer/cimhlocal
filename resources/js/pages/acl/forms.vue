<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'acl-forms',
  },
})

const forms = ref([])
const menus = ref([])
const loading = ref(false)

const dialog = ref(false)
const saving = ref(false)
const editing = ref(null)
const form = ref({ formName: '', menuID: null, status: 1 })

const snackbar = ref({ show: false, text: '', color: 'success' })

const showToast = (text, color = 'success') => {
  snackbar.value = { show: false, text, color }
  requestAnimationFrame(() => {
    snackbar.value = { show: true, text, color }
  })
}

const fetchForms = async () => {
  loading.value = true
  try {
    const res = await $api('/forms')
    forms.value = res.forms
  }
  catch {
    showToast('Failed to load forms.', 'error')
  }
  finally {
    loading.value = false
  }
}

const fetchMenus = async () => {
  try {
    const res = await $api('/menus')
    menus.value = res.menus
  }
  catch {
    showToast('Failed to load menus.', 'error')
  }
}

const menuOptions = computed(() =>
  menus.value
    .filter(m => m.hrefAction || !m.parentMenuID)
    .map(m => ({ title: m.menuName, value: m.menuID })),
)

const openCreate = () => {
  editing.value = null
  form.value = { formName: '', menuID: null, status: 1 }
  dialog.value = true
}

const openEdit = formItem => {
  editing.value = formItem
  form.value = {
    formName: formItem.formName,
    menuID: formItem.menuID,
    status: formItem.status,
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.formName.trim() || !form.value.menuID)
    return showToast('Form name and menu are required.', 'error')

  saving.value = true
  try {
    if (editing.value)
      await $api(`/forms/${editing.value.formID}`, { method: 'PUT', body: form.value })
    else
      await $api('/forms', { method: 'POST', body: form.value })

    showToast('Form saved. 5 button allocations were auto-granted to the default role.')
    dialog.value = false
    await fetchForms()
  }
  catch (err) {
    const data = err?.response?._data
    showToast(data?.message || data?.errors?.formName?.[0] || 'Failed to save form.', 'error')
  }
  finally {
    saving.value = false
  }
}

const toggleStatus = async formItem => {
  try {
    await $api(`/forms/${formItem.formID}/status`, { method: 'POST', body: { status: formItem.status === 1 ? 0 : 1 } })
    await fetchForms()
  }
  catch {
    showToast('Failed to update form status.', 'error')
  }
}

const remove = async formItem => {
  if (!window.confirm(`Delete form "${formItem.formName}"?`))
    return
  try {
    await $api(`/forms/${formItem.formID}`, { method: 'DELETE' })
    showToast('Form deleted.')
    await fetchForms()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to delete form.', 'error')
  }
}

fetchMenus()
fetchForms()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="d-flex align-center justify-space-between flex-wrap gap-3">
        <div>
          <h4 class="text-h4 mb-1">
            Forms
          </h4>
          <p class="text-body-1 mb-0">
            A form is a screen (route). Each form gets 5 button allocations
            (List, Add, View, Edit, Delete) granted to the default role.
          </p>
        </div>
        <VBtn
          v-if="$can('create', 'acl-forms')"
          prepend-icon="tabler-plus"
          @click="openCreate"
        >
          Add Form
        </VBtn>
      </div>
    </VCol>

    <VCol cols="12">
      <VCard>
        <VCardText>
          <VDataTable
            :items="forms"
            :headers="[
              { title: 'Form', key: 'formName' },
              { title: 'Menu', key: 'menu' },
              { title: 'Allocations', key: 'allocations_count' },
              { title: 'Status', key: 'status' },
              { title: 'Actions', key: 'actions', sortable: false },
            ]"
            :loading="loading"
            density="compact"
          >
            <template #item.formName="{ item }">
              <code class="text-xs font-weight-medium">{{ item.formName }}</code>
            </template>

            <template #item.menu="{ item }">
              <span class="text-xs">{{ item.menu?.menuName || '—' }}</span>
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
                  v-if="$can('update', 'acl-forms')"
                  icon
                  size="x-small"
                  title="Toggle status"
                  @click="toggleStatus(item)"
                >
                  <VIcon :icon="item.status === 1 ? 'tabler-circle-x' : 'tabler-circle-check'" />
                </VBtn>
                <VBtn
                  v-if="$can('update', 'acl-forms')"
                  icon
                  size="x-small"
                  title="Edit form"
                  @click="openEdit(item)"
                >
                  <VIcon icon="tabler-pencil" />
                </VBtn>
                <VBtn
                  v-if="$can('delete', 'acl-forms')"
                  icon
                  size="x-small"
                  title="Delete form"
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

    <!-- Add / Edit form -->
    <VDialog
      v-model="dialog"
      max-width="520"
    >
      <VCard :title="editing ? 'Edit Form' : 'Add Form'">
        <VCardText>
          <VForm @submit.prevent="save">
            <VTextField
              v-model="form.formName"
              label="Form name (route name)"
              placeholder="e.g. acl-roles"
              :rules="[requiredValidator]"
              class="mb-4"
            />
            <VSelect
              v-model="form.menuID"
              label="Menu"
              :items="menuOptions"
              :rules="[requiredValidator]"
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

    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      location="bottom"
    >
      {{ snackbar.text }}
    </VSnackbar>
  </VRow>
</template>