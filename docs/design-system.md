# Design System

## Principles
- Consistent spacing and typography.
- Soft borders rather than excessive shadows.
- Restrained use of colors (one primary accent).
- Clear primary and secondary buttons.
- Properly designed empty states (use `EmptyState`).
- Responsive layouts (mobile-first breakpoints).
- Accessible keyboard navigation.
- Consistent dialogs and notifications (VDialog + `useToast`; never `alert()`/`confirm()`).
- Light and dark themes.
- No unnecessary animations.

## Tokens
Source of truth: `resources/js/plugins/vuetify/theme.js` (light + dark) and `resources/styles/variables/_vuetify.scss`.

- Primary: `#7367F0` (primary-darken-1 `#675DD8`)
- Secondary: `#808390`
- Success: `#28C76F`, Info: `#00BAD1`, Warning: `#FF9F43`, Error: `#FF4C51`
- Background (light): `#F8F7FA`, Surface: `#fff`, on-surface: `#2F2B3D`
- Dark background: `#25293C`, Surface: `#2F3349`
- Grey scale: `grey-50`..`grey-900`.
- Spacing: Vuetify utility classes (`pa-*`, `ma-*`, `gap-*`) and `VRow`/`VCol`. Avoid arbitrary px.
- Typography: Vuetify text classes (`text-h4`, `text-body-2`, `text-medium-emphasis`, ...).

Rules:
- Do not hardcode colors/spacing in components; use theme tokens or utility classes.
- Prefer Vuetify components + existing mixins (`@core-scss`).
- Avoid introducing a second UI library.

## Components
- Reuse `CimhDataTable`, `IconBtn`, `PageTitle`, `EmptyState`/`LoadingState`/`ErrorState`, `ModulePlaceholder`, `useToast`.
- Use Vuetify components (`VCard`, `VBtn`, `VTextField`, `VSelect`, ...).
- Avoid duplicate component variants; extend existing ones.

## Forms
- Consistent field dimensions via `density="comfortable"` (or compact where appropriate).
- Inline validation and clear error messages.
- Responsive columns: `cols="12" md="6"` (2-col default; 4-col for dense masters).
- Loading/empty/error states for all data views.
- Unsaved-changes warning before closing dirty dialogs (see `agency.vue` pattern).

## Theming
- Light/dark via Vuetify theme; persisted in cookie.
- Primary colour customisable per user via customizer.
- Respect `prefers-reduced-motion`.