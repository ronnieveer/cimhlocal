// ============================================================================
// FILE    : useDatePickerOnFocus.js
// PURPOSE : Opens the native calendar when a date input is focused, so the whole
//           field behaves like the other controls instead of only the small
//           calendar glyph (which the app hides - see styles.scss).
// ORIGIN  : App source (shared behaviour, not tied to one component).
// VERSION : 1.0.0
// CREATED : (template)
// UPDATED : (template)
// ============================================================================

/**
 * Installs one delegated focusin listener that opens the native date picker for
 * any focused <input type="date">, wherever it sits in the app.
 *
 * Delegation is deliberate: date fields are declared both through the shared
 * AppTextField wrapper and through bare Vuetify VTextField in several pages, so
 * wiring the behaviour into one component would leave the others without it.
 *
 * showPicker() requires transient user activation, which a genuine focus event
 * carries, and it throws when a picker is already open. Both refusals are
 * caught: not opening the calendar is harmless, breaking the focus itself is not.
 *
 * @param {EventTarget} [target] element to listen on, defaults to window
 * @returns {() => void} removes the listener again
 */
export function useDatePickerOnFocus (target = window) {
  const openPicker = event => {
    const input = event.target

    if (!input || input.tagName !== 'INPUT' || input.type !== 'date') return
    if (typeof input.showPicker !== 'function') return

    try {
      input.showPicker()
    }
    catch {
      // No user activation, or a picker is already showing - nothing to do.
    }
  }

  target.addEventListener('focusin', openPicker)

  return () => target.removeEventListener('focusin', openPicker)
}
