import { useAuthStore } from '@/stores/auth'

const findDescription = (nodes, hrefAction) => {
  for (const node of nodes) {
    if (node.hrefAction === hrefAction && node.description)
      return node.description
    if (node.children?.length) {
      const found = findDescription(node.children, hrefAction)
      if (found)
        return found
    }
  }

  return null
}

/**
 * Description of a menu (by its route name / hrefAction) as maintained in the
 * Menus master. Powers the page header's (i) hover tooltip. Returns null when
 * the menu has no description or the user's tree doesn't include it.
 */
export const menuInfo = hrefAction => {
  const authStore = useAuthStore()

  return findDescription(authStore.menus, hrefAction)
}
