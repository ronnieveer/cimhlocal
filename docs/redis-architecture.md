# CIMH Redis Resilience Architecture

## Overview

CIMH uses Redis 7.4.2 (EnvKit-managed) for session, cache, and queue storage.
The architecture is designed so that **stopping Redis does not break login, patient
records, billing, or any DB-backed workflow**. Redis improves performance but is
never a single point of failure.

```
┌─────────────────────────────────────────────────────────────────────────┐
│                      CIMH Application (Laravel 13)                      │
├─────────────────────────────────────────────────────────────────────────┤
│  Session: redis → DB fallback (ResilientSessionHandler)                 │
│  Cache:   redis → DB fallback (ResilientRedisStore)                     │
│  Queue:   Redis primary + DB fallback (FailoverQueue + separate workers)│
└─────────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
                    ┌─────────────────┐
                    │   Redis 7.4.2   │
                    │  (EnvKit-hosted)│
                    └─────────────────┘
                              │
                    (unavailable / circuit open)
                              ▼
                    ┌─────────────────┐
                    │   MySQL (DB)    │
                    │  sessions,      │
                    │  cache, jobs    │
                    └─────────────────┘
```

## Redis Connection Details

- Host: `127.0.0.1` (localhost only — `bind 127.0.0.1`)
- Port: `6379`
- Protocol: TCP
- Client: Predis (`predis/predis` 3.8.0) — phpredis is NOT available in EnvKit PHP 8.5
- Databases:
  - `REDIS_DB=0` — default (session, queue)
  - `REDIS_CACHE_DB=1` — cache
  - `REDIS_PREFIX=chaitanya-database-` — Redis key prefix
  - `CACHE_PREFIX=chaitanya-cache-` — cache key prefix
- No authentication (development environment)
- Protected mode: yes
- Timeouts: connect 1.5s (`REDIS_TIMEOUT`) and read/write 1.5s
  (`REDIS_READ_TIMEOUT`, mapped to Predis `read_write_timeout`). This makes a
  **hung** Redis fail fast instead of blocking a request up to PHP's
  `max_execution_time`. A Redis that accepts connections but stops responding is
  more dangerous than one that refuses them.

No credentials are stored in log files or exposed to the frontend.

## Components

### Circuit Breaker (`app/Services/Redis/RedisCircuitBreaker.php`)

- **File-backed**: state stored in `storage/framework/cache/redis-circuit-breaker.json`
  - Not Redis-dependent — works during Redis outages
  - Shared across all FrankenPHP workers/processes on the same host
- **Lock + atomic write**: `.lock` file + `rename()` for cross-process safety
- **States**: `closed` → `open` (after `failure_threshold` failures) → `half_open` (after cooldown) → `closed` (on success)
- **Safe error storage**: only exception class + truncated message (max 300 chars), no payloads
- No per-request Redis probe — fallback triggered on actual failure

### Session Failover (`app/Services/Redis/ResilientSessionHandler.php`)

- Implements `SessionHandlerInterface`
- Primary: Redis session handler; Fallback: DB session handler
- **Lazy fallback resolver**: fallback handler only created when Redis actually fails (avoids upfront DB connection errors)
- **Dual-write**: writes to both Redis and DB when Redis is healthy, so a recovery copy exists
- **Read fallback**: reads from DB when Redis misses or fails; heals Redis post-outage
- **NOT seamless**: existing Redis-only sessions may require re-login after outage (documented limitation)

### Cache Failover (`app/Services/Redis/ResilientRedisStore.php`)

- Implements `Illuminate\Contracts\Cache\Store` and `LockProvider`
- Primary: `redis_raw` (raw Predis Redis store); Fallback: `database` (DB cache)
- **Resilient lock**: `ResilientCacheLock` wraps Redis and DB locks
- Safe increment/decrement with DB key initialization
- Best-effort `forget()`/`flush()` on both stores

### Queue Failover

- Laravel native `FailoverQueue` (`redis → database`, no `sync`)
- Push tries Redis first, falls back to DB on exception
- `pop()` reads **primary only** (Redis) — DB fallback jobs need a separate DB worker
- Separate workers:
  - `php artisan queue:work redis --queue=default` (primary)
  - `php artisan queue:work database --queue=default` (fallback)
- Both workers run simultaneously without competing (jobs live in either Redis OR DB)

### Redis Error Logging (`app/Logging/LazyRedisFileHandler.php`)

- Creates `storage/logs/redis/redis-YYYY-MM-DD.log` only on first write (no empty files)
- Redacts credentials (`password=`, `redis://user@`)
- Logs circuit, operation, fallback status, request ID, route, user ID

## EnvKit-Managed Redis (Development)

The local Redis instance is installed and supervised by **EnvKit**, not by the
application. This affects how Redis settings can be made persistent.

### How EnvKit manages Redis

- EnvKit installs Redis under `C:\Users\HP\AppData\Local\envkit\services\redis\7.4.2`.
- The running configuration is **generated** by `envkitd` at
  `C:\Users\HP\AppData\Local\envkit\conf\redis\redis.conf`. The file header reads
  `# Generated by envkitd.` and it is rewritten on EnvKit apply/restart.
- `envkitd` supervises the `redis-server` process. Stopping it manually normally
  results in an automatic restart within a few seconds (which is why a real
  outage test has to repeatedly kill the process, or suspend it).

Generated defaults relevant to this app:

```conf
port 6379
bind 127.0.0.1          # localhost-only
protected-mode yes
daemonize no            # supervised by envkitd
appendonly no           # no AOF persistence
# no maxmemory / maxmemory-policy directives
```

### Supported persistent override: none found

There is **no documented or officially supported per-service override** for the
generated Redis configuration in EnvKit:

- `config.toml` has no `[redis]` section or settings hook.
- `services/manifest.json` only records the installed version/path.
- No include/extra-config directive is rendered into `redis.conf`.

**Do not** edit `conf/redis/redis.conf` by hand and rely on it: those edits are
overwritten. **Do not** install a fragile post-regeneration file-replacement
hook. Treat EnvKit's Redis as managed infrastructure with the defaults above.

### Settings to reapply after EnvKit regenerates Redis

If a future EnvKit version stops regenerating the file, or Redis is moved to a
self-managed host, reapply these settings. They keep Redis safe and
localhost-only for development:

1. `bind 127.0.0.1` — never expose Redis on the LAN.
2. `protected-mode yes`.
3. `maxmemory` set to a bounded value (for example 256mb) with
   `maxmemory-policy noeviction` for queues/sessions — eviction of queue or
   session keys causes silent data loss. Prefer `volatile-*` policies only if
   every cache key has a TTL and sessions/queues live in a separate DB.
4. `appendonly no` is acceptable for development cache/queue, but **sessions**
   stored in Redis are lost on restart. Production requires AOF
   (`appendonly yes`) or a separate persistent session store.
5. No `requirepass` is set in development. Any non-localhost deployment must
   enable authentication plus TLS or a private network.
6. Persistence directory (`dir`) must be on local disk with enough space for the
   configured `maxmemory`.

For production, prefer a managed Redis with persistence, authentication, and
private networking rather than the EnvKit development instance.

## Session Continuity Limitation

**Existing Redis-only sessions may not automatically migrate to database sessions during an outage. Users whose active session exists only in Redis may need to log in again.** Do not claim seamless session continuity.

This is a fundamental limitation: session data stored only in Redis cannot be read from DB after failover. The dual-write strategy ensures that sessions created AFTER the resilient store is deployed will exist in both backends, but sessions created before deployment exist only in Redis.