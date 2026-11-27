# Frontend Architecture

## Stack
- Laravel 13 backend; API controllers under `app/Http/Controllers/Api`.
- Vue 3.5 with `<script setup>` and Composition API (plain JS in SFCs; TS only for new shared components/composables where justified).
- Vuetify 3.10 for UI components (NOT Tailwind).
- Vite 7 bundling; file-based routing via `unplugin-vue-router` (`resources/js/pages`).
- Pinia for shared state where genuinely needed.
- Vue Router (generated routes).
- CASL for permissions (`$can`).
- `CimhDataTable` + `useDataTable` + `useCimhTable` for list screens.
- `useToast` for notifications.

## Directory layout
```
resources/js/
  @core/          # template core (components, composables, utils, stores)
  @layouts/       # layout primitives (vertical/horizontal nav, theme)
  components/     # app reusable components (tables, dialogs, common/*)
  composables/    # app composables (useDataTable, useToast, useCimhTable, ...)
  layouts/        # page layouts (default, blank, ...)
  navigation/     # menu configuration
  pages/          # route-level SFCs (file-based routing)
  pages-build/    # build-variant twins (do not edit by hand)
  plugins/        # vuetify, i18n, router, pinia
  stores/         # Pinia stores (auth, ...)
  utils/          # pure helpers ($api, validators, menuInfo, ...)
  views/          # demo/view components
```

## Layers
1. Pages: route-level components (thin; compose feature + common components).
2. Layouts: application-level layouts.
3. UI components: generic reusable (`components/common/*`, `@core/components/*`, `PageTitle`, `IconBtn`).
4. Feature components: module-specific (e.g. salary forms).
5. Composables: reusable reactive logic (`useDataTable`, `useToast`).
6. Utilities: pure helpers (`utils/validators`, `utils/menuInfo`).
7. Types: shared TS interfaces (only where adopted).

## Page conventions
- Route-level pages live in `resources/js/pages`.
- Simple/medium CRUD uses `CimhDataTable` with add/edit dialogs (see `pages/masters/agency.vue`).
- Complex CRUD uses a dedicated page with list/form view modes (see `pages/salary/emp-details.vue`).
- API endpoints follow `/api/...` and use `can:` middleware.
- Every data view must handle loading, empty and error states.

## State management
- Prefer local `ref`/`reactive`.
- Use composables for reusable logic.
- Use Pinia only for cross-page shared state (auth, config).
- Do not duplicate API data into a global store.
- Do not introduce Pinia for every form/page.

## Performance
- Lazy route pages via file-based routing.
- Server-side filtering/sorting/pagination via `CimhTableList` (never download thousands of rows to Vue).
- Avoid unnecessary watchers; prefer computed values.
- Keep components focused; avoid giant files (> ~400 lines is a smell).
- See `docs/frontend-performance.md`.

## Common components
- `PageTitle` (title + optional icon/info/actions)
- `EmptyState`, `LoadingState`, `ErrorState` (`components/common/`)
- `ModulePlaceholder` (under-construction; composes `EmptyState`)
- `CimhDataTable` + `CimhTable*` (tables)
- `IconBtn`, `AppTextField`, `AppSelect`, ... (form elements)
- `ConfirmDialog`, `useToast`

## Adding a new module
See `docs/vue-component-guidelines.md` and the checklist in `.opencode` rules. Reuse existing components first.