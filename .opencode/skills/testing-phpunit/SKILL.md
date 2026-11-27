---
name: testing-phpunit
description: Use when writing or running tests, creating test cases, or verifying functionality in this Laravel project.
---

# Testing Standards (PHPUnit)

## Project Context
- PHPUnit 12.0
- Feature tests in `tests/Feature/`
- Unit tests in `tests/Unit/`
- Laravel testing utilities

## Test Structure
- Test files follow naming: `*Test.php`
- Use `RefreshDatabase` trait for database tests.
- Use factories for test data creation.
- Use `setUp()` for common test setup.

## Feature Tests
- Test HTTP endpoints via `$this->get()`, `$this->post()`, etc.
- Assert response status codes and JSON structure.
- Test authentication and authorization.
- Test validation rules.
- Test error responses.

## Unit Tests
- Test individual methods and classes.
- Mock dependencies.
- Test edge cases and boundary conditions.

## Table Endpoint Tests
- Test filtering, sorting, pagination.
- Test search functionality.
- Test local vs server mode.
- Test permission enforcement.

## API Testing
- Test request validation.
- Test response format consistency.
- Test error handling.
- Test rate limiting.

## Best Practices
- Write tests for new features.
- Run relevant tests after changes: `php artisan test`.
- Use descriptive test method names.
- Keep tests focused and independent.
- Use data providers for multiple scenarios.
- Assert both success and failure cases.