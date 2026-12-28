import { config } from '@vue/test-utils'
import { vi } from 'vitest'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import 'vuetify/styles'

const vuetify = createVuetify({ components, directives })

config.global.plugins = [vuetify]
config.global.stubs = {
  teleport: true,
  transition: false,
  'transition-group': false,
  VOverlay: true,
  VDialog: { template: '<div v-if="modelValue" class="v-dialog-stub"><slot /></div>', props: ['modelValue'] },
  VMenu: { template: '<div class="v-menu-stub"><slot name="activator" :props="{}" /><slot /></div>' },
}

if (!globalThis.ResizeObserver) {
  globalThis.ResizeObserver = class {
    observe() {}
    unobserve() {}
    disconnect() {}
  }
}

if (!window.matchMedia) {
  window.matchMedia = () => ({ matches: false, media: '', onchange: null, addListener() {}, removeListener() {}, addEventListener() {}, removeEventListener() {}, dispatchEvent() { return false } })
}

globalThis.$api = globalThis.$api || vi.fn()
window.$api = globalThis.$api
