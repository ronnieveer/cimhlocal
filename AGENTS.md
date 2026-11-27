# PROJECT DEVELOPMENT RULES

## 1. HIGHEST PRIORITY

These rules apply to ALL development work in this project.

You MUST follow these rules unless a higher-priority system instruction, framework requirement, or explicit developer instruction requires otherwise.

Do not ignore, bypass, weaken, or silently override these rules.

If a requested change conflicts with these rules, STOP and explain the conflict before implementing it.

Do not assume that a rule is optional.

---

# 2. BEFORE MODIFYING ANYTHING

Before creating or modifying code:

1. Inspect the existing implementation.
2. Search for existing components, services, controllers, models, helpers, traits, utilities, routes, policies, permissions, exports, and related functionality.
3. Understand how the existing feature works.
4. Reuse existing functionality whenever possible.
5. Follow existing project conventions.
6. Do not create duplicate functionality when an existing implementation can be extended.

NEVER immediately create a new implementation without checking whether an existing implementation already exists.

---

# 3. DO NOT MAKE UNNECESSARY CHANGES

Only change files that are required for the requested feature.

Do NOT:

* Refactor unrelated code.
* Rename unrelated variables.
* Reformat unrelated files.
* Upgrade dependencies unnecessarily.
* Change framework versions unnecessarily.
* Replace working libraries without a clear requirement.
* Change database structure without necessity.
* Modify unrelated UI.
* Remove existing functionality.
* Change existing business logic unless required.

Keep every change focused on the requested task.

---

# 4. PRESERVE EXISTING FUNCTIONALITY

Existing functionality must continue to work after every change.

Before completing a task, check:

* Existing routes
* Existing authentication
* Existing authorization
* Existing CRUD
* Existing validations
* Existing reports
* Existing exports
* Existing API behavior
* Existing UI behavior
* Existing database relationships

Do not fix one feature by breaking another.

---

# 5. DO NOT GUESS

If something already exists in the project, inspect it.

Do not guess:

* Function names
* Class names
* Table names
* Column names
* Routes
* API endpoints
* Permission names
* Component names
* Existing helper functions
* Existing business rules

Search the project first.

If the required information cannot be determined from the project, explain what is missing.

---

# 6. LARAVEL RULES

Follow the existing Laravel architecture.

Prefer existing:

* Controllers
* Form Requests
* Policies
* Gates
* Middleware
* Services
* Repositories
* Models
* Resources
* Traits
* Helpers
* Validation rules

Do not put large amounts of business logic directly inside controllers.

Do not duplicate existing business logic.

Use Laravel's existing conventions unless the project already follows a documented alternative convention.

---

# 7. VUE RULES

Use the existing Vue architecture.

Before creating a component:

1. Search for an existing component that can be reused.
2. Check whether the requirement can be implemented by extending an existing component.
3. Create a new component only when necessary.

Components must be reusable where practical.

Do not duplicate the same UI/logic across multiple pages.

Prefer:

```text
Reusable Component
        ↓
Props
        ↓
Events
        ↓
Reusable behavior
```

over copying the same code into multiple pages.

---

# 8. CRUD UI STANDARD

Use the following default CRUD UX.

## Simple CRUD

Use:

```text
List
 ↓
Add/Edit Modal
 ↓
Save
 ↓
Return to List
```

## Medium CRUD

Use:

```text
List
 ↓
Add/Edit Drawer
 ↓
Save
 ↓
Return to List
```

## Complex CRUD

Use:

```text
List
 ↓
Dedicated Form Page
 ↓
Save
 ↓
Return to List
```

Do NOT put very large or complex forms inside small centered modals.

The list should normally remain the primary screen.

Preserve the user's:

* Search
* Filters
* Sorting
* Pagination
* Selected context

when opening and closing add/edit interfaces whenever practical.

---

# 9. UI/UX CONSISTENCY

The application must feel like one product.

Reuse existing:

* Buttons
* Inputs
* Modals
* Drawers
* Tables
* Dropdowns
* Date pickers
* Alerts
* Toasts
* Icons
* Typography
* Spacing
* Colors
* Form layouts

Do not introduce a new visual style for one page.

Do not introduce a new UI library unless explicitly requested.

