---
name: frontend-ui-architecture
description: Use when building UI components, designing layouts, or working on frontend architecture and accessibility.
---

# Frontend UI Architecture Standards

## Project Context
- Vue 3.5 + Vuetify 3.10
- No Tailwind CSS
- Responsive design required

## Component Design
- Reusable components in `resources/js/components/`
- Page components in `resources/js/pages/`
- Props for configuration, events for communication
- Slots for content projection

## Design System
- Use Vuetify 3 components consistently
- Follow existing component patterns
- Use `density="compact"` for toolbars
- Consistent spacing and typography

## Responsive Layouts
- Use Vuetify grid system (VRow, VCol)
- Use `flex-wrap` for toolbar layouts
- Test on desktop, tablet, mobile
- Use breakpoint utilities

## Accessibility
- Semantic HTML elements
- ARIA labels where needed
- Keyboard navigation support
- Color contrast compliance
- Screen reader compatibility

## Form UX
- Inline validation feedback
- Clear error messages
- Loading states during submission
- Disabled state during processing
- Success/error toast notifications

## Loading and Error States
- Skeleton loaders for data fetching
- Empty state messages
- Error state with retry button
- Loading spinners for actions

## Component Maintainability
- Single responsibility principle
- Extract reusable logic to composables
- Document complex components
- Keep components small and focused