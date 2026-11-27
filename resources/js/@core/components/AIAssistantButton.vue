<script setup>
defineEmits(['open'])
</script>

<template>
  <VTooltip location="start">
    <template #activator="{ props }">
      <VBtn
        v-bind="props"
        class="ai-assistant-float-btn elevation-6"
        color="primary"
        icon
        size="x-large"
        aria-label="Open AI Assistant"
        @click="$emit('open')"
      >
        <VIcon icon="tabler-star-filled" />
      </VBtn>
    </template>

    <span>Ask Zenext AI</span>
  </VTooltip>
</template>

<style scoped lang="scss">
.ai-assistant-float-btn {
  position: fixed;
  z-index: 1900;
  right: 24px;
  bottom: 24px;

  @media (max-width: 600px) {
    right: 16px;
    bottom: 16px;
  }
}
</style>