// ============================================================================
// FILE    : utils/prodFetch.js
// PURPOSE : fetch wrapper used by useApi + $api. Delegates to the real
//           Laravel API; when a request is NOT implemented it falls back to
//           the demo-API chunk (utils/demoApi.js) and resolves the request
//           against the fixture handlers, so every template feature keeps
//           working in production without a service worker. "Not implemented"
//           means either a real 404 or the SPA-shell HTML Laravel returns for
//           unmatched /api/* paths (the web catch-all swallows them with
//           200 + text/html). The demo chunk is only fetched when a fallback
//           is needed, so the login page and implemented endpoints never pay
//           for it.
// ORIGIN  : App source.
// VERSION : 1.0.0
// CREATED : 2026-08-21
// UPDATED : 2026-08-21
// ============================================================================
export const prodFetch = (input, init) =>
  fetch(input, init).then(async response => {
    // Only /api/* requests have demo fallbacks - anything else keeps its response
    const url = new URL(typeof input === 'string' ? input : input.url, window.location.origin)
    if (!url.pathname.startsWith('/api/'))
      return response

    const isMissing = response.status === 404
      || (response.headers.get('content-type') || '').includes('text/html')

    if (!isMissing)
      return response

    try {
      const { resolveDemoApi } = await import('./demoApi')
      const demoResponse = await resolveDemoApi(input, init)

      return demoResponse || response
    }
    catch (error) {
      console.error('[demo-api] fallback failed:', error)

      return response
    }
  })