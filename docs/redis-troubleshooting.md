# CIMH Redis Troubleshooting

## Common Issues

### 1. Login page returns 500 when Redis is down

**Symptoms**: `Predis\Connection\Resource\Exception\StreamInitException` on `/myapp/login`

**Cause**: Session store using raw Redis without fallback.

**Fix**: Set `SESSION_STORE=resilient` in `.env` and ensure `ResilientRedisStore` implements `setConnection()` and `setPrefix()` for Laravel session integration.

**Verify**: `php artisan redis:health --json` should show `redis_status: UNAVAILABLE` but login page should still return 200.

### 2. Cache lock fails when Redis is down

**Symptoms**: `AiResponseCache` or other lock-using code throws on `Cache::lock()->acquire()`

**Cause**: Laravel native `failover` store returns a lazy Redis lock object that throws on `acquire()` when Redis is unavailable.

**Fix**: Use `CACHE_STORE=resilient` which wraps locks in `ResilientCacheLock` with DB fallback.

### 3. Jobs not processed during Redis outage

**Symptoms**: Jobs dispatched during outage are in DB `jobs` table but not processed.

**Cause**: `FailoverQueue::pop()` reads only the primary (Redis) connection.

**Fix**: Run a separate DB worker: `php artisan queue:work database --queue=default`

### 4. Redis log files not created

**Symptoms**: `storage/logs/redis/` directory empty or missing.

**Cause**: `LazyRedisFileHandler` constructor required `string $directory`, which Laravel's container could not resolve for the `via` log driver.

**Fix**: Made constructor arguments optional with defaults. File created on first write only.

**Verify**: `php artisan redis:health --json` with Redis down should create `storage/logs/redis/redis-YYYY-MM-DD.log`.

### 5. Circuit breaker stuck open

**Symptoms**: `circuit_breaker: open` even after Redis is back.

**Cause**: Cooldown period not yet elapsed (default 15 seconds).

**Fix**: Wait for cooldown, then run `php artisan redis:health` which triggers a probe. Circuit transitions to `half_open` → `closed` on success.

**Manual reset**: `php artisan redis:restore-check` to verify connectivity.

### 6. Duplicate job execution

**Symptoms**: Same job processed twice.

**Cause**: Generic catch-and-redispatch after successful Redis push (unsafe pattern).

**Fix**: Do not implement catch-and-redispatch. FailoverQueue pushes to only one backend. Use idempotent job handlers (`NotifyMessageRecipients` already has guards).

### 7. Health reports fallback_active=true while Redis connected

**Symptoms**: `fallback_active: true` in `redis:health` output despite Redis being healthy.

**Cause**: Old logic inferred fallback from static config values.

**Fix**: `RedisHealthService` now reports actual runtime state — `fallback_active` is true only when Redis is unavailable OR circuit breaker is open.

### 8. Requests hang or hit "Maximum execution time" when Redis is hung

**Symptoms**: Redis process exists and the port is open, but requests stall for tens of seconds and Laravel logs `Maximum execution time of 30 seconds exceeded`. A stopped Redis (connection refused) is fine, so this only shows up when Redis is frozen, overloaded, or the network blackholes packets.

**Cause**: Predis' default `read_write_timeout` is 60 seconds. A socket that connects but never answers blocks each Redis command until that timeout, which exceeds PHP's `max_execution_time`.

**Fix**: Both Redis connections in `config/database.php` set `read_write_timeout` from `REDIS_READ_TIMEOUT` (default 1.5s). With it, a hung Redis throws a timeout quickly, the circuit breaker opens after the failure threshold, and requests fall back to the database.

**Verify**: suspend (`NtSuspendProcess`) the Redis process, then load `/myapp/login` and log in. Requests should complete in a few seconds, not 30+.

## Environment-Specific Issues

### EnvKit / Windows

- **envkitd supervises Redis**: Killing Redis manually usually results in an auto-restart by envkitd within a few seconds. For a sustained outage test, suspend the process (`NtSuspendProcess`) or repeatedly kill it; a plain `Stop-Process` is not a durable outage.
- **Redis config regeneration**: `C:\Users\HP\AppData\Local\envkit\conf\redis\redis.conf` is regenerated on EnvKit apply/restart — manual edits are overwritten. There is no supported override; see `redis-architecture.md` → "EnvKit-Managed Redis" for the settings to reapply if needed.
- **redis-cli location**: bundled as `C:\Users\HP\AppData\Local\envkit\services\redis\7.4.2\redis-cli.exe` (not on `PATH`). Example: `& "C:\Users\HP\AppData\Local\envkit\services\redis\7.4.2\redis-cli.exe" -h 127.0.0.1 -p 6379 PING`.
- **Manual restart**: start `redis-server.exe redis.conf --daemonize yes` from `C:\Users\HP\AppData\Local\envkit\conf\redis` (pass the config filename relative to that directory; the bundled build mangles absolute Windows paths).

### Checking Redis Status

```bash
# Health check
php artisan redis:health --json

# Check if Redis process is running
Get-Process -Name "redis-server"  # PowerShell
ps aux \| grep redis-server     # Linux

# Check port 6379
netstat -ano \| findstr 6379    # Windows
ss -tlnp \| grep 6379           # Linux
```

## Emergency Procedures

### Redis completely unavailable

1. Verify MySQL is running: all DB-backed workflows (login, patients, billing) continue normally
2. Run DB queue worker for fallback jobs: `php artisan queue:work database --queue=default`
3. Users may need to re-login if their session was Redis-only
4. Cache operations gracefully degrade to DB (slightly slower, no data loss)

### Restoring Redis

1. Restart Redis service (EnvKit GUI or manually start `redis-server.exe`)
2. Run `php artisan redis:restore-check` to verify connectivity
3. Circuit breaker auto-recovers after cooldown
4. Process remaining DB fallback jobs
5. Verify `fallback_active: false` in health output