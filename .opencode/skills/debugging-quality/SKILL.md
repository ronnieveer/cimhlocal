---
name: debugging-quality
description: Use when debugging issues, reviewing code, refactoring, or performing quality checks in this project.
---

# Debugging and Code Quality Standards

## Project Context
- Laravel Pint for PHP formatting
- ESLint for JavaScript/Vue
- PHPStan/Larastan available
- Logs in `storage/logs/`

## Debugging Approach
1. Read the complete error message.
2. Identify the root cause.
3. Fix the root cause, not symptoms.
4. Re-run relevant tests.
5. Verify the fix.

## Laravel Debugging
- Check `storage/logs/laravel.log`.
- Use `dd()`, `dump()` for debugging (remove before commit).
- Use Laravel Telescope if installed.
- Check database queries with `DB::enableQueryLog()`.

## Frontend Debugging
- Check browser console for errors.
- Check Network tab for API failures.
- Use Vue DevTools for component state.
- Check Vite build output for compilation errors.

## Code Review Checklist
- Does it follow existing patterns?
- Is authorization enforced?
- Is validation present?
- Are there N+1 queries?
- Is error handling adequate?
- Are tests included?
- No secrets exposed?

## Refactoring Guidelines
- Don't refactor unrelated code.
- Keep changes focused.
- Maintain backward compatibility.
- Run tests after refactoring.

## Static Analysis
- Run Laravel Pint: `vendor/bin/pint`
- Run ESLint: `npm run lint`
- Run PHPStan if configured.
- Check for type errors.

## Performance
- Profile slow queries.
- Check for unnecessary re-renders.
- Use pagination for large datasets.
- Cache expensive operations.

## Code Quality
- Write readable, maintainable code.
- Add comments for complex business rules.
- Follow existing naming conventions.
- Keep functions small and focused.