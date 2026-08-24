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
import { registerPlugins } from '@core/utils/plugins'
import { initPwa } from '@/composables/usePwa'

// Styles
import '@core-scss/template/index.scss'
import '@styles/styles.scss'

// Create vue app
const app = createApp(App)

// Register plugins
registerPlugins(app)

// Mount vue app
app.mount('#app')

// PWA support. When the MSW fake-api plugin is active (window.__MSW_FAKE_API__),
// it owns the root service worker scope: initPwa() then only cleans up any stale
// PWA worker left over from earlier testing and skips registering the PWA worker,
// so demo API interception (login/tables/chat) keeps working
initPwa()
