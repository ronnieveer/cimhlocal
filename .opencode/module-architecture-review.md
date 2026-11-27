# Module Architecture Review

## Project Overview
- **Application**: CIMH Hospital Management System
- **Backend**: Laravel 13.25, PHP 8.4
- **Frontend**: Vue 3.5.22 + Vuetify 3.10.8
- **Database**: MySQL
- **Testing**: PHPUnit 12.0
- **API Controllers**: 53
- **Models**: 74
- **Vue Pages**: 181
- **Migrations**: 128

## Module Inventory

### 1. Authentication Module
- **Purpose**: User login, logout, session management, impersonation
- **Routes**: POST /login, POST /logout, GET /me, POST /impersonate, POST /switch-center
- **Controller**: AuthController
- **Models**: User
- **Validation**: LoginRequest (Form Request)
- **Auth**: Session-based with CSRF
- **Tests**: AuthTest.php
- **Security Risks**: Plaintext password in localStorage (login.vue)
- **Performance**: Minimal
- **Missing Docs**: API documentation

### 2. Bank Master Module
- **Purpose**: CRUD for bank records
- **Routes**: GET/POST/PUT/DELETE /banks
- **Controller**: BankMasterController
- **Model**: BankMaster (Auditable trait, status constants, version)
- **Validation**: Inline ($request->validate)
- **Auth**: can:read/create/update/delete,masters-bank
- **Tests**: BankMasterTest.php
- **Security**: Permission middleware, optimistic concurrency
- **Performance**: CimhTableList (local/server mode)
- **Missing**: Form Request class

### 3. AI Assistant Module
- **Purpose**: Read-only AI assistant with controlled tools
- **Routes**: ai/* (config, conversations, chat, attachments, export, backup, downloads)
- **Controller**: AIController
- **Services**: AIService, AIToolRunner, AIProviderInterface, LocalModelProvider, BigPickleProvider
- **Auth**: can:ai-assistant, ai-export, ai-backup
- **Tests**: AITest.php (53 tests)
- **Security**: Read-only, permission-checked, audited, minimized data
- **Performance**: History truncation, embedding retrieval
- **Missing**: None identified

### 4. ACL Module
- **Purpose**: Users, roles, menus, forms, buttons management
- **Routes**: /users, /roles, /menus, /forms, /buttons
- **Controllers**: UserController, RoleController, MenuController, FormController, ButtonController
- **Models**: User, Role, Menu, Form, Button, RoleFormButtonAllocation
- **Auth**: can:read/create/update/delete,acl-*
- **Tests**: AclTest.php
- **Security**: Permission-based, CASL frontend rules
- **Performance**: PermissionService caches menu tree
- **Missing**: Form Request classes

### 5. Salary Module
- **Purpose**: Salary processing, employee details, leave, attendance, etc.
- **Routes**: /salary-*, /emp-*
- **Controllers**: 8+ salary controllers
- **Models**: 10+ salary-related models
- **Auth**: can:read/create/update/delete,salary-*
- **Tests**: SalaryEmployeeControllerTest.php
- **Security**: Permission-based
- **Performance**: Large datasets, pagination needed
- **Missing**: Comprehensive test coverage

### 6. Master Data Modules (35+)
- **Purpose**: CRUD for master data (city, country, department, designation, etc.)
- **Pattern**: All follow BankMaster pattern (controller + model + inline validation)
- **Auth**: can:read/create/update/delete,masters-*
- **Tests**: Some have tests, many don't
- **Security**: Permission middleware, optimistic concurrency
- **Performance**: CimhTableList
- **Missing**: Form Request classes, comprehensive tests

### 7. Pay/Receive Voucher Module
- **Purpose**: Financial voucher management
- **Routes**: /pay-receive-vouchers
- **Controller**: PayReceiveVoucherController
- **Auth**: can:read/create/update/delete,vouchers
- **Tests**: PayReceiveVoucherTest.php
- **Security**: Permission-based, transaction integrity
- **Performance**: Large datasets
- **Missing**: Form Request classes

## Architecture Patterns

### Strengths
1. Thin controllers delegating to services
2. Centralized high-performance table querying (CimhTableList)
3. Consistent RESTful API structure
4. Optimistic concurrency control
5. Idempotency protection
6. Comprehensive audit logging
7. Read-only AI assistant with controlled tools

### Weaknesses
1. Only 1 Form Request (LoginRequest) — validation is inline
2. No Laravel Policies — custom permission system
3. Only 1 Pinia store — most state in composables
4. 181 Vue pages — potential bundle size issues
5. ~60 test files for 53 controllers — some controllers untested

## Security Risk Summary

| Risk | Severity | Affected Module | Status |
|---|---|---|---|
| Plaintext password in localStorage | Critical | Auth (login.vue) | Identified |
| Dead-weight directories | Medium | Repository | Identified |
| Inline validation | Medium | All CRUD controllers | Identified |
| No rate limiting on CRUD | Low | All endpoints | Identified |
| Fragile route grouping | Low | AI module | Identified |

## Performance Risk Summary

| Risk | Severity | Affected Module | Status |
|---|---|---|---|
| N+1 queries | Medium | Some controllers | Needs audit |
| Large bundle size | Medium | Frontend (181 pages) | Needs analysis |
| Local mode max records | Low | CimhTableList | Config review needed |
| Virtual scrolling limited | Low | Table component | Only infinite scroll mode |

## Missing Documentation

1. API endpoint documentation (OpenAPI/Swagger)
2. Permission system documentation
3. Database schema documentation
4. Developer onboarding guide
5. Deployment procedures

## Recommendations

### Critical
1. Fix plaintext password storage in localStorage
2. Remove dead-weight directories

### High
3. Audit N+1 queries across all controllers
4. Add rate limiting to sensitive endpoints

### Medium
5. Migrate to Form Request classes
6. Implement route-based code splitting
7. Add unit tests for services

### Low
8. Add API documentation
9. Add security headers
10. Configure dependency scanning in CI