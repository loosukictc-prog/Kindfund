# Kindfund ERP System

> Enterprise HR & Operations Management for Kindfund Children's Homes Network

[![CI](https://github.com/YOUR_USERNAME/kindfund-erp/actions/workflows/ci.yml/badge.svg)](https://github.com/YOUR_USERNAME/kindfund-erp/actions)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-blue)](https://php.net)
[![License](https://img.shields.io/badge/license-Proprietary-red)](LICENSE)

---

## Overview

Kindfund ERP is a full-stack, role-based web application for managing children's homes operations — HR, payroll, attendance, leave, expenses, monthly reporting, and system administration.

### Roles
| Role | Portal | Responsibilities |
|------|--------|-----------------|
| `super_admin` | `/admin/*` | System administration, security, backups, user management |
| `director` | `/director/*` | Organisation-wide oversight, approvals, budgets |
| `home_manager` | `/manager/*` | Home-level operations, staff, children, expenses |
| `finance_officer` | `/finance/*` | Payroll processing, expense approvals |

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.1+ (custom MVC, no framework) |
| Auth | JWT (`firebase/php-jwt`) + sessions |
| Database | MySQL / MariaDB |
| Email | PHPMailer |
| Reporting | PhpSpreadsheet, custom PDF |
| Frontend | Vanilla JS SPA + custom CSS design system |
| CI | GitHub Actions |

---

## Requirements

- PHP >= 8.1 with extensions: `pdo_mysql`, `mbstring`, `openssl`, `json`
- MySQL 5.7+ or MariaDB 10.4+
- Composer 2.x
- Apache / Nginx with `mod_rewrite`

---

## Installation

### 1. Clone the repository
```bash
git clone https://github.com/YOUR_USERNAME/kindfund-erp.git
cd kindfund-erp
```

### 2. Install PHP dependencies
```bash
composer install --optimize-autoloader
```

### 3. Configure environment
```bash
cp .env.example .env
```
Edit `.env` with your database credentials, JWT secret, and app URL.

> **Security:** Generate a strong JWT secret (min 32 chars) and a unique `APP_KEY`.

### 4. Create the database
```bash
mysql -u root -p -e "CREATE DATABASE kindfund_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p kindfund_erp < database/kindfund_erp.sql
```

### 5. Run migrations
```bash
mysql -u root -p kindfund_erp < database/migrations/2026_06_04_create_home_related_tables.sql
mysql -u root -p kindfund_erp < database/migrations/2026_06_19_sync_schema.sql
mysql -u root -p kindfund_erp < database/migrations/2026_06_27_admin_system_tables.sql
```

### 6. Seed default users
```bash
php database/seed_primary_users.php
```

### 7. Set up Apache virtual host (XAMPP example)
Point document root to `/kindfund/public/` and ensure `.htaccess` rewrite rules are active.

---

## Project Structure

```
kindfund/
├── app/
│   ├── Controllers/
│   │   ├── Api/          # REST API controllers
│   │   └── Web/          # Page-rendering controllers
│   ├── Core/             # Router, Database, JWT, Request, Response
│   ├── Helpers/          # AuditLogger, ManagerData
│   ├── Middleware/       # AuthMiddleware
│   └── Services/         # Payroll, Mail, FileUpload, MonthlyReport
├── database/
│   ├── kindfund_erp.sql  # Full schema (57 tables)
│   ├── migrations/       # Incremental schema changes
│   └── seed_primary_users.php
├── public/               # Web root — index.php + assets
├── routes/
│   ├── api.php           # /api/v1/* endpoints
│   └── web.php           # Page routes by role
├── storage/
│   ├── backups/          # DB backups (gitignored)
│   ├── exports/          # Report exports (gitignored)
│   └── logs/             # PHP error log (gitignored)
├── views/
│   ├── admin/            # Super admin panel
│   ├── director/         # Director portal
│   ├── manager/          # Home manager portal
│   ├── finance/          # Finance officer portal
│   └── auth/             # Login, password reset
└── .github/workflows/    # GitHub Actions CI
```

---

## Admin Panel Modules

The `super_admin` portal at `/admin/*` includes:

| Route | Module |
|-------|--------|
| `/admin/dashboard` | System overview — live health, KPIs, recent activity |
| `/admin/backups` | Manual + scheduled auto-backups (DB dump via mysqldump) |
| `/admin/performance` | PHP memory, OPcache, log size, response time, incident log |
| `/admin/errors` | PHP error log viewer + database audit trail |
| `/admin/security` | Vulnerability scan, active sessions, failed logins, account unlock |
| `/admin/testing` | Live smoke tests against all API endpoints + DB bug tracker |
| `/admin/updates` | Changelog, dependency list, maintenance mode toggle |
| `/admin/users` | Full user CRUD — create, password reset, activate/deactivate |

---

## API Reference

All API endpoints are under `/api/v1/`. Authentication uses `Authorization: Bearer <token>`.

### Auth
```
POST /api/v1/auth/login
POST /api/v1/auth/refresh
POST /api/v1/auth/logout
GET  /api/v1/auth/me
```

### Admin System
```
GET  /api/v1/admin/overview
POST /api/v1/admin/backups/run
GET  /api/v1/admin/security
POST /api/v1/admin/autofix
GET  /api/v1/admin/audit-log
POST /api/v1/admin/bugs
```

See `routes/api.php` for the full list of ~80 endpoints.

---

## Security

- Passwords hashed with **Argon2id**
- **JWT** access tokens (1h expiry) + rotating refresh tokens (7d)
- Account lockout after 5 failed login attempts (30 min)
- CORS restricted to `APP_URL` origin
- Security headers: `X-Frame-Options: DENY`, `X-XSS-Protection`, `X-Content-Type-Options`
- Audit log records all user actions to `audit_logs` table
- `.env` is gitignored — secrets never committed

---

## Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/my-feature`
3. Commit your changes: `git commit -m 'Add my feature'`
4. Push: `git push origin feature/my-feature`
5. Open a Pull Request

---

## License

Proprietary — © Kindfund. All rights reserved.