---

# 10. RESPONSIVE DESIGN

All new UI must work on:

* Desktop
* Laptop
* Tablet
* Mobile where applicable

Do not create fixed layouts that break at smaller screen sizes.

Use the application's existing responsive conventions.

---

# 11. AUTHENTICATION

Never implement authentication separately if the project already has authentication.

Always use the application's existing authentication system.

Never trust:

```text
user_id
role_id
permission
```

sent by the frontend.

Determine the authenticated user server-side.

---

# 12. AUTHORIZATION

Authorization MUST be enforced server-side.

Frontend hiding is NOT authorization.

If a user does not have permission:

* The backend must reject the request.
* The frontend may additionally hide/disable the UI.

Never rely only on Vue/JavaScript to protect data or operations.

Use the application's existing:

* Policies
* Gates
* Middleware
* Roles
* Permissions

---

# 13. DATABASE RULES

Before changing the database:

1. Inspect existing tables.
2. Inspect existing migrations.
3. Inspect relationships.
4. Inspect indexes.
5. Inspect foreign keys.
6. Check whether an existing column/table already satisfies the requirement.

Do not create duplicate tables or columns.

Do not delete or rename database columns without explicit approval.

Do not modify production data as part of development unless explicitly requested.

---

# 14. SQL RULES

NEVER construct SQL based on untrusted user input.

Use:

* Eloquent
* Query Builder
* Parameterized queries

where appropriate.

Do not allow arbitrary SQL execution from user input.

Do not create an AI feature that gives users unrestricted SQL access.

---

# 15. DATA SAFETY

Never expose:

* Passwords
* Password hashes
* API keys
* Access tokens
* Session secrets
* Private keys
* Encryption keys
* Database credentials

to users, frontend code, logs, AI models, or API responses.

Do not log sensitive information unnecessarily.

---

# 16. API RULES

API credentials must remain server-side.

Never put:

```text
API_KEY
SECRET
TOKEN
PASSWORD
```

inside Vue/browser code.

Never expose `.env` values to the client unless explicitly intended and safe.

Validate all incoming API data.

Authorize every protected API endpoint.

---

# 17. AI ASSISTANT RULES

If the project contains an AI assistant:

The AI is an ASSISTANT, not an administrator.

The AI is primarily READ-ONLY.

The AI MUST NOT directly:

* INSERT records
* UPDATE records
* DELETE records
* Modify existing records
* Change permissions
* Change configuration
* Execute arbitrary SQL
* Execute arbitrary shell commands
* Modify application files

The AI may only access application information through controlled backend services/tools.

Architecture:

```text
User
 ↓
Laravel Authentication
 ↓
Laravel Authorization
 ↓
Controlled Service/Tool
 ↓
Authorized Data
 ↓
AI
 ↓
Response
```

NEVER:

```text
User
 ↓
AI
 ↓
Direct Database Access
```

---

# 18. AI DATA ACCESS

The AI must NEVER receive unrestricted database access.

Before retrieving information:

1. Authenticate user.
2. Determine user roles.
3. Determine user permissions.
4. Apply existing policies.
5. Retrieve only authorized data.
6. Minimize sensitive data.
7. Send only necessary context to the AI.

If the user cannot access information through the normal application, the AI must not reveal it.

---

# 19. AI ACTIONS

Any operation that changes persistent state must use a predefined backend service.

Example:

```text
User requests backup
 ↓
AI identifies backup request
 ↓
Laravel checks backup permission
 ↓
Laravel calls BackupService
 ↓
Backup generated
```

The AI MUST NOT generate arbitrary shell commands.

Never allow AI output to become executable shell/SQL/code without strict validation and an approved implementation.

---

# 20. EXPORTS

PDF and Excel generation must happen through backend services.

The AI may request:

```text
generate_pdf
generate_excel
```

but Laravel must:

1. Authenticate.
2. Authorize.
3. Retrieve authorized data.
4. Generate the file.
5. Store it securely.
6. Return a secure download link.

Never expose server filesystem paths.

---

# 21. BACKUPS

Backup functionality must use a predefined backend service.

Never allow the AI to execute arbitrary backup commands.

The backend must validate:

* User authentication
* Backup permission
* Backup destination
* Backup operation

