// ============================================================================
// FILE    : usePwa.js (composable)
// PURPOSE : PWA support for the app - registers the service worker (pwa-sw.js,
//           scope '/'), shows install / update / offline snackbars, and while
//           the MSW fake-api plugin is active (window.__MSW_FAKE_API__) cleans
//           up stale PWA workers instead of registering, so demo API
//           interception (login/tables/chat) keeps working.
// ORIGIN  : App source (bundled into the main JS by Vite). Consumed by
//           resources/js/main.js and App.vue via pwaState.
// VERSION : 1.0.0
// CREATED : 2026-08-20
// UPDATED : 2026-08-20
// ============================================================================
import { reactive } from 'vue'

// Reactive UI state consumed by App.vue
export const pwaState = reactive({
  snackbarVisible: false,
  snackbarText: '',
  snackbarAction: '',
  snackbarHandler: null,
  snackbarKind: '',
})

let deferredInstallPrompt = null
let waitingWorker = null
let updateConfirmed = false

const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone

const showSnackbar = (kind, text, action = '', handler = null) => {
  pwaState.snackbarKind = kind
  pwaState.snackbarText = text
  pwaState.snackbarAction = action
  pwaState.snackbarHandler = handler
  pwaState.snackbarVisible = true
}

export const closePwaSnackbar = () => {
  if (pwaState.snackbarKind === 'install')
    localStorage.setItem('cimh-pwa-install-dismissed', '1')

  pwaState.snackbarVisible = false
}

export const triggerPwaAction = () => {
  if (typeof pwaState.snackbarHandler === 'function')
    pwaState.snackbarHandler()

  closePwaSnackbar()
}

const promptUpdate = () => {
  showSnackbar('update', 'New version available. Reload to update.', 'Update', () => {
    if (!waitingWorker)
      return

    updateConfirmed = true
    waitingWorker.postMessage({ type: 'SKIP_WAITING' })
  })
}

const promptInstall = () => {
  if (isStandalone())
    return

  if (localStorage.getItem('cimh-pwa-install-dismissed'))
    return

  showSnackbar('install', 'Install CIMH to use it like a native app.', 'Install', async () => {
    if (!deferredInstallPrompt)
      return

    deferredInstallPrompt.prompt()
    await deferredInstallPrompt.userChoice
    deferredInstallPrompt = null
    localStorage.setItem('cimh-pwa-install-dismissed', '1')
  })
}

const unregisterStalePwaWorker = async () => {
  // Browsers from earlier PWA testing may still have the old /sw.js worker registered.
  // While the MSW fake-api owns the scope it must be removed, otherwise it keeps
  // serving the old cached app and blocks demo API interception (login/tables/chat).
  // Also covers /pwa-sw.js if it was registered before MSW took over.
  if (!('serviceWorker' in navigator) || !window.__MSW_FAKE_API__)
    return

  const registrations = await navigator.serviceWorker.getRegistrations()

  // Match the current PWA worker name (pwa-sw.js) plus the old one (sw.js)
  for (const registration of registrations) {
    const scripts = [registration.active, registration.waiting, registration.installing].filter(Boolean)
    const hasPwaWorker = scripts.some(w => w.scriptURL.endsWith('/pwa-sw.js') || w.scriptURL.endsWith('/sw.js'))
    const hasMswWorker = scripts.some(w => w.scriptURL.endsWith('/mockServiceWorker.js'))

    // Never touch a registration the MSW worker (re)uses - only remove a pure stale
    // PWA worker that still holds the slot
    if (hasPwaWorker && !hasMswWorker)
      registration.unregister().catch(() => {})
  }
}

const registerServiceWorker = () => {
  if (!('serviceWorker' in navigator))
    return

  navigator.serviceWorker.register('/pwa-sw.js', { scope: '/' })
    .then(registration => {
      registration.addEventListener('updatefound', () => {
        // Only react to our own PWA service worker - ignore other workers
        // (e.g. the MSW mock worker) that may register on the same scope
        if (!registration.installing?.scriptURL.endsWith('/pwa-sw.js'))
          return

        waitingWorker = registration.installing

        waitingWorker.addEventListener('statechange', () => {
          if (waitingWorker.state === 'installed' && navigator.serviceWorker.controller)
            promptUpdate()
        })
      })
    })
    .catch(() => {})

  // Reload only when the user confirmed an update and the updated worker took control -
  // never react to unrelated controller changes (first install, MSW worker, etc.)
  navigator.serviceWorker.addEventListener('controllerchange', () => {
    if (updateConfirmed)
      window.location.reload()
  })
}

export const initPwa = () => {
  unregisterStalePwaWorker()

  // While the MSW fake-api plugin is active it owns the root service worker scope -
  // do not register the PWA worker (browsers keep one registration per scope and
  // replacing the MSW worker breaks demo API interception)
  if (!window.__MSW_FAKE_API__)
    registerServiceWorker()

  window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault()
    deferredInstallPrompt = event
    promptInstall()
  })

  window.addEventListener('appinstalled', () => {
    localStorage.setItem('cimh-pwa-install-dismissed', '1')
  })

  window.addEventListener('offline', () => {
    showSnackbar('offline', 'You are offline. Some features may be unavailable.')
  })

  window.addEventListener('online', () => {
    pwaState.snackbarVisible = false
  })
}