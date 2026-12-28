<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { menuInfo } from '@/utils/menuInfo'
import { useAuthStore } from '@/stores/auth'

definePage({
  meta: {
    action: 'read',
    subject: 'application-settings',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const authStore = useAuthStore()

// Personal presentation preferences. They live on this page for convenience but
// are saved per user through the UI-settings endpoint, not with the global
// settings above. The same controls are available in the theme customizer.
const formLayoutOptions = [
  { title: 'Default', value: 'default' },
  { title: 'Compact', value: 'compact' },
  { title: 'Medium', value: 'medium' },
]

const rowDensityOptions = [
  { title: 'Default', value: 'default' },
  { title: 'Compact', value: 'compact' },
  { title: 'Comfortable', value: 'comfortable' },
]

const isSavingPreference = ref(false)

const formLayout = computed({
  get: () => authStore.formLayout,
  set: async value => {
    isSavingPreference.value = true

    try {
      await authStore.setFormLayout(value)
      fireSuccessAlert('Form layout updated.')
    }
    catch {
      fireErrorAlert('Unable to save your form layout preference.')
    }
    finally {
      isSavingPreference.value = false
    }
  },
})

const rowDensity = computed({
  get: () => authStore.tableRowDensity,
  set: async value => {
    isSavingPreference.value = true

    try {
      await authStore.setTableRowDensity(value)
      fireSuccessAlert('Table row density updated.')
    }
    catch {
      fireErrorAlert('Unable to save your row density preference.')
    }
    finally {
      isSavingPreference.value = false
    }
  },
})

const tableCellBorders = computed({
  get: () => authStore.tableCellBorders,
  set: async value => {
    isSavingPreference.value = true

    try {
      await authStore.setTableCellBorders(!!value)
      fireSuccessAlert('Table cell borders updated.')
    }
    catch {
      fireErrorAlert('Unable to save your table cell borders preference.')
    }
    finally {
      isSavingPreference.value = false
    }
  },
})

const formRef = ref(null)
const isSaving = ref(false)
const isLoading = ref(true)
const loadError = ref('')

const form = reactive({
  version: null,
  empInitialCode: '',
  backupFolderPath: '',
  wrapTableText: false,
  empNameDetail: 'code',
})

const employeeNameDetailOptions = [
  { title: 'Emp Code / Emp No', value: 'code' },
  { title: 'Emp Mail ID', value: 'email' },
  { title: 'Emp Mobile No', value: 'mobile' },
  { title: 'None', value: 'none' },
]

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: 'PUT',
  url: '/application-settings',
  data: form,
  payload: () => ({
    empInitialCode: form.empInitialCode,
    backupFolderPath: form.backupFolderPath,
    wrapTableText: form.wrapTableText,
    empNameDetail: form.empNameDetail,
    version: form.version,
  }),
  validationTimeout: 500,
})

// The empID is zero-padded to this width when the code is built on the server.
const EMP_CODE_PAD = 7

const codePreview = computed(() => {
  const prefix = (form.empInitialCode || '').trim()

  if (!prefix)
    return ''

  return `${prefix}${'0'.repeat(EMP_CODE_PAD - 1)}3`
})

const prefixRules = [
  requiredValidator,
  v => {
    if (!v)
      return true

    return /^[a-z0-9]+$/i.test(v) || 'Use letters and digits only (no spaces or symbols).'
  },
  v => !v || v.length <= 10 || 'Maximum 10 characters.',
]

const load = async () => {
  isLoading.value = true
  loadError.value = ''

  try {
    const { settings } = await $api('/application-settings')

    form.version = settings.version
    form.empInitialCode = settings.empInitialCode ?? ''
    form.backupFolderPath = settings.backupFolderPath ?? ''
    form.wrapTableText = !!settings.wrapTableText
    form.empNameDetail = settings.empNameDetail ?? 'code'
  }
  catch (err) {
    loadError.value = err?.response?._data?.message || 'Unable to load the application settings.'
  }
  finally {
    isLoading.value = false
  }
}

const save = async () => {
  if (isSaving.value)
    return

  const { valid } = await formRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSaving.value = true

  try {
    const response = await $api('/application-settings', {
      method: 'PUT',
      body: {
        empInitialCode: form.empInitialCode,
        backupFolderPath: form.backupFolderPath,
        wrapTableText: form.wrapTableText,
        empNameDetail: form.empNameDetail,
        version: form.version,
      },
    })

    form.version = response.settings.version
    form.empInitialCode = response.settings.empInitialCode ?? ''
    form.backupFolderPath = response.settings.backupFolderPath ?? ''
    form.wrapTableText = !!response.settings.wrapTableText
    form.empNameDetail = response.settings.empNameDetail ?? 'code'

    // Apply the global table preferences right away so every open native table
    // switches without a page reload.
    authStore.applyUiSettings({
      wrapTableText: form.wrapTableText,
      employeeNameDetail: form.empNameDetail,
    })

    if (response.changed === false) {
      toastInfo('No changes to save.')
    }
    else {
      fireSuccessAlert('Application settings updated successfully.')
    }
  }
  catch (err) {
    const data = err?.response?._data

    setPrecogErrors(data?.errors || {})

    if (err?.response?.status === 409) {
      form.version = data?.settings?.version ?? form.version
      toastInfo('Someone else updated these settings. The latest values have been reloaded - review and save again.')
    }
    else if (err?.response?.status === 422) {
      const first = Object.values(data?.errors ?? {})[0]

      fireErrorAlert(Array.isArray(first) ? first[0] : first || 'Please correct the highlighted fields.')
    }
    else {
      fireErrorAlert(data?.message || 'Unable to save the application settings.')
    }
  }
  finally {
    isSaving.value = false
  }
}

// -----------------------------
// System Setup (admin-only)
// -----------------------------
const setupLoading = ref(false)
const setupBusy = ref('')
/* eslint-disable camelcase */
const setupStatus = ref({ base_modules: [], demo_modules: [], runtime_tables_excluded: [] })
/* eslint-enable camelcase */
const setupError = ref('')
const setupResult = ref(null)
const currentTab = ref('general')

const selectedBaseModules = ref([])

const toggleBaseModule = (key, selected) => {
  const set = new Set(selectedBaseModules.value)
  const mods = baseModuleByKey.value

  const add = k => {
    if (set.has(k) || !mods[k]) return
    for (const dep of (mods[k].depends_on || [])) add(dep)
    set.add(k)
  }

  const remove = k => {
    if (!set.has(k)) return
    set.delete(k)
    for (const mod of (setupStatus.value.base_modules || [])) {
      if ((mod.depends_on || []).includes(k)) remove(mod.key)
    }
  }

  if (selected) add(key)
  else remove(key)
  selectedBaseModules.value = Array.from(set)
}

const selectedDemoModules = ref([])
const selectedDemoTables = ref({})

const keyOf = (moduleKey, tableKey) => `${moduleKey}.${tableKey}`

const moduleByKey = computed(() => Object.fromEntries((setupStatus.value.demo_modules || []).map(m => [m.key, m])))
const baseModuleByKey = computed(() => Object.fromEntries((setupStatus.value.base_modules || []).map(m => [m.key, m])))

const tableDependsOn = (moduleKey, tableKey) => {
  const mod = moduleByKey.value[moduleKey]
  const table = (mod?.tables || []).find(t => t.key === tableKey)
  
  return table?.depends_on || []
}

const tableDependents = (moduleKey, tableKey) => {
  const needle = keyOf(moduleKey, tableKey)
  const out = []
  for (const mod of (setupStatus.value.demo_modules || [])) {
    for (const table of (mod.tables || [])) {
      if ((table.depends_on || []).includes(needle) || (table.depends_on || []).includes(tableKey))
        out.push(keyOf(mod.key, table.key))
    }
  }
  
  return out
}

const isModuleSelected = moduleKey => selectedDemoModules.value.includes(moduleKey)

const ensureModuleSelected = moduleKey => {
  if (!selectedDemoModules.value.includes(moduleKey))
    selectedDemoModules.value = [...selectedDemoModules.value, moduleKey]

  const mod = moduleByKey.value[moduleKey]
  for (const dep of (mod?.depends_on || []))
    ensureModuleSelected(dep)
}

const unselectModule = moduleKey => {
  selectedDemoModules.value = selectedDemoModules.value.filter(k => k !== moduleKey)

  const copy = { ...selectedDemoTables.value }

  delete copy[moduleKey]
  selectedDemoTables.value = copy

  // remove modules depending on this module
  for (const mod of (setupStatus.value.demo_modules || [])) {
    if ((mod.depends_on || []).includes(moduleKey) && selectedDemoModules.value.includes(mod.key))
      unselectModule(mod.key)
  }
}

const isTableSelected = (moduleKey, tableKey) => (selectedDemoTables.value[moduleKey] || []).includes(tableKey)

const setTableSelected = (moduleKey, tableKey, selected) => {
  const current = new Set(selectedDemoTables.value[moduleKey] || [])
  if (selected) current.add(tableKey)
  else current.delete(tableKey)
  selectedDemoTables.value = { ...selectedDemoTables.value, [moduleKey]: Array.from(current) }
}

const selectTable = (moduleKey, tableKey) => {
  ensureModuleSelected(moduleKey)
  for (const dep of tableDependsOn(moduleKey, tableKey)) {
    if (dep.includes('.')) {
      const [depModule, depTable] = dep.split('.')

      selectTable(depModule, depTable)
    }
    else {
      selectTable(moduleKey, dep)
    }
  }
  setTableSelected(moduleKey, tableKey, true)
}

const unselectTable = (moduleKey, tableKey) => {
  for (const dep of tableDependents(moduleKey, tableKey)) {
    const [depModule, depTable] = dep.split('.')
    if (isTableSelected(depModule, depTable))
      unselectTable(depModule, depTable)
  }
  setTableSelected(moduleKey, tableKey, false)
}

const toggleTable = (moduleKey, tableKey, selected) => {
  if (selected) selectTable(moduleKey, tableKey)
  else unselectTable(moduleKey, tableKey)
}

const toggleModule = (moduleKey, selected) => {
  if (selected) {
    ensureModuleSelected(moduleKey)

    const mod = moduleByKey.value[moduleKey]
    const all = (mod?.tables || []).map(t => t.key)

    selectedDemoTables.value = { ...selectedDemoTables.value, [moduleKey]: all }
  }
  else {
    unselectModule(moduleKey)
  }
}

const selectAllModuleTables = moduleKey => {
  ensureModuleSelected(moduleKey)

  const mod = moduleByKey.value[moduleKey]

  selectedDemoTables.value = { ...selectedDemoTables.value, [moduleKey]: (mod?.tables || []).map(t => t.key) }
}

const clearModuleTables = moduleKey => {
  for (const table of (moduleByKey.value[moduleKey]?.tables || [])) {
    if (isTableSelected(moduleKey, table.key))
      unselectTable(moduleKey, table.key)
  }
}

const loadSetupStatus = async () => {
  setupLoading.value = true
  setupError.value = ''
  try {
    setupStatus.value = await $api('/system-setup/status')
  }
  catch (err) {
    setupError.value = err?.data?.message || 'Unable to load system setup status.'
  }
  finally {
    setupLoading.value = false
  }
}

const runSetupAction = async (action, payload = {}) => {
  setupError.value = ''
  setupResult.value = null
  setupBusy.value = action
  try {
    const res = await $api(action, { method: 'POST', body: { confirm: true, ...payload } })

    setupResult.value = res
    fireSuccessAlert(res?.message || 'Completed.')
    await loadSetupStatus()
  }
  catch (err) {
    setupError.value = err?.data?.message || err?.message || 'System setup action failed.'
    fireErrorAlert(setupError.value)
  }
  finally {
    setupBusy.value = ''
  }
}

const runMigrationsOnly = async () => {
  if (!confirm('Run database migrations now? This will create missing tables only.')) return
  await runSetupAction('/system-setup/migrate')
}

const runBaseSeed = async () => {
  if (!selectedBaseModules.value.length) return fireErrorAlert('Select at least one base module.')
  if (!confirm('Run selected base setup seeders now?')) return
  await runSetupAction('/system-setup/seed-base', { modules: selectedBaseModules.value })
}

const runDemoSeed = async () => {
  if (!selectedDemoModules.value.length) return fireErrorAlert('Select at least one demo module.')
  if (!confirm('Run selected demo data seeders now? This will insert/update demo rows for selected modules/tables.')) return
  await runSetupAction('/system-setup/seed-demo', { modules: selectedDemoModules.value, tables: selectedDemoTables.value })
}

onMounted(async () => {
  await load()
  await loadSetupStatus()
})
</script>

<template>
  <div>
    <PageTitle
      title="Application Settings"
      :info="menuInfo('application-settings')"
    />

    <VAlert
      v-if="loadError"
      class="mb-4"
      type="error"
      variant="tonal"
      :text="loadError"
    />

    <div class="settings-tabs-shell">
      <VTabs
        v-model="currentTab"
        class="settings-tabs-glass"
        density="comfortable"
        height="44"
        slider-color="transparent"
      >
        <VTab
          value="general"
          class="settings-tab"
        >
          <VIcon
            icon="tabler-settings"
            start
            size="18"
          />
          General
        </VTab>
        <VTab
          value="preferences"
          class="settings-tab"
        >
          <VIcon
            icon="tabler-user-cog"
            start
            size="18"
          />
          Personal Preferences
        </VTab>
        <VTab
          value="system-setup"
          class="settings-tab"
        >
          <VIcon
            icon="tabler-device-desktop"
            start
            size="18"
          />
          System Setup
        </VTab>
      </VTabs>
    </div>

    <VWindow
      v-model="currentTab"
      class="disable-tab-transition"
    >
      <VWindowItem value="general">
        <VCard>
          <VCardItem class="pa-6 pb-3">
            <template #prepend>
              <VIcon
                icon="tabler-settings"
                size="22"
              />
            </template>


            <VCardTitle>General Settings</VCardTitle>
            <VCardSubtitle>Visible to administrators only. Employee code prefix applies to new records; display preferences apply immediately.</VCardSubtitle>
          </VCardItem>
          <VDivider />
          <VCardText class="pa-6">
            <VProgressLinear
              v-if="isLoading"
              indeterminate
            />
            <VForm
              v-else
              ref="formRef"
              @submit.prevent="save"
            >
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    v-model="form.empInitialCode"
                    :error-messages="precogErrors.empInitialCode"
                    label="Emp Initial Code"
                    placeholder="CIMH"
                    hint="Letters and digits only. New employee codes are built as this value + the employee ID."
                    persistent-hint
                    maxlength="10"
                    :rules="prefixRules"
                    density="comfortable"
                    @update:model-value="validatePrecog('empInitialCode')"
                    @blur="validatePrecog('empInitialCode', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    v-model="form.backupFolderPath"
                    :error-messages="precogErrors.backupFolderPath"
                    label="Backup Generator Folder Path"
                    placeholder="Leave empty to use the default private storage folder"
                    hint="Absolute server folder the backup service writes to, e.g. D:\CIMH-Backups. Leave empty to keep the default."
                    persistent-hint
                    density="comfortable"
                    @update:model-value="validatePrecog('backupFolderPath')"
                    @blur="validatePrecog('backupFolderPath', { immediate: true })"
                  />
                </VCol>
              </VRow>
              <VRow class="mt-2">
                <VCol cols="12">
                  <div class="d-flex align-center justify-space-between flex-wrap gap-4">
                    <div>
                      <div class="text-body-1 font-weight-medium">
                        Wrap Long Cell Text
                      </div>
                      <div class="text-body-2 text-medium-emphasis">
                        When enabled, values wider than their column wrap onto multiple lines so the full value is visible. When disabled, they stay on one line and are cut off with an ellipsis.
                      </div>
                    </div>
                    <VSwitch
                      v-model="form.wrapTableText"
                      color="primary"
                      density="compact"
                      inset
                      hide-details
                      :label="form.wrapTableText ? 'On' : 'Off'"
                    />
                  </div>
                </VCol>
              </VRow>
              <VDivider class="my-5" />
              <div class="text-body-1 font-weight-medium mb-3">
                Employee Name Details
              </div>
              <div class="text-body-2 text-medium-emphasis mb-3">
                Choose one detail to show underneath the employee name in the Employee Master table. Select “None” to show nothing under the name.
              </div>
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                  lg="4"
                >
                  <AppSelect
                    v-model="form.empNameDetail"
                    label="Show Under Employee Name"
                    :items="employeeNameDetailOptions"
                    item-title="title"
                    item-value="value"
                    density="comfortable"
                    :error-messages="precogErrors.empNameDetail"
                    @update:model-value="validatePrecog('empNameDetail')"
                  />
                </VCol>
              </VRow>
              <VAlert
                v-if="codePreview"
                class="mt-4"
                type="info"
                variant="tonal"
                density="compact"
              >
                Example: employee ID 3 will get the code <strong>{{ codePreview }}</strong>.
              </VAlert>
            </VForm>
          </VCardText>
          <VDivider />
          <VCardActions class="pa-6 pt-4">
            <VSpacer />
            <VBtn
              type="button"
              variant="text"
              color="secondary"
              :disabled="isSaving || isLoading"
              @click="load"
            >
              Reload
            </VBtn>
            <VBtn
              type="button"
              color="primary"
              :loading="isSaving"
              :disabled="isLoading || !!loadError"
              @click="save"
            >
              Save Settings
            </VBtn>
          </VCardActions>
        </VCard>
      </VWindowItem>

      <VWindowItem value="preferences">
        <VCard>
          <VCardItem class="pa-6 pb-3">
            <template #prepend>
              <VIcon
                icon="tabler-user-cog"
                size="22"
              />
            </template>
            <VCardTitle>Personal Preferences</VCardTitle>
            <VCardSubtitle>Form layouts and table row density are saved for your account only.</VCardSubtitle>
          </VCardItem>
          <VDivider />
          <VCardText class="pa-6">
            <VRow>
              <VCol
                cols="12"
                md="6"
              >
                <AppSelect
                  v-model="formLayout"
                  label="Form Layouts"
                  :items="formLayoutOptions"
                  hint="Default keeps the standard controls. Compact and Medium resize every text box, dropdown and label."
                  persistent-hint
                  density="compact"
                  :disabled="isSavingPreference"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <AppSelect
                  v-model="rowDensity"
                  label="Table Row Density"
                  :items="rowDensityOptions"
                  hint="Controls the height of rows in every table. Saved separately from form layouts."
                  persistent-hint
                  density="compact"
                  :disabled="isSavingPreference"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VSwitch
                  v-model="tableCellBorders"
                  :label="`Show table cell borders: ${tableCellBorders ? 'Yes' : 'No'}`"
                  hint="When off, column separation borders are hidden in tables."
                  persistent-hint
                  density="compact"
                  color="primary"
                  :disabled="isSavingPreference"
                />
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VWindowItem>

      <VWindowItem value="system-setup">
        <VCard>
          <VCardItem class="pa-6 pb-3">
            <template #prepend>
              <VIcon
                icon="tabler-database-cog"
                size="22"
              />
            </template>
            <VCardTitle>System Setup / Demo Data</VCardTitle>
            <VCardSubtitle>Administrator only. Run migrations (tables only) or seed required/demo data by module/table. Demo seeding is idempotent and does not run automatically.</VCardSubtitle>
          </VCardItem>
          <VDivider />
          <VCardText class="pa-6">
            <VAlert
              v-if="setupError"
              type="error"
              variant="tonal"
              class="mb-4"
              :text="setupError"
            />
            <VAlert
              v-if="setupResult?.message"
              type="success"
              variant="tonal"
              class="mb-4"
              :text="setupResult.message"
            />

            <div class="d-flex flex-wrap gap-3 mb-4">
              <VBtn
                color="primary"
                variant="tonal"
                :loading="setupBusy === '/system-setup/migrate'"
                :disabled="!!setupBusy"
                @click="runMigrationsOnly"
              >
                Run Migrations (Tables Only)
              </VBtn>
              <VBtn
                color="secondary"
                variant="text"
                :loading="setupLoading"
                :disabled="!!setupBusy"
                @click="loadSetupStatus"
              >
                Refresh Status
              </VBtn>
            </div>

            <VAlert
              type="info"
              variant="tonal"
              density="compact"
              class="mb-6"
            >
              "Tables only" creates missing tables (migrations). It does not insert demo data. Base setup inserts required data for login/settings. Demo data is optional.
            </VAlert>

            <h6 class="text-h6 mb-2">
              Base Required Setup
            </h6>
            <VRow class="mb-4">
              <VCol
                v-for="mod in (setupStatus.base_modules || [])"
                :key="mod.key"
                cols="12"
                md="6"
              >
                <VCheckbox
                  :model-value="selectedBaseModules.includes(mod.key)"
                  :label="mod.label + (mod.depends_on?.length ? ` (depends on: ${mod.depends_on.join(', ')})` : '')"
                  density="compact"
                  hide-details
                  @update:model-value="v => toggleBaseModule(mod.key, !!v)"
                />
              </VCol>
            </VRow>
            <VBtn
              color="primary"
              :loading="setupBusy === '/system-setup/seed-base'"
              :disabled="!!setupBusy"
              class="mb-8"
              @click="runBaseSeed"
            >
              Run Selected Base Setup
            </VBtn>

            <VDivider class="my-4" />

            <h6 class="text-h6 mb-2">
              Demo Data by Module / Table
            </h6>
            <p class="text-body-2 text-medium-emphasis mb-4">
              Selecting a table auto-selects required dependency tables. Unselecting a table auto-unselects tables that depend on it.
            </p>

            <VExpansionPanels
              variant="accordion"
              multiple
            >
              <VExpansionPanel
                v-for="mod in (setupStatus.demo_modules || [])"
                :key="mod.key"
              >
                <VExpansionPanelTitle>
                  <div class="d-flex align-center justify-space-between w-100 pe-4">
                    <div class="d-flex align-center gap-3">
                      <VCheckbox
                        :model-value="isModuleSelected(mod.key)"
                        density="compact"
                        hide-details
                        @click.stop
                        @update:model-value="v => toggleModule(mod.key, !!v)"
                      />
                      <span class="font-weight-medium">{{ mod.label }}</span>
                    </div>
                    <VChip
                      size="small"
                      variant="tonal"
                      color="primary"
                    >
                      {{ (selectedDemoTables[mod.key] || []).length }}/{{ (mod.tables || []).length }} selected
                    </VChip>
                  </div>
                </VExpansionPanelTitle>
                <VExpansionPanelText>
                  <div class="d-flex gap-2 mb-3">
                    <VBtn
                      size="small"
                      variant="text"
                      @click="selectAllModuleTables(mod.key)"
                    >
                      Select all
                    </VBtn>
                    <VBtn
                      size="small"
                      variant="text"
                      @click="clearModuleTables(mod.key)"
                    >
                      Clear
                    </VBtn>
                  </div>
                  <div
                    v-if="mod.depends_on?.length"
                    class="text-caption text-medium-emphasis mb-3"
                  >
                    Module depends on: {{ mod.depends_on.join(', ') }}
                  </div>
                  <VRow>
                    <VCol
                      v-for="table in (mod.tables || [])"
                      :key="table.key"
                      cols="12"
                      md="6"
                      lg="4"
                    >
                      <VCheckbox
                        :model-value="isTableSelected(mod.key, table.key)"
                        density="compact"
                        hide-details
                        @update:model-value="v => toggleTable(mod.key, table.key, !!v)"
                      >
                        <template #label>
                          <div>
                            <div>{{ table.label }}</div>
                            <div class="text-caption text-medium-emphasis">
                              {{ table.key }}<span v-if="table.exists"> ? {{ table.row_count }} rows</span><span v-else> ? table missing</span>
                              <span v-if="table.depends_on?.length"> ? needs: {{ table.depends_on.join(', ') }}</span>
                            </div>
                          </div>
                        </template>
                      </VCheckbox>
                    </VCol>
                  </VRow>
                </VExpansionPanelText>
              </VExpansionPanel>
            </VExpansionPanels>

            <div class="d-flex flex-wrap gap-3 mt-6">
              <VBtn
                color="warning"
                :loading="setupBusy === '/system-setup/seed-demo'"
                :disabled="!!setupBusy"
                @click="runDemoSeed"
              >
                Run Selected Demo Data
              </VBtn>
            </div>

            <VAlert
              v-if="setupResult?.result"
              type="secondary"
              variant="tonal"
              class="mt-4"
            >
              <div class="text-body-2 font-weight-medium mb-2">
                Last result
              </div>
              <pre style="white-space:pre-wrap; margin:0; font-size:12px;">{{ JSON.stringify(setupResult.result, null, 2) }}</pre>
            </VAlert>

            <div class="text-caption text-medium-emphasis mt-4">
              Runtime tables intentionally excluded from demo seeding: {{ (setupStatus.runtime_tables_excluded || []).join(', ') }}
            </div>
          </VCardText>
        </VCard>
      </VWindowItem>
    </VWindow>
  </div>
</template>

<style scoped>
.settings-tabs-shell {
  display: inline-flex;
  align-items: center;
  max-width: 100%;
  margin: 0 0 20px;
  padding: 6px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.62);
  border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.9);
  backdrop-filter: blur(16px) saturate(140%);
  -webkit-backdrop-filter: blur(16px) saturate(140%);
}

