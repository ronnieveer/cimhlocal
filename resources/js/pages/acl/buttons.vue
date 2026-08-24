<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'acl-buttons',
  },
})

const buttons = ref([])
const loading = ref(false)

const dialog = ref(false)
const saving = ref(false)
const editing = ref(null)
const form = ref({ formButtonName: '', buttonIDName: '', status: 1 })

const snackbar = ref({ show: false, text: '', color: 'success' })

const showToast = (text, color = 'success') => {
  snackbar.value = { show: false, text, color }
  requestAnimationFrame(() => {
    snackbar.value = { show: true, text, color }
  })
}

const fetchButtons = async () => {
  loading.value = true
  try {
    const res = await $api('/buttons')
    buttons.value = res.buttons
  }
  catch {
    showToast('Failed to load buttons.', 'error')
  }
  finally {
    loading.value = false
  }
}

const openCreate = () => {
  editing.value = null
  form.value = { formButtonName: '', buttonIDName: '', status: 1 }
  dialog.value = true
}

const openEdit = button => {
  editing.value = button
  form.value = {
    formButtonName: button.formButtonName,
    buttonIDName: button.buttonIDName || '',
    status: button.status,
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.formButtonName.trim())
    return showToast('Button name is required.', 'error')

  saving.value = true
  try {
    if (editing.value)
      await $api(`/buttons/${editing.value.formButtonID}`, { method: 'PUT', body: form.value })
    else
      await $api('/buttons', { method: 'POST', body: form.value })

    showToast('Button saved.')
    dialog.value = false
    await fetchButtons()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to save button.', 'error')
  }
  finally {
    saving.value = false
  }
}

const remove = async button => {
  if (!window.confirm(`Delete button "${button.formButtonName}"?`))
    return
  try {
    await $api(`/buttons/${button.formButtonID}`, { method: 'DELETE' })
    showToast('Button deleted.')
    await fetchButtons()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to delete button.', 'error')
  }
}

fetchButtons()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="d-flex align-center justify-space-between flex-wrap gap-3">
        <div>
          <h4 class="text-h4 mb-1">
            Buttons
          </h4>
          <p class="text-body-1 mb-0">
            The 5 button types that can be allocated per form.
          </p>
        </div>
        <VBtn
          v-if="$can('create', 'acl-buttons')"
          prepend-icon="tabler-plus"
          @click="openCreate"
        >
          Add Button
        </VBtn>
      </div>
    </VCol>

    <VCol cols="12">
      <VCard>
        <VCardText>
          <VDataTable
            :items="buttons"
            :headers="[
              { title: 'ID', key: 'formButtonID' },
              { title: 'Button', key: 'formButtonName' },
              { title: 'CSS/ID name', key: 'buttonIDName' },
              { title: 'Status', key: 'status' },
              { title: 'Actions', key: 'actions', sortable: false },
            ]"
            :loading="loading"
            density="compact"
          >
            <template #item.formButtonID="{ item }">
              <VChip size="small">
                {{ item.formButtonID }}
              </VChip>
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
                  v-if="$can('update', 'acl-buttons')"
                  icon
                  size="x-small"
                  title="Edit button"
                  @click="openEdit(item)"
                >
                  <VIcon icon="tabler-pencil" />
                </VBtn>
                <VBtn
                  v-if="$can('delete', 'acl-buttons')"
                  icon
                  size="x-small"
                  title="Delete button"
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

    <!-- Add / Edit button -->
    <VDialog
      v-model="dialog"
      max-width="480"
    >
      <VCard :title="editing ? 'Edit Button' : 'Add Button'">
        <VCardText>
          <VForm @submit.prevent="save">
            <VTextField
              v-model="form.formButtonName"
              label="Button name"
              :rules="[requiredValidator]"
              class="mb-4"
            />
            <VTextField
              v-model="form.buttonIDName"
              label="CSS/ID name"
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