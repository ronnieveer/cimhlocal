import { useRoute } from 'vue-router'
import { ability } from '@/plugins/0.casl/ability'
import { useAuthStore } from '@/stores/auth'

/**
 * usePageAuthorization
 * --------------------
 * Common authorization helper for every page. Call it inside each page's
 * <script setup> to enforce server-side ACL before the page content renders.
 *
 * It reads the current route's `definePage` meta (`action` + `subject`) and
 * checks it against the user's CASL ability. If the route has no explicit
 * ACL meta, access is denied (fail-closed) — no page is accessible by URL
 * just because it happens to exist.
 *
 * Returns:
 *   { authorized, action, subject, reason, isAuthenticated }
 *
 * Usage in a page:
 *   import { usePageAuthorization } from '@/composables/usePageAuthorization'
 *
 *   const { authorized, reason } = usePageAuthorization()
 *
 *   if (!authorized) {
 *     // Optionally redirect or show a denied message here as defense-in-depth.
 *     // The router guard already handles the redirect to not-authorized.
 *   }
 */
export const usePageAuthorization = () => {
  const route = useRoute()
  const authStore = useAuthStore()

  const targetRoute = route.matched[route.matched.length - 1]
  const meta = targetRoute?.meta ?? {}

  const action = meta.action
  const subject = meta.subject
  const isAuthenticated = !!authStore.user

  let authorized = false
  let reason = ''

  if (!isAuthenticated) {
    reason = 'not_authenticated'
  }
  else if (!action || !subject) {
    // Fail-closed: no explicit ACL meta configured on this route.
    // The page must declare definePage({ meta: { action, subject } }).
    reason = 'no_acl_configured'
  }
  else {
    authorized = ability.can(action, subject)
    if (!authorized) {
      reason = 'insufficient_permission'
    }
  }

  return { authorized, action, subject, reason, isAuthenticated }
}
