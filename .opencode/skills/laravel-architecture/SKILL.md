---
name: laravel-architecture
description: Use when working on Laravel backend architecture, controllers, models, services, form requests, middleware, policies, or Eloquent relationships in this project.
---

# Laravel Architecture Standards

## Project Context
- Laravel 13.25, PHP 8.4
- API controllers in `app/Http/Controllers/Api/`
- Services in `app/Services/`
- Models in `app/Models/`
- Form Requests in `app/Http/Requests/`

## Controllers
- Keep controllers thin. Delegate business logic to services.
- Use Form Requests for validation, not inline validation in controllers.
- Return JSON responses with consistent structure: `['data' => ..., 'meta' => ...]`
- Use `CimhTableList::make()` for high-performance table endpoints.
- Never trust frontend-sent `user_id`, `role_id`, or permission values.

## Models
- Follow naming: `PascalCase` (e.g., `BankMaster`, `EmpBankDetail`).
- Include audit fields: `createdUser`, `createdDateTime`, `modifiedUser`, `modifiedDateTime`.
- Use status constants: `STATUS_ACTIVE`, `STATUS_INACTIVE`, `STATUS_DELETED`.
- Include `version` field for optimistic concurrency on editable records.
- Define relationships explicitly: `belongsTo`, `hasMany`, `hasOne`.
- Use eager loading to prevent N+1 queries.

## Services
- Put business logic in `app/Services/`.
- `CimhTableList`: Reusable high-performance table query service.
- `ActivityLogger`: Audit trail logging.
- `OptimisticRecordUpdater`: Optimistic concurrency handling.
- Keep services focused and single-purpose.

## Form Requests
- All validation goes in Form Request classes.
- Include authorization logic in `authorize()` method.
- Use Laravel validation rules and custom rules.
- Mirror validation on frontend for UX, but backend is authoritative.

## Middleware
- Route protection via `can:` middleware (e.g., `can:read,masters-bank`).
- Rate limiting on sensitive endpoints.
- CSRF protection on web routes.

## Policies and Gates
- Define in `app/Policies/` and register in `AuthServiceProvider`.
- Use `$can()` in Vue templates for UI visibility.
- Always enforce server-side.

## Database
- Use Eloquent/Query Builder, never raw SQL from user input.
- Use transactions for multi-step operations.
- Apply filters via closures in `CimhTableList` config.
- Use `select()` to limit columns returned.

## Performance
- Eager load relationships.
- Use pagination for large datasets.
- Use `CimhTableList` for table endpoints (handles local/server mode automatically).
- Check for N+1 queries.