<script setup>
import { useToast } from '@/composables/useToast'

definePage({
  meta: {
    action: 'read',
    subject: 'emp-salary-increment-report',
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

const reportDate = ref(new Date().toISOString().slice(0, 10))
</script>

<template>
  <div>
    <PageTitle title="Employee Salary Increment Report" />

    <VCard class="mb-4">
      <VCardText class="d-flex flex-wrap gap-3 align-end">
        <AppTextField
          v-model="reportDate"
          label="Report Date"
          type="date"
          density="comfortable"
        />
        <VBtn
          color="primary"
          prepend-icon="tabler-search"
        >
          Generate Report
        </VBtn>
      </VCardText>
    </VCard>

    <ModulePlaceholder
      title="Employee Salary Increment Report"
      description="Employee salary increment report will be available here. (Requires salary data.)"
      icon="tabler-report"
    />
  </div>
</template>

<style scoped>
.agency-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>