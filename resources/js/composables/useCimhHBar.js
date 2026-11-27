// ============================================================================
// FILE    : useCimhHBar.js
// PURPOSE : Installs the mirrored horizontal scrollbar on every CIMH native
//           table, pinned directly below the sticky header. A native scrollbar
//           cannot be repositioned, so the table's own bottom one is replaced
//           by a synced track while the header reserves the track's height.
// ORIGIN  : App source (shared behaviour, installed once from main.js like
//           useDatePickerOnFocus, because the tables are declared in pages).
// VERSION : 1.0.0
// CREATED : 2026-11-09
// UPDATED : 2026-11-09
// ============================================================================

// Matches --v-table-header-height / the sticky th height in _cimh-table.scss.
const HEADER_HEIGHT = 40

// Keeps the pressed look briefly after the last scroll event so a dragged
// thumb stays highlighted even though browsers do not emit pointer events for
// native scrollbar interaction.
const ACTIVE_FADE_MS = 500

let installed = false
const states = new Map()

const clearActiveTimer = state => {
  if (state.activeTimer) {
    clearTimeout(state.activeTimer)
    state.activeTimer = null
  }
}

const stopActive = state => {
  clearActiveTimer(state)
  state.bar.classList.remove('cimh-hbar--active')
  window.removeEventListener('pointerup', state.stopActive)
  window.removeEventListener('pointercancel', state.stopActive)
}

const startActive = state => {
  clearActiveTimer(state)
  state.bar.classList.add('cimh-hbar--active')
  window.addEventListener('pointerup', state.stopActive)
  window.addEventListener('pointercancel', state.stopActive)
}

const teardown = state => {
  state.ro?.disconnect()
  state.wrap.removeEventListener('scroll', state.onWrapScroll)
  state.bar.removeEventListener('scroll', state.onBarScroll)
  state.bar.removeEventListener('pointerdown', state.startActive)
  stopActive(state)
  state.host.classList.remove('cimh-hbar-host--bar-active')
  if (state.addedHostClass)
    state.host.classList.remove('cimh-hbar-host')
  state.bar.remove()
  states.delete(state.wrap)
}

const prune = () => {
  for (const state of [...states.values()]) {
    if (!state.wrap.isConnected)
      teardown(state)
  }
}

/**
 * Installs one MutationObserver that enhances every `.cimh-table-wrap` present
 * now or added later (route changes, list/form toggles), so pages keep their
 * plain table markup and the behaviour stays consistent across all tables.
 *
 * @returns {() => void} removes the observer and every injected track
 */
export function useCimhHBar () {
  if (installed)
    return () => {}

  installed = true

  const enhance = wrap => {
    if (states.has(wrap) || !wrap.isConnected)
      return

    const table = wrap.querySelector('table.cimh-table')
    if (!table)
      return

    // Only tables rendered through the shared header get the sticky spacer
    // band that reserves the track height (the hand-written form grid does
    // not, and must keep its plain layout).
    if (!table.querySelector('thead tr.cimh-hbar-spacer'))
      return

    const host = wrap.parentElement
    if (!host || typeof ResizeObserver === 'undefined')
      return

    const bar = document.createElement('div')

    bar.className = 'cimh-hbar cimh-hbar--hidden'
    bar.setAttribute('aria-hidden', 'true')

    const spacer = document.createElement('div')

    spacer.className = 'cimh-hbar__spacer'
    bar.appendChild(spacer)

    // The track is absolutely positioned against the wrap's parent, so that
    // parent must establish a containing block. Add the class only when it is
    // still static, so an intentionally positioned parent keeps its own layout.
    const addedHostClass = getComputedStyle(host).position === 'static'

    if (addedHostClass)
      host.classList.add('cimh-hbar-host')

    host.insertBefore(bar, wrap)

    const state = {
      wrap,
      host,
      table,
      bar,
      spacer,
      addedHostClass,
      syncing: false,
      activeTimer: null,
      ro: null,
    }

    state.stopActive = () => stopActive(state)
    state.startActive = () => startActive(state)

    const getTable = () => {
      const current = wrap.querySelector('table.cimh-table')
      if (!current || current === state.table)
        return current

      state.table = current
      state.ro.disconnect()
      state.ro.observe(wrap)
      state.ro.observe(host)
      state.ro.observe(current)

      return current
    }

    const headerHeight = () => {
      const header = state.table?.querySelector('thead tr')
      const height = header?.getBoundingClientRect().height

      return height > 0 ? height : HEADER_HEIGHT
    }

    const position = () => {
      bar.style.insetBlockStart = `${wrap.offsetTop + headerHeight()}px`
      bar.style.insetInlineStart = `${wrap.offsetLeft}px`
      bar.style.inlineSize = `${wrap.clientWidth}px`
    }

    const measure = () => {
      const current = getTable()
      if (!current)
        return

      const hasBar = current.scrollWidth > wrap.clientWidth + 1

      bar.classList.toggle('cimh-hbar--hidden', !hasBar)
      host.classList.toggle('cimh-hbar-host--bar-active', hasBar)

      if (hasBar) {
        // The track's spacer mirrors the wrap's real scroll width so the
        // thumb size and travel match the table exactly.
        spacer.style.inlineSize = `${wrap.scrollWidth}px`
        position()
      }
    }

    const onBarScroll = () => {
      if (state.syncing)
        return

      state.syncing = true
      wrap.scrollLeft = bar.scrollLeft
      requestAnimationFrame(() => {
        state.syncing = false
      })

      startActive(state)
      state.activeTimer = setTimeout(state.stopActive, ACTIVE_FADE_MS)
    }

    const onWrapScroll = () => {
      if (state.syncing)
        return

      state.syncing = true
      bar.scrollLeft = wrap.scrollLeft
      requestAnimationFrame(() => {
        state.syncing = false
      })
    }

    state.onBarScroll = onBarScroll
    state.onWrapScroll = onWrapScroll

    bar.addEventListener('scroll', onBarScroll)
    bar.addEventListener('pointerdown', state.startActive)
    wrap.addEventListener('scroll', onWrapScroll)

    state.ro = new ResizeObserver(measure)
    state.ro.observe(wrap)
    state.ro.observe(host)
    state.ro.observe(table)

    states.set(wrap, state)
    measure()
  }

  const enhanceWithin = node => {
    if (node.matches?.('.cimh-table-wrap'))
      enhance(node)
    else
      node.querySelectorAll?.('.cimh-table-wrap').forEach(enhance)
  }

  const observer = new MutationObserver(mutations => {
    for (const mutation of mutations) {
      for (const node of mutation.addedNodes) {
        if (node.nodeType !== 1)
          continue

        // Virtual row churn and table re-renders never add a wrap, so skip
        // everything that landed inside a table.
        if (node.closest?.('table'))
          continue

        enhanceWithin(node)
      }
    }

    prune()
  })

  observer.observe(document.body, { childList: true, subtree: true })

  document.querySelectorAll('.cimh-table-wrap').forEach(enhance)

  return () => {
    observer.disconnect()
    for (const state of [...states.values()])
      teardown(state)
    installed = false
  }
}
