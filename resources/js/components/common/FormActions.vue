<script setup>
const props = defineProps({
  align: { type: String, default: 'end', validator: v => ['start', 'center', 'end', 'space-between'].includes(v) },
  sticky: { type: Boolean, default: false },
})
</script>

<template>
  <div
    class="cimh-form-actions d-flex flex-wrap gap-2"
    :class="{
      'justify-start': props.align === 'start',
      'justify-center': props.align === 'center',
      'justify-end': props.align === 'end',
      'justify-space-between': props.align === 'space-between',
      'cimh-form-actions--sticky': props.sticky,
    }"
  >
    <slot />
  </div>
</template>

<style scoped>
.cimh-form-actions {
  padding-top: 1rem;
}

.cimh-form-actions--sticky {
  position: sticky;
  bottom: 0;
  background: rgb(var(--v-theme-surface));
  z-index: 2;
  margin-inline: -1rem;
  padding-inline: 1rem;
  padding-bottom: 1rem;
  box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.06);
}
</style>