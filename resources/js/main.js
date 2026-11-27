// ============================================================================
// FILE    : main.js (entry point)
// PURPOSE : Boots the app - creates the Vue app, registers plugins (including
//           the MSW fake-api demo API, which sets window.__MSW_FAKE_API__),
//           mounts it, then initializes PWA support (initPwa from usePwa.js
//           skips registering the PWA worker while the fake API is active).
// ORIGIN  : App source (Vite build input, see vite.config.js laravel() plugin).
// VERSION : 1.0.0
// CREATED : 2026-08-20
// UPDATED : 2026-08-20
// ============================================================================
import { createApp } from 'vue'
import App from '@/App.vue'
import { themeConfig } from '@themeConfig'
import { registerPlugins } from '@core/utils/plugins'
import { initPwa } from '@/composables/usePwa'
import { useDatePickerOnFocus } from '@/composables/useDatePickerOnFocus'
import { useCimhHBar } from '@/composables/useCimhHBar'

// Styles
import '@core-scss/template/index.scss'
import '@styles/styles.scss'

// Apply the theme-config table border toggle as a CSS custom property consumed
// by the CIMH table styles (_cimh-table.scss)
document.documentElement.style.setProperty(
  '--cimh-table-border-width',
  themeConfig.app.table?.showBorders === false ? '0px' : '1px',
)

// Create vue app
const app = createApp(App)

// Register plugins
registerPlugins(app)

// Mount vue app
app.mount('#app')

// Focus anywhere in a date field opens its calendar. Installed once on the app
// entry point because date fields are declared both through AppTextField and
// through bare Vuetify VTextField across the pages.
useDatePickerOnFocus()

// Mirrored horizontal scrollbar for every CIMH native table. Installed once on
// the app entry point because each page declares its own table markup; the
// composable watches the DOM so route changes and list/form toggles are covered.
useCimhHBar()

// PWA support. When the MSW fake-api plugin is active (window.__MSW_FAKE_API__),
// it owns the root service worker scope: initPwa() then only cleans up any stale
// PWA worker left over from earlier testing and skips registering the PWA worker,
// so demo API interception (login/tables/chat) keeps working
initPwa()
