// ============================================================================
// FILE    : fake-api/index.js (app plugin)
// PURPOSE : MSW (Mock Service Worker) fake API used while there is no real
//           backend. The worker is OPT-IN in development (VITE_FAKE_API=true)
//           and boots the demo handlers via a LAZY import of ./boot.js so MSW
//           and the @db/* handlers stay out of the main entry bundle (the
//           login page loads much faster). Without the flag the demo handlers
//           are still resolved in-browser by utils/prodFetch.js ->
//           utils/demoApi.js, which needs no service worker. Sets
//           window.__MSW_FAKE_API__ synchronously so the PWA setup (main.js /
//           usePwa.js) knows it must not register its own service worker on
//           the same root scope.
// ORIGIN  : App source (auto-loaded by registerPlugins via import.meta.glob).
//           Handlers live in ./handlers/* (alias @db/*).
// VERSION : 1.1.0
// CREATED : 2026-08-20
// UPDATED : 2026-11-09
// ============================================================================

// Remove a mock worker left registered by an earlier dev session. Without this
// the worker keeps controlling the page (root scope) and its failed passthrough
// keeps logging an uncaught "TypeError: Failed to fetch".
const unregisterMockWorker = async () => {
  if (!('serviceWorker' in navigator))
    return

  const registrations = await navigator.serviceWorker.getRegistrations().catch(() => [])

  const mockRegistrations = registrations.filter(registration =>
    [registration.active, registration.waiting, registration.installing]
      .filter(Boolean)
      .some(worker => worker.scriptURL.endsWith('/mockServiceWorker.js')),
  )

  if (mockRegistrations.length === 0)
    return

  await Promise.all(mockRegistrations.map(registration => registration.unregister().catch(() => {})))

  // An unregistered worker keeps controlling the current document until it is
  // unloaded, so its passthrough errors would persist. Reload once; the guard
  // stops a reload loop if another tab recreates the registration.
  const controlledByMockWorker = navigator.serviceWorker.controller?.scriptURL.endsWith('/mockServiceWorker.js')

  if (controlledByMockWorker && localStorage.getItem('cimh-msw-clean') !== '1') {
    localStorage.setItem('cimh-msw-clean', '1')
    window.location.reload()
  }
}

export default function () {
  // Demo mode only: in production the real Laravel API is used. MSW must not
  // register in production - its service worker intercepts every request and
  // the passthrough of navigation requests fails in the browser
  // ("The FetchEvent ... resulted in a network error response").
  if (!import.meta.env.DEV)
    return

  // Flag for the PWA setup (main.js): in development the demo data owns the
  // root service worker scope and the PWA worker must not register there
  // (a single registration per scope exists; replacing the MSW worker breaks
  // demo API interception).
  window.__MSW_FAKE_API__ = true

  // The MSW worker registers on the ROOT scope, so it intercepts every request
  // of the origin - including the Vite dev-server modules/assets, which it then
  // re-issues via fetch() in its passthrough. A failed passthrough surfaces as
  // an uncaught "TypeError: Failed to fetch" from mockServiceWorker.js, so the
  // worker is opt-in. The default dev path resolves demo endpoints in-browser
  // through utils/prodFetch.js -> utils/demoApi.js.
  if (import.meta.env.VITE_FAKE_API !== 'true') {
    unregisterMockWorker()

    return
  }

  const workerUrl = `${import.meta.env.BASE_URL.replace(/(?:build|assets)\/$/g, '') ?? '/'}mockServiceWorker.js`

  const boot = () => import('@/plugins/fake-api/boot').then(m => m.startWorker(workerUrl))

  if (!('serviceWorker' in navigator)) {
    boot()

    return
  }

  const decide = async () => {
    const registrations = await navigator.serviceWorker.getRegistrations().catch(() => [])

    // Clean scope - nothing to clean up, boot directly so the page NEVER
    // reloads on fresh browsers / new profiles / cleared site data
    if (registrations.length === 0) {
      boot()

      return
    }

    // A registration exists but is NOT controlling this page (first visit,
    // hard refresh, or a stale leftover). Booting would make the browser
    // "update" that registration, and if its script no longer exists the
    // update fails ("Failed to update a ServiceWorker ... Not found"). Remove
    // stale registrations first - no reload needed, boot registers a fresh
    // worker that takes over after activation.
    if (!navigator.serviceWorker.controller) {
      await Promise.all(registrations.map(r => r.unregister().catch(() => {})))
      boot()

      return
    }

    // The page is controlled by OUR mock worker - same URL, so registering
    // again is a safe in-place update. Boot directly.
    if (navigator.serviceWorker.controller.scriptURL.endsWith('/mockServiceWorker.js')) {
      boot()

      return
    }

    // Controlled by a foreign worker (old PWA worker / different app build).
    // Registering a new one now would let both reply to the same request and
    // MSW crashes ("Cannot read properties of undefined (reading 'url')").
    // Remove every registration, remember it (localStorage persists across
    // tabs so this stays one-time), then reload once - the next load boots the
    // worker against a scope with zero workers.
    if (localStorage.getItem('cimh-sw-clean') === '1') {
      boot()

      return
    }

    localStorage.setItem('cimh-sw-clean', '1')
    await Promise.all(registrations.map(r => r.unregister().catch(() => {})))
    window.location.reload()
  }

  decide()
}