<script setup>
import { themeConfig } from '@themeConfig'
import NavBarI18n from '@core/components/I18n.vue'
import NavBarNotifications from '@/layouts/components/NavBarNotifications.vue'
import NavSearchBar from '@/layouts/components/NavSearchBar.vue'
import NavbarShortcuts from '@/layouts/components/NavbarShortcuts.vue'
import NavbarThemeSwitcher from '@/layouts/components/NavbarThemeSwitcher.vue'
import UserProfile from '@/layouts/components/UserProfile.vue'

defineProps({
  // Vertical layout passes the overlay-nav toggler so the mobile hamburger
  // works. When omitted (e.g. horizontal layout) the button is not rendered.
  toggleVerticalOverlayNavActive: {
    type: Function,
    required: false,
    default: undefined,
  },
})
</script>

<template>
  <div class="d-flex h-100 align-center w-100">
    <!-- 👉 Leading area (mobile nav toggle / layout-specific logo) -->
    <slot name="prepend">
      <IconBtn
        v-if="toggleVerticalOverlayNavActive"
        id="vertical-nav-toggle-btn"
        class="ms-n3 d-lg-none"
        @click="() => toggleVerticalOverlayNavActive(true)"
      >
        <VIcon
          size="26"
          icon="tabler-menu-2"
        />
      </IconBtn>
    </slot>

    <!-- 👉 Standard navbar content -->
    <slot>
      <NavSearchBar class="ms-lg-n3" />

      <VSpacer />

      <NavBarI18n
        v-if="themeConfig.app.i18n.enable && themeConfig.app.i18n.langConfig?.length"
        :languages="themeConfig.app.i18n.langConfig"
      />
      <NavbarThemeSwitcher />
      <NavbarShortcuts />
      <NavBarNotifications class="me-1" />
      <UserProfile />
    </slot>
  </div>
</template>
