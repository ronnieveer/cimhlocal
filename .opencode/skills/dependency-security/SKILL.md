---
name: dependency-security
description: Use when auditing dependencies, checking for vulnerabilities, or managing package updates.
---

# Dependency Security Standards

## Composer (PHP)
- Run `composer audit` regularly
- Check for known vulnerabilities
- Keep dependencies updated
- Review changelogs before updating
- Use `composer.lock` for reproducible builds

## npm (JavaScript)
- Run `npm audit` regularly
- Check for known vulnerabilities
- Keep dependencies updated
- Use `package-lock.json` for reproducible builds
- Review dependency changes in PRs

## Security Practices
- Monitor security advisories
- Subscribe to Laravel security notifications
- Check Vue/Vuetify security updates
- Review third-party package permissions
- Minimize dependency count
- Prefer well-maintained packages

## Update Strategy
- Patch updates: Apply promptly
- Minor updates: Review and test
- Major updates: Plan and test thoroughly
- Never auto-update in production
- Test in staging first

## Supply Chain
- Verify package authenticity
- Check maintainer reputation
- Review package source code for critical dependencies
- Use lock files in CI/CD
- Pin exact versions for production