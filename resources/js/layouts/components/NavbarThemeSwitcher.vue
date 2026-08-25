<script setup>
import { useConfigStore } from '@core/stores/config'
import ThemeSwitcher from '@core/components/ThemeSwitcher.vue'

const configStore = useConfigStore()
const route = useRoute()

// The /build base is the pristine template showcase - it keeps the original
// three-option dropdown (light / dark / system). /myapp uses the quick toggle.
const isTemplatePreview = computed(() => route.path.startsWith('/build/'))

const themes = [
  { name: 'light', icon: 'tabler-sun-high' },
  { name: 'dark', icon: 'tabler-moon-stars' },
  { name: 'system', icon: 'tabler-device-desktop-analytics' },
]

// The theme actually rendered - resolves 'system' to its concrete value.
const preferredColorScheme = usePreferredColorScheme()

const activeTheme = computed(() => {
  if (configStore.theme === 'system')
    return preferredColorScheme.value === 'dark' ? 'dark' : 'light'

  return configStore.theme === 'dark' ? 'dark' : 'light'
})

// Toggle button: always shows the icon of the theme you would switch TO
// (moon while light, sun while dark) and flips the theme on click.
const toggleTheme = () => {
  configStore.theme = activeTheme.value === 'dark' ? 'light' : 'dark'
}
</script>

<template>
  <!-- 👉 Template preview (/build): original theme dropdown -->
  <ThemeSwitcher
    v-if="isTemplatePreview"
    :themes="themes"
  />

  <!-- 👉 App (/myapp): quick light/dark toggle -->
  <IconBtn
    v-else
    color="rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity))"
    @click="toggleTheme"
  >
    <VIcon :icon="activeTheme === 'dark' ? 'tabler-sun-high' : 'tabler-moon-stars'" />

    <VTooltip
      activator="parent"
      open-delay="0"
      scroll-strategy="close"
    >
      <span class="text-capitalize">
        {{ activeTheme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme' }}
      </span>
    </VTooltip>
  </IconBtn>
</template>
