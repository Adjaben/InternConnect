# InternLink

A production-oriented Internship Hub that intelligently connects students and graduates to internship opportunities.

## Tech stack

- **Frontend:** HTML5, CSS3, JavaScript (ES6), Bootstrap 5
- **Backend:** PHP 8+ (PDO, sessions, prepared statements)
- **Database:** MySQL

## Features

- Secure auth: register, login, logout, email verification, forgot/reset password
- Student profiles with skills, interests, GPA, resume upload, and preferences
- Company profiles with logo/gallery, opportunity posting, applicant management
- Advanced search & filters (GPA, degree, location, industry, remote/hybrid, skills, salary, etc.)
- Smart recommendation engine (0–100 scores)
- Match breakdown + estimated acceptance probability
- Notifications, saved jobs, company bookmarks
- Admin panel: users, companies, opportunities, analytics, site settings

## Setup

### 1. Requirements

- PHP 8.0+ with PDO MySQL extension
- MySQL 5.7+ / MariaDB 10.3+
- Apache (XAMPP / WAMP / Laragon) or PHP built-in server

### 2. Install

1. Place this folder in your web root (e.g. `htdocs/intern_connect` or `www/intern_connect`).
2. Create the database:

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/sample_data.sql
```

3. Update `includes/config.php`:

```php
define('APP_URL', 'http://localhost:8000'); // adjust to your path
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'internlink');
```

4. Ensure `uploads/` subfolders are writable by the web server.

5. Open `http://localhost/intern_connect` in your browser.

### PHP built-in server (alternative)

```bash
cd intern_connect
php -S localhost:8080
```

Then set `APP_URL` to `http://localhost:8080`.

## Demo accounts

| Role    | Email                     | Password     |
|---------|---------------------------|--------------|
| Admin   | admin@internlink.com      | Admin@123    |
| Student | ama.mensah@example.com    | Student@123  |
| Company | hr@techghana.com          | Company@123  |

### FYEI staff (Credit Facility dashboards — option B)

Import after the base schema:

```bash
mysql -u root -p internlink < database/fyei_schema.sql
mysql -u root -p internlink < database/fyei_sample_data.sql
```

| Role | Email | Password |
|------|-------|----------|
| Super Admin | superadmin@fyei.local | Fyei@123 |
| Project Analyst | pa1@fyei.local | Fyei@123 |
| Credit Analyst | ca1@fyei.local | Fyei@123 |

FYEI module lives under `/fyei/`. Milestone 2 delivers foundation schema, shared dashboard shell, and role routing. Dashboards D1–D3 and wizard nav follow in later milestones.

## Project structure

```
/
├── index.php, login.php, register.php, …   # Public & student pages
├── company/                                # Company module
├── admin/                                  # Admin panel
├── includes/                               # Config, auth, helpers, recommendation engine
├── assets/css|js|images                    # Frontend assets
├── uploads/                                # User uploads
└── database/                               # schema.sql + sample_data.sql
```

## Recommendation engine

`includes/recommendation_engine.php` scores opportunities using weighted factors:

- Skills (30%)
- Education / GPA / degree (15%)
- Experience (10%)
- Location / remote / hybrid (15%)
- Interests & industry (15%)
- Search history / saved / applied similarity (15%)

Acceptance probability blends candidate score, competition (positions vs applicants), and company hiring rate.

## Security

- Password hashing via `password_hash` / `password_verify`
- CSRF tokens on all POST forms
- XSS escaping via `e()`
- PDO prepared statements
- Session hardening (httponly, samesite, regenerate on login)

## Mail

With `MAIL_ENABLED = false`, verification and reset emails are written to `uploads/documents/mail_log.txt` for local testing.

## License

Built for internship / educational use (InternLink).
