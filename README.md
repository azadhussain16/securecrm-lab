# SecureCRM Lab

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)

**A deliberately vulnerable, multi-tenant CRM web application for learning, practicing and demonstrating web application penetration testing, OWASP vulnerabilities and security remediation.**

SecureCRM Lab looks and behaves like a commercial SaaS CRM: organizations, users, teams, clients, contacts, leads, opportunities, support tickets, tasks, documents, reports, notifications, audit logs and a REST API. Out of the box it runs a **secure baseline**. When you explicitly opt in to **vulnerable mode**, it adds a set of controlled, isolated, individually switchable weaknesses for authorized security assessment.

> [!CAUTION]
> ## ⚠️ Security disclaimer
>
> - This application **intentionally contains security vulnerabilities**.
> - It is designed **exclusively for authorized security testing, education and research**.
> - Run it **only in an isolated local or private lab environment** (your workstation or a private Docker network).
> - **Never expose it to the public internet.** Docker ports are bound to `127.0.0.1` by default, so keep it that way.
> - It must **never contain real customer information, real credentials or confidential data**. All seeded data is synthetic.
> - The vulnerable configuration (`LAB_MODE=vulnerable`) **must never be used in production**. The application refuses to start in vulnerable mode when `APP_ENV=production`.
> - Only test systems you own or are explicitly authorized to test. The authors accept no liability for misuse.

---

## Table of contents

