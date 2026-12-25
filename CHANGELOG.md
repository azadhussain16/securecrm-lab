# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-12-25

First public release candidate.

### Added

- Multi-tenant CRM built on Laravel 13 and MySQL 8 with Blade, Bootstrap 5 and jQuery.
- Tenant isolation through a global `TenantScope`, record-level visibility (`HasVisibility`) and per-module policies.
- Seven roles (Super Administrator, Organization Administrator, Manager, Sales Executive, Support Executive, Read-Only Auditor, Penetration Tester) and a 41-permission matrix.
- Modules: dashboard, organizations, users, teams, clients, contacts, leads (with conversion), opportunities (with discount approval workflow), support tickets, tasks, activities, documents, reports with CSV export, notifications, audit logs and system settings.
- Secure baseline controls: login throttling, generic authentication errors, session regeneration, a strong password policy, hashed single-use reset tokens, a nonce-based Content Security Policy and security headers, validated private document storage, CSV formula-injection protection.
- REST API v1 secured with Laravel Sanctum, with OpenAPI/Swagger documentation at `/api/documentation`.
- Deterministic, repeatable demo data (5 organizations, 28 accounts, 100+ clients, leads, opportunities, tickets, tasks, activities, documents, notifications and audit history).
- `php artisan demo:reset` and a Super Administrator demo reset action.
- Opt-in Security Lab (`LAB_MODE=vulnerable`) with 51 controlled assessment cases across 10 categories, isolated under `app/Lab`, restricted to private networks, refusing production, and individually switchable through `LAB_VULN_*` toggles.
- `php artisan lab:registry` to export the internal vulnerability register.
- Documentation: installation, architecture, database (ER diagram), demo accounts, security testing guide, vulnerability register, remediation guide, OWASP mapping, environment reset, dependencies, FAQ.
- Open-source project files: MIT license, contributing guide, code of conduct, security policy, issue and pull request templates.

[Unreleased]: https://github.com/azadhussain16/securecrm-lab/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/azadhussain16/securecrm-lab/releases/tag/v0.1.0
