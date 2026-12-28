# CIMH Redis Failover Guide

## Failover Behavior by Component

### Cache

| Scenario | Behavior |
|----------|----------|
| Redis healthy | All operations via Redis (primary) |
| Redis unavailable | All operations via database fallback |
| Circuit breaker open | Database fallback without attempting Redis |

The `resilient` cache store (default `CACHE_STORE=resilient`) handles cache reads/writes/locks with automatic DB fallback. The Laravel native `failover` store is NOT safe for locks when Redis is down (lazy Redis lock object can throw on `acquire()`), which is why the custom `resilient` store is used.

### Session

| Scenario | Behavior |
|----------|----------|
| Redis healthy | Session via Redis (primary) |
| Redis unavailable | Session via database fallback |
| Circuit breaker open | Database fallback without attempting Redis |

**Not seamless**: existing Redis-only sessions may require re-login after outage. Sessions created after deployment with `SESSION_STORE=resilient` are dual-written to both Redis and DB.

### Queue

| Scenario | Behavior |
|----------|----------|
| Redis healthy | New jobs dispatched to Redis |
| Redis unavailable | New jobs dispatched to database fallback |
| Redis restored | New jobs dispatched to Redis; DB fallback jobs still need DB worker |

## Worker Commands

### Development (Windows/EnvKit)

```cmd
:: Primary queue worker (Redis)
php artisan queue:work redis --queue=default --tries=3 --backoff=30

:: Fallback queue worker (Database) — run during Redis outage
php artisan queue:work database --queue=default --tries=3 --backoff=30

:: Check queue status across both backends
php artisan queue:failover:status
```

### Production (Linux / systemd)

```ini
# /etc/systemd/system/cimh-queue-redis.service
[Unit]
Description=CIMH Redis Queue Worker
After=redis.service

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/cimh
ExecStart=/usr/bin/php artisan queue:work redis --queue=default --tries=3 --backoff=30
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target

# /etc/systemd/system/cimh-queue-database.service
[Unit]
Description=CIMH Database Queue Worker (Fallback)
After=mysql.service

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/cimh
ExecStart=/usr/bin/php artisan queue:work database --queue=default --tries=3 --backoff=30
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Both workers can run simultaneously — they read from different backends (Redis vs DB) and never compete for the same job.

## Recovery Procedure

### After Redis outage:

1. **Redis comes back**: Circuit breaker transitions to `half_open` after cooldown, allows one probe, closes on success
2. **DB fallback jobs**: Process remaining DB queue jobs with `php artisan queue:work database --queue=default --stop-when-empty`
3. **New jobs**: Automatically go to Redis once circuit breaker is closed
4. **Session healing**: Dual-written sessions are read from DB and written back to Redis on next access

### Queue Failover Status

```bash
php artisan queue:failover:status
```

Shows pending/reserved jobs for both Redis and DB, failed job count, and circuit breaker state.

## Duplicate Job Prevention

- FailoverQueue pushes to **only one** backend (first that succeeds) — no double-dispatch
- Each job exists in either Redis OR DB, never both
- Separate workers read from separate backends — no competing consumers
- Existing jobs (`NotifyMessageRecipients`) have idempotency guards (transaction + lock + duplicate detection)
- `--tries=3 --backoff=30` prevents infinite retries

## What Is NOT Covered

- Generic catch-and-redispatch after a successful Redis push (unsafe — could duplicate already-accepted jobs)
- Seamless session continuity for pre-existing Redis-only sessions
- Automatic migration of Redis-only sessions to DB during outage