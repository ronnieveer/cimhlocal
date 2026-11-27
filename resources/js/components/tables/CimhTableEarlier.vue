<script setup>
import { computed } from 'vue'

// CimhTableEarlier - top spacer + sentinel for scroll-back re-fetching.
//
// The bounded in-memory window (plan/CIMHHighPerform.pdf §52) evicts the oldest
// chunks while the user scrolls far forward. This component renders a <tbody>
// spacer row whose height preserves the rendered scroll position, and hosts an
// infinite-loader sentinel: as the spacer enters the viewport it asks the page
// to `loadEarlier()`, transparently re-fetching the evicted chunks from Laravel
// (§53). Renders nothing while there is no dropped prefix.
const props = defineProps({
  loading: { type: Boolean, default: false },
  hasEarlier: { type: Boolean, default: false },
  error: { type: [Object, String], default: null },
  prefixCount: { type: Number, default: 0 },
  colspan: { type: Number, required: true },
  rowHeight: { type: Number, default: 40 },
  rootMargin: { type: String, default: '400px 0px' },
})

const emit = defineEmits(['loadEarlier'])

const spacerHeight = computed(() => Math.max(0, props.prefixCount) * props.rowHeight)
</script>

<template>
  <tbody
    v-if="hasEarlier"
    class="cimh-table__earlier"
  >
    <tr>
      <td
        :colspan="colspan"
        :style="{ height: `${spacerHeight}px` }"
      >
        <CimhTableInfiniteLoader
          :loading="loading"
          :has-more="hasEarlier"
          :error="error"
          failed-text="Couldn't load earlier rows."
          :root-margin="rootMargin"
          @load-more="emit('loadEarlier')"
        />
      </td>
    </tr>
  </tbody>
</template>