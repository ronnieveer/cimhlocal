import { canNavigate } from '@layouts/plugins/casl'
import { useAuthStore } from '@/stores/auth'

export const setupGuards = router => {
  // 👉 router.beforeEach
  // Docs: https://router.vuejs.org/guide/advanced/navigation-guards.html#global-before-guards
  //
  // Every route that is not explicitly public MUST pass an ACL check before
  // the page loads. If the user is not authorized, they are redirected to the
  // not-authorized page (401). This prevents direct-URL access to any page the
  // user's role does not permit.
  router.beforeEach(async to => {
    /*
         * If it's a public route, continue navigation. This kind of pages are allowed to visited by login & non-login users. Basically, without any restrictions.
         * Examples of public routes are, 404, under maintenance, etc.
         */
    if (to.meta.public)
      return

    const authStore = useAuthStore()

    // If a session cookie exists but we haven't loaded the user yet, validate
    // against the backend (/api/auth/me). The backend session is authoritative.
    if (!authStore.user && useCookie('userData').value) {
      try {
        await authStore.fetchMe()
      }
      catch {
        // Session expired or invalid - treat as guest
      }
    }

    const isLoggedIn = !!authStore.user

    /*
          If user is logged in and is trying to access login like page, redirect to home
          else allow visiting the page
          (WARN: Don't allow executing further by return statement because next code will check for permissions)
         */
    if (to.meta.unauthenticatedOnly) {
      if (isLoggedIn)
        return '/'
      else
        return undefined
    }

    // The dashboard is the mandatory landing page for every authenticated
    // user - no ACL check, everyone signed in may see it. Guests are sent
    // to login with the intended path preserved.
    if (to.meta.homePage) {
      return isLoggedIn
        ? undefined
        : { name: 'login', query: { to: to.path !== '/' ? to.path : undefined } }
    }

    // Fail-closed ACL check: every non-public page must have explicit
    // definePage({ meta: { action, subject } }) and the user must be able
    // to perform that action on that subject. No route name fallback.
    if (!canNavigate(to) && to.matched.length) {
      /* eslint-disable indent */
            return isLoggedIn
                ? { name: 'not-authorized' }
                : {
                    name: 'login',
                    query: {
                        ...to.query,
                        to: to.fullPath !== '/' ? to.path : undefined,
                    },
                }
            /* eslint-enable indent */
    }
  })
}