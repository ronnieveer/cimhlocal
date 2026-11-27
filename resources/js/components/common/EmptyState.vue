<script setup>
const props = defineProps({
  // Icon shown above the title.
  icon: { type: String, default: 'tabler-inbox' },

  // Primary heading.
  title: { type: String, default: 'No data found' },

  // Supporting description.
  description: { type: String, default: '' },

  // Reduce vertical padding for compact placements (cards, table cells).
  compact: { type: Boolean, default: false },
})
</script>

<template>
  <div
    role="status"
    aria-live="polite"
    class="cimh-empty-state"
    :class="{ 'cimh-empty-state--compact': props.compact }"
  >
    <VAvatar
      color="primary"
      variant="tonal"
      :size="props.compact ? 48 : 72"
      rounded
      class="mb-4"
    >
      <VIcon
        :icon="props.icon"
        :size="props.compact ? 24 : 36"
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

    <div
      v-if="$slots.default || $slots.actions"
      class="cimh-empty-state__actions mt-4"
    >
      <slot name="actions" />
      <slot />
    </div>
  </div>
</template>

<style scoped>
.cimh-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 2rem 1rem;
  width: 100%;
}

.cimh-empty-state--compact {
  padding: 1rem 0.5rem;
}

.cimh-empty-state__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}
</style>