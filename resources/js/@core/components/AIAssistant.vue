<script setup>
const isWindowOpen = ref(false)

const config = ref(null)

// The assistant reads the server-computed capability flags and only renders the
// floating button + chat window when the backend says the authenticated user may
// use it. Nothing is gated on client-side checks alone.

const visible = computed(() => Boolean(config.value?.enabled && (config.value.can_view || config.value.can_send)))

async function loadConfig() {
  try {
    const response = await $api('/ai/config')

    config.value = response
  }
  catch {
    config.value = null
  }
}

onMounted(loadConfig)

defineExpose({
  loadConfig,
})
</script>

<template>
  <Teleport to="body">
    <AIAssistantButton
      v-if="visible && !isWindowOpen"
      @open="isWindowOpen = true"
    />

    <AIChatWindow
      v-if="visible && isWindowOpen"
      :config="config"
      @close="isWindowOpen = false"
    />
  </Teleport>
</template>