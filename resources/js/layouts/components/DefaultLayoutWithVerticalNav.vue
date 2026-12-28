<script setup>
import { useAuthStore } from '@/stores/auth'
import { buildNavigationItems } from '@/utils/navigation'
import verticalNavItems from '@/navigation/vertical'

// Components
import AppNavbar from '@/layouts/components/AppNavbar.vue'
import Footer from '@/layouts/components/Footer.vue'

// @layouts plugin
import { VerticalNavLayout } from '@layouts'

defineOptions({
  inheritAttrs: false,
})

const authStore = useAuthStore()
const route = useRoute()

// /build (template twin pages) always shows the template's full navigation;
// /myapp uses the DB-driven ACL menu (PermissionService menu tree).
const navItems = computed(() => route.path.startsWith('/build/')
  ? verticalNavItems
  : buildNavigationItems(authStore.menus))

// The navbar is a separate component (AppNavbar) rendered dynamically per
// page: every default-layout page has it unless the page opts out via
// definePage({ meta: { navbar: false } }). When hidden, layout-navbar-hidden
// collapses the reserved header space entirely.
const showNavbar = computed(() => route.meta.navbar !== false)

// The footer (separate Footer.vue component) follows the same pattern:
// present on every default-layout page unless a page opts out via
// definePage({ meta: { footer: false } }).
const showFooter = computed(() => route.meta.footer !== false)
</script>

<template>
  <VerticalNavLayout
    :nav-items="navItems"
    v-bind="$attrs"
    :class="{
      'layout-navbar-hidden': !showNavbar,
      'layout-footer-hidden': !showFooter,
    }"
  >
    <!-- 👉 navbar -->
    <template #navbar="{ toggleVerticalOverlayNavActive }">
      <AppNavbar
        v-if="showNavbar"
        :toggle-vertical-overlay-nav-active="toggleVerticalOverlayNavActive"
      />
    </template>

    <!-- 👉 Pages -->
    <slot />

    <!-- 👉 Footer -->
    <template #footer>
      <Footer v-if="showFooter" />
    </template>

    <!-- 👉 Customizer -->
    <TheCustomizer />
  </VerticalNavLayout>
</template>
