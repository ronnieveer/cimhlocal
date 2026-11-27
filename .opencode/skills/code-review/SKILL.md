---
name: code-review
description: Use when reviewing code, performing code quality checks, or analyzing pull requests.
---

# Code Review Standards

## Review Checklist

### Architecture
- Follows existing patterns?
- Business logic in services, not controllers?
- Reuses existing components/services?
- No unnecessary abstractions?

### Security
- Authorization enforced server-side?
- Input validated?
- No secrets exposed?
- SQL injection prevented?
- XSS prevented?

### Performance
- No N+1 queries?
- Pagination for large datasets?
- Eager loading used?
- Unnecessary re-renders avoided?

### Code Quality
- Readable and maintainable?
- Follows naming conventions?
- No duplicated code?
- Appropriate comments?

### Testing
- Tests included?
- Tests cover edge cases?
- Tests actually run and pass?

### Common Issues
- Missing error handling
- Hardcoded values
- Inconsistent naming
- Dead code
- Overly complex logic
- Missing validation
- Missing authorization checks

### Review Process
1. Read the code thoroughly
2. Check against project standards
3. Identify issues by severity
4. Suggest improvements
5. Verify tests pass