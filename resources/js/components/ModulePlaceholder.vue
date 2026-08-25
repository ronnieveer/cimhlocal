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
          <VAvatar
            color="primary"
            variant="tonal"
            size="72"
            rounded
            class="mb-6"
          >
            <VIcon
              :icon="icon"
              size="36"
            />
          </VAvatar>

          <h5
            v-if="title"
            class="text-h5 mb-2"
          >
            {{ title }}
          </h5>
          <p class="text-body-1 text-disabled mb-0">
            {{ description }}
          </p>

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