:deep(.settings-tabs-glass) {
  background: transparent;
  min-height: 44px;
  border-bottom: 0 !important;
}

:deep(.settings-tabs-glass .v-slide-group__container) {
  border-bottom: 0 !important;
}

:deep(.settings-tabs-glass .v-slide-group__content) {
  gap: 0.25rem;
}

:deep(.settings-tab) {
  min-width: 0;
  min-height: 40px;
  padding-inline: 18px;
  border-radius: 10px !important;
  text-transform: none;
  letter-spacing: 0.01em;
  font-weight: 500;
  color: rgba(var(--v-theme-on-surface), 0.68);
  transition: background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
}

:deep(.settings-tab:hover:not(.v-tab--selected)) {
  background: rgba(var(--v-theme-primary), 0.06);
  color: rgba(var(--v-theme-on-surface), 0.92);
}

:deep(.settings-tab.v-tab--selected) {
  background: rgba(255, 255, 255, 0.96);
  color: rgb(var(--v-theme-primary));
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08), 0 1px 2px rgba(15, 23, 42, 0.04), inset 0 1px 0 rgba(255, 255, 255, 1);
  font-weight: 600;
}

:deep(.settings-tab .v-tab__slider),
:deep(.settings-tab:hover .v-tab__slider),
:deep(.settings-tab:focus-visible .v-tab__slider),
:deep(.settings-tab--selected .v-tab__slider) {
  display: none !important;
  opacity: 0 !important;
  height: 0 !important;
}

:deep(.settings-tab .v-btn__overlay),
:deep(.settings-tab .v-btn__underlay) {
  border-radius: 10px;
}

:global(.v-theme--dark) .settings-tabs-shell {
  background: rgba(30, 41, 59, 0.58);
  border-color: rgba(255, 255, 255, 0.1);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.24), inset 0 1px 0 rgba(255, 255, 255, 0.06);
}

:global(.v-theme--dark) .settings-tab:hover:not(.v-tab--selected) {
  background: rgba(255, 255, 255, 0.06);
  color: rgba(255, 255, 255, 0.92);
}

:global(.v-theme--dark) .settings-tab.v-tab--selected {
  background: rgba(255, 255, 255, 0.14);
  color: rgb(var(--v-theme-primary));
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.08);
}

@media (max-width: 600px) {
  .settings-tabs-shell {
    display: flex;
    width: 100%;
    padding: 4px;
  }

  :deep(.settings-tabs-glass .v-slide-group__content) {
    gap: 0.25rem;
  }

  :deep(.settings-tab) {
    flex: 1;
    padding-inline: 10px;
    font-size: 0.85rem;
  }
}
</style>
