<script setup>
import { themeConfig } from '@themeConfig'

const props = defineProps({
  title: {
    type: String,
    required: true,
  },

  // Optional hover text: shows an (i) icon next to the title whose tooltip
  // carries the page description
  info: {
    type: String,
    default: '',
  },

  // Bottom margin of the whole header block
  noMargin: {
    type: Boolean,
    default: false,
  },

  // Optional icon rendered before the title
  icon: {
    type: String,
    default: '',
  },
})

// Browser tab title follows the on-page header, matching the auth pages:
// "Page Header | App Name" (e.g. "Dashboard | Chaitanya")
watchEffect(() => {
  document.title = `${props.title} | ${themeConfig.app.title}`
})
</script>

<template>
  <div :class="props.noMargin ? '' : 'mb-6'">
    <div class="d-flex align-center flex-wrap gap-2 justify-space-between">
      <div class="d-flex align-center gap-2">
        <VIcon
          v-if="props.icon"
          :icon="props.icon"
          size="28"
          class="text-primary"
        />

        <h4 class="text-h4">
          {{ props.title }}
        </h4>

        <VTooltip
          v-if="props.info"
          location="bottom start"
          max-width="320"
          open-delay="150"
        >
          <template #activator="{ props: activatorProps }">
            <VIcon
              v-bind="activatorProps"
              icon="tabler-info-circle"
              size="20"
              class="text-medium-emphasis cursor-pointer align-self-end mb-1"
            />
          </template>
          <span>{{ props.info }}</span>
        </VTooltip>
      </div>

      <slot name="actions" />
    </div>
  </div>
</template>
