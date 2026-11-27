// ============================================================================
// FILE    : vite.config.js
// PURPOSE : Vite build configuration for the CIMH app - Laravel plugin, Vue 3,
//           Vuetify, router/pages, and the PWA setup (manifest + service worker
//           generation and the 'copy-pwa-sw-to-root' hook that writes the
//           pwa-sw.js stub into public/).
// ORIGIN  : Project root, hand-edited. PWA behavior controlled by env vars
//           (APP_FULL_NAME / APP_SHORT_NAME / APP_NAME_MODE, see .env.example).
// VERSION : 1.0.0
// CREATED : 2026-08-20
// UPDATED : 2026-08-20
// ============================================================================
import laravel from 'laravel-vite-plugin'
import { fileURLToPath } from 'node:url'
import fs from 'node:fs'
import path from 'node:path'
import VueI18nPlugin from '@intlify/unplugin-vue-i18n/vite'
import vue from '@vitejs/plugin-vue'
import vueJsx from '@vitejs/plugin-vue-jsx'
import AutoImport from 'unplugin-auto-import/vite'
import Components from 'unplugin-vue-components/vite'
import { VueRouterAutoImports, getPascalCaseRouteName } from 'unplugin-vue-router'
import VueRouter from 'unplugin-vue-router/vite'
import { defineConfig, loadEnv } from 'vite'
import VueDevTools from 'vite-plugin-vue-devtools'
import MetaLayouts from 'vite-plugin-vue-meta-layouts'
import { VitePWA } from 'vite-plugin-pwa'
import vuetify from 'vite-plugin-vuetify'
import svgLoader from 'vite-svg-loader'

const pagesDir = 'resources/js/pages'

