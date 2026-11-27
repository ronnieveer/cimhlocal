---
name: performance-optimization
description: Use when optimizing performance, profiling queries, or improving application speed.
---

# Performance Optimization Standards

## Laravel Performance
- Eager load relationships (prevent N+1)
- Use `select()` to limit columns
- Use database aggregation
- Cache expensive operations
- Use queue for heavy tasks
- Optimize Eloquent queries

## Database Performance
- Add indexes on queried columns
- Use composite indexes
- Avoid `SELECT *`
- Use pagination for large datasets
- Use `CimhTableList` for tables
- Profile slow queries with EXPLAIN

## Caching
- Cache frequently accessed data
- Use cache tags for invalidation
- Cache configuration and routes
- Use database cache store (current setup)

## Queue Performance
- Use queue for heavy operations
- Set appropriate retry limits
- Monitor queue workers
- Use batch processing for large datasets

## Frontend Performance
- Lazy load components
- Virtual scrolling for large lists
- Code splitting by route
- Optimize bundle size
- Use `v-show` for frequent toggles
- Debounce search inputs

## Asset Optimization
- Minify CSS/JS
- Compress images
- Use CDN for static assets
- Enable gzip/brotli compression

## Monitoring
- Use Laravel Telescope (if installed)
- Monitor slow queries
- Track response times
- Monitor memory usage
- Set up alerts for anomalies