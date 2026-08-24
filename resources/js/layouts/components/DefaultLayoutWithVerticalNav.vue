<script setup>
import { useAuthStore } from '@/stores/auth'
import { buildNavigationItems } from '@/utils/navigation'
import verticalNavItems from '@/navigation/vertical'

// Components
import AppNavbar from '@/layouts/components/AppNavbar.vue'
import Footer from '@/layouts/components/Footer.vue'

// @layouts plugin
import { VerticalNavLayout } from '@layouts'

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
</script>

<template>
  <VerticalNavLayout
    :nav-items="navItems"
    :class="{ 'layout-navbar-hidden': !showNavbar }"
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
      <Footer />
    </template>

    <!-- 👉 Customizer -->
    <TheCustomizer />
  </VerticalNavLayout>
</template>
