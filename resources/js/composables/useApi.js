import { createFetch } from '@vueuse/core'
import { destr } from 'destr'
import { prodFetch } from '@/utils/prodFetch'

export const useApi = createFetch({
  baseUrl: import.meta.env.VITE_API_BASE_URL || '/api',
  fetch: prodFetch,
  fetchOptions: {
    headers: {
      Accept: 'application/json',
    },
  },
  options: {
    refetch: true,
    async beforeFetch({ options }) {
      const accessToken = useCookie('accessToken').value
      if (accessToken) {
        options.headers = {
          ...options.headers,
          Authorization: `Bearer ${accessToken}`,
        }
      }

      // Same-origin session auth: Laravel CSRF protection requires the
      // X-XSRF-TOKEN header matching the XSRF-TOKEN cookie set by the app.
      const xsrfToken = useCookie('XSRF-TOKEN').value
      if (xsrfToken) {
        options.headers = {
          ...options.headers,
          'X-XSRF-TOKEN': decodeURIComponent(xsrfToken),
        }
      }

      return { options }
    },
    afterFetch(ctx) {
      const { data, response } = ctx

      // Parse data if it's JSON
      let parsedData = null
      try {
        parsedData = destr(data)
      }
      catch (error) {
        console.error(error)
      }
      
      return { data: parsedData, response }
    },
  },
})
