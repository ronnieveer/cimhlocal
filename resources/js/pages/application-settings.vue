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

const formRef = ref(null)
const isSaving = ref(false)
const isLoading = ref(true)
const loadError = ref('')

const form = reactive({
  version: null,
  empInitialCode: '',
  backupFolderPath: '',
  wrapTableText: false,
})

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
        version: form.version,
      },
    })

    form.version = response.settings.version
    form.empInitialCode = response.settings.empInitialCode ?? ''
    form.backupFolderPath = response.settings.backupFolderPath ?? ''
    form.wrapTableText = !!response.settings.wrapTableText

    // Apply the global table preference right away so every open native table
    // switches without a page reload.
    authStore.applyUiSettings({ wrapTableText: form.wrapTableText })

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

onMounted(load)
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

    <VCard>
      <VCardItem class="pa-6 pb-3">
        <template #prepend>
          <VIcon
            icon="tabler-settings"
            size="22"
          />
        </template>

        <VCardTitle>Application Settings</VCardTitle>
        <VCardSubtitle>Visible to administrators only. Changes apply to new records.</VCardSubtitle>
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
                    When enabled, values wider than their column wrap onto multiple
                    lines so the full value is visible. When disabled, they stay on
                    one line and are cut off with an ellipsis.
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

          <VAlert
            v-if="codePreview"
            class="mt-4"
            type="info"
            variant="tonal"
            density="compact"
          >
            Example: employee ID 3 will get the code
            <strong>{{ codePreview }}</strong>.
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

    <VCard class="mt-6">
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
        </VRow>
      </VCardText>
    </VCard>
  </div>
</template>
