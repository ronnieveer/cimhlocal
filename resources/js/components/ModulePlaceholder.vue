<script setup>
defineProps({
  title: {
    type: String,
    default: '',
  },
  description: {
    type: String,
    default: 'This module is under construction and will be available soon.',
  },
  icon: {
    type: String,
    default: 'tabler-tool',
  },
})
</script>

<template>
  <VRow>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex flex-column align-center text-center py-16">
          <EmptyState
            :icon="icon"
            :title="title"
            :description="description"
            compact
          />

          <VChip
            class="mt-6"
            color="warning"
            variant="tonal"
            size="small"
            label
          >
            Under Construction
          </VChip>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>