# Vue Component Guidelines

## General
- Use `<script setup>` for all components (Composition API). Match the existing plain-JS convention unless a component genuinely benefits from TS.
- Order inside `<script setup>`: imports → props → emits → state → computed → methods → lifecycle/watchers.
- Prefer Composition API; avoid Options API for new code.
- Keep components focused and small (aim < ~300 lines; > 500 is a refactor candidate).
- Use TypeScript interfaces for important data structures in new shared components/composables.
- Avoid `any` unless unavoidable.
- Prefer computed over watchers.
- Use stable keys in loops (`:key="row.id"`).
- Avoid direct DOM manipulation unless necessary.
- Reuse existing components and composables.
- Keep business logic out of templates.

## Props & emits
- Define props with `defineProps({ ... })` and defaults via the object form.
- Use `defineEmits` for events; prefer named events over generic `update`.
- Avoid prop drilling beyond 2-3 levels; use provide/inject or a composable.

## State
- Prefer local `ref`/`reactive`.
- Derive with `computed`; avoid duplicating derived state.
- Avoid deep watchers; watch specific sources.
- Clean up side effects in `onUnmounted` (timers, observers, manual listeners).

## Forms
- Use `$api` + local reactive model + backend Form Requests.
- Validate server-side always; mirror key rules client-side for UX.
- Disable submit while saving; show loading state.
- Warn on unsaved changes when closing dialogs.

## Tables
- Use `CimhDataTable` + `useDataTable`; never filter thousands of rows in Vue.
- Keep column definitions declarative; reuse filter config shape.

## Accessibility
- Semantic HTML; proper labels for inputs.
- Keyboard navigation and focus management for dialogs.
- ARIA attributes for dynamic regions (`role="status"`, `aria-live`).
- Sufficient contrast; respect reduced motion.

## Performance
- Lazy-load heavy dialogs/modules.
- Use `v-once`/`v-memo` only where measured.
- Avoid unnecessary re-renders; keep props stable.

## Naming
- PascalCase components; kebab-case file names? Project uses PascalCase file names (`PageTitle.vue`). Follow existing.
- Composables: `useXxx`. Stores: `useXxxStore`.