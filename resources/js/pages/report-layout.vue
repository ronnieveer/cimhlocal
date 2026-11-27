<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'report-layout',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const formRef = ref(null)
const isSaving = ref(false)
const isLoading = ref(true)
const loadError = ref('')

const COLUMN_OPTIONS = [
  { title: 'ID', value: 'id' },
  { title: 'Employee', value: 'employee' },
  { title: 'Employee Code', value: 'code' },
  { title: 'Center', value: 'center' },
  { title: 'Month', value: 'month' },
  { title: 'Year', value: 'year' },
  { title: 'Gross Salary', value: 'gross' },
  { title: 'Extra Days', value: 'days' },
  { title: 'Extra Amount', value: 'amount' },
]

const FORMAT_OPTIONS = [
  { title: 'PDF', value: 'pdf' },
  { title: 'Excel', value: 'xlsx' },
  { title: 'Word', value: 'docx' },
]

const form = reactive({
  version: null,
  title: '',
  headerText: '',
  footerText: '',
  companyName: '',
  bankName: '',
  branchName: '',
  showTotals: true,
  columns: ['id', 'employee', 'code', 'center', 'month', 'year', 'gross', 'days', 'amount'],
  allowedFormats: ['pdf', 'xlsx', 'docx'],
})

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: 'PUT',
  url: '/report-layout',
  data: form,
  payload: () => ({
    title: form.title,
    headerText: form.headerText,
    footerText: form.footerText,
    companyName: form.companyName,
    bankName: form.bankName,
    branchName: form.branchName,
    showTotals: form.showTotals,
    columns: form.columns,
    allowedFormats: form.allowedFormats,
    version: form.version,
  }),
  validationTimeout: 500,
})

const load = async () => {
  isLoading.value = true
  loadError.value = ''
  try {
    const { layout } = await $api('/report-layout')

    form.version = layout.version
    form.title = layout.title ?? layout.layoutTitle ?? ''
    form.headerText = layout.headerText ?? ''
    form.footerText = layout.footerText ?? ''
    form.companyName = layout.companyName ?? ''
    form.bankName = layout.bankName ?? ''
    form.branchName = layout.branchName ?? ''
    form.showTotals = layout.showTotals !== false
    form.columns = Array.isArray(layout.columns) && layout.columns.length ? layout.columns : ['id', 'employee', 'code', 'center', 'month', 'year', 'gross', 'days', 'amount']
    form.allowedFormats = Array.isArray(layout.allowedFormats) && layout.allowedFormats.length ? layout.allowedFormats : ['pdf', 'xlsx', 'docx']
  }
  catch (err) {
    loadError.value = err?.response?._data?.message || 'Unable to load the report layout.'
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
    const response = await $api('/report-layout', {
      method: 'PUT',
      body: {
        title: form.title,
        headerText: form.headerText,
        footerText: form.footerText,
        companyName: form.companyName,
        bankName: form.bankName,
        branchName: form.branchName,
        showTotals: form.showTotals,
        columns: form.columns,
        allowedFormats: form.allowedFormats,
        version: form.version,
      },
    })

    form.version = response.layout.version ?? form.version
    if (response.changed === false)
      toastInfo('No changes to save.')
    else
      fireSuccessAlert('Report layout updated successfully.')
  }
  catch (err) {
    const data = err?.response?._data

    setPrecogErrors(data?.errors || {})

    if (err?.response?.status === 409) {
      await load()
      toastInfo('Another user changed the layout; values reloaded.')
    }
    else if (err?.response?.status === 422) {
      const first = Object.values(data?.errors ?? {})[0]

      fireErrorAlert(Array.isArray(first) ? first[0] : first || 'Please correct the highlighted fields.')
    }
    else {
      fireErrorAlert(data?.message || 'Unable to save the report layout.')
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
      title="Report Layout"
      :info="menuInfo('report-layout')"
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
            icon="tabler-layout"
            size="22"
          />
        </template>
        <VCardTitle>Report Layout</VCardTitle>
        <VCardSubtitle>Visual and header settings applied at report generation time.</VCardSubtitle>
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
                v-model="form.title"
                :error-messages="precogErrors.title"
                label="Report title"
                placeholder="Salary Transfer Report"
                density="comfortable"
                @update:model-value="validatePrecog('title')"
                @blur="validatePrecog('title', { immediate: true })"
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <AppTextField
                v-model="form.companyName"
                :error-messages="precogErrors.companyName"
                label="Company name (optional)"
                density="comfortable"
                @update:model-value="validatePrecog('companyName')"
                @blur="validatePrecog('companyName', { immediate: true })"
              />
            </VCol>
            <VCol cols="12">
              <div class="text-sm font-weight-medium mb-1">
                Report header (custom editor)
              </div>
              <TiptapEditor
                v-model="form.headerText"
                placeholder="Header text..."
              />
            </VCol>
            <VCol cols="12">
              <div class="text-sm font-weight-medium mb-1">
                Report footer (custom editor)
              </div>
              <TiptapEditor
                v-model="form.footerText"
                placeholder="Footer text..."
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <AppTextField
                v-model="form.bankName"
                :error-messages="precogErrors.bankName"
                label="Bank name (optional)"
                density="comfortable"
                @update:model-value="validatePrecog('bankName')"
                @blur="validatePrecog('bankName', { immediate: true })"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <AppTextField
                v-model="form.branchName"
                :error-messages="precogErrors.branchName"
                label="Branch name (optional)"
                density="comfortable"
                @update:model-value="validatePrecog('branchName')"
                @blur="validatePrecog('branchName', { immediate: true })"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSwitch
                v-model="form.showTotals"
                true-value
                :false-value="false"
                label="Show totals row"
                density="compact"
                hide-details
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <AppSelect
                v-model="form.columns"
                :error-messages="precogErrors.columns"
                :items="COLUMN_OPTIONS"
                label="Report columns"
                multiple
                chips
                closable-chips
                density="comfortable"
                @update:model-value="validatePrecog('columns')"
                @blur="validatePrecog('columns', { immediate: true })"
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <AppSelect
                v-model="form.allowedFormats"
                :error-messages="precogErrors.allowedFormats"
                :items="FORMAT_OPTIONS"
                label="Allowed export formats"
                multiple
                chips
                closable-chips
                density="comfortable"
                @update:model-value="validatePrecog('allowedFormats')"
                @blur="validatePrecog('allowedFormats', { immediate: true })"
              />
            </VCol>
          </VRow>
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
          Save Layout
        </VBtn>
      </VCardActions>
    </VCard>
  </div>
</template>
