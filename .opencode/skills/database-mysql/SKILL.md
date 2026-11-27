---
name: database-mysql
description: Use when working on database schema, migrations, Eloquent models, queries, or MySQL optimization in this project.
---

# MySQL Database Standards

## Project Context
- MySQL database
- Laravel Eloquent ORM
- Migrations in `database/migrations/`
- Models in `app/Models/`

## Schema Design
- Use descriptive table names (e.g., `bank_master`, `emp_bank_detail`).
- Include audit columns: `createdUser`, `createdDateTime`, `modifiedUser`, `modifiedDateTime`.
- Use `status` column with constants: `STATUS_ACTIVE`, `STATUS_INACTIVE`, `STATUS_DELETED`.
- Include `version` column for optimistic concurrency.
- Use foreign keys with proper constraints.

## Migrations
- Always create migrations for schema changes.
- Never modify production data in migrations without approval.
- Include `down()` method for rollback.
- Use `unsignedBigInteger` for foreign keys.
- Add indexes on frequently queried columns.

## Eloquent Patterns
- Use Eloquent relationships: `belongsTo`, `hasMany`, `hasOne`.
- Eager load relationships to prevent N+1.
- Use query scopes for reusable filters.
- Use `select()` to limit columns.
- Use transactions for multi-step operations.

## Query Optimization
- Use `CimhTableList` for table endpoints.
- Apply filters via closures.
- Use pagination for large datasets.
- Check query plans for slow queries.
- Use database aggregation instead of PHP calculations.

## Indexing
- Index foreign keys.
- Index columns used in WHERE, ORDER BY, GROUP BY.
- Use composite indexes for multi-column queries.
- Avoid over-indexing (slows writes).

## Transactions
- Use `DB::transaction()` for atomic operations.
- Use pessimistic locking (`lockForUpdate`) when needed.
- Handle deadlocks gracefully.

## Data Integrity
- Use foreign key constraints.
- Validate data before insert/update.
- Use soft deletes for audit trails.
- Never delete production data without approval.