<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    // Must equal the Vue ROUTE NAME, which unplugin-vue-router derives from the
    // file path. Keeping this file at pages/ root (not pages/acl/) is what makes
    // the route name "application-rules" instead of "acl-application-rules":
    // menu_master.hrefAction is what the sidebar navigates by, and subject is
    // what every can:* middleware on these routes checks. All three must match
    // ApplicationRulesSeeder::SUBJECT.
    action: 'read',
    subject: 'application-rules',
  },
})

const { success: toastSuccess, error: toastError } = useToast()

const statusFilter = ref('1')

const menuCatalogue = ref([])
const buttonOptions = ref([])

const ruleTable = useCimhTable({
  endpoint: '/application-rules',
  primaryKey: 'ruleID',
  defaultSort: { key: 'ruleTitle', order: 'asc' },
  sortColumns: ['ruleTitle', 'pageKey', 'tabKey', 'status', 'modifiedDateTime'],
  serverParams: () => ({ status: statusFilter.value }),
})

const {
  search,
  sort,
  setSort,
  itemsPerPage,
  page,
  rows,
  visibleTotal,
  initialLoading,
  errorMessage,
  isScrollMode,
  droppedPrefix,
  refresh,
} = ruleTable

// Scroll container for CimhTableVirtualRows - it resolves this to measure which
// rows intersect the viewport in server-mode infinite scroll.
const cimhTableWrapRef = ref(null)

onBeforeUnmount(() => ruleTable.stop())

const tableError = computed(() =>
  errorMessage.value ? errorMessage.value?.response?._data?.message || 'Unable to load the rules.' : '',
)

const allHeaders = [
  { title: '#', key: 'ruleID', sortable: false, width: 70 },
  { title: 'Title', key: 'ruleTitle' },
  { title: 'Page', key: 'pageKey' },
  { title: 'Tab', key: 'tabKey' },
  { title: 'Button', key: 'formButtonID' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
]

const nativeColumns = computed(() =>
  allHeaders.map(h => ({
    key: h.key,
    title: h.title,
    sortable: h.sortable !== false,
    ...(h.align ? { align: h.align } : {}),
    ...(h.width ? { width: h.width } : {}),
    ...(h.class ? { class: h.class } : {}),
  })),
)

const colspanCount = computed(() => nativeColumns.value.length)


// Only menus that map to a route can own a rule - a grouping node ("Access
// Control") has no hrefAction and no Rules button anywhere on the app.
const pageOptions = computed(() =>
  menuCatalogue.value
    .filter(menu => menu.hrefAction)
    .map(menu => ({ title: `${menu.menuName} (${menu.hrefAction})`, value: menu.hrefAction }))
    .sort((a, b) => a.title.localeCompare(b.title)),
)

const loadLookups = async () => {
  try {
    const [menus, buttons] = await Promise.all([$api('/menus'), $api('/buttons')])

    menuCatalogue.value = menus.menus || []
    buttonOptions.value = (buttons.buttons || [])
      .filter(button => Number(button.status) === 1)
      .map(button => ({ title: button.formButtonName, value: button.formButtonID }))
  }
  catch {
    toastError('Failed to load the page and button lists.')
  }
}

// ---------------------------------------------------------------------------
// Add / Edit
// ---------------------------------------------------------------------------

const isFormDialogVisible = ref(false)
const isSaving = ref(false)
const isLoadingRule = ref(false)
const ruleBeingEdited = ref(null)
const formRef = ref(null)

const emptyForm = () => ({
  ruleTitle: '',
  pageKey: null,
  tabKey: '',
  ruleContent: '',
  formButtonID: null,
  status: 1,
})

const formModel = ref(emptyForm())

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (ruleBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (ruleBeingEdited.value ? `/application-rules/${ruleBeingEdited.value.ruleID}` : '/application-rules')),
  data: formModel,
  payload: () => formModel.value,
  validationTimeout: 500,
})

watch(isFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
  }
})

const formOriginal = ref(null)

const isDirty = computed(() => {
  if (!formOriginal.value)
    return false

  return JSON.stringify(formModel.value) !== JSON.stringify(formOriginal.value)
})

