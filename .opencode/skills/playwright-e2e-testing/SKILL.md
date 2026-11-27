---
name: playwright-e2e-testing
description: Use when writing end-to-end tests, browser automation, or E2E test scenarios.
---

# Playwright E2E Testing Standards

## Project Context
- Playwright MCP available
- Vue 3 + Vuetify 3 frontend
- Session-based authentication
- API-driven backend

## E2E Test Scenarios
- Login/logout flows
- CRUD operations
- Form validation
- Navigation between pages
- Table sorting/filtering/pagination
- File uploads
- Error handling

## Test Structure
- Page Object Model for maintainability
- Reusable login helper
- Test data setup/teardown
- Screenshot on failure

## Best Practices
- Test critical user journeys
- Test on multiple browsers
- Test responsive layouts
- Test error states
- Keep tests independent
- Use data-testid selectors

## Playwright MCP Usage
- Use for browser automation
- Inspect console errors
- Capture screenshots
- Test form submissions
- Verify navigation

## Test Data
- Use factories for test data
- Clean up after tests
- Use unique identifiers
- Avoid hardcoded data