---
name: laravel-testing
description: Use when writing or running Laravel tests, creating test cases, or verifying functionality.
---

# Laravel Testing Standards

## Project Context
- PHPUnit 12.0
- Feature tests in `tests/Feature/`
- Unit tests in `tests/Unit/`
- Laravel testing utilities

## Test Types
- **Feature Tests**: Test HTTP endpoints, auth, authorization
- **Unit Tests**: Test individual methods and classes
- **Integration Tests**: Test component interactions

## Test Structure
- Test files: `*Test.php`
- Use `RefreshDatabase` trait for DB tests
- Use factories for test data
- Use `setUp()` for common setup

## Feature Test Patterns
```php
public function test_user_can_create_bank(): void
{
    $user = User::factory()->create();
    $response = $this->actingAs($user)
        ->postJson('/api/banks', ['bankName' => 'Test Bank']);
    $response->assertStatus(201);
}
```

## Authorization Tests
- Test authenticated vs unauthenticated
- Test authorized vs unauthorized
- Test role-based access
- Test IDOR prevention

## Validation Tests
- Test required fields
- Test field types
- Test boundary values
- Test unique constraints

## Table Endpoint Tests
- Test filtering, sorting, pagination
- Test search functionality
- Test local vs server mode
- Test permission enforcement

## Best Practices
- Write tests for new features
- Run: `php artisan test`
- Use descriptive test names
- Keep tests focused and independent
- Assert both success and failure cases
- Use data providers for multiple scenarios