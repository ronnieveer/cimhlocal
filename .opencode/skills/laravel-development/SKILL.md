---
name: laravel-development
description: Use when developing Laravel features, creating controllers, routes, middleware, events, jobs, or working with Laravel conventions.
---

# Laravel Development Standards

## Project Context
- Laravel 13.25, PHP 8.4
- API controllers in `app/Http/Controllers/Api/`
- Routes in `routes/api.php` (web middleware for session/CSRF)
- Custom middleware: DatabaseReachability, CanonicalizeWebUrl, EnsureUserIsActive, CanAction, EnsureIdempotency

## Routing
- Use RESTful conventions: `index`, `show`, `store`, `update`, `destroy`
- Declare literal segments before `{param}` routes to avoid capture
- Apply `can:` middleware for authorization
- Use `throttle:` for rate limiting
- Group routes by module with shared middleware

## Controllers
- Keep controllers thin — delegate to services
- Use Form Requests for complex validation
- Return consistent JSON: `['data' => ..., 'meta' => ...]`
- Stamp audit fields from authenticated user
- Log actions via `ActivityLogger`

## Middleware
- `can:action,subject` for authorization
- `auth` + `auth.active` for authentication
- `idempotency` for replay protection
- `throttle:` for rate limiting

## Events and Listeners
- Use events for decoupled side effects
- Queue listeners for heavy operations
- Use `ShouldQueue` interface

## Jobs and Queues
- Use `QUEUE_CONNECTION=database`
- Implement `ShouldQueue` interface
- Set retry limits and timeout
- Handle failures gracefully
- Use `dispatch()` or `dispatchSync()`

## File Storage
- Use `Storage` facade
- Private disk for sensitive files
- Validate uploads (type, size, MIME)
- Store outside web root when possible

## Notifications
- Use Laravel notifications
- Queue notification delivery
- Support multiple channels (mail, database, SMS)

## Error Handling
- Use try/catch for expected errors
- Log unexpected errors
- Return user-friendly messages
- Never expose stack traces in production