- [Purpose and learning objectives](#purpose-and-learning-objectives)
- [Screenshots](#screenshots)
- [Technology stack](#technology-stack)
- [Key features](#key-features)
- [CRM modules](#crm-modules)
- [User roles](#user-roles)
- [Demo login credentials](#demo-login-credentials)
- [Installation](#installation)
  - [Docker (recommended)](#docker-installation-recommended)
  - [Manual Laravel installation](#manual-laravel-installation)
  - [Database setup and automatic seeding](#database-setup-and-automatic-seeding)
- [Accessing the application](#accessing-the-application)
- [Safe mode and vulnerable mode](#safe-mode-and-vulnerable-mode)
- [Available testing modules](#available-testing-modules)
- [OWASP coverage](#owasp-coverage)
- [Security testing tools compatibility](#security-testing-tools-compatibility)
- [Vulnerability documentation](#vulnerability-documentation)
- [Secure mode and remediation workflow](#secure-mode-and-remediation-workflow)
- [Troubleshooting](#troubleshooting)
- [Contributing](#contributing)
- [License](#license)

---

## Purpose and learning objectives

SecureCRM Lab was built as a practical target for an MSc Information Security project and for anyone learning application security. It lets you:

- **Practise end-to-end web and API penetration testing** against a realistic business application, not a set of isolated toy pages.
- **Recognise OWASP Top 10 (2021) and OWASP API Security Top 10 (2023) weaknesses** in context: authentication, access control, injection, session management, file handling, business logic, misconfiguration and vulnerable components.
- **Assess multi-tenant authorization**: tenant isolation, object-level and function-level access control across seven roles.
- **Document findings professionally** with severity ratings, evidence and remediation advice.
- **Remediate and retest**: every weakness has a secure counterpart and can be switched off individually to verify a fix.
- **Learn secure Laravel patterns** from the secure baseline (policies, tenant scoping, CSP nonces, throttling, validated uploads, API resources).

## Screenshots

Genuine screenshots captured from the running application with synthetic demo data. More in [docs/SCREENSHOTS.md](docs/SCREENSHOTS.md).

| Dashboard | Client details |
|---|---|
| ![Dashboard](docs/screenshots/02-dashboard.png) | ![Client details](docs/screenshots/05-client-details.png) |
| **Opportunities pipeline** | **API documentation** |
| ![Opportunities board](docs/screenshots/07-opportunities-board.png) | ![Swagger UI](docs/screenshots/10-api-documentation.png) |

![Login page with demo accounts](docs/screenshots/01-login.png)

## Technology stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.4+ (tested on 8.5), Laravel 13, Eloquent ORM |
| Database | MySQL 8 |
| Frontend | Blade templates, Bootstrap 5, Bootstrap Icons, jQuery, jQuery AJAX, Chart.js |
| Build | Vite, Sass, Composer, NPM |
| Authentication | Laravel session authentication; Laravel Sanctum personal access tokens for the API |
| Authorization | spatie/laravel-permission (roles and permissions) and Laravel policies |
| API docs | OpenAPI 3 via darkaonline/l5-swagger (Swagger UI) |
| Containers | Docker and Docker Compose |

## Key features

- Multi-tenant SaaS design with 5 seeded organizations and strict tenant isolation in the secure baseline
- Seven roles with a fine-grained permission matrix and record-level visibility (own / team / organization)
- Professional admin UI: sidebar navigation, dashboard cards and charts, searchable and filterable AJAX tables, modal forms, toast notifications
- Activity timelines, in-app notifications and a full audit log (logins, CRUD changes, IP address and user agent)
- Business workflows: lead qualification and conversion, opportunity stages with discount approval, ticket lifecycle, task assignment
- Secure document upload and download with type/MIME validation and private storage
- REST API v1 with token authentication and Swagger documentation
- Automatic, repeatable demo data with predictable accounts, plus a one-command environment reset
- Opt-in **Security Lab** with 51 documented, individually switchable assessment cases

## CRM modules

| Module | Highlights |
|---|---|
| Dashboard | KPIs, sales overview, pipeline by stage, lead sources, client statistics, upcoming tasks, recent activity, organization statistics (super admin) |
| Organizations | Listing, profile, settings, status (active / trial / suspended), seat limits, user assignment |
| Users and teams | Create and edit users, assign roles, activate or deactivate, team membership, user profiles |
| Clients and contacts | Client listing and details, company and contact information, account manager, status and tier, notes, documents, activity timeline, ownership transfer |
| Leads | Creation, assignment, status workflow, sources and ratings, conversion to client, contact and opportunity, history |
| Opportunities | Value, discount, expected close date, sales stage, owner, approval workflow, list and board views, history |
| Support tickets | Priorities, categories, assignment, status lifecycle, internal notes |
| Tasks and activities | Task creation and assignment, due dates, priority and status, comments, reminders; call/email/meeting/note activities |
| Documents | Upload, download, categories, ownership, visibility (private / team / organization) |
| Reports | Client, lead, sales, user activity and organization reports with charts and CSV export |
| Notifications | In-app notifications, task reminders, assignment and status updates |
| Audit logs | Login history, CRUD history with old and new values, IP address and timestamp |
| REST API | Authentication, users, organizations, clients, leads, opportunities, tasks, documents, reports |

## User roles

| Role | Summary |
|---|---|
| Super Administrator | Manages all organizations and users, system-wide reports, system settings and the demo data reset |
| Organization Administrator | Manages their organization, its users, teams and all organization records and reports |
| Manager | Manages assigned teams, sees team records, assigns leads and tasks, approves discounted deals |
| Sales Executive | Manages assigned clients, leads and opportunities; adds notes and activities |
| Support Executive | Views assigned clients, manages support tickets, adds internal notes |
| Read-Only Auditor | Views organization records, reports and audit history; cannot modify business records |
| Penetration Tester | Sales-level access plus tickets, intended for running authorized assessments |

The full permission matrix is in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md#roles-and-permissions).

## Demo login credentials

Every seeded account uses the same dummy password: **`Demo@12345`**

| Email | Role | Organization |
|---|---|---|
| `superadmin@securecrm.test` | Super Administrator | System |
| `admin@acme.test` | Organization Administrator | Acme Corporation |
| `manager@acme.test` | Manager | Acme Corporation |
| `sales@acme.test` | Sales Executive | Acme Corporation |
| `support@acme.test` | Support Executive | Acme Corporation |
| `auditor@acme.test` | Read-Only Auditor | Acme Corporation |
| `tester@acme.test` | Penetration Tester | Acme Corporation |

The same six role accounts exist for **Globex Industries** (`@globex.test`) and **Initech Solutions** (`@initech.test`) to demonstrate tenant separation. Northwind Traders and Contoso Health have additional accounts. See [docs/DEMO_ACCOUNTS.md](docs/DEMO_ACCOUNTS.md) for the complete list of 28 accounts. The login page also shows the key accounts, and you can click one to fill in the form.

All names, companies, emails (`*.test`) and records are fictional.

## Installation

### Docker installation (recommended)

```bash
git clone https://github.com/azadhussain16/securecrm-lab.git
cd securecrm-lab
cp .env.example .env
docker compose up -d --build
```

On first start the container initialization automatically installs dependencies, generates the application key, runs the migrations, seeds the demo data and accounts, and generates the API documentation. Once it finishes, open **<http://127.0.0.1:8080>**.

All published ports are bound to `127.0.0.1`. See [docs/INSTALLATION.md](docs/INSTALLATION.md) for details, logs and options.

### Manual Laravel installation

Requirements: PHP 8.4+ (with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`), Composer 2, Node.js 20+ and npm, MySQL 8.

```bash
git clone https://github.com/azadhussain16/securecrm-lab.git
cd securecrm-lab
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
# edit .env: DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan migrate --seed
php artisan l5-swagger:generate
php artisan serve        # http://127.0.0.1:8000
```

Create the MySQL database and user first, for example:

```sql
CREATE DATABASE securecrm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'securecrm'@'localhost' IDENTIFIED BY 'change-me-local-only';
GRANT ALL ON securecrm.* TO 'securecrm'@'localhost';
```

### Database setup and automatic seeding

| Command | Purpose |
|---|---|
| `php artisan migrate --seed` | Create the schema and seed roles, permissions, demo organizations, accounts and data |
| `php artisan db:seed --class=DemoDataSeeder` | Re-seed demo data. It is repeatable and does not duplicate records; tester-created records (`is_demo = false`) are kept |
| `php artisan demo:reset` | Drop everything and rebuild the demo environment after confirmation (`--force` skips the prompt; refuses to run in production) |

The seed produces 5 organizations, 28 users, 102 clients, 203 contacts, 55 leads, 34 opportunities, 32 support tickets, 105 tasks, 238 activities, 31 documents (safe sample files), notifications and audit history. See [docs/RESET_ENVIRONMENT.md](docs/RESET_ENVIRONMENT.md).

## Accessing the application

| What | URL (Docker) | URL (manual) |
|---|---|---|
| Web application | <http://127.0.0.1:8080> | <http://127.0.0.1:8000> |
| Demo accounts page | `/demo-accounts` | `/demo-accounts` |
| API documentation (Swagger UI, v1) | `/api/documentation` | `/api/documentation` |
| REST API base | `/api/v1` | `/api/v1` |

## Safe mode and vulnerable mode

| Setting | Behaviour |
|---|---|
| `LAB_MODE=safe` (**default**) | Secure baseline only. No lab routes are registered and no insecure behaviour is active. |
| `LAB_MODE=vulnerable` (explicit opt-in) | Lab routes and behaviours are registered on top of the baseline for authorized assessment. |

Safeguards around vulnerable mode:

- **It refuses to boot when `APP_ENV=production`.**
- **It only answers loopback and private-network clients** (`LAB_ALLOWED_NETWORKS`, default `127.0.0.0/8, ::1, 10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16`).
- **External integrations are mocked:** mail goes to the log and the internal metadata service is a local mock.
- **Uploaded files are never stored under the public web root** and are never executed.
- **Weaknesses can be switched off one by one** with `LAB_VULN_*` environment variables, for example `LAB_VULN_USER_ENUM=false`, so a fix can be retested in isolation. See [config/securecrm.php](config/securecrm.php).

To enable vulnerable mode, set `LAB_MODE=vulnerable` in `.env` and restart the application (`php artisan config:clear` if you cache configuration).

## Available testing modules

The lab covers the following categories. Exact locations are deliberately not listed here: discovering them is part of the exercise.

| Category | Areas assessed |
|---|---|
| A. Authentication | Password policy, account enumeration, brute-force protection, password reset, session handling, logout |
| B. Authorization | Object-level and function-level access control, horizontal and vertical privilege escalation, tenant isolation, administrative functions |
| C. Injection | SQL injection, stored, reflected and DOM-based XSS, input validation, output encoding |
| D. CSRF and session security | CSRF protection, state-changing requests, cookie attributes, session fixation |
| E. File upload | Type and size validation, file access control, predictable URLs, metadata handling |
| F. API security | Authentication, BOLA/IDOR, data exposure, mass assignment, method handling, rate limiting, error handling, CORS |
| G. Security misconfiguration | Security headers, CSP, debug output, exposed artifacts, directory listing |
| H. Business logic | Ownership changes, approval workflows, value manipulation, status transitions |
| I. Dependency and component security | Outdated client-side components and advisory mapping |
| J. Additional checks | Open redirects, SSRF (against a local mock service only), logging and monitoring, sensitive data handling |

## OWASP coverage

### OWASP Top 10 (2021)

| Category | Covered |
|---|---|
| A01 Broken Access Control | ✅ |
| A02 Cryptographic Failures | ✅ (sensitive data exposure) |
| A03 Injection | ✅ |
| A04 Insecure Design | ✅ |
| A05 Security Misconfiguration | ✅ |
| A06 Vulnerable and Outdated Components | ✅ |
| A07 Identification and Authentication Failures | ✅ |
| A08 Software and Data Integrity Failures | ✅ (mass assignment) |
| A09 Security Logging and Monitoring Failures | ✅ |
| A10 Server-Side Request Forgery | ✅ (local mock only) |

### OWASP API Security Top 10 (2023)

| Category | Covered |
|---|---|
| API1 Broken Object Level Authorization | ✅ |
| API2 Broken Authentication | ✅ |
| API3 Broken Object Property Level Authorization | ✅ |
| API4 Unrestricted Resource Consumption | ✅ |
| API5 Broken Function Level Authorization | ✅ |
| API6 Unrestricted Access to Sensitive Business Flows | ✅ |
| API7 Server Side Request Forgery | ✅ (local mock only) |
| API8 Security Misconfiguration | ✅ |
| API9 Improper Inventory Management | ✅ (undocumented legacy API version) |
| API10 Unsafe Consumption of APIs | ➖ not covered |

The detailed mapping and rationale are in [docs/OWASP_MAPPING.md](docs/OWASP_MAPPING.md).

## Security testing tools compatibility

| Tool | Use |
|---|---|
| Burp Suite (Community or Pro) | Intercepting proxy, Repeater, Intruder, Comparer |
| OWASP ZAP | Proxy, spider, passive and active scanning |
| sqlmap | Confirming injection points, **against your local lab only** |
| Postman / Insomnia / curl | API testing with bearer tokens |
| Browser developer tools | DOM, storage, cookies and network inspection |
| `npm audit`, retire.js, `composer audit` | Component and dependency analysis |

Scope every tool strictly to `127.0.0.1` (or your private lab host). See [docs/SECURITY_TESTING_GUIDE.md](docs/SECURITY_TESTING_GUIDE.md).

## Vulnerability documentation

| Document | Audience |
|---|---|
| [Security Testing Guide](docs/SECURITY_TESTING_GUIDE.md) | Testers: methodology, tool setup, reporting template (no spoilers) |
| [OWASP Mapping](docs/OWASP_MAPPING.md) | Category-level mapping and rationale |
| [Vulnerability Register](docs/VULNERABILITY_REGISTER.md) | Instructors and developers: full list with routes (**spoilers**) |
| [Remediation Guide](docs/REMEDIATION_GUIDE.md) | Root causes, secure implementations, fix verification (**spoilers**) |
| [Dependencies](docs/DEPENDENCIES.md) | Dependency inventory, audit and upgrade process |

## Secure mode and remediation workflow

1. Run an assessment with `LAB_MODE=vulnerable` and record findings using the template in the testing guide.
2. Apply a fix, or simulate one by setting the relevant `LAB_VULN_*` toggle to `false` (where available).
3. Restart the application (`php artisan config:clear`) and retest the finding.
4. Confirm the secure baseline by switching to `LAB_MODE=safe`: every lab route must return 404 and secure behaviour must apply.
5. Reset the environment with `php artisan demo:reset` when you want a clean slate.

## Troubleshooting

| Problem | Solution |
|---|---|
| `LAB_MODE=vulnerable` set as an environment variable has no effect with `php artisan serve` | `artisan serve` does not pass custom environment variables to its worker. Set `LAB_MODE` in `.env` instead, then `php artisan config:clear`. |
| File uploads fail with "unable to create a temporary file" | PHP cannot write to the system temp directory. Set `upload_tmp_dir` in `php.ini` to a writable folder such as `storage/framework/tmp`, or start PHP with `php -d upload_tmp_dir=storage/framework/tmp`. |
| `SQLSTATE[HY000] [2002]` / `[1045]` | Check that MySQL is running and that `DB_*` values in `.env` match the database user. With Docker use `DB_HOST=mysql`. |
| `Vite manifest not found` | Run `npm ci && npm run build`. |
| Swagger UI shows an empty or outdated spec | Run `php artisan l5-swagger:generate`. |
| Configuration changes are ignored | Run `php artisan optimize:clear`. |
| Want a clean environment | Run `php artisan demo:reset` (or `docker compose exec app php artisan demo:reset`). |

More answers are in [docs/FAQ.md](docs/FAQ.md).

## Contributing

Contributions are welcome: new CRM features, new controlled lab cases, documentation and tests. Please read [CONTRIBUTING.md](CONTRIBUTING.md) and the [Code of Conduct](CODE_OF_CONDUCT.md).

**Intentional training vulnerabilities are not security bugs.** To report a real security issue in the project itself (for example a safe-mode bypass or a committed secret), follow [SECURITY.md](SECURITY.md).

## License

Released under the [MIT License](LICENSE). Copyright (c) 2026 Azad Hussain.
Third-party components and their licenses are listed in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).

---

**SecureCRM Lab – Web Application Security Testing Environment.** Maintained by [Azad Hussain (@azadhussain16)](https://github.com/azadhussain16). For authorized, educational use in isolated environments only.
