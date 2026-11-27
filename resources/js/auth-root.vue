<script setup>
import { useSkins } from '@core/composable/useSkins'

// Inject the active skin class onto <body> so the auth pages pick up the
// same skin as the main app (matching blank.vue layout behaviour).
const { injectSkinClasses } = useSkins()

injectSkinClasses()
</script>

<template>
  <VApp>
    <div class="layout-wrapper layout-blank">
      <RouterView />
    </div>
  </VApp>
</template>

<style>
.layout-wrapper.layout-blank {
  flex-direction: column;
}
</style>
