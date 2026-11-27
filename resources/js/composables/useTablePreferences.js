// ============================================================================
// FILE    : useTablePreferences.js
// PURPOSE : Per-table, per-user display preferences for the centralized CIMH
//           DataTable (columns, pinned columns and page size). Row density is
//           intentionally NOT here: it is a per-user application setting that
//           applies to every table. Stored in localStorage, scoped by table id
//           + user id, so one table can never overwrite another's settings.
// ORIGIN  : App source (shared behaviour for every master table).
// ============================================================================

import { useAuthStore } from '@/stores/auth'

const STORAGE_PREFIX = 'cimh:table:'

export const useTablePreferences = (tableId, defaults = {}, options = {}) => {
  const authStore = useAuthStore()
  const enabled = options.enabled !== false

  const userId = computed(() => {
    const id = authStore.user?.id ?? authStore.user?.userID

    return id === undefined || id === null ? 'guest' : String(id)
  })

  const storageKey = computed(() => `${STORAGE_PREFIX}${tableId}:${userId.value}`)

  const defaultColumns = () => ({
    hiddenColumns: [...(defaults.hiddenColumns ?? [])],
    fixedColumns: [...(defaults.fixedColumns ?? [])],
  })

  // Unknown/corrupt entries fall back to the page's own defaults instead of
  // breaking the table.
  const normalize = raw => ({
    ...defaultColumns(),
    ...(Array.isArray(raw?.hiddenColumns) ? { hiddenColumns: raw.hiddenColumns } : {}),
    ...(Array.isArray(raw?.fixedColumns) ? { fixedColumns: raw.fixedColumns } : {}),
    itemsPerPage: Number(raw?.itemsPerPage) || Number(defaults.itemsPerPage) || 10,
  })

  const load = () => {
    if (!enabled)
      return normalize(null)

    try {
      return normalize(JSON.parse(localStorage.getItem(storageKey.value) ?? 'null'))
    }
    catch {
      return normalize(null)
    }
  }

  const state = ref(load())

  // Signing out/in swaps the storage scope; reload so one user never inherits
  // another user's column/layout choices.
  watch(storageKey, () => {
    state.value = load()
  })

  const persist = () => {
    if (!enabled)
      return

    try {
      localStorage.setItem(storageKey.value, JSON.stringify(state.value))
    }
    catch {
      // Storage can be unavailable (private mode/quota) - preferences are a
      // convenience, so the table keeps working without them.
    }
  }

  const patch = changes => {
    state.value = { ...state.value, ...changes }
    persist()
  }

  const reset = () => {
    state.value = normalize(null)
    persist()
  }

  // Column choices can be restored without discarding the user's page size.
  const resetColumns = () => patch(defaultColumns())

  return { state, storageKey, enabled, patch, reset, resetColumns }
}
