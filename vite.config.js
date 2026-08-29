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
const buildPagesDir = 'resources/js/pages-build'

// Add a `build` view component to every route that has a duplicate page in `pages-build`
// so the router can serve different pages for the `/build` base when `SERVE_SAME_PAGES=false`
function addBuildPageTwins(node) {
  const defaultFile = node.components.get('default')
  if (defaultFile && defaultFile.includes(pagesDir)) {
    const twin = defaultFile.replace(pagesDir, buildPagesDir)
    if (fs.existsSync(path.resolve(process.cwd(), twin.replace(/^[/\\]+/, ''))))
      node.components.set('build', twin)
  }
}

// https://vitejs.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const serveSamePages = env.SERVE_SAME_PAGES !== 'false' && env.SERVE_SAME_PAGES !== '0'

  // PWA name configuration (see .env: APP_FULL_NAME / APP_SHORT_NAME / APP_NAME_MODE)
  const appNameMode = env.VITE_APP_NAME_MODE || 'both'
  const appFullName = env.VITE_APP_FULL_NAME || env.VITE_APP_NAME || 'MyApp'
  const appShortName = env.VITE_APP_SHORT_NAME || appFullName
  const manifestName = appNameMode === 'short' ? appShortName : appFullName
  const manifestShortName = appNameMode === 'full' ? appFullName : appShortName

  // Copy generated PWA service worker to the site root so its scope covers both /myapp and /build
  const copyPwaSwToRoot = () => ({
    name: 'copy-pwa-sw-to-root',
    apply: 'build',
    closeBundle: {
      // Run after vite-plugin-pwa has generated the service worker into public/assets
      sequential: true,
      handler() {
        const outDir = path.resolve(process.cwd(), 'public/assets')
        const rootDir = path.resolve(process.cwd(), 'public')
        if (!fs.existsSync(outDir))
          return

        for (const file of fs.readdirSync(outDir)) {
          if (file.startsWith('workbox-'))
            fs.copyFileSync(path.join(outDir, file), path.join(rootDir, file))
        }

        // TEMPORARY (while the MSW fake-api demo API is active):
        // serve the PWA worker URL (/pwa-sw.js) as an unregister stub instead of
        // the real PWA worker. Browsers keep ONE service worker registration per
        // scope, and stale PWA workers left in user browsers keep serving the old
        // cached app and break demo API interception (login/tables/chat). The stub
        // replaces itself and removes all caches so the next load is fresh.
        // A copy is ALSO written to the old /sw.js URL so browsers that registered
        // the worker under the old name still update-check it and get healed.
        // To re-enable the real PWA service worker (after replacing MSW with a real
        // backend): replace the writeFileSync calls below with copyFileSync of
        // 'pwa-sw.js' (and stop serving /sw.js once stale registrations are gone).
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

        fs.writeFileSync(path.join(rootDir, 'pwa-sw.js'), stubSw)
        fs.writeFileSync(path.join(rootDir, 'sw.js'), stubSw)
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

          if (!serveSamePages) {
            for (const node of root) addBuildPageTwins(node)
          }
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