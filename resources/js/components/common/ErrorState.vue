<script setup>
const props = defineProps({
  title: { type: String, default: 'Something went wrong' },

  description: { type: String, default: 'We could not load this content. Please try again.' },

  // Label for the retry button. Empty hides the button.
  retryLabel: { type: String, default: 'Try again' },

  icon: { type: String, default: 'tabler-alert-triangle' },
})

const emit = defineEmits(['retry'])
</script>

<template>
  <div
    role="alert"
    class="cimh-error-state"
  >
    <VAvatar
      color="error"
      variant="tonal"
      size="72"
      rounded
      class="mb-4"
    >
      <VIcon
        :icon="props.icon"
        size="36"
      />
    </VAvatar>

    <h5
      v-if="props.title"
      class="text-h6 mb-1"
    >
      {{ props.title }}
    </h5>

    <p
      v-if="props.description"
      class="text-body-2 text-medium-emphasis mb-0"
    >
      {{ props.description }}
    </p>

    <VBtn
      v-if="props.retryLabel"
      class="mt-4"
      color="primary"
      variant="tonal"
      @click="emit('retry')"
    >
      {{ props.retryLabel }}
    </VBtn>

    <slot />
  </div>
</template>

<style scoped>
.cimh-error-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 2rem 1rem;
  width: 100%;
}
</style>