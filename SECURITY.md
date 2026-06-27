# Security Policy

## Supported Versions

| Version | Supported |
|---------|-----------|
| 1.2.x   | ✅ Yes    |
| < 1.2   | ❌ No     |

## Reporting a Vulnerability

**Do NOT open a public GitHub issue for security vulnerabilities.**

Please email security issues to: **dev@kindfund.org**

Include:
- Description of the vulnerability
- Steps to reproduce
- Potential impact
- Any suggested fixes

We aim to respond within **48 hours** and issue a patch within **7 days** for critical issues.

## Security Checklist for Deployment

- [ ] `APP_DEBUG=false` in production `.env`
- [ ] Strong `JWT_SECRET` (32+ random chars)
- [ ] Strong `ENCRYPTION_KEY` (32 random chars)  
- [ ] `SESSION_SECURE=true` when behind HTTPS
- [ ] Database user has only required permissions (no `GRANT ALL`)
- [ ] `storage/logs/` and `storage/backups/` not web-accessible (`.htaccess` included)
- [ ] Run `composer audit` before each deployment
- [ ] Rotate JWT secret periodically (invalidates all sessions)
