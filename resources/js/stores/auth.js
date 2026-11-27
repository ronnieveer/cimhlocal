import { defineStore } from 'pinia'
import { ability } from '@/plugins/0.casl/ability'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    menus: [],
    loading: false,
    error: null,
    activeCenterId: null,

    // Presentation preferences from the backend. wrapTableText is global;
    // tableRowDensity and formLayout are personal to the signed-in user.
    uiSettings: { wrapTableText: false, tableRowDensity: 'default', formLayout: 'default' },
  }),

  getters: {
    isAuthenticated: state => !!state.user,
    wrapTableText: state => !!state.uiSettings?.wrapTableText,
    tableRowDensity: state => {
      const value = state.uiSettings?.tableRowDensity

      return ['default', 'compact', 'comfortable'].includes(value) ? value : 'default'
    },
    formLayout: state => {
      const value = state.uiSettings?.formLayout

      return ['default', 'compact', 'medium'].includes(value) ? value : 'default'
    },
    centers: state => state.user?.centers ?? [],
    activeCenter: state => {
      const centers = state.user?.centers ?? []

      return centers.find(c => c.centerID === state.activeCenterId)
        ?? centers[0]
        ?? null
    },
  },

  actions: {
    async login(login, password, remember = false) {
      this.loading = true
      this.error = null

      try {
        const res = await $api('/auth/login', {
          method: 'POST',
          body: { login, password, remember },
        })

        const { user, userAbilityRules, menus, uiSettings } = res

        // Rules + menus come from the backend (PermissionService).
        useCookie('userAbilityRules').value = userAbilityRules || []
        ability.update(userAbilityRules || [])

        useCookie('userData').value = user
        this.user = user
        this.activeCenterId = user['active_center_id'] ?? null
        this.menus = menus || []
        this.applyUiSettings(uiSettings)

        return user
      }
      catch (err) {
        this.error = err
        throw err
      }
      finally {
        this.loading = false
      }
    },

    // Restore the session from the backend - the Laravel session is authoritative,
    // never a locally stored boolean or cookie alone.
    async fetchMe() {
      try {
        const res = await $api('/auth/me')
        const user = res.user

        const rules = res.userAbilityRules || []

        useCookie('userAbilityRules').value = rules
        ability.update(rules)

        useCookie('userData').value = user
        this.user = user
        this.activeCenterId = user['active_center_id'] ?? null
        this.menus = res.menus || []
        this.applyUiSettings(res.uiSettings)

        return user
      }
      catch (err) {
        useCookie('userData').value = null
        useCookie('userAbilityRules').value = null
        ability.update([])
        this.user = null
        this.activeCenterId = null
        this.menus = []
        this.uiSettings = { wrapTableText: false, tableRowDensity: 'default', formLayout: 'default' }
        throw err
      }
    },

    async impersonate(userId) {
      const res = await $api(`/auth/impersonate/${userId}`, { method: 'POST' })
      const { user, userAbilityRules, menus, uiSettings } = res

      useCookie('userAbilityRules').value = userAbilityRules || []
      ability.update(userAbilityRules || [])

      useCookie('userData').value = user
      this.user = user
      this.activeCenterId = user['active_center_id'] ?? null
      this.menus = menus || []
      this.applyUiSettings(uiSettings)

      return user
    },

    // Merge global presentation settings from the backend while keeping safe
    // defaults, so an older backend response never leaves an undefined state.
    applyUiSettings(settings) {
      this.uiSettings = {
        ...this.uiSettings,
        ...(settings || {}),
      }
    },

    // The customizer calls this; the server owns validation and persistence so
    // the choice follows the user across browsers and devices.
    async setTableRowDensity(value) {
      const res = await $api('/auth/ui-settings', {
        method: 'PUT',
        body: { tableRowDensity: value },
      })

      this.applyUiSettings(res.uiSettings)

      return this.tableRowDensity
    },

    // Personal form layout; saved through the same presentation-only endpoint
    // as row density so the choice follows the user across browsers/devices.
    async setFormLayout(value) {
      const res = await $api('/auth/ui-settings', {
        method: 'PUT',
        body: { formLayout: value },
      })

      this.applyUiSettings(res.uiSettings)

      return this.formLayout
    },

    async switchCenter(centerId) {
      const res = await $api(`/auth/center/${centerId}`, { method: 'POST' })

      this.activeCenterId = res['active_center_id']

      if (this.user) {
        this.user = { ...this.user, ['active_center_id']: res['active_center_id'] }
        useCookie('userData').value = this.user
      }

      return res
    },

    async logout() {
      // Clear local auth state FIRST so the UI updates instantly and the
      // router guard does not try to re-validate a stale session.
      useCookie('accessToken').value = null
      useCookie('userData').value = null
      useCookie('userAbilityRules').value = null
      ability.update([])
      this.user = null
      this.activeCenterId = null
      this.menus = []
      this.error = null
      this.uiSettings = { wrapTableText: false, tableRowDensity: 'default', formLayout: 'default' }

      // Fire the backend logout in the background (best-effort); do not block
      // the redirect on it.
      try {
        await $api('/auth/logout', { method: 'POST' })
      }
      catch (e) {
        // ignore - local state is already cleared
      }
    },
  },
})