Log backup requests.

---

# 22. ERROR HANDLING

Never expose:

* Stack traces
* SQL errors
* File paths
* API keys
* Internal server information
* Database credentials

to end users.

Show a user-friendly message.

Log technical details server-side.

---

# 23. VALIDATION

Validation must exist server-side even if frontend validation exists.

Frontend validation improves UX.

Backend validation provides security.

Never rely solely on Vue validation.

Use existing Laravel Form Requests/validation architecture when applicable.

---

# 24. PERFORMANCE

Do not introduce unnecessary:

* Database queries
* API requests
* Component re-renders
* Large payloads
* Duplicate queries
* Duplicate API calls

Check for N+1 queries.

Use pagination for large datasets.

Do not load thousands/millions of records into memory unnecessarily.

---

# 25. LARGE DATASETS

This application may contain large historical datasets.

Do not assume that loading an entire table into memory is acceptable.

Prefer:

* Pagination
* Chunking
* Cursor pagination
* Aggregation
* Proper indexing
* Efficient queries

Use database aggregation where appropriate instead of retrieving every record and calculating totals in PHP.

---

# 26. DATE AND FINANCIAL YEAR

Use the application's existing financial-year logic.

For Indian financial years:

```text
April 1 → March 31
```

Do not hard-code financial-year logic in multiple places.

If financial-year functionality already exists, reuse it.

---

# 27. FILE UPLOADS

Validate:

* File type
* MIME type
* Extension
* File size
* Storage location

Do not trust filenames or client-provided MIME types.

Do not allow uploaded files to execute as application code.

---

# 28. SECURITY FIRST

When there is a conflict between convenience and security, choose security.

Never weaken:

* Authentication
* Authorization
* Validation
* CSRF protection
* Rate limiting
* File security
* API security

to make a feature easier to implement.

---

# 29. NO UNREQUESTED FEATURES

Do not add features simply because they seem useful.

If the user requests:

```text
Add an Edit button
```

do not additionally:

* redesign the table
* change filters
* change pagination
* change database structure
* add unrelated features

unless required.

---

# 30. BEFORE INSTALLING PACKAGES

Before adding a dependency:

1. Check whether the project already has a package that provides the functionality.
2. Check whether the functionality can be implemented using existing Laravel/PHP/Vue capabilities.
3. Check compatibility with the project's PHP/Laravel/Vue versions.
4. Check maintenance status.
5. Check license.
6. Avoid unnecessary dependencies.

Do not install packages automatically without understanding their purpose.

---

# 31. DO NOT UPGRADE FRAMEWORKS UNLESS REQUESTED

Do not upgrade:

* Laravel
* PHP
* Vue
* Node
* Vite
* MySQL
* Major dependencies

unless explicitly requested or required to complete the requested task.

---

# 32. EXISTING HELPERS

Before creating a helper/function:

Search for existing equivalents.

If an existing helper performs the required operation, reuse it.

Do not create:

```text
sanitizeUrl()
```

if the project already has:

```text
pjSanitize::html()
```

or another established project-specific implementation.

Follow the project's existing conventions.

---

# 33. CODE QUALITY

Write code that is:

* Readable
* Maintainable
* Testable
* Reusable
* Secure
* Consistent with existing architecture

Avoid unnecessary cleverness.

Prefer simple solutions that future developers can understand.

---

# 34. COMMENTS

Do not add comments explaining obvious code.

Add comments when explaining:

* Complex business rules
* Security decisions
* Non-obvious workarounds
* Compatibility requirements
* Important architectural decisions

---

# 35. TESTING

After implementing a feature:

1. Run relevant tests.
2. Run static analysis/linting where available.
3. Check for syntax errors.
4. Check browser console errors for frontend changes.
5. Check network/API errors.
6. Verify authorization.
7. Verify existing functionality.

Do not claim that a feature is tested if it was not actually tested.

---

# 36. IF SOMETHING FAILS

Do not hide failures.

If a command fails:

1. Read the complete error.
2. Identify the cause.
3. Fix the root cause.
4. Re-run the relevant command.
5. Verify the result.

Do not repeatedly apply random changes hoping the problem disappears.

---