// https://vitejs.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // PWA name configuration (see .env: APP_FULL_NAME / APP_SHORT_NAME / APP_NAME_MODE)
  const appNameMode = env.VITE_APP_NAME_MODE || 'both'
  const appFullName = env.VITE_APP_FULL_NAME || env.VITE_APP_NAME || 'MyApp'
  const appShortName = env.VITE_APP_SHORT_NAME || appFullName
  const manifestName = appNameMode === 'short' ? appShortName : appFullName
  const manifestShortName = appNameMode === 'full' ? appFullName : appShortName

  // Generate the PWA service worker that lives at the site root (scope '/',
  // covering both /myapp and /build), written on every build. Two variants:
  //   - production: the real standalone offline worker. The workbox worker that
  //     vite-plugin-pwa generates into /assets/pwa-sw.js cannot live at the
  //     root - its precache URLs are relative to /assets/ and would 404 - so a
  //     purpose-built worker is written instead. It caches the branded offline
  //     page + icons and falls back to /offline.html for failed navigations,
  //     so an installed app never shows the browser's default "you are not
  //     connected to the internet" page when the connection drops.
  //   - dev-mode build (vite build --mode development): keep the
  //     self-unregistering stub. While the MSW fake-api is active it owns the
  //     root service worker scope and stale PWA workers keep serving the old
  //     cached app / break demo API interception (login/tables/chat). The stub
  //     deletes all caches and unregisters itself so the next load is fresh.
  // A copy is ALSO written to the old /sw.js URL so browsers that registered
  // the worker under the old name still update-check it.
  // NOTE: bump the stub version + updated date below whenever this stub
  // logic is modified, per the file-header convention in pwa-log.txt.
  const stubSw = [
    `// ============================================================================`,
    `// FILE    : pwa-sw.js  (also served as sw.js for old registrations)`,
    `// PURPOSE : Temporary self-unregistering stub service worker. While the MSW`,
    `//           fake-api demo API is active, it owns the root service worker`,
    `//           scope '/'. Browsers keep ONE service worker registration per`,
    `//           scope, so any stale PWA worker left from earlier builds must be`,
    `//           removed - otherwise it keeps serving the old cached app and`,
    `//           breaks demo API interception (login, tables, chat).`,
    `//           On install it activates immediately (skipWaiting); on activate`,
    `//           it deletes all caches and unregisters itself, so the next page`,
    `//           load is fresh and the MSW worker (/mockServiceWorker.js)`,
    `//           regains control.`,
    `// ORIGIN  : GENERATED FILE - do not edit by hand. Written by the`,
    `//           'copy-pwa-sw-to-root' closeBundle hook in vite.config.js`,
    `//           during 'npm run build'. To re-enable the real PWA worker`,
    `//           (after replacing MSW with a real backend), see the comment`,
    `//           in that hook.`,
    `// VERSION : 1.0.0`,
    `// CREATED : 2026-08-20`,
    `// UPDATED : 2026-08-20`,
    `// ============================================================================`,
    "self.addEventListener('install', () => {",
    '  self.skipWaiting()',
    '})',
    "self.addEventListener('activate', event => {",
    '  event.waitUntil((async () => {',
    '    const keys = await caches.keys()',
    "    await Promise.all(keys.map(key => caches.delete(key)))",
    "    await self.registration.unregister()",
    '  })())',
    '})',
  ].join('\n')

  // Production PWA worker - hand-rolled (no workbox dependency) so the precache
  // URLs always resolve against root regardless of the Vite base path.
  const offlineSw = [
    `// ============================================================================`,
    `// FILE    : pwa-sw.js  (also served as sw.js for old registrations)`,
    `// PURPOSE : Production PWA service worker with root scope '/'. Keeps the`,
    `//           installed app usable offline: it caches the app shell (each`,
    `//           successfully loaded HTML page), the loader and icons, and any`,
    `//           navigation that fails falls back to the last cached app page so`,
    `//           the app keeps working with no internet instead of showing a`,
    `//           blocking screen. /offline.html is used only when the app has`,
    `//           never been opened while online. API requests (non-navigations)`,
    `//           always pass through untouched.`,
    `// ORIGIN  : GENERATED FILE - do not edit by hand. Written by the`,
    `//           'copy-pwa-sw-to-root' closeBundle hook in vite.config.js`,
    `//           (production mode).`,
    `// VERSION : 2.1.0`,
    `// CREATED : 2026-09-22`,
    `// UPDATED : 2026-09-22`,
    `// ============================================================================`,
    "const OFFLINE_URL = '/offline.html'",
    "const APP_SHELL = ['/offline.html', '/favicon.ico', '/loader.css']",
    "const ICON_URLS = ['/icons/pwa-64x64.png', '/icons/pwa-192x192.png', '/icons/pwa-512x512.png', '/icons/maskable-icon-512x512.png', '/icons/apple-touch-icon-180x180.png']",
    "const CACHE_NAME = 'cimh-app-shell-v2'",
    '',
    "self.addEventListener('install', event => {",
    '  event.waitUntil((async () => {',
    "    const cache = await caches.open(CACHE_NAME)",
    '    await cache.addAll([...APP_SHELL, ...ICON_URLS])',
    '    await self.skipWaiting()',
    '  })())',
    '})',
    '',
    "self.addEventListener('activate', event => {",
    '  event.waitUntil((async () => {',
    '    const keys = await caches.keys()',
    "    await Promise.all(keys.map(key => key !== CACHE_NAME ? caches.delete(key) : undefined))",
    '    await self.clients.claim()',
    '  })())',
    '})',
    '',
    "self.addEventListener('fetch', event => {",
    "  const { request } = event",
    "  const url = new URL(request.url)",
    '',
    '  // Icons: cache first, fill from the network on a miss',
    "  if (url.pathname.startsWith('/icons/')) {",
    '    event.respondWith((async () => {',
    "      const cache = await caches.open(CACHE_NAME)",
    '      const cached = await cache.match(request)',
    '      if (cached) return cached',
    '',
    '      try {',
    '        const response = await fetch(request)',
    "        if (response.ok) cache.put(request, response.clone())",
    '        return response',
    "      } catch {",
    '        return Response.error()',
    '      }',
    '    })())',
    '',
    '    return',
    '  }',
    '',
    '  // App navigations: network first. The live response on the wire is ALWAYS',
    '  // passed straight through - caching happens opportunistically and a',
    '  // caching hiccup (browsers refuse to cache no-cache/no-store responses,',
    '  // which is common for app pages) or a non-ok server reply must never',
    '  // switch a user who is ONLINE on to a stale cached page or the offline',
    '  // screen. Only a genuine network failure falls back to the last cached',
    '  // app page, and /offline.html only when nothing was ever cached.',
    "  if (request.mode === 'navigate') {",
    '    event.respondWith((async () => {',
    '      let response',
    '      try {',
    '        response = await fetch(request)',
    '      } catch {',
    '        // Genuine network failure - surface the last cached page if any.',
    "        const cache = await caches.open(CACHE_NAME)",
    '        const cachedPage = await cache.match(request)',
    "        if (cachedPage) return cachedPage",
    "        const indexShell = (await cache.match('/myapp/')) || (await cache.match('/'))",
    '        if (indexShell) return indexShell',
    '        return (await cache.match(OFFLINE_URL)) || Response.error()',
    '      }',
    '      if (response && response.ok) {',
    '        // Best-effort shell caching for future offline use. A failure here',
    '        // must never affect the live navigation result.',
    '        try {',
    "          const cache = await caches.open(CACHE_NAME)",
    '          await cache.put(request, response.clone())',
    '          const keys = await cache.keys()',
    '          await Promise.all(keys.map(async key => {',
    "            const path = new URL(key.url).pathname",
    '            const keep = key.url === request.url',
    '              || path === \'/\'',
    "              || path === '/myapp/'",
    "              || path === '/offline.html'",
    "              || path === '/favicon.ico'",
    "              || path === '/loader.css'",
    "              || path.startsWith('/icons/')",
    '            if (!keep) await cache.delete(key)',
    '          }))',
    '        } catch {',
    '          // caching is optional, never block the user',
    '        }',
    '      }',
    '      return response',
    '    })())',
    '  }',
    '})',
  ].join('\n')

  const copyPwaSwToRoot = () => ({
    name: 'copy-pwa-sw-to-root',
    apply: 'build',
    closeBundle: {
      // Run after vite-plugin-pwa has generated the service worker into public/assets
      sequential: true,
      handler() {
        const rootDir = path.resolve(process.cwd(), 'public')
        const sw = mode === 'production' ? offlineSw : stubSw

        fs.writeFileSync(path.join(rootDir, 'pwa-sw.js'), sw)
        fs.writeFileSync(path.join(rootDir, 'sw.js'), sw)
        console.log('[copy-pwa-sw-to-root] root /pwa-sw.js + /sw.js updated')
      },
    },
  })

  return {
    plugins: [// Docs: https://github.com/posva/unplugin-vue-router
    // ℹ️ This plugin should be placed before vue plugin
      VueRouter({
        getRouteName: routeNode => {
        // Convert pascal case to kebab case
          return getPascalCaseRouteName(routeNode)
            .replace(/([a-z\d])([A-Z])/g, '$1-$2')
            .toLowerCase()
        },

        beforeWriteFiles: root => {
          root.insert('/apps/email/:filter', '/resources/js/pages/apps/email/index.vue')
          root.insert('/apps/email/:label', '/resources/js/pages/apps/email/index.vue')
        },

        routesFolder: 'resources/js/pages',
      }),
      vue({
        template: {
          compilerOptions: {
            isCustomElement: tag => tag === 'swiper-container' || tag === 'swiper-slide',
          },

          transformAssetUrls: {
            base: null,
            includeAbsolute: false,
          },
        },
      }),
      laravel({
        input: ['resources/js/main.js', 'resources/js/auth.js'],
        refresh: true,
      }),
      vueJsx(), // Docs: https://github.com/vuetifyjs/vuetify-loader/tree/master/packages/vite-plugin
      vuetify({
        styles: {
          configFile: 'resources/styles/variables/_vuetify.scss',
        },
      }), // Docs: https://github.com/dishant/vite-plugin-vue-meta-layouts?tab=readme-ov-file
      MetaLayouts({
        target: './resources/js/layouts',
        defaultLayout: 'default',
      }), // Docs: https://github.com/antfu/unplugin-vue-components#unplugin-vue-components
      Components({
        dirs: ['resources/js/@core/components', 'resources/js/views/demos', 'resources/js/components'],
        dts: true,
        resolvers: [
          componentName => {
          // Auto import `VueApexCharts`
            if (componentName === 'VueApexCharts')
              return { name: 'default', from: 'vue3-apexcharts', as: 'VueApexCharts' }
          },
        ],
      }), // Docs: https://github.com/antfu/unplugin-auto-import#unplugin-auto-import
      AutoImport({
        imports: ['vue', VueRouterAutoImports, '@vueuse/core', '@vueuse/math', 'vue-i18n', 'pinia'],
        dirs: [
          './resources/js/@core/utils',
          './resources/js/@core/composable/',
          './resources/js/composables/',
          './resources/js/utils/',
          './resources/js/plugins/*/composables/*',
        ],
        vueTemplate: true,

        // ℹ️ Disabled to avoid confusion & accidental usage
        ignore: ['useCookies', 'useStorage'],
        eslintrc: {
          enabled: true,
          filepath: './.eslintrc-auto-import.json',
        },
      }), // Docs: https://github.com/intlify/bundle-tools/tree/main/packages/unplugin-vue-i18n#intlifyunplugin-vue-i18n
      VueI18nPlugin({
        runtimeOnly: true,
        compositionOnly: true,
        include: [
          fileURLToPath(new URL('./resources/js/plugins/i18n/locales/**', import.meta.url)),
        ],
      }),
      svgLoader(),
      VitePWA({
        // NOTE: registerType only shapes the workbox worker vite-plugin-pwa emits
        // into /assets/pwa-sw.js, which this app never registers - the worker that
        // is actually registered at '/pwa-sw.js' is the hand-rolled one written by
        // copyPwaSwToRoot() below, and it already calls skipWaiting() on install.
        // Switching this to 'autoUpdate' has no effect on what serves the app.
        registerType: 'prompt',
        injectRegister: false,
        filename: 'pwa-sw.js',
        manifestFilename: 'manifest.webmanifest',
        manifest: {
          // Manifest JSON keys use snake_case per the web app manifest spec
          /* eslint-disable camelcase */
          name: manifestName,
          short_name: manifestShortName,
          description: 'CIMH - Hospital management dashboard application',
          start_url: '/myapp/',
          scope: '/',
          display: 'standalone',
          theme_color: '#7367F0',
          background_color: '#ffffff',
          icons: [
            { src: '/icons/pwa-192x192.png', sizes: '192x192', type: 'image/png' },
            { src: '/icons/pwa-512x512.png', sizes: '512x512', type: 'image/png' },
            { src: '/icons/maskable-icon-512x512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
          ],
          /* eslint-enable camelcase */
        },
        workbox: {
          // Precache only versioned static assets (hashed by Vite) - never the HTML or API responses
          globPatterns: ['**/*.{js,css,woff,woff2,ttf,eot,svg,png,jpg,jpeg,gif,ico}'],
          navigateFallback: '/offline.html',
          navigateFallbackDenylist: [/^\/api\//, /^\/storage\//, /mockServiceWorker/],
          runtimeCaching: [
            {
              urlPattern: ({ url }) => url.pathname.startsWith('/icons/'),
              handler: 'CacheFirst',
              options: {
                cacheName: 'cimh-icons',
                expiration: { maxEntries: 20, maxAgeSeconds: 60 * 60 * 24 * 365 },
              },
            },
            {
              urlPattern: ({ url }) => url.pathname === '/offline.html',
              handler: 'NetworkFirst',
              options: {
                cacheName: 'cimh-offline-page',
                networkTimeoutSeconds: 3,
              },
            },
          ],
          clientsClaim: true,
          cleanupOutdatedCaches: true,

          // main CSS bundle is ~3.2 MB (Vuetify + all styles) - allow precaching it
          maximumFileSizeToCacheInBytes: 5 * 1024 * 1024,
        },
        devOptions: { enabled: false },
      }),
      copyPwaSwToRoot(),
    ],
    define: { 'process.env': {} },
    base: '/assets/',
    server: {
      host: 'cimhlocal.test',
    },
    resolve: {
      alias: {
        '@core-scss': fileURLToPath(new URL('./resources/styles/@core', import.meta.url)),
        '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        '@themeConfig': fileURLToPath(new URL('./themeConfig.js', import.meta.url)),
        '@core': fileURLToPath(new URL('./resources/js/@core', import.meta.url)),
        '@layouts': fileURLToPath(new URL('./resources/js/@layouts', import.meta.url)),
        '@images': fileURLToPath(new URL('./resources/images/', import.meta.url)),
        '@styles': fileURLToPath(new URL('./resources/styles/', import.meta.url)),
        '@configured-variables': fileURLToPath(new URL('./resources/styles/variables/_template.scss', import.meta.url)),
        '@db': fileURLToPath(new URL('./resources/js/plugins/fake-api/handlers/', import.meta.url)),
        '@api-utils': fileURLToPath(new URL('./resources/js/plugins/fake-api/utils/', import.meta.url)),
      },
    },
    build: {
      outDir: 'public/assets',
      assetsDir: '',
      chunkSizeWarningLimit: 5000,
    },
    optimizeDeps: {
      exclude: ['vuetify'],
      entries: [
        './resources/js/**/*.vue',
      ],
    },
  }
})