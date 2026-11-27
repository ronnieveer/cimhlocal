// ============================================================================
// FILE    : useUserFilterOptions.js
// PURPOSE : Shared, cached options for the "User" (last editor) column filter
//           used by every master table's centralized DataTable.
//           The request is made at most once per session, so adding the filter
//           to all tables costs a single /users call.
// ============================================================================

import { $api } from '@/utils/api'

let cachedOptions = null

export const useUserFilterOptions = () => {
  if (!cachedOptions) {
    cachedOptions = ref([])

    $api('/users')
      .then(({ users }) => {
        cachedOptions.value = (users || [])
          .map(user => ({
            title: user.user_name || user.name || user.email,
            value: user.id,
          }))
          .sort((a, b) => String(a.title).toLowerCase().localeCompare(String(b.title).toLowerCase()))
      })
      .catch(() => {
        cachedOptions.value = []
      })
  }

  return cachedOptions
}
