# Frontend Performance

## Data & network
- Use server-side filtering/sorting/pagination (`CimhTableList`); never download large datasets to the client.
- Avoid duplicate API requests; reuse in-flight promises where composable supports it.
- Use partial reloads / deferred props conceptually: fetch only what the view needs.
- Inspect request count, sizes and slow endpoints with Chrome DevTools Network panel.
- Avoid polling; prefer explicit refresh.

## Vue rendering
- Lazy-load heavy dialogs/modules and route pages (file-based routing already splits).
- Avoid excessive watchers and reactive state; prefer computed.
- Use stable keys in `v-for`.
- Avoid unnecessary DOM elements and deep nesting.
- Virtual scrolling only for genuinely large client-side lists (table already handles server-side).
- Clean up global listeners/observers on unmount.

## Assets
- Optimise images; use appropriate formats; lazy-load below-the-fold.
- Avoid loading unused icon libraries (iconify JSON subsets).
- Keep main bundle reasonable; Vuetify CSS is large (~3MB) — track and split if needed.

## Measurement
- Chrome DevTools: Performance tab, Lighthouse, Network, Console.
- Playwright for scripted flows + screenshots.
- `npm run build` to catch build-time regressions; check chunk sizes.
- Run `npm run lint` before committing.

## Known watch items
- `pages-build/` duplicates every page (source + bundle input).
- Detail pages (`patients/details`, `salary/emp-details`) fetch related collections; audit for N+1.
- Main CSS bundle size.