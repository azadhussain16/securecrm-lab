# Dependencies

This page lists SecureCRM Lab's direct dependencies, explains how to audit and upgrade them, and documents the one **intentionally outdated** component used for lab case SCL-DEP-01. Licenses are listed in [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md).

## Inventory (as of 0.1.0)

### Composer (PHP)

| Package | Constraint | Installed | Type |
|---|---|---|---|
| php | ^8.4 | 8.4+ (8.5 tested) | runtime |
| laravel/framework | ^13.17 | 13.49.0 | runtime |
| laravel/sanctum | ^4.5 | 4.5.0 | runtime |
| laravel/tinker | — | 3.2.0 | runtime |
| spatie/laravel-permission | ^8.6 | 8.6.7 | runtime |
| darkaonline/l5-swagger | ^12.0 | 12.0.1 | runtime |
| fakerphp/faker | — | 1.24.1 | dev |
| laravel/pail, laravel/pao, laravel/pint | — | 1.3.0 / 1.1.7 / 1.33.0 | dev |
| mockery/mockery | — | 1.6.15 | dev |
| nunomaduro/collision | — | 8.10.0 | dev |
| phpunit/phpunit | — | 12.5.50 | dev |

Faker is a dev dependency, but the seeders use it to generate demo data. Production-style installs that skip dev packages (`--no-dev`) must still seed with Faker available, so the Docker image installs dev dependencies.

### npm (frontend)

| Package | Installed | Type | Notes |
|---|---|---|---|
| bootstrap | 5.3.9 | runtime | UI |
| @popperjs/core | 2.11.8 | runtime | |
| bootstrap-icons | 1.13.2 | runtime | |
| jquery | 3.8.0 | runtime | main bundle |
| chart.js | 4.6.4 | runtime | |
| **jquery-legacy** (`npm:jquery@3.4.1`) | **3.4.1** | runtime | **intentionally outdated, SCL-DEP-01** |
| sass | 1.109.0 | dev | |
| vite | 8.4.6 | dev | |
| laravel-vite-plugin | 3.2.2 | dev | |
| concurrently | 10.1.0 | dev | |

## Controlled vulnerable component: SCL-DEP-01

| | |
|---|---|
| Package | `jquery-legacy`, an npm alias of `jquery@3.4.1` |
| Advisories | **CVE-2020-11022** and **CVE-2020-11023** (GHSA-gxr4-xjj5-5px2, GHSA-jpcq-cgw6-v4j6): XSS when HTML from untrusted sources is passed to jQuery DOM manipulation methods (`.html()`, `.append()`, …). Fixed in jQuery 3.5.0. |
| Severity | Moderate (CVSS 3.1 6.1–6.9) |
| RCE? | No. This is client-side XSS only, which follows the project rule of never including dependencies with known critical RCE issues. |
| Where it is used | Only by `resources/js/lab/help.js`, the Help Center page, which exists only in vulnerable mode. The main application bundle uses jQuery 3.8.0. |
| Expected tool output | `npm audit` reports **1 moderate** vulnerability (jquery). retire.js flags jQuery 3.4.1 on `/help`. |
| Remediation | Remove the alias from `package.json`, import `jquery` instead, and rebuild. |

No Composer package is intentionally outdated. `composer audit` should report no advisories.

## Audit commands

```bash
# PHP
composer audit                 # known security advisories (Packagist / GitHub advisory DB)
composer outdated --direct     # available updates for direct dependencies
composer outdated --direct --minor-only

# JavaScript
npm audit                      # advisories (expect 1 moderate: jquery-legacy)
npm audit --omit=dev           # runtime dependencies only
npm outdated                   # available updates

# Licenses
composer licenses
```

CI runs these checks informationally. The documented `jquery-legacy` advisory is expected and does not fail the build.

## Upgrade and verification process

1. **Branch:** `git switch -c chore/deps-YYYY-MM`.
2. **Review:** run `composer outdated --direct` and `npm outdated`. Read the changelogs for major versions (Laravel upgrade guide, Bootstrap migration notes).
3. **Update:**
   - PHP: `composer update <package> --with-dependencies` (or `composer update` for minor and patch releases).
   - JS: `npm update`, or `npm install <pkg>@<version>` for majors. Do **not** upgrade or remove `jquery-legacy` unless you are intentionally retiring SCL-DEP-01. If you do, update the register, the remediation guide, the OWASP mapping and this page.
4. **Rebuild:** `npm run build`, `php artisan optimize:clear`, `php artisan l5-swagger:generate`.
5. **Verify:**
   - `composer audit` reports nothing; `npm audit` reports only the documented case.
   - `php artisan test` passes.
   - `php artisan migrate:fresh --seed` succeeds.
   - Run a manual smoke test (login per role, dashboard, CRUD in each module, an upload and download, Swagger UI) in **safe** mode.
   - In **vulnerable** mode, confirm the lab cases still behave as documented, and that lab routes return 404 in safe mode.
6. **Document:** add a CHANGELOG entry listing the upgraded packages.
7. **PR:** open a pull request; CI must pass.
