<script setup>
import { useAuthStore } from '@/stores/auth'
import { buildHorizontalNavigationItems } from '@/utils/navigation'
import staticNavItems from '@/navigation/horizontal'
import { themeConfig } from '@themeConfig'

// Components
import AppNavbar from '@/layouts/components/AppNavbar.vue'
import Footer from '@/layouts/components/Footer.vue'
import { HorizontalNavLayout } from '@layouts'
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'

defineOptions({
  inheritAttrs: false,
})

const authStore = useAuthStore()
const route = useRoute()

// Same DB-driven ACL menus as the vertical layout (PermissionService tree,
// flattened for the menu bar: groups become dropdowns, no section headings).
// /build (template twin pages) keeps the template's static navigation.
// NOTE: the vertical format's `{ heading }` sections are not understood by
// HorizontalNav - hence the dedicated builder.
const navItems = computed(() => route.path.startsWith('/build/')
  ? staticNavItems
  : buildHorizontalNavigationItems(authStore.menus))

// Navbar is rendered dynamically per page (see DefaultLayoutWithVerticalNav)
const showNavbar = computed(() => route.meta.navbar !== false)

// Footer follows the same dynamic pattern (opt out via meta: { footer: false })
const showFooter = computed(() => route.meta.footer !== false)
</script>

<template>
  <HorizontalNavLayout
    :nav-items="navItems"
    v-bind="$attrs"
    :class="{
      'layout-navbar-hidden horizontal-nav-hidden': !showNavbar,
      'layout-footer-hidden': !showFooter,
    }"
  >
    <!-- 👉 navbar -->
    <template #navbar>
      <AppNavbar v-if="showNavbar">
        <template #prepend>
          <RouterLink
            to="/"
            class="app-logo d-flex align-center gap-x-3"
          >
            <VNodeRenderer :nodes="themeConfig.app.logo" />

            <h1 class="app-title font-weight-bold leading-normal text-xl text-capitalize">
              {{ themeConfig.app.title }}
            </h1>
          </RouterLink>
        </template>
      </AppNavbar>
    </template>

    <!-- 👉 Pages -->
    <slot />

    <!-- 👉 Footer -->
    <template #footer>
      <Footer v-if="showFooter" />
    </template>

    <!-- 👉 Customizer -->
    <TheCustomizer />
  </HorizontalNavLayout>
</template>
