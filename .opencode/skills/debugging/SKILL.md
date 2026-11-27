---
name: debugging
description: Use when debugging errors, investigating issues, or troubleshooting application problems.
---

# Debugging Standards

## Approach
1. Read the complete error message
2. Identify the root cause
3. Fix the root cause, not symptoms
4. Re-run relevant tests
5. Verify the fix

## Laravel Debugging
- Check `storage/logs/laravel.log`
- Use `dd()`, `dump()` (remove before commit)
- Use Laravel Telescope if installed
- Check database queries with `DB::enableQueryLog()`
- Use `php artisan tinker` for quick checks

## Frontend Debugging
- Check browser console for errors
- Check Network tab for API failures
- Use Vue DevTools for component state
- Check Vite build output
- Use `console.log()` (remove before commit)

## Common Issues
- 401/403: Authentication/authorization
- 404: Route not found
- 422: Validation failure
- 500: Server error (check logs)
- 503: Database unreachable
- CORS errors: Check middleware
- CSRF mismatch: Check token

## Database Debugging
- Check query logs
- Use `EXPLAIN` for slow queries
- Verify indexes
- Check foreign key constraints

## Tools
- Laravel Boost: `read-log-entries`, `last-error`, `database-query`
- Chrome DevTools: Console, Network, Performance
- Playwright: Browser automation, screenshots

## Best Practices
- Reproduce the issue first
- Check recent changes
- Test in isolation
- Document the fix
- Add regression test