# Development Workflow

## Getting Started

### Prerequisites
- PHP 8.4+
- Node.js 18+
- MySQL
- Composer
- npm

### Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

### Development Server
```bash
composer run dev
# Runs: php artisan serve, queue:listen, pail, npm run dev concurrently
```

## Daily Workflow

1. Pull latest changes
2. Create feature branch: `git checkout -b feature/description`
3. Make changes
4. Run tests: `php artisan test`
5. Run linters: `vendor/bin/pint --dirty --format agent` and `npm run lint`
6. Commit changes
7. Create pull request
8. Code review
9. Merge to main

## Testing Workflow

### Before Committing
1. Run affected tests: `php artisan test --filter=TestName`
2. Run all tests: `php artisan test`
3. Run linters: `vendor/bin/pint --dirty --format agent` and `npm run lint`
4. Verify build: `npm run build`

### Test Commands
```bash
# Run all tests
php artisan test

# Run specific test
php artisan test --filter=BankMasterTest

# Run with coverage
php artisan test --coverage

# Run frontend lint
npm run lint

# Run PHP formatting
vendor/bin/pint --dirty --format agent
```

## Code Review Process

### Before PR
1. Self-review the diff
2. Run all tests
3. Run linters
4. Update documentation if needed

### During Review
1. Check architecture compliance
2. Verify security controls
3. Check performance implications
4. Verify test coverage
5. Check for breaking changes

## Deployment Process

### Pre-Deployment
1. Run full test suite
2. Run security audit: `composer audit` and `npm audit`
3. Build frontend: `npm run build`
4. Review migration changes

### Deployment
1. Pull latest code
2. Run `composer install --no-dev`
3. Run `php artisan migrate --force`
4. Run `php artisan config:cache`
5. Run `php artisan route:cache`
6. Run `php artisan view:cache`
7. Restart queue workers
8. Verify health check

### Post-Deployment
1. Monitor error logs
2. Check application health
3. Verify critical functionality
4. Monitor performance metrics

## Troubleshooting

### Common Issues
- **500 errors**: Check `storage/logs/laravel.log`
- **Frontend not updating**: Run `npm run build`
- **Database errors**: Check connection in `.env`
- **Permission denied**: Check file permissions
- **CSRF mismatch**: Clear cookies, check token

### Debug Tools
- Laravel Boost: `read-log-entries`, `last-error`, `database-query`
- Chrome DevTools: Console, Network
- Playwright: Browser automation
- Vue DevTools: Component state

## MCP Server Usage

### Laravel Boost
- Use `search-docs` before API changes
- Use `database-query` for read-only DB inspection
- Use `browser-logs` for frontend debugging
- Use `last-error` for error investigation

### Context7
- Search official documentation
- Verify API usage
- Check version compatibility

### Playwright
- E2E test automation
- Visual regression testing
- Form submission testing

### Chrome DevTools
- Console error inspection
- Network request analysis
- Performance profiling