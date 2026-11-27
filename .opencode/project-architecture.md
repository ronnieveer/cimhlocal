# Project Architecture Documentation

## 1. Technology Stack

| Component | Version |
|---|---|
| PHP | 8.4.24 |
| Laravel | 13.25.0 |
| Vue.js | 3.5.22 |
| Vuetify | 3.10.8 |
| Vite | 7.1.12 |
| Pinia | 3.0.3 |
| Vue Router | 4.5.1 |
| MySQL | (via DB_CONNECTION=mysql) |
| PHPUnit | 12.0 |
| Laravel Pint | 1.25 |
| ESLint | (via .eslintrc.cjs) |

**Note:** This project does NOT use Inertia.js or Tailwind CSS. It uses Vuetify 3 for UI components and Vite for bundling.

## 2. Backend Directory Structure

```
app/
├── Console/Commands/        # Artisan commands
├── Http/
│   ├── Controllers/
│   │   ├── Api/             # API controllers (primary)
│   │   └── ...              # Web controllers
│   ├── Middleware/           # Custom middleware
│   └── Requests/            # Form Request validation classes
├── Jobs/                    # Queue jobs
├── Models/                  # Eloquent models
├── Providers/               # Service providers
├── Services/                # Business logic services
│   ├── AI/                  # AI assistant services
│   ├── ActivityLogger.php
│   ├── CimhTableList.php    # High-performance table query service
│   └── ...
├── Support/                 # Support classes
└── Traits/                  # Reusable traits
```

## 3. Frontend Directory Structure

```
resources/js/
├── @core/                  # Core components and utilities
├── @layouts/                # Layout components
├── components/              # Reusable Vue components
│   └── tables/              # Table components (CimhTable*)
├── composables/             # Vue composables (useCimhTable, etc.)
├── layouts/                 # Page layouts
├── navigation/              # Navigation configuration
├── pages/                   # Page components (route targets)
│   ├── masters/             # Master data pages (bank, city, etc.)
│   ├── salary/              # Salary module pages
│   ├── acl/                 # Access control pages
│   └── ...
├── pages-build/             # Built page artifacts
├── plugins/                 # Vue plugins (Vuetify, i18n, etc.)
├── stores/                  # Pinia stores
├── utils/                   # Utility functions
└── views/                   # View components
```

## 4. MVC Responsibilities

- **Models** (`app/Models/`): Eloquent models with relationships, scopes, and accessors. Each model represents a database table.
- **Controllers** (`app/Http/Controllers/Api/`): Thin controllers that delegate to services. Handle HTTP request/response. Use Form Requests for validation.
- **Services** (`app/Services/`): Business logic, complex queries, and reusable operations. Controllers call services.
- **Form Requests** (`app/Http/Requests/`): Server-side validation and authorization rules.
- **Middleware** (`app/Http/Middleware/`): Request filtering, authentication, authorization, rate limiting.

## 5. Request-Response Lifecycle

1. Request hits `routes/api.php` or `routes/web.php`
2. Middleware stack processes the request (auth, throttle, CORS, etc.)
3. Controller method is invoked
4. Form Request validates input (if applicable)
5. Controller calls Service/Model for business logic
6. Service returns data
7. Controller returns JSON response
8. Frontend (Vue) receives response via `$api` or `ofetch`
9. Vue components re-render with new data

## 6. Authentication Flow

- Laravel Sanctum or session-based authentication
- API routes protected by `auth` middleware
- Frontend stores auth state in Pinia
- CSRF protection enabled for web routes
- API tokens for external access

## 7. Authorization Flow

- Policies and Gates defined in `app/Policies/` and `app/Providers/AuthServiceProvider.php`
- Permission-based authorization using `$can()` in Vue templates
- Server-side enforcement via `can:` middleware on routes
- Roles and permissions managed via ACL module

## 8. Database Architecture

- MySQL database
- Migrations in `database/migrations/`
- Eloquent models with relationships
- Foreign keys and constraints
- Indexes on frequently queried columns
- Soft deletes where applicable
- Optimistic concurrency (version column) on editable records

## 9. Models and Relationships

- Models follow naming convention: `PascalCase` (e.g., `BankMaster`, `EmpBankDetail`)
- Relationships: `belongsTo`, `hasMany`, `hasOne`
- Audit fields: `createdUser`, `createdDateTime`, `modifiedUser`, `modifiedDateTime`
- Status field: `STATUS_ACTIVE`, `STATUS_INACTIVE`, `STATUS_DELETED`
- Version field for optimistic concurrency

## 10. Controllers and Routes

- API controllers in `app/Http/Controllers/Api/`
- RESTful conventions: `index`, `show`, `store`, `update`, `destroy`
- Route definitions in `routes/api.php` with middleware
- Permissions checked via `can:` middleware (e.g., `can:read,masters-bank`)
- High-performance table endpoints use `CimhTableList` service

## 11. Service and Business Logic Organization

- Services in `app/Services/`
- `CimhTableList`: Reusable high-performance table query service
- `ActivityLogger`: Audit trail logging
- `OptimisticRecordUpdater`: Optimistic concurrency handling
- AI services in `app/Services/AI/`
- Business logic kept out of controllers

## 12. Vue Component Organization

- Page components in `resources/js/pages/`
- Reusable components in `resources/js/components/`
- Table components in `resources/js/components/tables/`
- Composables in `resources/js/composables/`
- Vuetify 3 for UI components
- Composition API (`<script setup>`)
- No Options API usage

## 13. State Management

- Pinia stores in `resources/js/stores/`
- Composables for table state (`useCimhTable`)
- Local component state via `ref` and `computed`
- No Vuex usage

## 14. Validation Strategy

- Server-side: Form Requests (`app/Http/Requests/`) + controller validation
- Client-side: Vuetify form validation + custom validators
- Both layers always present (frontend for UX, backend for security)

## 15. Error Handling

- User-friendly error messages (no stack traces exposed)
- Server-side logging via Laravel Log
- Frontend error handling via try/catch + toast notifications
- Optimistic concurrency conflict handling (409 responses)

## 16. Testing Architecture

- PHPUnit 12.0
- Feature tests in `tests/Feature/`
- Unit tests in `tests/Unit/`
- Laravel testing utilities (RefreshDatabase, factories)
- Test files follow naming: `*Test.php`

## 17. Security Architecture

- Authentication: Laravel Sanctum/session
- Authorization: Policies, Gates, middleware
- CSRF protection enabled
- Rate limiting on sensitive endpoints
- Input validation on all endpoints
- SQL injection prevention via Eloquent/Query Builder
- XSS prevention via Vue template escaping
- File upload validation (type, size, MIME)
- Environment secrets in `.env` (never exposed to frontend)

## 18. Deployment and Environment Configuration

- Environment variables in `.env`
- Vite for frontend build (`npm run build`)
- Composer for PHP dependencies
- Database migrations for schema changes
- Queue workers for background jobs
- Cache via database store
- Private file storage on `local` disk