# Quality Gates

## Backend Quality Gates

### Code Formatting
```bash
vendor/bin/pint --dirty --format agent
```

### Static Analysis
```bash
# PHPStan (if configured)
vendor/bin/phpstan analyse
```

### Tests
```bash
php artisan test
```

### Security Audit
```bash
composer audit
```

## Frontend Quality Gates

### Linting
```bash
npm run lint
```

### Build
```bash
npm run build
```

### Dependency Audit
```bash
npm audit
```

## Pre-Commit Checklist
1. Run `vendor/bin/pint --dirty --format agent`
2. Run `npm run lint`
3. Run `php artisan test`
4. Run `composer audit`
5. Run `npm audit`
6. Verify no secrets in committed files
7. Review diff for unintended changes

## Test Strategy

### Backend
- Unit tests for services and utilities
- Feature tests for HTTP endpoints
- Database integration tests
- Authentication and authorization tests
- Validation tests
- API response format tests

### Frontend
- Component tests (Vitest recommended)
- Composable tests
- Form validation tests
- UI interaction tests

### E2E
- Playwright for browser automation
- Login/logout flows
- CRUD operations
- Table sorting/filtering/pagination

### Security
- Authentication bypass tests
- Authorization/IDOR tests
- SQL injection prevention checks
- XSS prevention checks
- CSRF checks
- File upload validation
- Rate limiting tests
- Sensitive data exposure checks

## Coverage Targets
- Critical business logic: 80%+
- Authentication/authorization: 100%
- API endpoints: 90%+
- Utility functions: 90%+