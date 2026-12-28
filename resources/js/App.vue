<script setup>
import { useTheme } from 'vuetify'
import ScrollToTop from '@core/components/ScrollToTop.vue'
import ToastHost from '@core/components/ToastHost.vue'
import initCore from '@core/initCore'
import {
  initConfigStore,
  useConfigStore,
} from '@core/stores/config'
import { hexToRgb } from '@core/utils/colorConverter'
import { closePwaSnackbar, pwaState, triggerPwaAction } from '@/composables/usePwa'
import { useAuthStore } from '@/stores/auth'

const { global } = useTheme()

// ℹ️ Sync current theme with initial loader theme
initCore()
initConfigStore()

const configStore = useConfigStore()
const authStore = useAuthStore()

// Global "wrap long cell text" preference: the class on <html> is the single
// switch every native CIMH table reads, so no per-page wiring is needed.
watch(
  () => authStore.wrapTableText,
  wrap => {
    document.documentElement.classList.toggle('cimh-wrap-cell-text', !!wrap)
  },
  { immediate: true },
)

// The user's personal row density also lives on <html>, so every table picks
// it up automatically without keeping a separate per-table setting.
const DENSITY_CLASSES = ['default', 'compact', 'comfortable'].map(value => `cimh-table-density-${value}`)

watch(
  () => authStore.tableRowDensity,
  density => {
    document.documentElement.classList.remove(...DENSITY_CLASSES)
    document.documentElement.classList.add(`cimh-table-density-${density}`)
  },
  { immediate: true },
)

// User preference: hide vertical cell separators when table cell borders are off.
watch(
  () => authStore.tableCellBorders,
  show => {
    document.documentElement.classList.toggle('cimh-table-no-cell-borders', !show)
  },
  { immediate: true },
)

// Personal form layout also lives on <html>: every input, select, textarea and
// label picks it up without any per-page wiring. Independent of row density.
const FORM_LAYOUT_CLASSES = ['default', 'compact', 'medium'].map(value => `cimh-form-layout-${value}`)

watch(
  () => authStore.formLayout,
  layout => {
    document.documentElement.classList.remove(...FORM_LAYOUT_CLASSES)
    document.documentElement.classList.add(`cimh-form-layout-${layout}`)
  },
  { immediate: true },
)
</script>

<template>
  <VLocaleProvider :rtl="configStore.isAppRTL">
    <!-- ℹ️ This is required to set the background color of active nav link based on currently active global theme's primary -->
    <VApp :style="`--v-global-theme-primary: ${hexToRgb(global.current.value.colors.primary)}`">
      <RouterView />

      <VSnackbar
        v-model="pwaState.snackbarVisible"
        :timeout="-1"
        color="primary"
      >
        {{ pwaState.snackbarText }}

        <template #actions>
          <VBtn
            v-if="pwaState.snackbarAction"
            variant="text"
            @click="triggerPwaAction"
          >
            {{ pwaState.snackbarAction }}
          </VBtn>
          <VBtn
            icon="tabler-x"
            variant="text"
            @click="closePwaSnackbar"
          />
        </template>
      </VSnackbar>
      <ScrollToTop />
      <ToastHost />
    </VApp>
  </VLocaleProvider>
</template>
