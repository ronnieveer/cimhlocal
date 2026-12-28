import { deepMerge } from '@antfu/utils'
import { useI18n } from 'vue-i18n'
import { defineComponent, h } from 'vue'
import { createVuetify } from 'vuetify'
import { VAutocomplete } from 'vuetify/components/VAutocomplete'
import { VBtn } from 'vuetify/components/VBtn'
import { VCombobox } from 'vuetify/components/VCombobox'
import { VSelect } from 'vuetify/components/VSelect'
import { VVideo } from 'vuetify/components/VVideo'
import { createVueI18nAdapter } from 'vuetify/locale/adapters/vue-i18n'
import defaults from './defaults'
import { icons } from './icons'
import { staticPrimaryColor, staticPrimaryDarkenColor, themes } from './theme'
import { themeConfig } from '@themeConfig'
import { getI18n } from '@/plugins/i18n/index'
import { formatDropdownItems } from '@/utils/textCase'

const withTitleCasedDropdownItems = component => defineComponent({
  name: component.name,
  inheritAttrs: false,
  setup(_, { attrs, slots }) {
    return () => {
      const itemTitle = attrs.itemTitle ?? attrs['item-title']

      return h(component, {
        ...attrs,
        items: formatDropdownItems(attrs.items, typeof itemTitle === 'string' ? itemTitle : 'title'),
      }, slots)
    }
  },
})

// Styles
import { cookieRef } from '@/@layouts/stores/config'
import '@core-scss/template/libs/vuetify/index.scss'
import '@styles/vuetify-base.scss'

export default function (app) {
  const cookieThemeValues = {
    defaultTheme: resolveVuetifyTheme(themeConfig.app.theme),
    themes: {
      light: {
        colors: {
          'primary': cookieRef('lightThemePrimaryColor', staticPrimaryColor).value,
          'primary-darken-1': cookieRef('lightThemePrimaryDarkenColor', staticPrimaryDarkenColor).value,
        },
      },
      dark: {
        colors: {
          'primary': cookieRef('darkThemePrimaryColor', staticPrimaryColor).value,
          'primary-darken-1': cookieRef('darkThemePrimaryDarkenColor', staticPrimaryDarkenColor).value,
        },
      },
    },
  }

  const optionTheme = deepMerge({ themes }, cookieThemeValues)

  const vuetify = createVuetify({
    aliases: {
      IconBtn: VBtn,
    },
    components: {
      VVideo,
    },
    defaults,
    icons,

    // Preserve Vuetify 3 breakpoint thresholds to avoid layout shifts.
    display: {
      thresholds: {
        md: 960,
        lg: 1280,
        xl: 1920,
        xxl: 2560,
      },
    },
    theme: optionTheme,
    locale: {
      adapter: createVueI18nAdapter({ i18n: getI18n(), useI18n }),
    },
  })

  app.use(vuetify)

  app.component('VSelect', withTitleCasedDropdownItems(VSelect))
  app.component('VAutocomplete', withTitleCasedDropdownItems(VAutocomplete))
  app.component('VCombobox', withTitleCasedDropdownItems(VCombobox))
}
