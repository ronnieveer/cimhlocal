import { ofetch } from 'ofetch'
import { prodFetch } from '@/utils/prodFetch'

const fallbackUuid = () => 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
  const r = Math.trunc(Math.random() * 16)
  const v = c === 'x' ? r : (r & 0x3) | 0x8

  return v.toString(16)
})

export const $api = ofetch.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  fetch: prodFetch,
  async onRequest({ options }) {
    const accessToken = useCookie('accessToken').value
    if (accessToken)
      options.headers.append('Authorization', `Bearer ${accessToken}`)

    // Same-origin session auth: Laravel CSRF protection requires the
    // X-XSRF-TOKEN header matching the XSRF-TOKEN cookie set by the app.
    const xsrfToken = useCookie('XSRF-TOKEN').value
    if (xsrfToken)
      options.headers.set('X-XSRF-TOKEN', decodeURIComponent(xsrfToken))

    // Replay protection: every mutating call gets an Idempotency-Key unless
    // the caller already supplied one (a stable per-submission key, reused
    // across retries, is what makes retries deduplicate server-side).
    const method = (options.method || 'GET').toUpperCase()
    if (!['GET', 'HEAD', 'OPTIONS'].includes(method) && !options.headers.has('Idempotency-Key'))
      options.headers.set('Idempotency-Key', crypto.randomUUID?.() ?? fallbackUuid())
  },
  async onResponseError({ response }) {
    const status = response.status

    if (status === 401) {
      // Authentication failure: drop local auth state so guards redirect to
      // /login. Expected on expired sessions and bad credentials - handled
      // silently, the caller decides what to show.
      if (!response.url.endsWith('/auth/login')) {
        const { useAuthStore } = await import('@/stores/auth')

        useAuthStore().user = null
        useCookie('userData').value = null
        useCookie('userAbilityRules').value = null
      }
      
      return
    }

    if (status === 403) {
      // Permission failure - expected, handled by callers
      return
    }

    if (status === 422) {
      // Validation errors are expected
      return
    }

    if (status === 409) {
      // Optimistic-concurrency conflict - expected, handled by callers
      return
    }

    // Only unexpected errors should be logged/reported
    console.error('Unexpected API error:', response)
  },
})