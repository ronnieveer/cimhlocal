---
name: vue-inertia-development
description: Use when working with Inertia.js in Laravel + Vue applications. Note: This project does NOT use Inertia.js - it uses Vue 3 + Vuetify directly.
---

# Vue + Inertia.js Development Standards

## Important Note
This project does NOT use Inertia.js. It uses Vue 3 + Vuetify 3 directly with Vite. This skill is provided for reference if Inertia is adopted in the future.

## Inertia.js Overview
Inertia.js allows building single-page apps using server-side routing and controllers. It bridges Laravel backend with Vue frontend without building a separate API.

## Key Concepts
- **Pages**: Vue components rendered by Laravel controllers
- **Layouts**: Shared layout components
- **Shared Data**: Data shared across all pages via middleware
- **Forms**: Inertia form handling with validation errors
- **Navigation**: Client-side navigation with partial reloads
- **Preserve State**: Maintain component state during navigation
- **Deferred Props**: Load props asynchronously

## Inertia + Laravel Pattern
```php
// Controller
return Inertia::render('Users/Index', [
    'users' => User::paginate()
]);
```

```vue
<!-- Page Component -->
<template>
  <div>{{ users.data }}</div>
</template>

<script setup>
defineProps({ users: Object })
</script>
```

## Form Handling
```vue
<script setup>
import { useForm } from '@inertiajs/vue3'

const form = useForm({
    name: '',
    email: ''
})

const submit = () => {
    form.post('/users')
}
</script>
```

## Validation Errors
- Errors are automatically passed as props
- Access via `form.errors` or page props
- Display inline in form fields

## Partial Reloads
- Use `only` prop to reload specific data
- Use `preserveState` and `preserveScroll`
- Use `router.reload()` for manual refresh

## When to Consider Inertia
- New projects starting fresh
- When SPA experience is needed without separate API
- When team prefers server-side routing

## When NOT to Use Inertia (This Project)
- Existing API-based architecture
- Need for mobile app consumption
- Microservices architecture
- When frontend and backend are deployed separately