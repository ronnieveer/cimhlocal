---
name: refactoring-maintenance
description: Use when refactoring code, reducing technical debt, or improving code maintainability.
---

# Refactoring and Maintenance Standards

## Principles
- Don't refactor unrelated code
- Keep changes focused
- Maintain backward compatibility
- Add regression tests before risky changes
- Preserve existing business logic

## Safe Refactoring
1. Understand the code first
2. Write tests for current behavior
3. Make small, incremental changes
4. Run tests after each change
5. Verify no regressions

## Technical Debt Identification
- Duplicated code
- Overly complex methods
- Missing abstractions
- Hardcoded values
- Inconsistent naming
- Dead code
- Outdated patterns

## Refactoring Patterns
- Extract method
- Extract class
- Replace conditional with polymorphism
- Introduce parameter object
- Replace magic numbers with constants

## What NOT to Refactor
- Working code without tests
- Code you don't understand
- Code with unclear requirements
- Code that's about to be replaced

## Code Smells
- Long methods (>20 lines)
- Large classes (>500 lines)
- Too many parameters (>4)
- Deep nesting (>3 levels)
- God objects
- Feature envy
- Shotgun surgery

## Maintenance Tasks
- Update dependencies
- Fix deprecation warnings
- Improve error messages
- Add missing tests
- Update documentation
- Remove dead code