# CIMH Redis Monitoring

## Health Check Command

```bash
php artisan redis:health --json
```

### Output Fields

| Field | Meaning |
|-------|---------|
| `redis_status` | `CONNECTED` or `UNAVAILABLE` |
| `redis_version` | Redis server version (e.g., `7.4.2`) |
| `connection` | Redis connection name |
| `host` / `port` | Redis endpoint |
| `latency_ms` | PING latency in milliseconds |
| `circuit_breaker` | `closed`, `open`, or `half_open` |
| `circuit_open` | Boolean: circuit breaker open state |
| `last_success_at` | Last successful Redis PING timestamp (UTC) |
| `last_failure_at` | Last Redis failure timestamp (UTC) |
| `last_error` | Last error class (if any) |
| `session_backend` | Configured session driver |
| `session_fallback_active` | Boolean: session fallback currently active |
| `cache_backend` | Configured cache store |
| `cache_fallback_active` | Boolean: cache fallback currently active |
| `queue_backend` | Configured queue connection |
| `queue_fallback_active` | Boolean: queue fallback currently active |
| `queue_fallback_db_jobs_pending` | Pending DB fallback jobs (or -1 if unknown) |
| `fallback_active` | Boolean: ANY fallback currently active |
| `memory` | Redis used memory (human-readable) |
| `error` | Last error class (if any) |
| `pong` | Redis PING response |

### Health Status Examples

**Redis healthy, no fallback:**
```json
{
  "redis_status": "CONNECTED",
  "circuit_breaker": "closed",
  "fallback_active": false,
  "session_fallback_active": false,
  "cache_fallback_active": false,
  "queue_fallback_active": false
}
```

**Redis unavailable, fallback active:**
```json
{
  "redis_status": "UNAVAILABLE",
  "circuit_breaker": "open",
  "fallback_active": true,
  "session_fallback_active": true,
  "cache_fallback_active": true,
  "queue_fallback_active": true,
  "error": "Predis\\Connection\\Resource\\Exception\\StreamInitException"
}
```

**Redis recovered, primary restored:**
```json
{
  "redis_status": "CONNECTED",
  "circuit_breaker": "closed",
  "fallback_active": false,
  ...
}
```

**Redis healthy but DB fallback jobs still pending:**
```json
{
  "redis_status": "CONNECTED",
  "fallback_active": false,
  "queue_fallback_db_jobs_pending": 5,
  ...
}
```

## Queue Failover Status

```bash
php artisan queue:failover:status
```

Shows pending/reserved jobs for Redis and DB, failed job count, and circuit breaker state.

## Restore Check

```bash
php artisan redis:restore-check
```

Verifies Redis connectivity after restart. Shows queue fallback worker guidance.

## Redis Error Logs

### Location

`storage/logs/redis/redis-YYYY-MM-DD.log`

### Behavior

- File created **only on first write** (no empty files)
- Date-wise rotation (new file each day)
- Lazily initialized — no file handle held when idle

### Format

```
[2026-12-10 09:45:23 +05:30]
[ERROR]
[REDIS_HEALTHCHECK_FAILED]

Connection: default
Operation: PING/INFO
Host: 127.0.0.1
Port: 6379
Exception: Predis\Connection\Resource\Exception\StreamInitException
Message: A connection attempt failed because ...
Circuit: open
Fallback: n/a
Fallback Status: n/a
```

No passwords, tokens, session IDs, or full sensitive payloads are logged.

### Log Retention

```bash
php artisan redis:prune-logs --days=30
```

- Never deletes today's log
- Skips files modified in the last 2 minutes
- Default retention: 30 days

## What Triggers Redis Logs

- Health check PING/INFO failures
- Cache operation failures (get, put, increment, lock, etc.)
- Session operation failures (read, write, destroy)
- Queue push failures (failover dispatch)
- Circuit breaker state changes