# Third-Party Notices

SecureCRM Lab is distributed under the [MIT License](LICENSE). It depends on the third-party packages listed below, each distributed under its own license. The list covers **direct** dependencies; their transitive dependencies are installed by Composer and npm, and their license texts ship inside `vendor/` and `node_modules/`.

To produce a full, current inventory:

```bash
composer licenses
npx license-checker --summary   # optional, not installed by default
```

## PHP (Composer)

| Package | Version | License | Purpose |
|---|---|---|---|
| laravel/framework | 13.49.0 | MIT | Application framework |
| laravel/sanctum | 4.5.0 | MIT | API token authentication |
| laravel/tinker | 3.2.0 | MIT | REPL |
| spatie/laravel-permission | 8.6.7 | MIT | Roles and permissions |
| darkaonline/l5-swagger | 12.0.1 | MIT | OpenAPI / Swagger UI (bundles swagger-php and swagger-ui, MIT / Apache-2.0) |
| fakerphp/faker *(dev)* | 1.24.1 | MIT | Synthetic demo data generation |
| laravel/pail *(dev)* | 1.3.0 | MIT | Log tailing |
| laravel/pao *(dev)* | 1.1.7 | MIT | Development tooling |
| laravel/pint *(dev)* | 1.33.0 | MIT | Code style |
| mockery/mockery *(dev)* | 1.6.15 | BSD-3-Clause | Test doubles |
| nunomaduro/collision *(dev)* | 8.10.0 | MIT | CLI error reporting |
| phpunit/phpunit *(dev)* | 12.5.50 | BSD-3-Clause | Test framework |

## JavaScript and CSS (npm)

| Package | Version | License | Purpose |
|---|---|---|---|
| bootstrap | 5.3.9 | MIT | UI framework |
| @popperjs/core | 2.11.8 | MIT | Dropdown and tooltip positioning |
| bootstrap-icons | 1.13.2 | MIT | Icons |
| jquery | 3.8.0 | MIT | DOM and AJAX |
| chart.js | 4.6.4 | MIT | Charts |
| jquery-legacy (`npm:jquery@3.4.1`) | 3.4.1 | MIT | **Intentionally outdated** component for lab case SCL-DEP-01 (vulnerable mode only) |
| sass *(dev)* | 1.109.0 | MIT | SCSS compilation |
| vite *(dev)* | 8.4.6 | MIT | Asset bundling |
| laravel-vite-plugin *(dev)* | 3.2.2 | MIT | Laravel/Vite integration |
| concurrently *(dev)* | 10.1.0 | MIT | Development scripts |

## Attribution requirements

- **MIT** packages require their copyright and permission notice to be kept in copies or substantial portions of the software. This is satisfied by the license files shipped in `vendor/` and `node_modules/` and by this notice.
- **BSD-3-Clause** packages (PHPUnit, Mockery) are development-only and are not part of built application assets.
- **Bootstrap Icons** fonts are MIT-licensed and are bundled into `public/build` by Vite.
- Swagger UI assets served by l5-swagger are licensed under Apache-2.0. Their notice is in `vendor/swagger-api/swagger-ui/LICENSE`.

## Synthetic data

All organizations, people, emails (`*.test`), phone numbers, documents and records produced by the seeders are fictional. Sample documents in `database/fixtures/documents/` were generated for this project and are released under the project's MIT license.
