<script setup>
const route = useRoute()

// The /build base is the pristine template showcase - it must render the
// original template footer. Only /myapp uses the branded footer.
const isTemplatePreview = computed(() => route.path.startsWith('/build/'))

const developedBy = import.meta.env.VITE_DEVELOPED_BY || 'ZENEXT'

// Always the current year - evaluated at render time, never hardcoded.
const currentYear = new Date().getFullYear()

// All footer links are inert placeholders ('#') - no external destinations.
const footerLinks = [
  { label: 'License' },
  { label: 'More Themes' },
  { label: 'Documentation' },
  { label: 'Support' },
]

// 👉 Original template footer links (only rendered under /build)
const templateFooterLinks = [
  { label: 'License', href: 'https://themeforest.net/licenses/standard' },
  { label: 'More Themes', href: 'https://1.envato.market/pixinvent_portfolio' },
  { label: 'Documentation', href: 'https://demos.pixinvent.com/vuexy-vuejs-admin-template/documentation/guide/laravel-integration/folder-structure.html' },
  { label: 'Support', href: 'https://pixinvent.ticksy.com/' },
]
</script>

<template>
  <!-- 👉 Template preview (/build): original footer -->
  <div
    v-if="isTemplatePreview"
    class="h-100 d-flex align-center justify-md-space-between justify-center"
  >
    <span class="d-flex align-center text-medium-emphasis">
      &copy;
      {{ new Date().getFullYear() }}
      Made With
      <VIcon
        icon="tabler-heart-filled"
        color="error"
        size="1.25rem"
        class="mx-1"
      />
      By <a
        href="https://pixinvent.com"
        target="_blank"
        rel="noopener noreferrer"
        class="text-primary ms-1"
      >Pixinvent</a>
    </span>

    <span class="d-md-flex gap-x-4 text-primary d-none">
      <a
        v-for="link in templateFooterLinks"
        :key="link.label"
        :href="link.href"
        target="noopener noreferrer"
      >{{ link.label }}</a>
    </span>
  </div>

  <!-- 👉 App footer (/myapp): branded, env-driven -->
  <div
    v-else
    class="h-100 d-flex align-center justify-md-space-between justify-center"
  >
    <span class="d-flex align-center text-medium-emphasis">
      &copy;
      {{ currentYear }}
      Made With
      <VIcon
        icon="tabler-heart-filled"
        color="error"
        size="1.25rem"
        class="mx-1"
      />
      By <a
        href="#"
        class="text-primary ms-1"
      >{{ developedBy }}</a>
    </span>

    <span class="d-md-flex gap-x-4 text-primary d-none">
      <a
        v-for="link in footerLinks"
        :key="link.label"
        href="#"
      >{{ link.label }}</a>
    </span>
  </div>
</template>
