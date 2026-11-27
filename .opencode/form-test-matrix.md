# Form Test Matrix

## Bank Master Form

### Fields
- bankName (text, required, max 30, regex: letters and spaces only)
- status (integer, 0 or 1, default 1)

### Input Validation Tests
| Test Case | Input | Expected Result |
|---|---|---|
| Valid bank name | "Test Bank" | Success |
| Empty bank name | "" | Validation error |
| Whitespace only | "   " | Validation error |
| Too long name | "A".repeat(31) | Validation error |
| Special characters | "Bank@123" | Validation error |
| Numbers in name | "Bank123" | Validation error |
| Duplicate name | Existing bank name | 422 error |
| Invalid status | 2 | Validation error |
| Null status | null | Defaults to 1 |

### User Interaction Tests
| Test Case | Steps | Expected Result |
|---|---|---|
| Submit valid data | Fill form, submit | Record created, toast shown |
| Submit invalid data | Empty name, submit | Validation error shown |
| Correct and resubmit | Fix name, resubmit | Record created |
| Double-click submit | Click submit twice | Only one record created |
| Cancel form | Click cancel with unsaved changes | Confirmation dialog |
| Keyboard navigation | Tab through fields | Focus moves correctly |

### Backend Correctness Tests
| Test Case | Verification |
|---|---|
| Server-side validation | Bypass client validation, submit invalid data → 422 |
| Authorization | Unauthorized user → 403 |
| Optimistic concurrency | Concurrent edit → 409 conflict |
| Mass assignment | Extra fields in request → ignored |
| Transaction integrity | Failed save → no partial data |

### Automated Tests
- `BankMasterTest.php` exists
- Need: form validation tests
- Need: authorization tests
- Need: concurrency tests

## Auth Form (Login)

### Fields
- login (text, required)
- password (text, required)
- remember (boolean)

### Input Validation Tests
| Test Case | Input | Expected Result |
|---|---|---|
| Valid credentials | Correct login/password | Success, redirect |
| Empty login | "" | Validation error |
| Empty password | "" | Validation error |
| Wrong password | Incorrect password | 401 error |
| Inactive user | Deactivated account | 403 error |

### Security Tests
| Test Case | Verification |
|---|---|
| Brute force | Multiple failed attempts → rate limited |
| Session fixation | New session on login |
| CSRF | Missing token → 419 |
| Plaintext password | NOT stored in localStorage |

## General Form Test Categories

### For Every Form
1. Required field validation
2. Optional field handling
3. Format validation (email, phone, date, etc.)
4. Length validation (min/max)
5. Unique constraint validation
6. Foreign key validation
7. Authorization check
8. Concurrent edit handling
9. Input preservation on error
10. Loading/disabled states
11. Success/error feedback
12. Keyboard navigation
13. Responsive behavior