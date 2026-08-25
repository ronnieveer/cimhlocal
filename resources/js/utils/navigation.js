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
        item.to = node.hrefAction
        item.action = 'read'
        item.subject = node.hrefAction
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
      sections.push({
        title: node.menuName,
        icon: node.iconClass ? { icon: node.iconClass } : undefined,
        to: node.hrefAction,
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
