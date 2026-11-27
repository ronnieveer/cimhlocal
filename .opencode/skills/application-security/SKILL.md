---
name: application-security
description: Use when reviewing security, implementing authentication/authorization, or protecting against OWASP vulnerabilities.
---

# Application Security Standards (OWASP)

## OWASP Top 10

### 1. Broken Access Control
- Enforce authorization server-side on every endpoint
- Use `can:` middleware on all protected routes
- Never trust frontend-sent user_id, role_id, or permissions
- Test authorization with feature tests

### 2. Cryptographic Failures
- Never store passwords in plaintext
- Use Laravel's hashing (bcrypt/argon2)
- Encrypt sensitive data at rest
- Use HTTPS in production
- Never store secrets in frontend code

### 3. Injection
- Use Eloquent/Query Builder (parameterized queries)
- Never construct SQL from user input
- Validate and sanitize all input
- Use Laravel validation rules

### 4. Insecure Design
- Follow secure-by-design principles
- Implement defense in depth
- Use rate limiting on sensitive endpoints
- Implement proper error handling

### 5. Security Misconfiguration
- Disable debug mode in production
- Remove default credentials
- Keep dependencies updated
- Configure proper CORS headers

### 6. Vulnerable Components
- Run `composer audit` regularly
- Run `npm audit` regularly
- Keep dependencies updated
- Monitor security advisories

### 7. Authentication Failures
- Enforce strong password policies
- Implement account lockout
- Use multi-factor authentication where possible
- Secure session management

### 8. Software and Data Integrity
- Verify dependency integrity
- Use lock files (composer.lock, package-lock.json)
- Implement CI/CD security checks

### 9. Security Logging
- Log authentication events
- Log authorization failures
- Log sensitive operations
- Never log sensitive data (passwords, tokens, PII)

### 10. SSRF
- Validate and sanitize URLs
- Restrict outbound requests
- Use allowlists for external services

## Project-Specific Security
- Session + CSRF + active-user authentication
- Custom permission system (PermissionService + CanAction middleware + CASL)
- Rate limiting on AI endpoints (extend to all sensitive endpoints)
- File upload validation (type, size, MIME)
- Idempotency protection for sensitive operations
- Audit logging for all CRUD operations