// ruleBeingEdited is only set once the detail fetch resolves, so the dialog
// title would read "Add Rule" while an edit record is still loading.
const isEditing = ref(false)

const pageKeyRules = [
  requiredValidator,
  v => !v || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(v) || 'Use lower-case letters, digits and single hyphens only.',
]

const tabKeyRules = [
  v => !v || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(v) || 'Use lower-case letters, digits and single hyphens only.',
]

const openAddForm = () => {
  ruleBeingEdited.value = null
  isEditing.value = false
  isLoadingRule.value = false
  formModel.value = emptyForm()
  formOriginal.value = null
  isFormDialogVisible.value = true
}

/**
 * The list query deliberately omits ruleContent (it can be 20k characters a
 * row), so the edit form cannot be filled from the table row. It loads the full
 * record through the detail endpoint instead.
 */
const openEditForm = async row => {
  isEditing.value = true
  isLoadingRule.value = true
  isFormDialogVisible.value = true
  ruleBeingEdited.value = row

  try {
    const { rule } = await $api(`/application-rules/${row.ruleID}`)

    formModel.value = {
      ruleTitle: rule.ruleTitle ?? '',
      pageKey: rule.pageKey ?? null,
      tabKey: rule.tabKey ?? '',
      ruleContent: rule.ruleContent ?? '',
      formButtonID: rule.formButtonID ?? null,
      status: Number(rule.status) === 1 ? 1 : 0,
    }

    ruleBeingEdited.value = rule
    formOriginal.value = JSON.parse(JSON.stringify(formModel.value))
  }
  catch (err) {
    isFormDialogVisible.value = false
    isEditing.value = false
    toastError(err?.response?._data?.message || 'Unable to load the rule.')
  }
  finally {
    isLoadingRule.value = false
  }
}

const closeForm = async () => {
  if (isLoadingRule.value)
    return

  if (!isDirty.value) {
    isFormDialogVisible.value = false
    isEditing.value = false

    return
  }

  const confirmed = await Swal.fire({
    title: 'Discard changes?',
    text: 'Your unsaved changes to this rule will be lost.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Discard',
    cancelButtonText: 'Keep editing',
    zIndex: 100000,
  })

  if (confirmed.isConfirmed) {
    isFormDialogVisible.value = false
    isEditing.value = false
  }
}

const save = async () => {
  if (isSaving.value || isLoadingRule.value)
    return

  const { valid } = await formRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSaving.value = true

  try {
    const body = {
      ruleTitle: formModel.value.ruleTitle,
      pageKey: formModel.value.pageKey,
      tabKey: formModel.value.tabKey || null,
      ruleContent: formModel.value.ruleContent,
      formButtonID: formModel.value.formButtonID || null,
      status: formModel.value.status,
    }

    if (ruleBeingEdited.value) {
      await $api(`/application-rules/${ruleBeingEdited.value.ruleID}`, {
        method: 'PUT',
        body,
      })

      toastSuccess('Rule updated successfully.')
    }
    else {
      await $api('/application-rules', { method: 'POST', body })

      toastSuccess('Rule added successfully.')
    }

    isFormDialogVisible.value = false

    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const data = err?.response?._data

    if (err?.response?.status === 422) {
      const first = Object.values(data?.errors ?? {})[0]

      toastError(Array.isArray(first) ? first[0] : first || 'Please correct the highlighted fields.')
    }
    else {
      toastError(data?.message || 'Unable to save the rule.')
    }
  }
  finally {
    isSaving.value = false
  }
}

