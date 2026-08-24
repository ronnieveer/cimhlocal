const emailRouteComponent = () => import('@/pages/apps/email/index.vue')
import { useAuthStore } from '@/stores/auth'

// 👉 Redirects
export const redirects = [
  {
    // App root. Guests land on the login page (the application's entry point);
    // every authenticated user goes to the dashboard - regardless of which
    // menus their role grants. The dashboard route carries `homePage` meta,
    // so the guard admits any signed-in user without an ACL check.
    // NOTE: Authenticated users must NEVER be redirected to login here - the
    // guard bounces them back and that becomes an infinite redirect loop.
    path: '/',
    name: 'index',
    redirect: to => {
      const authStore = useAuthStore()

      if (authStore.isAuthenticated)
        return { name: 'dashboard' }

      return { name: 'login', query: to.query }
    },
  },
  {
    path: '/pages/user-profile',
    name: 'pages-user-profile',
    redirect: () => ({ name: 'pages-user-profile-tab', params: { tab: 'profile' } }),
  },
  {
    path: '/pages/account-settings',
    name: 'pages-account-settings',
    redirect: () => ({ name: 'pages-account-settings-tab', params: { tab: 'account' } }),
  },
]
export const routes = [
  // Email filter
  {
    path: '/apps/email/filter/:filter',
    name: 'apps-email-filter',
    component: emailRouteComponent,
    meta: {
      navActiveLink: 'apps-email',
      layoutWrapperClasses: 'layout-content-height-fixed',
    },
  },

  // Email label
  {
    path: '/apps/email/label/:label',
    name: 'apps-email-label',
    component: emailRouteComponent,
    meta: {
      // contentClass: 'email-application',
      navActiveLink: 'apps-email',
      layoutWrapperClasses: 'layout-content-height-fixed',
    },
  },
  {
    path: '/dashboards/logistics',
    name: 'dashboards-logistics',
    component: () => import('@/pages/apps/logistics/dashboard.vue'),
  },
  {
    path: '/dashboards/academy',
    name: 'dashboards-academy',
    component: () => import('@/pages/apps/academy/dashboard.vue'),
  },
  {
    path: '/apps/ecommerce/dashboard',
    name: 'apps-ecommerce-dashboard',
    component: () => import('@/pages/dashboards/ecommerce.vue'),
  },
]
