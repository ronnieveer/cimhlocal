// ============================================================================
// FILE    : utils/prodFetch.js
// PURPOSE : fetch wrapper used by useApi + $api. Routes template demo endpoints
//           (/api/apps/*, /api/pages/*, /api/dashboard/*, /api/app-bar/*) to
//           the lazy demo-API chunk (utils/demoApi.js) without a 404 round-trip.
//           Every other /api/* request goes straight to Laravel; if the real
//           backend answers 404 (or the SPA-shell HTML), the demo chunk is
//           loaded as a fallback. The demo chunk is only fetched when a demo
//           endpoint is used, so the login page and implemented endpoints
//           never pay for it.
// ORIGIN  : App source.
// VERSION : 1.1.0
// CREATED : 2026-08-21
// UPDATED : 2026-12-26
// ============================================================================
const loadDemoApi = () => {
  // Vite's base ('/assets/') rewrites a literal dynamic import to a
  // root-relative /assets/... URL. Under Vite dev with public/hot, that URL
  // hits the Laravel origin (SPA catch-all -> HTML) instead of the Vite dev
  // server, so the fixture chunk fails to load and every demo endpoint 404s.
  if (import.meta.env.DEV) {
    const demoApiUrl = new URL('./demoApi.js', import.meta.url).href

    return import(/* @vite-ignore */ demoApiUrl)
  }

  return import('./demoApi')
}

const isDemoEndpoint = pathname =>
  pathname.startsWith('/api/apps/')
  || pathname.startsWith('/api/pages/')
  || pathname.startsWith('/api/dashboard/')
  || pathname.startsWith('/api/app-bar/')

export const prodFetch = (input, init) => {
  const url = new URL(typeof input === 'string' ? input : input.url, window.location.origin)

  if (!url.pathname.startsWith('/api/'))
    return fetch(input, init)

  const resolveDemo = async () => {
    const { resolveDemoApi } = await loadDemoApi()

    return resolveDemoApi(input, init)
  }

  if (isDemoEndpoint(url.pathname)) {
    return resolveDemo()
      .then(demoResponse => demoResponse || fetch(input, init))
      .catch(error => {
        console.error('[demo-api] failed:', error)

        return fetch(input, init)
      })
  }

  return fetch(input, init).then(async response => {
    // Only /api/* requests have demo fallbacks - anything else keeps its response
    const isMissing = response.status === 404
      || (response.headers.get('content-type') || '').includes('text/html')

    if (!isMissing)
      return response

    try {
      const demoResponse = await resolveDemo()

      return demoResponse || response
    }
    catch (error) {
      console.error('[demo-api] fallback failed:', error)

      return response
    }
  })
}
