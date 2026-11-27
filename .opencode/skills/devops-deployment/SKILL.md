---
name: devops-deployment
description: Use when deploying, configuring environments, or managing production infrastructure.
---

# DevOps and Deployment Standards

## Environment Configuration
- Use `.env` for environment-specific settings
- Never commit `.env` to version control
- Use `.env.example` as template
- Validate required env vars on startup

## Deployment Process
1. Run tests
2. Build frontend assets (`npm run build`)
3. Run migrations (`php artisan migrate --force`)
4. Clear caches (`php artisan config:cache`, `route:cache`, `view:cache`)
5. Restart queue workers
6. Verify deployment

## Queue Workers
- Use `php artisan queue:work` in production
- Use Supervisor or systemd for process management
- Set appropriate retry limits
- Monitor failed jobs
- Set timeout and memory limits

## Scheduler
- Use `php artisan schedule:run` via cron
- Define tasks in `app/Console/Kernel.php`
- Log scheduled task output
- Monitor task execution

## Caching
- Cache configuration: `php artisan config:cache`
- Cache routes: `php artisan route:cache`
- Cache views: `php artisan view:cache`
- Use database cache store (current setup)

## Logging
- Configure log channels
- Use structured logging
- Set appropriate log levels
- Rotate logs regularly
- Monitor error rates

## Health Checks
- Implement health check endpoint
- Check database connectivity
- Check queue worker status
- Check cache availability

## Backup and Recovery
- Regular database backups
- File storage backups
- Test restore procedures
- Document recovery process

## Monitoring
- Monitor application errors (Sentry optional)
- Monitor queue depth
- Monitor response times
- Set up alerts for anomalies