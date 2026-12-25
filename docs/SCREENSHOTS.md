# Screenshots

All screenshots in `docs/screenshots/` are **genuine captures of the running SecureCRM Lab application** with seeded synthetic demo data. No mock-ups or third-party templates are used.

> Status: screenshots are captured as part of the release checklist. Any row marked _pending_ has not been captured yet and has no image file.

| # | Screen | File | Account | Mode | Status |
|---|---|---|---|---|---|
| 1 | Login page with demo accounts panel | `screenshots/01-login.png` | — | safe | pending |
| 2 | Dashboard | `screenshots/02-dashboard.png` | `admin@acme.test` | safe | pending |
| 3 | Organization management | `screenshots/03-organizations.png` | `superadmin@securecrm.test` | safe | pending |
| 4 | Client listing | `screenshots/04-clients.png` | `admin@acme.test` | safe | pending |
| 5 | Client details and timeline | `screenshots/05-client-details.png` | `admin@acme.test` | safe | pending |
| 6 | Lead management | `screenshots/06-leads.png` | `manager@acme.test` | safe | pending |
| 7 | User and role management | `screenshots/07-users.png` | `admin@acme.test` | safe | pending |
| 8 | Document management | `screenshots/08-documents.png` | `admin@acme.test` | safe | pending |
| 9 | API documentation (Swagger UI) | `screenshots/09-api-docs.png` | — | safe | pending |
| 10 | Security Lab overview (internal register) | `screenshots/10-security-lab.png` | `superadmin@securecrm.test` | vulnerable | pending |

## Capturing screenshots

1. Run a fresh environment: `php artisan demo:reset --force`.
2. Use a 1440×900 browser window at 100% zoom.
3. Sign in with the listed account and open the screen.
4. Save the PNG at the path above and change its status to _captured_.

Rules:

- Use only seeded demo data. No real names, emails or other personal data.
- Do not edit images beyond cropping.
- The Security Lab screenshot shows the instructor register. Keep it out of tester-facing material.

Once captured, the README can embed them, for example `![Dashboard](docs/screenshots/02-dashboard.png)`.
