---
name: vue3-development
description: Use when developing Vue 3 components, composables, or working with the Composition API.
---

# Vue 3 Development Standards

## Project Context
- Vue 3.5.22 with Composition API (`<script setup>`)
- Vuetify 3.10.8 for UI
- Vite 7.1.12 for bundling
- No Options API usage

## Component Architecture
- Use `<script setup>` exclusively
- Components in `resources/js/components/`
- Pages in `resources/js/pages/`
- Composables in `resources/js/composables/`

## Composition API
- `ref()` for reactive state
- `computed()` for derived state
- `watch()` for side effects
- `onMounted`, `onBeforeUnmount` for lifecycle
- Extract reusable logic into composables

## Props and Emits
- Define props with `defineProps()`
- Define emits with `defineEmits()`
- Use TypeScript-style prop definitions
- Validate prop types

## Reactivity
- Use `ref()` for primitives
- Use `reactive()` for objects
- Use `computed()` for derived values
- Avoid mutating props directly

## Performance
- Use `v-show` instead of `v-if` for frequent toggles
- Use `defineAsyncComponent` for lazy loading
- Virtual scrolling for large lists
- Avoid unnecessary re-renders

## Component Communication
- Props down, events up
- Use provide/inject for deep nesting
- Use Pinia for global state

## Vuetify Integration
- Use Vuetify 3 components
- Follow existing component patterns
- Use `density="compact"` for form inputs
- Use Vuetify grid system (VRow, VCol)