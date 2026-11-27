# Form Design Standards

## Overview
This document defines the form design standards for the CIMH Hospital Management application. All forms should follow these guidelines for consistency, accessibility, and usability.

## 1. Field Labels and Help Text
- Every field must have a visible label
- Use descriptive labels (e.g., "Bank Name" not "Name")
- Help text should explain format requirements
- Place help text below the field

## 2. Required and Optional Fields
- Mark required fields with asterisk (*)
- Optional fields should be clearly indicated
- Use Vuetify's `:rules` for validation

## 3. Field Grouping
- Group related fields logically
- Use VCard sections or dividers
- Maintain logical tab order (top-to-bottom, left-to-right)

## 4. Input Types
- Use appropriate input types (text, number, date, select)
- Use `AppTextField`, `AppSelect` components
- Set sensible defaults (e.g., status defaults to active)
- Use autocomplete where appropriate

## 5. Validation
### Client-Side
- Inline validation on blur
- Real-time feedback for format errors
- Clear error messages below field
- Use Vuetify's validation rules

### Server-Side
- All validation in Laravel (Form Requests or controller)
- Return 422 with error details
- Display server errors in form
- Preserve user input on validation failure

## 6. Accessibility (WCAG 2.2 AA)
- Use semantic HTML
- Add ARIA labels where needed
- Ensure keyboard navigation
- Announce errors to screen readers
- Maintain color contrast ratios
- Support focus management

## 7. Loading and Disabled States
- Disable form during submission
- Show loading spinner on submit button
- Prevent double submission
- Disable fields that depend on others

## 8. Success and Failure Feedback
- Toast notification on success
- Toast notification on error
- Inline error messages for field-specific errors
- Clear success message with next steps

## 9. Unsaved Changes Warning
- Warn before navigating away with unsaved changes
- Use `beforeunload` event
- Show confirmation dialog (SweetAlert)

## 10. Destructive Actions
- Require confirmation dialog
- Use red/danger styling
- Clearly state what will be deleted
- Provide cancel option

## 11. File Uploads
- Validate file type, size, MIME
- Show upload progress
- Preview uploaded files
- Allow removal before submission

## 12. Responsive Design
- Use Vuetify grid system
- Stack fields on mobile
- Full-width inputs on small screens
- Touch-friendly tap targets (min 44px)

## 13. Component Reuse
- Use `AppTextField`, `AppSelect` for consistency
- Create form-specific components only when needed
- Extract common validation rules
- Share form logic via composables

## Form Review Checklist
- [ ] All fields have labels
- [ ] Required fields marked
- [ ] Validation rules defined (client + server)
- [ ] Error messages are clear
- [ ] Loading state implemented
- [ ] Success/error feedback shown
- [ ] Keyboard navigation works
- [ ] Responsive on mobile
- [ ] Unsaved changes warning
- [ ] Destructive actions confirmed
- [ ] Accessibility tested
- [ ] Tests written