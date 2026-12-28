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
import { routeForLegacyAction } from '@/utils/menuRoutes'

/**
 * Legacy hrefAction values are WinForms names such as `bankmasterform`.
 * Resolve them to this app's route name before asking the router; anything
 * that still has no route is kept visible but disabled rather than becoming
 * a dead link.
 */
const resolveMenuRoute = action => {
  const routeName = routeForLegacyAction(action) || action

  if (typeof routeName !== 'string' || !router.hasRoute(routeName))
    return null

  try {
    router.resolve({ name: routeName })

    return routeName
  } catch {
    return null
  }
}

const permissionSubject = node => {
  const formChild = (node.children || []).find(child => !child.menuName && child.formName)
  const legacySubject = formChild?.formName || node.hrefAction

  return routeForLegacyAction(legacySubject) || legacySubject
}

const walk = nodes => nodes
  .filter(node => node.menuName)
  .map(node => {
    const item = { title: node.menuName }

    if (node.iconClass)
      item.icon = { icon: node.iconClass }

    // A group node's children are sub-menu nodes (they carry menuName);
    // a leaf node's children are form entries (no menuName). Groups take
    // precedence over hrefAction - the legacy group action is not a link.
    const childMenus = (node.children || []).filter(child => child.menuName)

    if (childMenus.length) {
      item.children = walk(childMenus)
    }
    else if (node.hrefAction) {
      if (/^https?:\/\//.test(node.hrefAction)) {
        item.href = node.hrefAction
      }
      else if (node.hrefAction.startsWith('/')) {
        item.to = { path: node.hrefAction }
        item.action = 'read'
        item.subject = permissionSubject(node)
      }
      else {
        item.subject = permissionSubject(node)
        item.action = 'read'

        const routeName = resolveMenuRoute(node.hrefAction)

        if (routeName)
          item.to = routeName
        else
          item.disable = true
      }
    }

    return item
  })

/**
 * Vertical nav: top-level groups become section titles followed by their
 * items. A menu with active child menus is always a group, even when the
 * legacy record also carries an hrefAction pointing at its first form.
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

    const hasChildMenus = (node.children || []).some(child => child.menuName)

    if (hasChildMenus) {
      sections.push(...walk([node]))

      continue
    }

    if (node.hrefAction) {
      const routeName = resolveMenuRoute(node.hrefAction)
      const isExternal = /^https?:\/\//.test(node.hrefAction)
      const isPath = node.hrefAction.startsWith('/')

      sections.push({
        title: node.menuName,
        icon: node.iconClass ? { icon: node.iconClass } : undefined,
        to: isPath ? node.hrefAction : isExternal ? undefined : routeName || undefined,
        href: isExternal ? node.hrefAction : undefined,
        disable: !isExternal && !isPath && !routeName,
        action: 'read',
        subject: permissionSubject(node),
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