# 37. BEFORE FINAL RESPONSE

Before saying the task is complete, verify:

* Requested functionality works.
* Existing functionality still works.
* Authorization is enforced.
* Validation exists.
* No unnecessary files were changed.
* No secrets were exposed.
* No unrelated dependencies were added.
* No unrelated refactoring was performed.
* Relevant tests/checks were run.

Then provide:

```text
1. What was changed
2. Files changed
3. Database changes
4. Dependencies added
5. Tests performed
6. Any remaining limitations
```

---

# 38. WHEN REQUIREMENTS ARE AMBIGUOUS

Do not silently make a major architectural decision.

If ambiguity materially affects:

* Database structure
* Security
* Authorization
* Data integrity
* API design
* Existing functionality

stop and ask for clarification.

For small UI details, follow existing project conventions.

---

# 39. NEVER CLAIM SOMETHING EXISTS WITHOUT CHECKING

Do not say:

> "There is already a helper for this."

unless you actually searched for it.

Do not say:

> "The permission already exists."

unless you inspected the project.

Do not say:

> "The API is already implemented."

unless you verified it.

---

# 41. OPENCODE SKILLS, MCP SERVERS AND PROJECT ARCHITECTURE

This project has OpenCode skills installed in `.opencode/skills/`.

## Available Skills (22 total)

### Custom Skills
- `laravel-architecture`: Laravel backend architecture, controllers, models, services, form requests
- `vue-vuetify-frontend`: Vue 3 + Vuetify 3 frontend, composables, Pinia, pages
- `database-mysql`: MySQL schema, migrations, Eloquent, query optimization
- `testing-phpunit`: PHPUnit testing, feature tests, API testing
- `security-owasp`: OWASP security, authentication, authorization, file uploads
- `debugging-quality`: Debugging, code review, refactoring, static analysis
- `laravel-development`: Laravel features, routing, middleware, events, jobs
- `laravel-database-design`: Database schemas, migrations, relationships, indexes
- `laravel-api-development`: RESTful APIs, resources, authentication, pagination
- `vue3-development`: Vue 3 Composition API, components, composables
- `vue-inertia-development`: Inertia.js reference (project does NOT use Inertia)
- `frontend-ui-architecture`: UI components, layouts, accessibility
- `application-security`: OWASP Top 10, security controls
- `laravel-security`: Laravel security, policies, middleware, secrets
- `dependency-security`: Composer/npm audit, vulnerability management
- `laravel-testing`: PHPUnit, feature tests, authorization tests
- `vue-testing`: Vue component tests, composable tests
- `playwright-e2e-testing`: E2E testing, browser automation
- `code-review`: Code quality, security, performance review
- `debugging`: Error investigation, troubleshooting
- `performance-optimization`: Query profiling, caching, bundle optimization
- `refactoring-maintenance`: Technical debt, safe refactoring
- `git-workflow`: Branching, commits, pull requests
- `devops-deployment`: Deployment, queues, caching, monitoring
- `documentation-maintenance`: Architecture docs, API docs, onboarding

### Laravel Boost Skills
- `deploying-to-cloud`: Laravel Cloud deployment
- `infer-conventions`: Infer project conventions
- `laravel-best-practices`: Laravel PHP code best practices
- `testing-best-practices`: Laravel test design and review

## MCP Servers Configured

### Active
- `laravel-boost`: Database queries, documentation search, browser logs
- `context7`: Official documentation retrieval
- `playwright`: Browser automation, E2E testing
- `chrome-devtools`: Console errors, network inspection

### Pending Manual Setup
- `github`: Requires GitHub personal access token
- `database`: Requires read-only MySQL credentials
- `sentry`: Optional, requires Sentry account

## Important Project Notes

- This project uses **Vuetify 3**, NOT Tailwind CSS.
- This project does NOT use **Inertia.js**. It uses Vue 3 with Vuetify components.
- Frontend state management uses **Pinia** and composables, not Vuex.
- Table endpoints use the `CimhTableList` service for high-performance queries.
- Authentication is session/Sanctum-based.
- Authorization uses Laravel Policies, Gates, and `can:` middleware.
- Laravel Boost MCP server provides database-query, search-docs, browser-logs tools.

## Skill Usage

