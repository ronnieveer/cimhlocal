<script setup>
import { computed, watch, reactive, onMounted, onBeforeUnmount } from 'vue'
import { useAuthStore } from '@/stores/auth'

// CimhTableVirtualRows - windowed rendering for server-mode scroll tables.
//
// Renders ONLY the rows that intersect the current viewport (plus an overscan
// buffer) inside the existing "cimh-table" <table>, with transparent spacer
// <tr>s keeping the table height identical to the full result set. This keeps
// the DOM bounded to a few dozen rows no matter how many chunks are loaded, so
// fast scrolling never has to mount thousands of Vuetify row components.
//
// The neighbouring CimhTableEarlier component owns the evicted "dropped prefix"
// spacer; this component receives that count via `prefixRows` and aligns its
// scroll math below it (plan/CIMHHighPerform.pdf §52/§53).
//
// When `virtual` is false the component is a plain passthrough that renders the
// full `rows` list (used by local mode and offset page mode).
//
// Windowing assumes a fixed 40px row height. The global "wrap long cell text"
// preference lets rows grow to multiple lines, which invalidates that
// assumption, so windowing is switched off while wrapping is enabled.
const props = defineProps({
  rows: { type: Array, required: true },
  virtual: { type: Boolean, default: false },
  prefixRows: { type: Number, default: 0 },
  rowHeight: { type: Number, default: 40 },
  overscan: { type: Number, default: 12 },
  container: { type: Object, default: null },
  colspan: { type: Number, required: true },
  rowKey: { type: String, default: 'id' },
})

const authStore = useAuthStore()

const isVirtual = computed(() => props.virtual && !authStore.wrapTableText)

const clamp = (value, min, max) => Math.min(max, Math.max(min, value))

// Scroll geometry, updated on scroll/resize/layout change. `offset` = how many
// pixels the viewport top has scrolled INTO the table element.
const viewport = reactive({ offset: 0, height: window.innerHeight })

let scrollEl = null
let resizeObserver = null
let rafId = 0

const resolveScrollParent = () => {
  let node = props.container

  while (node && node !== document.documentElement) {
    const overflowY = getComputedStyle(node).overflowY

    if ((overflowY === 'auto' || overflowY === 'scroll' || overflowY === 'overlay')
      && node.scrollHeight > node.clientHeight + 1)
      return node

    node = node.parentElement
  }

  return null // window scrolls
}

const measure = () => {
  rafId = 0

  const base = props.container

  if (!base) {
    viewport.offset = 0
    viewport.height = window.innerHeight

    return
  }

  const tableEl = base.querySelector('table.cimh-table') || base.querySelector('table')

  if (!tableEl)
    return

  const visibleTop = scrollEl ? scrollEl.getBoundingClientRect().top : 0
  const tableTop = tableEl.getBoundingClientRect().top

  viewport.offset = visibleTop - tableTop
  viewport.height = scrollEl ? scrollEl.clientHeight : window.innerHeight
}

const scheduleMeasure = () => {
  if (rafId)
    return

  rafId = requestAnimationFrame(() => {
    rafId = 0
    measure()
  })
}

onMounted(() => {
  scrollEl = resolveScrollParent()

  if (scrollEl) {
    resizeObserver = new ResizeObserver(scheduleMeasure)
    resizeObserver.observe(scrollEl)
  }
  else {
    window.addEventListener('resize', scheduleMeasure)
  }

  ;(scrollEl || window).addEventListener('scroll', scheduleMeasure, { passive: true })

  measure()
})

onBeforeUnmount(() => {
  resizeObserver?.disconnect()
  resizeObserver = null

  window.removeEventListener('resize', scheduleMeasure)

  if (scrollEl)
    scrollEl.removeEventListener('scroll', scheduleMeasure)
  else
    window.removeEventListener('scroll', scheduleMeasure)

  if (rafId)
    cancelAnimationFrame(rafId)
})

watch(() => [props.rows.length, props.prefixRows, isVirtual.value], scheduleMeasure)

const rowHeight = computed(() => Math.max(1, props.rowHeight))
const dataRows = computed(() => props.rows.length)
const prefixCount = computed(() => Math.max(0, props.prefixRows))

// Pixels the viewport top has scrolled past the first data row (the prefix
// spacer owned by CimhTableEarlier sits above it).
const offsetForRows = computed(() => viewport.offset - prefixCount.value * rowHeight.value)

const startGlobal = computed(() => clamp(
  Math.floor(offsetForRows.value / rowHeight.value) - props.overscan,
  0,
  dataRows.value,
))

const endGlobal = computed(() => clamp(
  Math.ceil((offsetForRows.value + viewport.height) / rowHeight.value) + props.overscan,
  0,
  dataRows.value,
))

const localStart = computed(() => isVirtual.value
  ? clamp(startGlobal.value, 0, dataRows.value)
  : 0)

const localEnd = computed(() => isVirtual.value
  ? clamp(endGlobal.value, 0, dataRows.value)
  : dataRows.value)

const visibleRows = computed(() => isVirtual.value
  ? props.rows.slice(localStart.value, localEnd.value)
  : props.rows)

const keyedRows = computed(() => visibleRows.value.map((row, i) => ({
  row,
  key: row[props.rowKey] ?? `${localStart.value}-${i}`,
})))

const topSpacer = computed(() => localStart.value * rowHeight.value)
const bottomSpacer = computed(() => (dataRows.value - localEnd.value) * rowHeight.value)
</script>

<template>
  <!-- Top spacer: rows scrolled past but above the current window -->
  <tr
    v-if="isVirtual && topSpacer"
    class="cimh-table__virtual-space"
    aria-hidden="true"
  >
    <td
      :colspan="colspan"
      :style="{ height: `${topSpacer}px` }"
    />
  </tr>

  <template
    v-for="{ row, key } in keyedRows"
    :key="key"
  >
    <slot :row="row" />
  </template>

  <!-- Bottom spacer: remaining rows below the current window -->
  <tr
    v-if="isVirtual && bottomSpacer"
    class="cimh-table__virtual-space"
    aria-hidden="true"
  >
    <td
      :colspan="colspan"
      :style="{ height: `${bottomSpacer}px` }"
    />
  </tr>
</template>