# Architecture

SecureCRM Lab is a traditional Laravel MVC application: server-rendered Blade views, enhanced with jQuery AJAX, plus a token-authenticated JSON API. There is no SPA framework.

- [High-level overview](#high-level-overview)
- [Directory layout](#directory-layout)
- [Multi-tenancy](#multi-tenancy)
- [Roles and permissions](#roles-and-permissions)
- [Request lifecycle and security controls](#request-lifecycle-and-security-controls)
- [Frontend](#frontend)
- [REST API](#rest-api)
- [Audit logging and notifications](#audit-logging-and-notifications)
- [Security Lab isolation](#security-lab-isolation)
- [Mock services](#mock-services)

## High-level overview

```mermaid
flowchart LR
    Browser -- "HTML / AJAX (session + CSRF)" --> Web[Web routes<br/>routes/web.php]
    Client[API client] -- "Bearer token" --> API[API v1<br/>routes/api.php]
    Web --> MW[Middleware<br/>auth · active · SecurityHeaders]
    API --> MWA[Middleware<br/>auth:sanctum · active · throttle]
    MW --> C[Controllers]
    MWA --> CA[Api\V1 controllers + Resources]
    C --> P[Policies + Permissions]
    CA --> P
    P --> M[Eloquent models<br/>TenantScope · HasVisibility · Auditable]
    M --> DB[(MySQL 8)]
    M --> AL[Audit log]
    C --> N[Database notifications]
    subgraph Lab [Security Lab: LAB_MODE=vulnerable only]
        LR[app/Lab/routes/*.php] --> LC[app/Lab controllers]
    end
    Browser -. "overrides / extra routes" .-> LR
```

## Directory layout

```
app/
  Console/Commands/      demo:reset, tasks:remind, lab:registry
  Http/
    Controllers/         secure baseline web controllers
    Controllers/Api/V1/  secure REST API
    Controllers/Auth/    login, logout, password reset
    Middleware/          SecurityHeaders, EnsureUserIsActive, ForceJsonResponse
    Resources/           API resources (field whitelists)
  Lab/                   ← every intentional weakness lives here
    Http/Controllers/    Auth, Modules, Api/V0, Admin, HelpCenter, Artifact, Redirect, Registry
    Http/Middleware/     RestrictLabToPrivateNetworks, WeakenSecurityHeaders, LegacyApiCors
    Providers/           LabServiceProvider
    Registry/            VulnerabilityRegistry (internal register)
    Services/            MockMetadataService
    fixtures/            synthetic "backup" artifacts (fake values)
    routes/              web-core.php, web-modules.php, api-v0.php
    Lab.php, LabGuard.php
  Models/                Eloquent models + Concerns (BelongsToOrganization, HasVisibility, Auditable) + Scopes/TenantScope
  Notifications/         CrmNotification (database channel)
  Policies/              TenantRecordPolicy + per-model policies
  Services/              AuditLogger, DemoAccounts, DemoResetService
  Support/               Tenant, Roles, Permissions, PasswordRules
  View/Components/       Badge
config/securecrm.php     lab mode, toggles, demo settings
database/                migrations, factories, seeders, fixtures/documents
resources/views/         Blade (layouts, partials, components, modules, lab/)
resources/js, scss       jQuery app + Bootstrap theme; js/lab/help.js (lab only)
routes/                  web.php, api.php, console.php
tests/                   Feature + Unit tests
```

## Multi-tenancy

SecureCRM uses a **shared database with an `organization_id` column** on every tenant-owned table.

| Layer | Implementation |
|---|---|
| Tenant resolution | `App\Support\Tenant::id()` returns the authenticated user's `organization_id` (web or Sanctum guard). Super Administrators have no organization, so they are unrestricted. `Tenant::as()` and `Tenant::bypass()` exist for seeders and system tasks. |
| Query isolation | The `BelongsToOrganization` trait adds the global `TenantScope` (`WHERE organization_id = ?`) to every query and fills `organization_id` on create. Route model binding is therefore tenant-scoped, so another tenant's ID returns **404**. |
| Record visibility | The `HasVisibility` trait adds `visibleTo($user)` and `isVisibleTo($user)`. Super admins, org admins and auditors see the whole tenant; managers see records owned by members of the teams they manage; everyone else sees records they own or are assigned (`$ownerColumns`). Clients are also visible to support staff through assigned tickets. Documents add `organization` / `team` / `private` visibility. |
| Users | Users are **not** globally scoped, because the auth guard must resolve them before a tenant is known. `UserController`, `UserPolicy` and API v1 restrict users explicitly with `User::inOrganization()`. |
| Explicit bypass | `Model::acrossTenants()` removes the scope. In the secure baseline it is used only by seeders and system code; lab code uses it deliberately. |

## Roles and permissions

Roles and permissions use `spatie/laravel-permission`. `Gate::before` grants Super Administrators every ability. Policies combine a permission check with tenant and visibility checks (`App\Policies\TenantRecordPolicy`).

Permission matrix (from `App\Support\Permissions::forRole()`):

| Permission | Super Admin | Org Admin | Manager | Sales | Support | Auditor | Pen Tester |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|
| organizations.manage | ✔ | | | | | | |
| organizations.view-own / update-own | ✔ | ✔ | | | | view | |
| users.view | ✔ | ✔ | ✔ | | | ✔ | |
| users.manage | ✔ | ✔ | | | | | |
| teams.view | ✔ | ✔ | ✔ | | | ✔ | |
| teams.manage | ✔ | ✔ | | | | | |
| clients.view | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| clients.create / update | ✔ | ✔ | ✔ | ✔ | | | ✔ |
| clients.delete / transfer | ✔ | ✔ | | | | | |
| notes.create | ✔ | ✔ | ✔ | ✔ | ✔ | | ✔ |
| leads.view / create / update / convert | ✔ | ✔ | ✔ | ✔ | | view | ✔ |
| leads.delete / assign | ✔ | ✔ | ✔ | | | | |
| opportunities.view / create / update | ✔ | ✔ | ✔ | ✔ | | view | ✔ |
| opportunities.delete / approve | ✔ | ✔ | ✔ | | | | |
| tickets.view | ✔ | ✔ | ✔ | | ✔ | ✔ | ✔ |
| tickets.create / update | ✔ | ✔ | | | ✔ | | |
| tasks.view / create / update | ✔ | ✔ | ✔ | ✔ | ✔ | view | ✔ |
| tasks.delete / assign | ✔ | ✔ | ✔ | | | | |
| documents.view / upload | ✔ | ✔ | ✔ | ✔ | ✔ | view | ✔ |
| documents.delete | ✔ | ✔ | ✔ | | | | |
| reports.view | ✔ | ✔ | ✔ | ✔ | | ✔ | ✔ |
| reports.export | ✔ | ✔ | ✔ | | | | |
| reports.organization | ✔ | ✔ | | | | ✔ | |
| audit.view | ✔ | ✔ | | | | ✔ | |
| system.settings / system.reset | ✔ | | | | | | |

Additional policy rules:

- An approver cannot approve their own opportunity.
- Organization admins can only assign organization-level roles.
- Users cannot change their own role.
- A lead can only be converted from `qualified`.
- Assigning work to another user requires the matching `*.assign` / `clients.transfer` permission, and the target must be an active user in the same tenant.

## Request lifecycle and security controls

Secure baseline controls:

| Control | Where |
|---|---|
| Session authentication, login throttling (5 attempts per email + IP), generic errors, session regeneration | `App\Http\Controllers\Auth\LoginController` |
| Logout: session invalidation and CSRF token rotation | `LoginController::logout` |
| Password reset through Laravel's password broker (hashed, 60-minute, single-use tokens), with responses that don't reveal whether an account exists | `Auth\PasswordResetController` |
| Password policy: min. 10 characters, mixed case, numbers, symbols | `App\Support\PasswordRules` |
| Deactivated users and suspended organizations are signed out | `EnsureUserIsActive` middleware (`active`) |
| CSRF protection on all web state changes | Laravel web middleware group |
| Security headers: nonce-based CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, COOP, HSTS on HTTPS | `App\Http\Middleware\SecurityHeaders` |
| Session cookie: HttpOnly, SameSite=Lax, 120-minute lifetime | `config/session.php` |
| Output encoding with `{{ }}` everywhere, plus chart data passed through `data-*` attributes | Blade views |
| Validated document uploads: extension allow-list plus server-detected MIME, size limit, UUID file names on a private disk, attachment-only downloads with nosniff | `DocumentController`, `Api\V1\DocumentController` |
| CSV formula-injection neutralisation | `ReportController::export` |
| Mass-assignment protection with explicit `$fillable` and validated whitelists | Models, controllers |

## Frontend

- `resources/js/app.js` implements the AJAX conventions:
  - `form[data-ajax]`: submit through AJAX with JSON validation errors and toasts
  - `[data-action-url]`: action and delete buttons
  - `[data-table-url]` with `[data-table-filter]`: server-rendered table partials with filters, sorting and pagination
  - `[data-edit-modal]`: edit modals
  - `canvas[data-chart]`: Chart.js configured from JSON attributes, with no inline script
- The Bootstrap theme lives in `resources/scss/app.scss`. Everything is built by Vite.

## REST API

| | API v1 (secure baseline) | API v0 (Security Lab, vulnerable mode only) |
|---|---|---|
| Base path | `/api/v1` | `/api/v0` |
| Auth | Sanctum bearer tokens with expiry; login throttled | Sanctum tokens without expiry; no throttling; some endpoints unauthenticated |
| Authorization | Policies, `visibleTo`, tenant scope | Deliberately weakened |
| Output | API Resources exposing whitelisted fields | Raw models |
| Documentation | Swagger UI at `/api/documentation` | Undocumented "legacy" version, discovered during assessment |

v1 resources: `auth` (login, logout, me), `users`, `organizations` / `organization`, `clients`, `leads`, `opportunities`, `tasks`, `documents` (including upload and download), `reports/summary`. OpenAPI attributes live in `app/OpenApi` and `app/Http/Controllers/Api`.

## Audit logging and notifications

- **Audit logs:**
  - The `Auditable` trait writes `created`, `updated` and `deleted` events with old and new values, excluding password, remember token and API key.
  - `AuditLogger::event()` records logins, failed logins, lockouts, logouts, password resets and changes, role changes, downloads and exports, along with the user, organization, URL, method, IP address and user agent.
  - Audit logs are append-only and are filtered by organization when viewed.
- **Notifications:** `App\Notifications\CrmNotification` uses only the `database` channel. It covers assignments, transfers, approval requests and decisions, and task reminders (`php artisan tasks:remind`, scheduled hourly). No email or external notification is ever sent.

## Security Lab isolation

```mermaid
flowchart TB
    Boot[Application boot] --> G{LAB_MODE}
    G -- safe --> Safe[Secure baseline only<br/>no lab routes / middleware]
    G -- vulnerable --> Env{APP_ENV=production?}
    Env -- yes --> Fail[LabGuard throws: refuse to boot]
    Env -- no --> Prov[LabServiceProvider]
    Prov --> RT[Runtime config: session lifetime, cookie flags, debug<br/>per LAB_VULN_* toggle]
    Prov --> GM[Global middleware:<br/>RestrictLabToPrivateNetworks + WeakenSecurityHeaders]
    Prov --> Routes[After routes/web.php is loaded:<br/>load app/Lab/routes/*.php<br/>same URI + method overrides secure route]
```

Design rules:

1. **Single switch:** `App\Lab\Lab::enabled()` is true only when `LAB_MODE=vulnerable` and not in production. `Lab::active('toggle')` additionally checks `config('securecrm.vulns.*')`.
2. **Code isolation:** insecure code exists only in `app/Lab/**`, `resources/views/lab/**` and `resources/js/lab/**`. The secure controllers are never modified to become vulnerable.
3. **Route overriding:** `LabServiceProvider` registers lab routes inside `$app->booted()`, after `routes/web.php`. A lab route with the same method and URI replaces the secure one (for example `POST /login`), and new routes add lab-only features (for example `/api/v0/*` or `/help`). `api-*.php` files get the `api` prefix and middleware group; the others get `web`.
4. **Safety controls:**
   - `LabGuard::assertSafeEnvironment()` blocks production.
   - `RestrictLabToPrivateNetworks` returns 403 to non-private clients.
   - SSRF is limited to the local mock service.
   - Uploads are stored outside `public/` with random names.
   - Fixtures contain only fake values.
5. **UI hooks:** a few shared views include lab partials (for example `lab.hooks.client-actions`) wrapped in `@if (\App\Lab\Lab::enabled())`. The timeline renders rich text only through `lab.partials.rich-text` in vulnerable mode.
6. **Internal register:** `App\Lab\Registry\VulnerabilityRegistry` is shown only to Super Administrators at `/_lab/registry` in vulnerable mode. It returns 404 for everyone else and is never linked. Export it with `php artisan lab:registry`.
7. **Retest by toggle:** setting a `LAB_VULN_*` variable to `false` makes the lab code fall back to secure behaviour, either by delegating to the secure controller or skipping the weakened config.

## Mock services

| Integration | Lab implementation |
|---|---|
| Email (password reset, etc.) | `MAIL_MAILER=log`, written to `storage/logs/laravel.log` |
| Notifications | Database channel only |
| Cloud metadata endpoint (SSRF target) | `App\Lab\Services\MockMetadataService` at `/_internal/metadata/*`. It answers loopback requests only and returns synthetic values. |
| Outbound HTTP | Restricted to the hosts in `securecrm.mock_service_hosts` (`127.0.0.1`, `localhost`, `mock-service`) |

See also: [DATABASE.md](DATABASE.md) · [SECURITY_TESTING_GUIDE.md](SECURITY_TESTING_GUIDE.md)
