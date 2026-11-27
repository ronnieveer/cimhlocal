<script setup>
import { useToast } from '@/composables/useToast'

definePage({
  meta: {
    action: 'read',
    subject: 'patient-outstanding-report',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireErrorAlert = text => toastError(text)

const centerOptions = ref([])

const loadOptions = async () => {
  try {
    const ctr = await $api('/centers')

    centerOptions.value = (ctr?.centers || ctr?.data || []).map(c => ({ title: c.CenterName || c.centerName, value: c.CenterID || c.centerID || c.id }))
  } catch (e) {
    fireErrorAlert('Unable to load centers.')
  }
}

onMounted(loadOptions)

const selectedCenter = ref(null)
const fromDate = ref(new Date().toISOString().slice(0, 10))
const toDate = ref(new Date().toISOString().slice(0, 10))
</script>

<template>
  <div>
    <PageTitle title="Patient Outstanding Report" />

    <VCard class="mb-4">
      <VCardText class="d-flex flex-wrap gap-3 align-end">
        <AppSelect
          v-model="selectedCenter"
          label="Center"
          :items="centerOptions"
          density="comfortable"
          style="min-width: 200px;"
        />
        <AppTextField
          v-model="fromDate"
          label="From Date"
          type="date"
          density="comfortable"
        />
        <AppTextField
          v-model="toDate"
          label="To Date"
          type="date"
          density="comfortable"
        />
        <VBtn
          color="primary"
          prepend-icon="tabler-search"
        >
          Generate
        </VBtn>
      </VCardText>
    </VCard>

    <ModulePlaceholder
      title="Outstanding Report"
      description="Patient outstanding report generation will be available here. (Requires patient billing data.)"
      icon="tabler-report"
    />
  </div>
</template>

<style scoped>
.agency-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>