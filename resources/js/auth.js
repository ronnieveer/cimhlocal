// ============================================================================
// FILE    : auth.js (standalone lightweight entry for auth pages)
// PURPOSE : Mounts ONLY the authentication pages (/myapp/login,
//           /myapp/forgot-password, ...) with a fast, self-contained Vuetify
//           instance and an auth-scoped style set. It deliberately does NOT
//           share the heavy CSS chunks the main SPA entry (main.js) pulls via
//           `@core-scss/template/index.scss` and the full Vuetify plugin:
//             - `vuetify-*.css`   (~2.7MB, all 25 component overrides)
//             - `plugins-*.css`   (~315KB, vite-plugin-vuetify aggregation)
//           Instead it registers just enough to render login with the same look
//           as the SPA: shared Vuetify defaults, theme, icons and the layout
//           providers composables rely on (useGenerateImageVariant, useSkins).
//           After a successful login it hard-navigates to /myapp/ so the main
//           application entry (application.blade.php -> main.js) boots.
// ORIGIN  : SPA login performance work.
// VERSION : 1.0.0
// CREATED : 2026-08-29
// UPDATED : 2026-08-29
// ============================================================================
import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { createRouter, createWebHistory } from 'vue-router'
import { usePreferredDark } from '@vueuse/core'
import { createVuetify } from 'vuetify'
import { VBtn } from 'vuetify/components/VBtn'
import { createLayouts } from '@layouts'
import { layoutConfig, themeConfig } from '@themeConfig'
import { deepMerge } from '@antfu/utils'
import defaults from '@/plugins/vuetify/defaults'
import { staticPrimaryColor, staticPrimaryDarkenColor, themes } from '@/plugins/vuetify/theme'
import { icons } from '@/plugins/vuetify/icons'
import AuthRoot from '@/auth-root.vue'
import LoginPage from '@/pages/login.vue'

// MSW fake api (dev mode only - internally guarded). Keeps `/auth/login`
// working under `npm run dev` the same way it does in the main SPA entry.
import fakeApi from '@/plugins/fake-api/index'

// Lean styles - base reset + utilities + auth-relevant overrides only
import '@styles/auth.scss'

// Iconify font/classes so `tabler-*` icons render (password visibility toggle)
import '@/plugins/iconify/icons.css'

// Dev-mode MSW fake api (no-op in production builds)
fakeApi()

// Mirror the shared Vuetify plugin: resolve the effective default theme
// (system/light/dark) the same way the SPA does.
const cookieThemeValues = {
  defaultTheme: themeConfig.app.theme === 'system'
    ? (usePreferredDark().value ? 'dark' : 'light')
    : themeConfig.app.theme,
  themes: {
    light: {
      colors: {
        'primary': staticPrimaryColor,
        'primary-darken-1': staticPrimaryDarkenColor,
      },
    },
    dark: {
      colors: {
        'primary': staticPrimaryColor,
        'primary-darken-1': staticPrimaryDarkenColor,
      },
    },
  },
}

const vuetify = createVuetify({
  aliases: {
    IconBtn: VBtn,
  },
  components: {},
  defaults,
  icons,
  theme: deepMerge({ themes }, cookieThemeValues),
})

const router = createRouter({
  history: createWebHistory('/myapp/'),
  routes: [
    { path: '/', name: 'index', component: LoginPage, meta: { unauthenticatedOnly: true } },
    { path: '/login', name: 'login', component: LoginPage, meta: { unauthenticatedOnly: true } },
    { path: '/forgot-password', name: 'forgot-password', component: () => import('@/pages/forgot-password.vue'), meta: { unauthenticatedOnly: true } },
    { path: '/reset-password', name: 'reset-password', component: () => import('@/pages/reset-password.vue'), meta: { unauthenticatedOnly: true } },
    { path: '/:pathMatch(.*)*', redirect: '/login' },
  ],
})

// If the user is already signed in, this lightweight entry is not needed -
// hand over to the full application shell (which re-validates the session).
router.beforeEach(to => {
  if (to.meta.unauthenticatedOnly && document.cookie.includes('userData='))
    return window.location.assign('/myapp/')
})

const app = createApp(AuthRoot)

app.use(createPinia())
app.use(vuetify)
app.use(createLayouts(layoutConfig))
app.use(router)
app.mount('#app')
