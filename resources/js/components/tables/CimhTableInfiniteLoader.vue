<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'

// CimhTableInfiniteLoader - sentinel that triggers the next server-mode chunk.
//
// Primary trigger: scroll progress through the given scroll container. When the
// user has scrolled `triggerFraction` (default 0.65) of the currently loaded
// window, the next chunk is requested so data arrives well before the bottom is
// reached (spec). Uses IntersectionObserver + a visibility check as a fallback
// so short tables that fully fit in the viewport keep auto-loading without
// requiring the user to scroll.
const props = defineProps({
  loading: { type: Boolean, default: false },
  hasMore: { type: Boolean, default: false },
  error: { type: [Object, String], default: null },
  failedText: { type: String, default: "Couldn't load more rows." },
  rootMargin: { type: String, default: '400px 0px' },
  scrollContainer: { type: Object, default: null },
  triggerFraction: { type: Number, default: 0.65 },
})

const emit = defineEmits(['loadMore'])

const sentinel = ref(null)
let observer = null
let resizeObserver = null
let checkQueued = false

const requestChunk = () => {
  // While a terminal error strip is up, scroll/auto triggers are suppressed;
  // only the strip's own Retry button may dismiss it and start the next chunk.
  if (props.loading || props.error || !props.hasMore)
    return

  emit('loadMore')
}

// Scroll-fraction trigger: load once the user has scrolled through
// `triggerFraction` of the currently loaded window (one chunk at a time; the
// `loading` guard plus loadMore() dedup prevent overlapping requests).
const checkFraction = () => {
  const wrap = props.scrollContainer

  if (!wrap || props.loading || !props.hasMore)
    return

  const scrollable = wrap.scrollHeight - wrap.clientHeight

  if (scrollable <= 0)
    return

  if (wrap.scrollTop / scrollable >= props.triggerFraction)
    requestChunk()
}

const observe = () => {
  const el = sentinel.value

  if (!el)
    return

  observer?.observe(el)
}

// Manual fallback: fires when the sentinel is already inside the viewport (e.g.
// the table is short enough to fully fit on screen, or a chunk just finished
// loading and the sentinel is still visible).
const checkVisibility = () => {
  if (checkQueued)
    return

  checkQueued = true

  nextTick(() => {
    checkQueued = false

    const el = sentinel.value
    const rect = el?.getBoundingClientRect() ?? { top: Infinity }

    if (rect.top <= window.innerHeight + 400 && !props.loading && props.hasMore)
      requestChunk()
  })
}

const attachScroll = () => {
  const wrap = props.scrollContainer

  if (!wrap)
    return

  wrap.addEventListener('scroll', checkFraction, { passive: true })

  resizeObserver = new ResizeObserver(checkFraction)
  resizeObserver.observe(wrap)
}

const detachScroll = () => {
  props.scrollContainer?.removeEventListener('scroll', checkFraction)

  resizeObserver?.disconnect()
  resizeObserver = null
}

onMounted(() => {
  observer = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (entry.isIntersecting)
        requestChunk()
    }
  }, { rootMargin: props.rootMargin })

  observe()
  checkVisibility()
  attachScroll()
})

watch(sentinel, () => {
  observe()
  checkVisibility()
})

watch(() => props.scrollContainer, () => {
  detachScroll()
  attachScroll()
  checkFraction()
})

watch(() => props.loading, () => {
  if (!props.loading) {
    checkVisibility()
    checkFraction()
  }
})

watch(() => props.hasMore, () => {
  if (props.hasMore)
    checkFraction()
})

onBeforeUnmount(() => {
  observer?.disconnect()
  observer = null
  detachScroll()
})
</script>

<template>
  <div
    ref="sentinel"
    class="cimh-table__infinite"
  >
    <VProgressCircular
      v-if="loading"
      indeterminate
      color="primary"
      size="20"
      class="cimh-table__infinite-skeleton"
    />
    <div
      v-else-if="error"
      class="cimh-table__state"
    >
      <VIcon
        icon="tabler-alert-triangle"
        size="20"
      />
      <span>{{ failedText }}</span>
      <VBtn
        size="small"
        variant="tonal"
        @click="emit('loadMore')"
      >
        Retry
      </VBtn>
    </div>
  </div>
</template>