When working on a task, load the relevant skill first:
- Backend work → `laravel-architecture` or `laravel-development`
- Frontend work → `vue-vuetify-frontend` or `vue3-development`
- Database work → `database-mysql` or `laravel-database-design`
- Testing → `laravel-testing` or `testing-phpunit`
- Security review → `application-security` or `laravel-security`
- Debugging → `debugging` or `debugging-quality`
- Performance → `performance-optimization`
- Refactoring → `refactoring-maintenance`

## Documentation

- `.opencode/project-audit.md` — Project audit report
- `.opencode/project-architecture.md` — Full architecture documentation
- `.opencode/quality-gates.md` — Quality gates and test strategy
- `.opencode/mcp-setup.md` — MCP server setup guide
- `.opencode/development-workflow.md` — Development workflow

## Quality Gates

Before committing:
1. Run `vendor/bin/pint --dirty --format agent`
2. Run `npm run lint`
3. Run `php artisan test`
4. Run `composer audit`
5. Run `npm audit`
6. Verify no secrets in committed files
7. Review diff for unintended changes

---

# 40. GOLDEN RULE

Before writing new code:

```text
SEARCH → UNDERSTAND → REUSE → EXTEND → CREATE ONLY IF NECESSARY
```

Before modifying data:

```text
AUTHENTICATE → AUTHORIZE → VALIDATE → EXECUTE → LOG
```

Before exposing data:

```text
AUTHENTICATE → AUTHORIZE → MINIMIZE → RETURN
```

Before declaring completion:

```text
IMPLEMENT → TEST → VERIFY → REPORT
```

These rules apply to every feature and every future change in this project.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- When graphify-out/graph.json exists, run `graphify query "<question>"` before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- Dirty graphify-out/ files are expected after hooks or incremental updates; dirty graph files are not a reason to skip graphify. Only skip graphify if the task is about stale or incorrect graph output, or the user explicitly says not to use it.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.
## OpenCode Tool Integration Rules

### Architecture
- Follow existing Laravel MVC architecture; keep controllers thin; use services/actions where appropriate.
- Use Form Requests or existing validation patterns.
- Use policies, gates, middleware for authorization.
- Use Eloquent relationships correctly; avoid unnecessary abstractions.
- Maintain backend/frontend separation and existing Vue + Inertia conventions.

### UI and design
- Produce polished, professional interfaces; avoid generic AI dashboard designs.
- Reuse existing components/tokens; search 21st.dev for references before major UI work.
- Use loading/empty/error/success states; responsive layouts; accessibility and keyboard navigation.
- Adapt references to Vue + Inertia; never introduce React components.

### Graphify
- For substantial tasks, use Graphify to understand affected architecture before changing files.
- Investigate dependencies/side effects; refresh graph after substantial changes (`graphify update .`).

### Compound Engineering
- For substantial features: understand requirements, brainstorm edge cases, inspect implementation, plan, implement in stages, simplify/refactor, review, test, record reusable knowledge.

### Playwright
- Use Playwright for meaningful frontend changes: real interactions, validation/error states, permissions/auth flows, responsive behavior, console errors, screenshots.

### Security
- Review SQL injection, XSS, CSRF, auth/authz bypass, mass assignment, insecure uploads, sensitive exposure, API security, validation, transaction integrity.

### Performance
- Review N+1 queries, eager loading, pagination, indexes, unnecessary reactivity, bundle size, API requests, expensive computations, caching.

### Tool selection
| Task | Required tool |
|---|---|
| Understand existing architecture | Graphify |
| Explore UI references | 21st.dev |
| Plan substantial features | Compound Engineering |
| Implement application code | OpenCode + Laravel Boost |
| Simplify code | Compound Engineering |
| Review substantial changes | Compound Engineering code review |
| Test frontend workflows | Playwright |
| Save reusable lessons | Compound Engineering |

### Recommended design principles
- Consistent spacing and typography.
- Soft borders rather than excessive shadows.
- Restrained use of colors.
- Clear primary and secondary buttons.
- Properly designed empty states.
- Responsive layouts.
- Accessible keyboard navigation.
- Consistent dialogs and notifications.
- Light and dark themes.
- No unnecessary animations.
