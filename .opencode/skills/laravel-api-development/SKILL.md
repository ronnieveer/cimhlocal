---
name: laravel-api-development
description: Use when building or modifying API endpoints, RESTful routes, API resources, or API authentication.
---

# Laravel API Development Standards

## Project Context
- RESTful API in `app/Http/Controllers/Api/`
- Routes in `routes/api.php` (web middleware for session/CSRF)
- JSON responses with consistent structure

## API Design
- Use RESTful conventions (GET, POST, PUT, DELETE)
- Return consistent JSON: `['data' => ..., 'meta' => ...]`
- Use HTTP status codes correctly (200, 201, 400, 401, 403, 404, 409, 422, 500)
- Version APIs when breaking changes needed

## Authentication
- Session-based with CSRF token
- `auth` + `auth.active` middleware
- Bearer token support for external access

## Authorization
- `can:action,subject` middleware on every protected route
- Server-side enforcement
- Frontend `$can()` for UI visibility only

## Validation
- Form Requests for complex validation
- Inline validation for simple cases
- Return 422 with error details

## Pagination
- Use `CimhTableList` for table endpoints
- Cursor-based pagination for large datasets
- Include total count in meta

## Rate Limiting
- `throttle:` middleware on sensitive endpoints
- Different limits for different endpoint types

## Error Handling
- User-friendly messages
- Consistent error format
- Log technical details server-side
- Never expose stack traces

## API Resources
- Use Eloquent API Resources for complex transformations
- Minimize data returned
- Include only necessary fields