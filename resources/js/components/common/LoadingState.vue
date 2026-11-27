<script setup>
const props = defineProps({
  /** Optional label shown under the spinner. */
  label: { type: String, default: '' },
})
</script>

<template>
  <div
    role="status"
    aria-live="polite"
    aria-busy="true"
    class="cimh-loading-state"
  >
    <VProgressCircular
      indeterminate
      color="primary"
      size="40"
    />
    <p
      v-if="props.label"
      class="text-body-2 text-medium-emphasis mt-3 mb-0"
    >
      {{ props.label }}
    </p>
  </div>
</template>

<style scoped>
.cimh-loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
  width: 100%;
}
</style>