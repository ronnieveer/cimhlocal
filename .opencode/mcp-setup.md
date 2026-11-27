# MCP Server Setup Guide

## Configured MCP Servers

### 1. Laravel Boost (Active)
- **Purpose**: Laravel ecosystem MCP server with database schema access, error logs, semantic documentation search
- **Command**: `php artisan boost:mcp`
- **Config**: `opencode.json` (mcp.laravel-boost)
- **Tools**: database-query, database-connections, browser-logs, read-log-entries, last-error, get-absolute-url, search-docs, record-rule
- **Status**: Active

### 2. Context7 (Active)
- **Purpose**: Retrieve current official documentation for Laravel, Vue, PHP, Vite, etc.
- **Command**: `npx -y @upstash/context7-mcp@latest`
- **Config**: `opencode.json` (mcp.context7)
- **Requirements**: Node.js, internet connection
- **API Key**: Not required
- **Status**: Active

### 3. Playwright (Active)
- **Purpose**: Browser automation, E2E testing, visual inspection
- **Command**: `npx -y @playwright/mcp@latest`
- **Config**: `opencode.json` (mcp.playwright)
- **Requirements**: Node.js
- **API Key**: Not required
- **Status**: Active

### 4. Chrome DevTools (Active)
- **Purpose**: Inspect browser console errors, network requests, performance
- **Command**: `npx -y chrome-devtools-mcp@latest`
- **Config**: `opencode.json` (mcp.chrome-devtools)
- **Requirements**: Node.js, Chrome browser
- **API Key**: Not required
- **Status**: Active

## Pending Manual Setup

### GitHub MCP (Requires Manual Setup)
- **Purpose**: Repository inspection, issue management, PR reviews, CI/CD
- **Repository**: https://github.com/github/github-mcp-server
- **Status**: Not configured
- **Manual Step**: Create a GitHub PAT with `repo` and `read:org` scopes
- **Config**:
```json
"github": {
    "type": "local",
    "enabled": true,
    "command": ["npx", "-y", "@modelcontextprotocol/server-github"],
    "env": {
        "GITHUB_PERSONAL_ACCESS_TOKEN": "your-token-here"
    }
}
```
- **Security**: Store token in environment variable, never in committed config

### Database MCP (Requires Manual Setup)
- **Purpose**: Schema inspection, query analysis, index review
- **Status**: Not configured
- **Manual Step**: Create a read-only MySQL user
- **Config**:
```json
"database": {
    "type": "local",
    "enabled": true,
    "command": ["npx", "-y", "@modelcontextprotocol/server-mysql"],
    "env": {
        "MYSQL_HOST": "localhost",
        "MYSQL_PORT": "3306",
        "MYSQL_USER": "readonly_user",
        "MYSQL_PASSWORD": "your-password",
        "MYSQL_DATABASE": "your_database"
    }
}
```
- **Security**: Use read-only credentials only. Never connect to production with write access.

### Sentry MCP (Optional)
- **Purpose**: Error monitoring, stack trace analysis
- **Status**: Not configured (requires Sentry account)
- **Note**: Optional for future production monitoring

## Security Requirements
- Prefer read-only database credentials
- Connect to local development or dedicated test database
- Never connect to production using unrestricted credentials
- Never execute destructive SQL automatically
- Require explicit approval for schema changes, data deletion and database modifications
- Never put API keys or credentials directly into committed configuration files
- Use environment variables for secrets