import { createFetch } from '@vueuse/core'
import { destr } from 'destr'
import { prodFetch } from '@/utils/prodFetch'
import { ability } from '@/plugins/0.casl/ability'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

/**
 * API endpoint -> required CASL permission map.
 * Endpoints listed here are checked with CASL ability before the request is sent.
 * Endpoints NOT listed here still require authentication (see beforeFetch),
 * but granular authorization is enforced by the Laravel backend middleware.
 *
 * Public endpoints (login, etc.) are marked `public: true` and skip auth checks.
 */
const API_AUTH_MAP = {
  // ---------------------------------------------------------------
  // Auth (public / session)
  // ---------------------------------------------------------------
  'POST /auth/login': { action: 'read', subject: 'auth-login', public: true },
  'POST /auth/logout': { action: 'update', subject: 'auth-session' },
  'GET /auth/me': { action: 'read', subject: 'auth-session' },
  'PUT /auth/ui-settings': { action: 'update', subject: 'auth-session' },
  'POST /auth/avatar': { action: 'update', subject: 'auth-session' },
  'DELETE /auth/avatar': { action: 'update', subject: 'auth-session' },
  'POST /auth/impersonate/*': { action: 'update', subject: 'auth-session' },
  'POST /auth/center/*': { action: 'update', subject: 'auth-session' },

  // ---------------------------------------------------------------
  // Employee module (salary-emp-details)
  // ---------------------------------------------------------------
  'GET /salary-emp-details': { action: 'read', subject: 'salary-emp-details' },
  'POST /salary-emp-details': { action: 'create', subject: 'salary-emp-details' },
  'GET /salary-emp-details/*': { action: 'read', subject: 'salary-emp-details' },
  'PUT /salary-emp-details/*': { action: 'update', subject: 'salary-emp-details' },
  'DELETE /salary-emp-details/*': { action: 'delete', subject: 'salary-emp-details' },
  'GET /salary-emp-details/dependencies': { action: 'read', subject: 'salary-emp-details' },
  'POST /salary-emp-docs/upload': { action: 'create', subject: 'salary-emp-details' },
  'GET /salary-emp-docs/*/download': { action: 'read', subject: 'salary-emp-details' },
  'DELETE /salary-emp-docs/*': { action: 'delete', subject: 'salary-emp-details' },

  // ---------------------------------------------------------------
  // ACL
  // ---------------------------------------------------------------
  'GET /users': { action: 'read', subject: 'acl-users' },
  'POST /users': { action: 'create', subject: 'acl-users' },
  'GET /users/*': { action: 'read', subject: 'acl-users' },
  'PUT /users/*': { action: 'update', subject: 'acl-users' },
  'DELETE /users/*': { action: 'delete', subject: 'acl-users' },
  'GET /roles': { action: 'read', subject: 'acl-roles' },
  'POST /roles': { action: 'create', subject: 'acl-roles' },
  'GET /roles/*': { action: 'read', subject: 'acl-roles' },
  'PUT /roles/*': { action: 'update', subject: 'acl-roles' },
  'DELETE /roles/*': { action: 'delete', subject: 'acl-roles' },
  'GET /menus': { action: 'read', subject: 'acl-menus' },
  'POST /menus': { action: 'create', subject: 'acl-menus' },
  'GET /menus/*': { action: 'read', subject: 'acl-menus' },
  'PUT /menus/*': { action: 'update', subject: 'acl-menus' },
  'DELETE /menus/*': { action: 'delete', subject: 'acl-menus' },
  'GET /buttons': { action: 'read', subject: 'acl-buttons' },
  'POST /buttons': { action: 'create', subject: 'acl-buttons' },
  'GET /forms': { action: 'read', subject: 'acl-forms' },
  'POST /forms': { action: 'create', subject: 'acl-forms' },
}

const { error: toastError } = useToast()

// Convert the map into a list of [patternRegex, method, permission] for fast lookup.
const API_AUTH_PATTERNS = Object.entries(API_AUTH_MAP).map(([key, perm]) => {
  const [method, pathPattern] = key.split(' ', 2)

  const regexStr = '^' + pathPattern
    .replace(/\*/g, '([^/]+)')
    .replace(/\//g, '\\/')

  
  return [new RegExp(regexStr, 'i'), method?.toUpperCase(), perm]
})

/**
 * Resolve the required CASL { action, subject } for a given API request,
 * or return null if the endpoint is not explicitly mapped.
 * Returns { public: true } for publicly accessible endpoints.
 */
const resolveApiPermission = (method, url) => {
  const path = url.split('?')[0]

  for (const [regex, reqMethod, perm] of API_AUTH_PATTERNS) {
    if (reqMethod && reqMethod !== method.toUpperCase()) continue
    if (regex.test(path)) return perm
  }

  return null
}

export const useApi = createFetch({
  baseUrl: import.meta.env.VITE_API_BASE_URL || '/api',
  fetchOptions: {
    headers: {
      Accept: 'application/json',
    },
  },
  options: {
    fetch: prodFetch,
    refetch: true,
    async beforeFetch({ options, url }) {
      const authStore = useAuthStore()
      const method = (options.method ?? 'GET').toUpperCase()
      const fullUrl = url.startsWith('http') ? url : `${import.meta.env.VITE_API_BASE_URL || ''}${url}`

      // -----------------------------------------------------------
      // 1. Public endpoints (login etc.) skip all checks
      // -----------------------------------------------------------
      const perm = resolveApiPermission(method, fullUrl)
      if (perm?.public) {
        return { options }
      }

      // -----------------------------------------------------------
      // 2. Authentication check — required for ALL API calls (fail-closed)
      // -----------------------------------------------------------
      if (!authStore.user) {
        toastError('You must be logged in to perform this action.')
        throw new Error('Not authenticated')
      }

      // -----------------------------------------------------------
      // 3. Authorization check (CASL ability) for explicitly mapped endpoints
      //    Unmapped endpoints: authentication is required; granular
      //    authorization is enforced by the Laravel backend middleware.
      // -----------------------------------------------------------
      if (perm && !ability.can(perm.action, perm.subject)) {
        toastError(`You are not authorized to ${perm.action} ${perm.subject}.`)
        throw new Error(`Forbidden: ${perm.action} ${perm.subject}`)
      }

      // -----------------------------------------------------------
      // 4. Attach auth headers (existing behavior)
      // -----------------------------------------------------------
      const accessToken = useCookie('accessToken').value
      if (accessToken) {
        options.headers = {
          ...options.headers,
          Authorization: `Bearer ${accessToken}`,
        }
      }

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
