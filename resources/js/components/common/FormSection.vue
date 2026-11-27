<script setup>
const props = defineProps({
  title: { type: String, default: '' },
  description: { type: String, default: '' },
  icon: { type: String, default: '' },
})
</script>

<template>
  <div class="cimh-form-section">
    <div
      v-if="props.title || props.description || props.icon"
      class="cimh-form-section__header mb-4"
    >
      <div class="d-flex align-center gap-2">
        <VIcon
          v-if="props.icon"
          :icon="props.icon"
          size="20"
          class="text-primary"
        />
        <h6
          v-if="props.title"
          class="text-subtitle-1 font-weight-medium mb-0"
        >
          {{ props.title }}
        </h6>
      </div>
      <p
        v-if="props.description"
        class="text-body-2 text-medium-emphasis mb-0 mt-1"
      >
        {{ props.description }}
      </p>
    </div>

    <slot />
  </div>
</template>

<style scoped>
.cimh-form-section + .cimh-form-section {
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}
</style>