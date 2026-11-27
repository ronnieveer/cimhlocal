// ============================================================================
// FILE    : utils/demoApi.js (lazy demo-API chunk)
// PURPOSE : Production fallback for template demo features that have no real
//           backend endpoint yet (apps/email, apps/chat, apps/kanban, invoice,
//           ecommerce, faq, profile, datatable, app-bar search, ...). It
//           reuses the exact same MSW handlers that the dev fake-api uses,
//           invoked in-browser WITHOUT a service worker: when the real Laravel
//           API answers 404, the caller (utils/prodFetch.js) loads this chunk
//           and resolves the request against the fixture handlers. Mutations
//           (move email, drag kanban board, ...) work against the live
//           fixture state for the current page session.
// ORIGIN  : App source. Handlers live in plugins/fake-api/handlers (alias
//           @db/*), the same modules the dev MSW worker registers.
// VERSION : 1.0.0
// CREATED : 2026-08-21
// UPDATED : 2026-08-21
// ============================================================================
import { handlerAppBarSearch } from '@db/app-bar-search/index'
import { handlerAppsAcademy } from '@db/apps/academy/index'
import { handlerAppsCalendar } from '@db/apps/calendar/index'
import { handlerAppsChat } from '@db/apps/chat/index'
import { handlerAppsEcommerce } from '@db/apps/ecommerce/index'
import { handlerAppsEmail } from '@db/apps/email/index'
import { handlerAppsInvoice } from '@db/apps/invoice/index'
import { handlerAppsKanban } from '@db/apps/kanban/index'
import { handlerAppLogistics } from '@db/apps/logistics/index'
import { handlerAppsPermission } from '@db/apps/permission/index'
import { handlerAppsUsers } from '@db/apps/users/index'
import { handlerDashboard } from '@db/dashboard/index'
import { handlerPagesDatatable } from '@db/pages/datatable/index'
import { handlerPagesFaq } from '@db/pages/faq/index'
import { handlerPagesHelpCenter } from '@db/pages/help-center/index'
import { handlerPagesProfile } from '@db/pages/profile/index'

const handlers = [
  ...handlerAppsEcommerce,
  ...handlerAppsAcademy,
  ...handlerAppsInvoice,
  ...handlerAppsUsers,
  ...handlerAppsEmail,
  ...handlerAppsCalendar,
  ...handlerAppsChat,
  ...handlerAppsPermission,
  ...handlerPagesHelpCenter,
  ...handlerPagesProfile,
  ...handlerPagesFaq,
  ...handlerPagesDatatable,
  ...handlerAppBarSearch,
  ...handlerAppLogistics,
  ...handlerAppsKanban,
  ...handlerDashboard,
].map(handler => {
  const method = (handler.info?.method || 'GET').toUpperCase()
  const rawPath = handler.info?.path || ''

  const paramNames = [...rawPath.matchAll(/:([^/]+)/g)].map(match => match[1])

  const pattern = rawPath
    .replace(/[.+?^${}()|[\]\\]/g, '\\$&')
    .replace(/:[^/]+/g, '([^/]+)')
    .replace(/\*/g, '.*')

  return {
    method,
    regex: new RegExp(`^${pattern}$`),
    paramNames,
    resolver: handler.resolver,
  }
})

/**
 * Try to resolve a request against the demo fixture handlers.
 * @returns {Promise<Response|null>} a Response on match, null when no handler
 * matches (caller keeps the real 404 response then).
 */
export const resolveDemoApi = async (input, init) => {
  const url = new URL(typeof input === 'string' ? input : input.url, window.location.origin)

  const method = (
    init?.method
    || (typeof input === 'object' && input.method)
    || 'GET'
  ).toUpperCase()

  const path = url.pathname

  const handler = handlers.find(h => h.method === method && h.regex.test(path))
  if (!handler)
    return null

  const match = handler.regex.exec(path)
  const params = {}

  handler.paramNames.forEach((name, index) => {
    params[name] = decodeURIComponent(match[index + 1])
  })

  const body = init?.body
    ? await new Response(init.body).text()
    : undefined

  const request = new Request(url.href, {
    method,
    headers: init?.headers,
    body,
  })

  const response = await handler.resolver({
    request,
    params,
    cookies: {},
    requestId: 'demo-api',
  })

  const text = await response.text()

  return new Response(text, {
    status: response.status,
    statusText: response.statusText,
    headers: {
      'content-type': 'application/json; charset=utf-8',
    },
  })
}