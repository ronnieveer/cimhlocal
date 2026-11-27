---
name: vue-testing
description: Use when writing Vue component tests, composable tests, or frontend testing.
---

# Vue Testing Standards

## Project Context
- Vue 3.5 + Vuetify 3.10
- Vite 7 for build
- No Vitest configured yet

## Component Testing
- Test component rendering
- Test props and emits
- Test user interactions
- Test loading/error states
- Test responsive behavior

## Composable Testing
- Test reactive state changes
- Test computed properties
- Test side effects
- Test cleanup on unmount

## Form Testing
- Test validation rules
- Test submission flow
- Test error display
- Test loading states

## Tools
- Vitest (recommended for Vue 3)
- Vue Test Utils
- Playwright for E2E
- Testing Library for accessibility

## Best Practices
- Test behavior, not implementation
- Use data-testid for selectors
- Mock API calls
- Test accessibility
- Keep tests fast and focused