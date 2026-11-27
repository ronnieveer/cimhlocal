<script setup>
import NavBarNotifications from '@/layouts/components/NavBarNotifications.vue'
import NavSearchBar from '@/layouts/components/NavSearchBar.vue'
import NavbarShortcuts from '@/layouts/components/NavbarShortcuts.vue'
import CenterSwitcher from '@/layouts/components/CenterSwitcher.vue'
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

// When the layout injects leading content (e.g. the app logo in the
// horizontal navbar) the search bar must keep a positive gap instead of the
// negative margin used to tuck it against the hamburger button.
const slots = useSlots()
const hasPrepend = computed(() => !!slots.prepend)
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
      <NavSearchBar :class="hasPrepend ? 'ms-2 ms-lg-3' : 'ms-lg-n3'" />

      <VSpacer />

      <!-- 👉 Active center switcher (centered in the menubar) -->
      <CenterSwitcher class="mx-auto" />

      <VSpacer />

      <NavbarThemeSwitcher />
      <NavbarShortcuts />
      <NavBarNotifications class="me-1" />
      <UserProfile />
    </slot>
  </div>
</template>
