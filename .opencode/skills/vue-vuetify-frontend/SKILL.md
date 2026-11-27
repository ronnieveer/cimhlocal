---
name: vue-vuetify-frontend
description: Use when working on Vue 3 frontend components, Vuetify 3 UI, composables, Pinia stores, or page layouts in this project.
---

# Vue 3 + Vuetify Frontend Standards

## Project Context
- Vue 3.5.22 with Composition API (`<script setup>`)
- Vuetify 3.10.8 for UI components
- Vite 7.1.12 for bundling
- Pinia 3.0.3 for state management
- Vue Router 4.5.1
- No Tailwind CSS, no Inertia.js

## Component Architecture
- Use `<script setup>` syntax exclusively. No Options API.
- Components in `resources/js/components/`
- Pages in `resources/js/pages/`
- Composables in `resources/js/composables/`
- Pinia stores in `resources/js/stores/`

## Vuetify Usage
- Use Vuetify 3 components (VCard, VBtn, VTextField, VDataTable, etc.)
- Follow existing component patterns in the codebase.
- Use `density="compact"` for form inputs in toolbars.
- Use `v-model` for two-way binding.
- Use Vuetify's grid system (VRow, VCol) for layouts.

## Composition API Patterns
- Use `ref()` for reactive state.
- Use `computed()` for derived state.
- Use `watch()` for side effects.
- Use `onMounted`, `onBeforeUnmount` for lifecycle.
- Extract reusable logic into composables.

## Table Architecture (CimhTable)
- Use `useCimhTable` composable for table state.
- Components: `CimhTableHeader`, `CimhTableBody`, `CimhTableVirtualRows`
- Features: sorting, filtering, pagination, infinite scroll, column show/hide
- Header dropdown: ASC, DESC, HIDE, FIX options
- Applied filters shown as chips

## State Management
- Use Pinia for global state.
- Use composables for shared logic.
- Keep component state local when possible.

## Performance
- Use virtual scrolling for large lists.
- Lazy load components with `defineAsyncComponent`.
- Use `v-show` instead of `v-if` when toggling frequently.
- Avoid unnecessary re-renders.

## Accessibility
- Use semantic HTML.
- Add ARIA labels where needed.
- Ensure keyboard navigation.
- Test on multiple screen sizes.

## Responsive Design
- Use Vuetify's responsive utilities.
- Test on desktop, tablet, mobile.
- Use `flex-wrap` for toolbar layouts.