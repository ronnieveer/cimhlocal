import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'

export function mountWithPlugins(component, options = {}) {
  const pinia = options.pinia || createPinia()

  setActivePinia(pinia)

  const vuetify = createVuetify({ components, directives })
  
  return {
    pinia,
    wrapper: mount(component, {
      global: {
        plugins: [pinia, vuetify, ...(options.plugins || [])],
        stubs: {
          teleport: true,
          transition: false,
          'transition-group': false,
          ...(options.stubs || {}),
        },
        mocks: options.mocks || {},
      },
      ...options.mountOptions,
    }),
  }
}
