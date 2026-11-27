---
name: git-workflow
description: Use when working with Git, creating branches, commits, or pull requests.
---

# Git Workflow Standards

## Branching
- `main` or `master` for production
- `develop` for integration (if used)
- Feature branches: `feature/description`
- Bug fix branches: `fix/description`
- Hotfix branches: `hotfix/description`

## Commit Messages
- Use conventional commits: `type(scope): description`
- Types: feat, fix, docs, style, refactor, test, chore
- Keep subject line under 72 characters
- Use imperative mood ("Add" not "Added")
- Reference issue numbers when applicable

## Pull Requests
- Create PR from feature branch to main/develop
- Include description of changes
- Link related issues
- Request review from team members
- Ensure CI passes before merge

## Code Review
- Review for correctness, security, performance
- Check test coverage
- Verify no secrets committed
- Ensure consistent style

## Safe Practices
- Never force push to main/master
- Never commit secrets or credentials
- Use `.gitignore` for sensitive files
- Review diffs before committing
- Keep commits atomic and focused

## Rollback
- Use `git revert` for published commits
- Use `git reset` only for local changes
- Tag releases for easy rollback
- Document rollback procedures