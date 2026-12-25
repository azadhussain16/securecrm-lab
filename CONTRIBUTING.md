# Contributing to SecureCRM Lab

Thanks for helping improve SecureCRM Lab! This guide covers the development setup, coding standards and how to add CRM features or new controlled security assessment cases.

By participating you agree to follow the [Code of Conduct](CODE_OF_CONDUCT.md). Report real security issues in the project privately as described in [SECURITY.md](SECURITY.md), not in public issues.

## Development environment

```bash
git clone https://github.com/azadhussain16/securecrm-lab.git
cd securecrm-lab
composer install
npm ci
cp .env.example .env
php artisan key:generate
# configure DB_* for a local MySQL 8 database
php artisan migrate --seed
php artisan l5-swagger:generate
npm run dev        # Vite dev server (or `npm run build`)
php artisan serve
```

Docker users can run `docker compose up -d --build` instead (see [docs/INSTALLATION.md](docs/INSTALLATION.md)).

Useful commands:

| Command | Purpose |
|---|---|
| `php artisan test` | Run the test suite |
| `./vendor/bin/pint` | Format PHP code (Laravel Pint, PSR-12 based) |
| `php artisan demo:reset --force` | Rebuild the demo database |
| `php artisan lab:registry --output=docs/VULNERABILITY_REGISTER.md` | Regenerate the vulnerability register |
| `composer audit` / `npm audit` | Dependency advisories (one moderate npm advisory is expected, see [docs/DEPENDENCIES.md](docs/DEPENDENCIES.md)) |

## Coding standards

- **PHP:** PSR-12 via Laravel Pint (`./vendor/bin/pint --test` must pass). Follow existing Laravel conventions: thin controllers, policies for authorization, `$request->validate()` with explicit rules, Eloquent relationships.
- **Blade:** escape all output with `{{ }}`. Unescaped output (`{!! !!}`) is only allowed inside `resources/views/lab/**` for documented lab cases.
- **JavaScript:** jQuery in `resources/js/app.js`. Use data attributes (`data-ajax`, `data-table-url`, `data-chart`) rather than inline scripts; inline scripts must carry `nonce="{{ Vite::cspNonce() }}"`.
- **CSS:** Bootstrap 5 utilities first; shared styles in `resources/scss/app.scss`.
- **Data:** synthetic only. Use `*.test` emails and fictional names; never add real personal data or real credentials, even in tests.
- Keep the **secure baseline secure**. Insecure code belongs only in `app/Lab/**` and `resources/views/lab/**`.

## Branching and commits

| Branch | Purpose |
|---|---|
| `main` | Stable, releasable code |
| `feature/<short-name>` | New CRM functionality |
| `fix/<short-name>` | Bug fixes |
| `lab/<case-id>-<short-name>` | New or changed lab assessment cases |
| `docs/<short-name>` | Documentation only |

Use [Conventional Commits](https://www.conventionalcommits.org/):

```
feat(leads): add bulk assignment
fix(documents): reject empty uploads
lab(SCL-INJ-07): add stored XSS case in ticket subjects
docs(testing-guide): clarify ZAP scope configuration
test(api): cover tenant isolation for tasks
```

## Adding a CRM module

1. **Migration:** add an `organization_id` foreign key, an `is_demo` boolean and indexes.
2. **Model:** use `BelongsToOrganization` (tenant scope), `HasVisibility` (declare `$ownerColumns`) and `Auditable`. Keep `$fillable` explicit and exclude `organization_id` and `is_demo`.
3. **Permissions:** add them to `App\Support\Permissions::ALL` and to the role matrix in `forRole()`.
4. **Policy:** extend `App\Policies\TenantRecordPolicy` (or write a dedicated policy).
5. **Controller:** use `$this->authorize(...)`, `Model::visibleTo($user)` for listings and `$this->respond()` for AJAX/redirect responses.
6. **Views:** follow the existing pattern (`index`, `_table` AJAX partial, `_form` modal, `show`), using the `x-page-header`, `x-modal`, `x-badge`, `x-empty-state` and `x-sort-link` components.
7. **Routes:** add them to `routes/web.php` (and `routes/api.php` with an API Resource if exposed), plus a sidebar entry in `resources/views/partials/sidebar.blade.php`.
8. **Demo data:** add a factory and seeding in `DemoDataSeeder`, with deterministic data marked `is_demo = true`.
9. **Tests:** feature tests for authorization, tenant isolation and validation.

## Adding a controlled security assessment case

Every lab case must be **isolated, documented, switchable and safe**.

1. **Register it:** add an entry to `App\Lab\Registry\VulnerabilityRegistry::definitions()` with a unique ID (`SCL-<AREA>-NN`), category, module, endpoint, severity, impact, testing objective, remediation, OWASP 2021 and API 2023 mapping, and an optional toggle.
2. **Implement it only under `app/Lab`:**
   - routes in `app/Lab/routes/web-*.php` or `app/Lab/routes/api-*.php` (loaded only in vulnerable mode, after `routes/web.php`)
   - controllers in `app/Lab/Http/Controllers/**`, views in `resources/views/lab/**`
   - UI entry points in shared views must be wrapped in `@if (\App\Lab\Lab::enabled())` and must look like normal product features, with no hints.
3. **Add a toggle (recommended):** add a key under `vulns` in `config/securecrm.php` (`LAB_VULN_*` env var) and check it with `Lab::active('key')`, falling back to secure behaviour when it is off.
4. **Respect the safety rules:**
   - no real command execution, arbitrary file write or read, or executable uploads
   - outbound requests only to the local mock service
   - no destructive actions outside disposable lab data
   - no real secrets in fixtures
5. **Document it:**
   - regenerate `docs/VULNERABILITY_REGISTER.md` (`php artisan lab:registry --output=docs/VULNERABILITY_REGISTER.md`)
   - add a section to `docs/REMEDIATION_GUIDE.md`
   - update `docs/OWASP_MAPPING.md`
   - add a CHANGELOG entry
   - do **not** add route-level spoilers to `README.md` or `docs/SECURITY_TESTING_GUIDE.md`
6. **Test it:** at minimum, assert the case route returns **404 in safe mode** and that the secure baseline behaviour is unaffected. CI runs in safe mode.

## Writing tests

- Tests live in `tests/Feature` and `tests/Unit` and run with `php artisan test`.
- Use `RefreshDatabase`. Seed `RolesAndPermissionsSeeder` and build the minimal world you need (see `tests/Concerns`).
- Cover authorization (allowed and denied roles), tenant isolation (other-organization records return 404), validation errors (422) and audit or notification side effects where relevant.
- Never rely on real network access or external services.

## Documenting a security fix

When you harden the secure baseline or fix a reported issue:

1. Describe the root cause and the fix in the pull request.
2. Add or extend a regression test.
3. Update `docs/REMEDIATION_GUIDE.md` if the secure implementation location changes.
4. Add a CHANGELOG entry under **Security**, crediting the reporter if they agree.

## Pull requests

1. Fork the repository and create a branch from `main`.
2. Make focused changes with tests and documentation.
3. Run `./vendor/bin/pint --test`, `php artisan test` and `npm run build` locally.
4. Open a pull request using the template and describe what changed, why, and how it was tested.
5. A maintainer reviews it. CI must pass before merge.

Questions? Open a [discussion or issue](https://github.com/azadhussain16/securecrm-lab/issues). Thank you!
