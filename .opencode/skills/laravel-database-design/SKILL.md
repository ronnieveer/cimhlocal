---
name: laravel-database-design
description: Use when designing database schemas, creating migrations, optimizing queries, or working with Eloquent relationships.
---

# Laravel Database Design Standards

## Project Context
- MySQL database
- Eloquent ORM
- Migrations in `database/migrations/`
- 128 existing migrations

## Schema Design
- Use descriptive table names: `bank_master`, `emp_bank_detail`
- Include audit columns: `createdUser`, `createdDateTime`, `modifiedUser`, `modifiedDateTime`
- Use `status` with constants: 0=inactive, 1=active, 2=deleted
- Include `version` for optimistic concurrency
- Use foreign keys with proper constraints

## Migrations
- Always create migrations for schema changes
- Include `down()` method for rollback
- Use `unsignedBigInteger` for foreign keys
- Add indexes on frequently queried columns
- Never modify production data without approval

## Relationships
- `belongsTo` for parent references
- `hasMany` for child collections
- `hasOne` for single child
- Eager load to prevent N+1
- Use `with()` in queries

## Indexing
- Index foreign keys
- Index WHERE/ORDER BY/GROUP BY columns
- Use composite indexes for multi-column queries
- Avoid over-indexing

## Transactions
- Use `DB::transaction()` for atomic operations
- Use `lockForUpdate()` for pessimistic locking
- Handle deadlocks gracefully

## Query Optimization
- Use `select()` to limit columns
- Use `CimhTableList` for table endpoints
- Apply filters via closures
- Use database aggregation
- Check query plans for slow queries

## Data Integrity
- Foreign key constraints
- Validate before insert/update
- Soft deletes via status column
- Never delete production data without approval