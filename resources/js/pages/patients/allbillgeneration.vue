<script setup>
import { useToast } from '@/composables/useToast'

definePage({
  meta: {
    action: 'read',
    subject: 'all-bill-generation',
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
const month = ref(new Date().getMonth() + 1)
const year = ref(new Date().getFullYear())
</script>

<template>
  <div>
    <PageTitle title="All Bill Generation" />

    <VCard class="mb-4">
      <VCardText class="d-flex flex-wrap gap-3 align-end">
        <AppSelect
          v-model="selectedCenter"
          label="Center"
          :items="centerOptions"
          density="comfortable"
          style="min-width: 200px;"
        />
        <AppSelect
          v-model="month"
          label="Month"
          :items="monthOptions()"
          density="comfortable"
          style="min-width: 120px;"
        />
        <AppSelect
          v-model="year"
          label="Year"
          :items="yearOptions()"
          density="comfortable"
          style="min-width: 120px;"
        />
        <VBtn
          color="primary"
          prepend-icon="tabler-file-invoice"
        >
          Generate Bills
        </VBtn>
      </VCardText>
    </VCard>

    <ModulePlaceholder
      title="All Bill Generation"
      description="Multi-bill generation (PDF/email/verification) will be available here. (Requires patient billing data.)"
      icon="tabler-file-invoice"
    />
  </div>
</template>

<style scoped>
.agency-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>