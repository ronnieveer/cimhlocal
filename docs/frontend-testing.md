# Frontend Testing

## Tooling
- Playwright for browser workflows (`@playwright/test`).
- Chrome DevTools for console/network/performance inspection.
- `npm run lint` (ESLint) and `npm run build` (Vite) as baseline gates.

## What to test
- Forms: validation, submit, error, success, dirty-close warning.
- Tables: search (debounced), sort, pagination, filters, empty/loading/error states, row actions, bulk actions.
- Dialogs: open/close, focus, keyboard (Esc), persistence.
- Navigation: sidebar, breadcrumbs, permissions (hidden vs disabled vs rejected).
- Responsive: 360 / 768 / 1024 / 1440 px.
- Auth flows and permission boundaries.

## Workflow
1. Open page; inspect layout.
2. Check console errors.
3. Check network requests.
4. Test interactions.
5. Test empty/loading/error states.
6. Test mobile responsiveness.
7. Capture screenshots for visual comparison.

## Rules
- Do not disable tests to make a change pass.
- Fix regressions introduced by a change.
- Test changed behaviour and its important failure modes; avoid tests beyond them.