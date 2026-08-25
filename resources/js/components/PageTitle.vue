<script setup>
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

  // Strings or { title, to?, href? } - rendered left to right
  breadcrumbs: {
    type: Array,
    default: () => [],
  },

  // Bottom margin of the whole header block
  noMargin: {
    type: Boolean,
    default: false,
  },
})

// Standard page header - uniform across all pages:
//   Title (i)                          [action buttons]
//   Group >> Page
const items = computed(() =>
  props.breadcrumbs.map(crumb => typeof crumb === 'string' ? { title: crumb } : crumb))
</script>

<template>
  <div :class="props.noMargin ? '' : 'mb-6'">
    <div class="d-flex align-center flex-wrap gap-2 justify-space-between">
      <div class="d-flex align-center gap-2">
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
              class="text-medium-emphasis cursor-pointer"
            />
          </template>
          <span>{{ props.info }}</span>
        </VTooltip>
      </div>

      <slot name="actions" />
    </div>

    <VBreadcrumbs
      v-if="items.length"
      :items="items"
      class="text-body-2 ps-0 pt-1 pb-0"
    >
      <template #divider>
        <span class="mx-1">&gt;&gt;</span>
      </template>
    </VBreadcrumbs>
  </div>
</template>
