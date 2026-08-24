import { defineStore } from 'pinia'
import { ability } from '@/plugins/0.casl/ability'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    menus: [],
    loading: false,
    error: null,
  }),

  getters: {
    isAuthenticated: state => !!state.user,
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

        const { user, userAbilityRules, menus } = res

        // Rules + menus come from the backend (PermissionService).
        useCookie('userAbilityRules').value = userAbilityRules || []
        ability.update(userAbilityRules || [])

        useCookie('userData').value = user
        this.user = user
        this.menus = menus || []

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
        this.menus = res.menus || []

        return user
      }
      catch (err) {
        useCookie('userData').value = null
        useCookie('userAbilityRules').value = null
        ability.update([])
        this.user = null
        this.menus = []
        throw err
      }
    },

    async logout() {
      try {
        await $api('/auth/logout', { method: 'POST' })
      }
      catch {
        // Local cleanup happens regardless of backend response
      }

      useCookie('accessToken').value = null
      useCookie('userData').value = null
      useCookie('userAbilityRules').value = null
      ability.update([])
      this.user = null
      this.menus = []
      this.error = null
    },
  },
})