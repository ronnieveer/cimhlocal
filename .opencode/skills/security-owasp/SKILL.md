---
name: security-owasp
description: Use when reviewing security, implementing authentication/authorization, handling file uploads, or protecting against vulnerabilities in this project.
---

# Security Standards (OWASP)

## Project Context
- Laravel 13 with built-in security features
- API routes with `can:` middleware
- CSRF protection enabled
- Rate limiting on sensitive endpoints

## Authentication
- Never trust frontend-sent `user_id`, `role_id`, or permission.
- Determine authenticated user server-side.
- Use Laravel Sanctum/session for auth.
- Enforce strong password policies.

## Authorization
- Enforce server-side. Frontend hiding is NOT authorization.
- Use Policies and Gates.
- Check permissions via `can:` middleware.
- Test authorization in feature tests.

## SQL Injection Prevention
- Use Eloquent/Query Builder.
- Never construct SQL from user input.
- Use parameterized queries.

## XSS Prevention
- Vue templates escape by default.
- Use `v-html` only with sanitized content.
- Sanitize user input before storage.

## CSRF Protection
- Enabled by default on web routes.
- Use CSRF tokens in forms.
- API routes use token auth.

## IDOR Prevention
- Verify ownership in controllers.
- Use policy authorization.
- Don't expose internal IDs in URLs when avoidable.

## File Upload Security
- Validate file type, MIME, extension, size.
- Don't trust client-provided MIME types.
- Store uploads outside web root when possible.
- Prevent execution of uploaded files.

## API Security
- Validate all incoming data.
- Rate limit endpoints.
- Use HTTPS in production.
- Don't expose `.env` values to client.

## Sensitive Data
- Never expose passwords, hashes, tokens, keys.
- Don't log sensitive information.
- Minimize data in API responses.

## Error Handling
- Show user-friendly messages.
- Log technical details server-side.
- Never expose stack traces or SQL errors.