const deleteRule = async row => {
  const confirmed = await Swal.fire({
    title: 'Delete rule?',
    text: `"${row.ruleTitle}" will stop appearing in the Rules modal.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#FF4C51',
    zIndex: 100000,
  })

  if (!confirmed.isConfirmed)
    return

  try {
    await $api(`/application-rules/${row.ruleID}`, { method: 'DELETE' })

    toastSuccess('Rule deleted.')

    await refresh()
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Unable to delete the rule.')
  }
}

const toggleStatus = async row => {
  try {
    await $api(`/application-rules/${row.ruleID}/status`, {
      method: 'POST',
      body: { status: Number(row.status) === 1 ? 0 : 1 },
    })

    await refresh()
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Unable to change the rule status.')
  }
}

const buttonName = row => row.button?.formButtonName || '—'

onMounted(loadLookups)
</script>

<template>
  <div>
    <PageTitle
      title="Application Rules"
      :info="menuInfo('application-rules')"
    >
      <template #actions>
        <VBtn
          v-if="$can('create', 'application-rules')"
          prepend-icon="tabler-plus"
          color="primary"
          @click="openAddForm"
        >
          Add Rule
        </VBtn>
      </template>
    </PageTitle>

    <VCard>
      <VCardText class="pb-0">
        <VRow density="compact">
          <VCol
            cols="12"
            md="4"
          >
            <AppTextField
              v-model="search"
              class="search-field"
              prepend-inner-icon="tabler-search"
              placeholder="Search rules"
              density="comfortable"
              clearable
            />
          </VCol>

          <VCol
            cols="12"
            md="4"
          >
            <AppSelect
              v-model="statusFilter"
              :items="[
                { title: 'Active', value: '1' },
                { title: 'Inactive', value: '0' },
                { title: 'All', value: '' },
              ]"
              label="Status"
              density="comfortable"
            />
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <div
        ref="cimhTableWrapRef"
        class="cimh-table-wrap"
      >
        <table class="cimh-table">
          <CimhTableHeader
            :columns="nativeColumns"
            :sort="sort"
            @update:sort="setSort"
          />

          <CimhTableBody
            :empty="!rows.length && !initialLoading"
            :error="tableError"
            :colspan="colspanCount"
            :columns="nativeColumns"
            @retry="refresh"
          >
            <CimhTableVirtualRows
              :rows="rows"
              :virtual="isScrollMode"
              :prefix-rows="droppedPrefix"
              :container="cimhTableWrapRef"
              :colspan="colspanCount"
              row-key="ruleID"
              :overscan="12"
            >
              <template #default="{ row }">
                <tr>
                  <td>{{ row.ruleID }}</td>
                  <td>{{ row.ruleTitle }}</td>
                  <td><code class="text-xs">{{ row.pageKey }}</code></td>
                  <td>{{ row.tabKey || 'Whole page' }}</td>
                  <td>{{ buttonName(row) }}</td>

                  <td class="cimh-table__status-cell">
                    <VChip
                      :color="Number(row.status) === 1 ? 'success' : 'error'"
                      size="small"
                    >
                      {{ Number(row.status) === 1 ? 'Active' : 'Inactive' }}
                    </VChip>
                  </td>

                  <td class="cimh-table__actions-cell">
                    <div class="d-flex align-center gap-x-1">
                      <IconBtn
                        v-if="$can('update', 'application-rules')"
                        title="Edit Rule"
                        color="#00BAD1"
                        @click="openEditForm(row)"
                      >
                        <VIcon
                          size="22"
                          icon="tabler-pencil"
                        />
                      </IconBtn>

                      <IconBtn
                        v-if="$can('update', 'application-rules')"
                        :title="Number(row.status) === 1 ? 'Deactivate Rule' : 'Activate Rule'"
                        color="#FFC107"
                        @click="toggleStatus(row)"
                      >
                        <VIcon
                          size="22"
                          :icon="Number(row.status) === 1 ? 'tabler-toggle-right' : 'tabler-toggle-left'"
                        />
                      </IconBtn>

                      <IconBtn
                        v-if="$can('delete', 'application-rules')"
                        title="Delete Rule"
                        color="#FF4C51"
                        @click="deleteRule(row)"
                      >
                        <VIcon
                          size="22"
                          icon="tabler-trash"
                        />
                      </IconBtn>
                    </div>
                  </td>
                </tr>
              </template>
            </CimhTableVirtualRows>
          </CimhTableBody>
        </table>
      </div>

      <TablePagination
        v-model:page="page"
        compact
        :items-per-page="itemsPerPage"
        :total-items="visibleTotal"
      />
    </VCard>

    <!-- Add / Edit rule -->
    <VDialog
      v-model="isFormDialogVisible"
      max-width="720"
      :persistent="isDirty"
    >
      <VCard>
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-info-circle"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ isEditing ? 'Edit Rule' : 'Add Rule' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            Reference notes shown when a user clicks the Rules button on the selected page.
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeForm">
              <VIcon
                icon="tabler-x"
                size="22"
              />
            </IconBtn>
          </template>
        </VCardItem>

        <VDivider />

        <VCardText class="pa-6">
          <VProgressLinear
            v-if="isLoadingRule"
            indeterminate
            class="mb-4"
          />

          <VForm
            ref="formRef"
            @submit.prevent="save"
          >
            <fieldset
              :disabled="isLoadingRule"
              style="border: 0; padding: 0; margin: 0; min-inline-size: 0;"
            >
              <VTextField
                v-model="formModel.ruleTitle"
                :error-messages="precogErrors.ruleTitle"
                label="Rule Title"
                placeholder="Contract renewal rules"
                :rules="[requiredValidator]"
                maxlength="100"
                density="comfortable"
                @update:model-value="validatePrecog('ruleTitle')"
                @blur="validatePrecog('ruleTitle', { immediate: true })"
              />

              <VRow class="mt-1">
                <VCol
                  cols="12"
                  sm="6"
                >
                  <AppSelect
                    v-model="formModel.pageKey"
                    :error-messages="precogErrors.pageKey"
                    :items="pageOptions"
                    label="Page"
                    placeholder="Select a page"
                    :rules="pageKeyRules"
                    density="comfortable"
                    @update:model-value="validatePrecog('pageKey')"
                    @blur="validatePrecog('pageKey', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  sm="6"
                >
                  <AppTextField
                    v-model="formModel.tabKey"
                    :error-messages="precogErrors.tabKey"
                    label="Tab"
                    placeholder="Leave empty for the whole page"
                    hint="The tab key used on that page, e.g. work."
                    persistent-hint
                    :rules="tabKeyRules"
                    maxlength="60"
                    density="comfortable"
                    @update:model-value="validatePrecog('tabKey')"
                    @blur="validatePrecog('tabKey', { immediate: true })"
                  />
                </VCol>
              </VRow>

              <VTextarea
                v-model="formModel.ruleContent"
                :error-messages="precogErrors.ruleContent"
                class="mt-4"
                label="Rules"
                placeholder="Write the rules shown to users..."
                hint="Plain text. Line breaks are preserved when the rule is displayed."
                persistent-hint
                :rules="[requiredValidator]"
                rows="8"
                auto-grow
                density="comfortable"
                @update:model-value="validatePrecog('ruleContent')"
                @blur="validatePrecog('ruleContent', { immediate: true })"
              />

              <VRow class="mt-1">
                <VCol
                  cols="12"
                  sm="6"
                >
                  <AppSelect
                    v-model="formModel.formButtonID"
                    :error-messages="precogErrors.formButtonID"
                    :items="buttonOptions"
                    label="Button"
                    placeholder="No button"
                    hint="Optional. Links the rule to a button from the Buttons master."
                    persistent-hint
                    clearable
                    density="comfortable"
                    @update:model-value="validatePrecog('formButtonID')"
                    @blur="validatePrecog('formButtonID', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  sm="6"
                  class="d-flex align-center"
                >
                  <div class="d-flex align-center gap-2">
                    <div class="text-sm font-weight-medium">
                      Active : {{ formModel.status === 1 ? 'Yes' : 'No' }}
                    </div>
                    <VSwitch
                      v-model="formModel.status"
                      :true-value="1"
                      :false-value="0"
                      density="compact"
                      color="success"
                    />
                  </div>
                </VCol>
              </VRow>
            </fieldset>
          </VForm>
        </VCardText>

        <VDivider />

        <VCardActions class="pa-6 pt-4">
          <VSpacer />
          <VBtn
            variant="text"
            color="secondary"
            :disabled="isSaving || isLoadingRule"
            @click="closeForm"
          >
            Cancel
          </VBtn>
          <VBtn
            color="primary"
            :loading="isSaving"
            :disabled="isLoadingRule"
            @click="save"
          >
            Save Rule
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
