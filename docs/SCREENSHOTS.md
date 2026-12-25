# Screenshots

All screenshots in `docs/screenshots/` are **genuine captures of the running SecureCRM Lab application** with seeded synthetic demo data. No mock-ups or third-party templates are used. They were captured on 2026-12-25 at 1440×900 (headless Chrome) from a freshly reset environment (`php artisan demo:reset --force`).

| # | Screen | File | Account | Mode |
|---|---|---|---|---|
| 1 | Login page with demo accounts panel | [01-login.png](screenshots/01-login.png) | — | safe |
| 2 | Dashboard | [02-dashboard.png](screenshots/02-dashboard.png) | `admin@acme.test` | safe |
| 3 | Organization management | [03-organizations.png](screenshots/03-organizations.png) | `superadmin@securecrm.test` | safe |
| 4 | Client listing | [04-clients.png](screenshots/04-clients.png) | `admin@acme.test` | safe |
| 5 | Client details and timeline | [05-client-details.png](screenshots/05-client-details.png) | `admin@acme.test` | safe |
| 6 | Lead management | [06-leads.png](screenshots/06-leads.png) | `admin@acme.test` | safe |
| 7 | Opportunities pipeline board | [07-opportunities-board.png](screenshots/07-opportunities-board.png) | `admin@acme.test` | safe |
| 8 | User and role management | [08-users-roles.png](screenshots/08-users-roles.png) | `admin@acme.test` | safe |
| 9 | Document management | [09-documents.png](screenshots/09-documents.png) | `admin@acme.test` | safe |
| 10 | API documentation (Swagger UI) | [10-api-documentation.png](screenshots/10-api-documentation.png) | — | safe |
| 11 | Tasks | [11-tasks.png](screenshots/11-tasks.png) | `admin@acme.test` | safe |
| 12 | Sales report | [12-reports.png](screenshots/12-reports.png) | `admin@acme.test` | safe |
| 13 | Audit logs | [13-audit-logs.png](screenshots/13-audit-logs.png) | `admin@acme.test` | safe |
| 14 | Security Lab overview (internal register) | [14-security-lab-overview.png](screenshots/14-security-lab-overview.png) | `superadmin@securecrm.test` | vulnerable |
| 15 | System settings showing lab mode | [15-system-settings-lab-mode.png](screenshots/15-system-settings-lab-mode.png) | `superadmin@securecrm.test` | vulnerable |

## Gallery

### Login
![Login page](screenshots/01-login.png)

### Dashboard
![Dashboard](screenshots/02-dashboard.png)

### Organizations
![Organization management](screenshots/03-organizations.png)

### Clients
![Client listing](screenshots/04-clients.png)
![Client details](screenshots/05-client-details.png)

### Leads and opportunities
![Lead management](screenshots/06-leads.png)
![Opportunities board](screenshots/07-opportunities-board.png)

### Users, documents, tasks, reports and audit
![User and role management](screenshots/08-users-roles.png)
![Document management](screenshots/09-documents.png)
![Tasks](screenshots/11-tasks.png)
![Sales report](screenshots/12-reports.png)
![Audit logs](screenshots/13-audit-logs.png)

### API documentation
![Swagger UI](screenshots/10-api-documentation.png)

### Security Lab (instructor view)
> The register is the internal instructor/developer reference. Keep it out of tester-facing material during an assessment.

![Security Lab register](screenshots/14-security-lab-overview.png)
![System settings in vulnerable mode](screenshots/15-system-settings-lab-mode.png)

## Re-capturing screenshots

1. Reset the environment: `php artisan demo:reset --force`.
2. Use a 1440×900 browser window at 100% zoom.
3. Sign in with the listed account, open the screen and save the PNG at the path above.

Rules:

- Use only seeded demo data. No real names, emails or other personal data.
- Do not edit images beyond cropping.
