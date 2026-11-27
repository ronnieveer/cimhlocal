/**
 * Converts the backend menu tree (PermissionService) into the nav item
 * formats consumed by @layouts VerticalNav / HorizontalNav.
 *
 * Backend node:
 *   { menuID, menuName, parentMenuID, iconClass, hrefAction, indexNo,
 *     children: [ submenu nodes | form entries { formID, formName, menuID } ] }
 *
 * Nav item:
 *   group   -> { title, icon?, children: [...] }            (no action/subject,
 *              so visibility = any child visible)
 *   leaf    -> { title, icon?, to: routeName,
 *                action: 'read', subject: routeName }        (gated by $can)
 */

import { router } from '@/plugins/1.router'

/**
 * Route-name hrefAction whose route carries mandatory params that the menu
 * cannot supply (e.g. "apps-ecommerce-order-details-id" for
 * /apps/ecommerce/order/details/:id) cannot become a RouterLink `to`:
 * vue-router throws "Missing required param ..." while rendering the nav,
 * which aborts the whole page render and leaves a blank screen behind it.
 */
const canResolveMenuAction = action => {
  if (typeof action !== 'string' || !router.hasRoute(action))
    return false

  try {
    router.resolve({ name: action })

    return true
  } catch {
    return false
  }
}


const walk = nodes => nodes
  .filter(node => node.menuName)
  .map(node => {
    const item = { title: node.menuName }

    if (node.iconClass)
      item.icon = { icon: node.iconClass }

    // A group node's children are sub-menu nodes (they carry menuName);
    // a leaf node's children are form entries (no menuName).
    const childMenus = (node.children || []).filter(child => child.menuName)

    if (childMenus.length) {
      item.children = walk(childMenus)
    }
    else if (node.hrefAction) {
      if (/^https?:\/\//.test(node.hrefAction)) {
        // External link (seed hrefAction = full URL)
        item.href = node.hrefAction
      }
      else if (node.hrefAction.startsWith('/')) {
        // Router path link (seed hrefAction = '/path' for pages without a route name)
        item.to = { path: node.hrefAction }
        item.action = 'read'
        item.subject = node.hrefAction
      }
      else {
        // Keep the ACL subject so gating/active-state logic is unaffected, but
        // only emit a link when the route can be resolved without params.
        item.subject = node.hrefAction
        item.action = 'read'

        if (canResolveMenuAction(node.hrefAction)) {
          item.to = node.hrefAction
        }
        else {
          item.disable = true
        }
      }
    }

    return item
  })

/**
 * Vertical nav: top-level groups become section titles followed by their
 * items.
 */
export const buildNavigationItems = menus => {
  const sections = []
  for (const node of menus) {
    if (!node.menuName)
      continue

    // Section heading is opt-in per menu (headingName from the Menus master) -
    // when empty the items render without a title above them.
    if (node.headingName)
      sections.push({ heading: node.headingName })

    if (node.hrefAction) {
      // Same param-route safety as walk(): an unresolvable top-level
      // route-name link would crash the render - keep it inert instead.
      const resolvable = /^https?:\/\//.test(node.hrefAction)
        || node.hrefAction.startsWith('/')
        || canResolveMenuAction(node.hrefAction)

      sections.push({
        title: node.menuName,
        icon: node.iconClass ? { icon: node.iconClass } : undefined,
        to: resolvable ? node.hrefAction : undefined,
        action: 'read',
        subject: node.hrefAction,
      })
    }
    else {
      sections.push(...walk([node]))
    }
  }

  return sections
}

/**
 * Horizontal nav variant: the menu bar has no section headings - every
 * top-level DB group becomes a single dropdown, every top-level leaf a link.
 * Consumed by @layouts HorizontalNav (links + popper groups only).
 */
export const buildHorizontalNavigationItems = menus =>
  walk(menus.filter(node => node.menuName))
