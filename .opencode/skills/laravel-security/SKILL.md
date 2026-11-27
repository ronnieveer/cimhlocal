---
name: laravel-security
description: Use when implementing Laravel security features, policies, gates, middleware, or protecting endpoints.
---

# Laravel Security Standards

## Project Context
- Custom permission system (PermissionService + CanAction middleware + CASL)
- Session-based authentication with CSRF
- Active user status check
- Rate limiting on AI endpoints

## Authorization
- Use `can:action,subject` middleware on every protected route
- Permission subjects: form names (e.g., `masters-bank`, `acl-users`)
- Actions: `read`, `create`, `update`, `delete`, `export`, `import`
- Pipe-separated actions: `create|update`
- Server-side enforcement is mandatory

## Authentication
- Session-based with CSRF tokens
- `auth` middleware for protected routes
- `auth.active` middleware checks user status
- Remember-me via Sanctum/session duration

## Policies and Gates
- This project uses custom permission system, not Laravel Policies
- For new features, consider using Laravel Policies for standard authorization
- Gates can be used for simple authorization checks

## Middleware Security
- `DatabaseReachability`: Fast 503 on DB down
- `CanonicalizeWebUrl`: URL normalization
- `EnsureUserIsActive`: Deactivate session if status≠1
- `CanAction`: Permission check
- `EnsureIdempotency`: Replay protection

## Form Request Security
- Validate all input server-side
- Use Laravel validation rules
- Sanitize input before storage
- Use `required`, `string`, `max`, `regex` rules

## Eloquent Security
- Use `$fillable` to prevent mass assignment
- Use `select()` to limit exposed columns
- Never expose sensitive fields (passwords, tokens)
- Use eager loading to prevent N+1

## File Upload Security
- Validate file type, MIME, extension, size
- Don't trust client-provided MIME types
- Store uploads outside web root
- Prevent execution of uploaded files

## Secrets Management
- Store in `.env` (never committed)
- Use `config()` for access
- Never expose to frontend (only VITE_ prefixed vars)
- Rotate secrets regularly

## IDOR Prevention
- Verify ownership in controllers
- Use policy authorization
- Don't expose internal IDs when avoidable
- Check user permissions before data access