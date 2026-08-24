import { setupLayouts } from 'virtual:meta-layouts'
import { createRouter, createWebHistory } from 'vue-router/auto'
import { redirects, routes } from './additional-routes'
import { setupGuards } from './guards'

function recursiveLayouts(route) {
  if (route.children) {
    for (let i = 0; i < route.children.length; i++)
      route.children[i] = recursiveLayouts(route.children[i])
    
    return route
  }
  
  return setupLayouts([route])[0]
}

// 👉 Resolve the router base from the current URL so the app works under
// both `/build` and `/myapp` prefixes
const currentPath = window.location.pathname
const isBuildBase = currentPath.startsWith('/build/')
const routerBase = isBuildBase ? '/build/' : '/myapp/'

// 👉 When `SERVE_SAME_PAGES=false`, the `/build` base serves pages from `resources/js/pages-build`
// while `/myapp` keeps serving pages from `resources/js/pages`
const useBuildPages = window.serveSamePages === false && isBuildBase

const router = createRouter({
  history: createWebHistory(routerBase),
  scrollBehavior(to) {
    if (to.hash)
      return { el: to.hash, behavior: 'smooth', top: 60 }

    return { top: 0 }
  },
  extendRoutes: pages => [
    ...redirects,
    ...[
      ...(useBuildPages
        ? pages.map(route => {
          if (route.components?.build) {
            route.components.default = route.components.build
            delete route.components.build
          }

          return route
        })
        : pages),
      ...routes,
    ].map(route => recursiveLayouts(route)),
  ],
})

setupGuards(router)
export { router }
export default function (app) {
  app.use(router)
}
