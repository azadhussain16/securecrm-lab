# OWASP Mapping

This document maps the Security Lab assessment cases to the **OWASP Top 10 (2021)** and the **OWASP API Security Top 10 (2023)** and explains each mapping. Case IDs refer to the [Vulnerability Register](VULNERABILITY_REGISTER.md) (instructor reference). The primary mapping for each case is the `owasp` / `api` value in `app/Lab/Registry/VulnerabilityRegistry.php`. Secondary relationships are noted in the text.

> Spoiler level: this page names case IDs and themes but not routes. Testers who want a blind assessment should read only the coverage tables.

## Coverage summary

| OWASP Top 10 (2021) | Cases | API Top 10 (2023) | Cases |
|---|:-:|---|:-:|
| A01 Broken Access Control | 12 | API1 BOLA | 1 (+ related A01 cases) |
| A02 Cryptographic Failures | 2 | API2 Broken Authentication | 2 |
| A03 Injection | 5 | API3 Broken Object Property Level Authorization | 4 |
| A04 Insecure Design | 10 | API4 Unrestricted Resource Consumption | 3 |
| A05 Security Misconfiguration | 9 | API5 Broken Function Level Authorization | 2 |
| A06 Vulnerable and Outdated Components | 1 | API6 Unrestricted Access to Sensitive Business Flows | 4 |
| A07 Identification and Authentication Failures | 8 | API7 Server Side Request Forgery | 1 |
| A08 Software and Data Integrity Failures | 1 | API8 Security Misconfiguration | 5 |
| A09 Security Logging and Monitoring Failures | 1 | API9 Improper Inventory Management | 1 (SCL-API-09) |
| A10 Server-Side Request Forgery | 1 | API10 Unsafe Consumption of APIs | not covered |

Total: **51 cases**.

---

## OWASP Top 10 (2021)

### A01:2021 Broken Access Control

**Cases:** SCL-AUTHZ-01, SCL-AUTHZ-02, SCL-AUTHZ-03, SCL-AUTHZ-04, SCL-AUTHZ-05, SCL-AUTHZ-06, SCL-AUTHZ-07, SCL-CSRF-01, SCL-CSRF-02, SCL-FILE-03, SCL-BL-01, SCL-ADD-01

**Why:** these cases let users act outside their intended permissions.

- **IDOR / BOLA (AUTHZ-01, -02):** records are fetched by ID without tenant or ownership checks.
- **Missing function-level checks (AUTHZ-03, -07):** administrative functions don't verify the caller's role.
- **Privilege escalation (AUTHZ-04, -05):** vertical through a tampered role parameter; horizontal on tasks.
- **Tenant isolation bypass (AUTHZ-06):** the tenant is taken from client input.
- **Unauthenticated file access (FILE-03).**
- **Unauthorized ownership change (BL-01).**
- **CSRF (CSRF-01, -02):** OWASP 2021 explicitly lists CSRF under A01.
- **Open redirect (ADD-01):** grouped under A01 as "unvalidated redirects" in OWASP's CWE mapping (CWE-601).

### A02:2021 Cryptographic Failures

**Cases:** SCL-API-02, SCL-ADD-04

**Why:** A02 covers sensitive data exposure.

- **SCL-API-02:** discloses password hashes, remember tokens, organization API keys and tax identifiers.
- **SCL-ADD-04:** reset tokens are stored and logged in plain text, and secrets travel in URLs (CWE-312, CWE-598).

Secondary: SCL-AUTH-04 (predictable, unhashed tokens).

### A03:2021 Injection

**Cases:** SCL-INJ-01, SCL-INJ-02, SCL-INJ-03, SCL-INJ-04, SCL-INJ-05

**Why:**

- **SQL injection (INJ-01):** input is concatenated into a `WHERE` clause (CWE-89).
- **ORDER BY injection (INJ-02).**
- **XSS:** OWASP 2021 folded cross-site scripting into A03 (CWE-79). INJ-03 is stored, INJ-04 reflected, INJ-05 DOM-based.

Secondary: SCL-FILE-01 enables stored XSS through uploaded HTML or SVG.

### A04:2021 Insecure Design

**Cases:** SCL-INJ-06, SCL-FILE-01, SCL-FILE-02, SCL-FILE-04, SCL-API-05, SCL-API-08, SCL-BL-02, SCL-BL-03, SCL-BL-04, SCL-BL-05

**Why:** these are missing or flawed design controls rather than implementation slips.

- **Business rules not enforced server-side:** approval only exists in the UI (BL-02), no separation of duties (BL-03), no workflow state machine (BL-04), no re-approval on value changes and no discount ceiling (BL-05), no range validation (INJ-06).
- **Upload design trusts client data** (FILE-01, -04) **and has no resource limits** (FILE-02, API-05).
- **Unsafe defaults (API-08):** new users default to an administrative role.

### A05:2021 Security Misconfiguration

**Cases:** SCL-SESS-01, SCL-API-04, SCL-API-06, SCL-API-07, SCL-CFG-01, SCL-CFG-02, SCL-CFG-03, SCL-CFG-04, SCL-CFG-05

**Why:** insecure configuration of the application stack:

- missing headers and a weak CSP (CFG-01, -02)
- debug mode and verbose errors (CFG-03, API-06)
- backup and test artifacts left reachable (CFG-04)
- directory listing (CFG-05)
- permissive CORS (API-07)
- unrestricted HTTP verbs and method override (API-04)
- insecure cookie flags (SESS-01)

### A06:2021 Vulnerable and Outdated Components

**Cases:** SCL-DEP-01

**Why:** a page loads jQuery 3.4.1, which is affected by CVE-2020-11022 and CVE-2020-11023. It is a controlled, documented example; the main bundle uses current jQuery. See [DEPENDENCIES.md](DEPENDENCIES.md).

### A07:2021 Identification and Authentication Failures

**Cases:** SCL-AUTH-01 to SCL-AUTH-07, SCL-API-01

**Why:** these match A07's list directly:

- weak passwords (AUTH-01, CWE-521)
- account enumeration (AUTH-02, CWE-204)
- automated attacks without throttling (AUTH-03, CWE-307)
- weak credential recovery (AUTH-04, CWE-640)
- session fixation (AUTH-05, CWE-384)
- improper session invalidation (AUTH-06, CWE-613)
- excessive session lifetime (AUTH-07)
- missing authentication on endpoints (API-01, CWE-306)

### A08:2021 Software and Data Integrity Failures

**Cases:** SCL-API-03

**Why:** unvalidated mass assignment lets clients modify object attributes and relationships (organization, activation state, role) that should be integrity-protected (CWE-915, listed under A08).

### A09:2021 Security Logging and Monitoring Failures

**Cases:** SCL-ADD-03

**Why:** failed lab logins and legacy API actions are not audited, so brute force, enumeration and data tampering go undetected (CWE-778). Compare with the secure baseline, which logs `login_failed`, `login_locked` and all model changes.

### A10:2021 Server-Side Request Forgery

**Cases:** SCL-ADD-02

**Why:** the server fetches a user-supplied URL and can reach an internal-only metadata service (CWE-918). For lab safety, outbound requests are restricted to the local mock service; the lesson is internal resource access, not internet pivoting.

---

## OWASP API Security Top 10 (2023)

### API1:2023 Broken Object Level Authorization

**Cases:** SCL-AUTHZ-02 (primary).
**Related:** the same pattern in web endpoints (SCL-AUTHZ-01, SCL-FILE-03, SCL-BL-01) and `/clients/{id}` operations in the legacy API (SCL-API-04).
**Why:** API objects are retrieved by sequential ID without checking that the caller's tenant or role allows access.

### API2:2023 Broken Authentication

**Cases:** SCL-AUTH-02, SCL-API-01
**Why:** account existence can be checked without credentials, and some API endpoints need no authentication.
**Related:** SCL-AUTH-03 and SCL-API-05 (unthrottled login, non-expiring tokens).

### API3:2023 Broken Object Property Level Authorization

**Cases:** SCL-AUTHZ-04, SCL-INJ-06, SCL-API-02, SCL-API-03
**Why:** API3 merges *excessive data exposure* (API-02: sensitive properties returned) and *mass assignment* (API-03, AUTHZ-04: privileged properties writable). INJ-06 lets clients write property values outside the allowed domain.

### API4:2023 Unrestricted Resource Consumption

**Cases:** SCL-AUTH-03, SCL-FILE-02, SCL-API-05
**Why:** there are no limits on request rate (login and API) or upload size, which allows brute force and storage exhaustion.

### API5:2023 Broken Function Level Authorization

**Cases:** SCL-AUTHZ-03, SCL-API-08
**Why:** administrative user-management operations are available to any authenticated caller, and created users get privileged roles by default.

### API6:2023 Unrestricted Access to Sensitive Business Flows

**Cases:** SCL-BL-02, SCL-BL-03, SCL-BL-04, SCL-BL-05
**Why:** sensitive sales flows (closing discounted deals, approvals, lead status, deal value) can be driven directly through requests that bypass the intended business process.

### API7:2023 Server Side Request Forgery

**Cases:** SCL-ADD-02
**Why:** same as A10, through a JSON endpoint that takes a URL parameter.

### API8:2023 Security Misconfiguration

**Cases:** SCL-INJ-02, SCL-API-04, SCL-API-06, SCL-API-07, SCL-CFG-01
**Why:** API8 covers missing hardening, permissive CORS, verbose errors, unnecessary HTTP verbs and missing security headers. INJ-02 is listed because unvalidated query parameters are an API8 "improper input handling" concern in addition to A03.

### API9:2023 Improper Inventory Management

**Cases:** SCL-API-09 (and, by extension, the legacy API cases SCL-API-01 to SCL-API-08).
**Why:** an older, undocumented API version (`v0`) runs alongside the documented `v1` with weaker controls. Discovering an undocumented API version is the core API9 scenario.

### API10:2023 Unsafe Consumption of APIs

**Not covered.** The lab does not consume third-party APIs (all integrations are mocked for safety). A future case could simulate trusting data from the mock partner service without validation.

---

## CWE quick reference

| Case | CWE |
|---|---|
| AUTH-01 | CWE-521 |
| AUTH-02 | CWE-204 |
| AUTH-03 | CWE-307 |
| AUTH-04 | CWE-640 |
| AUTH-05 | CWE-384 |
| AUTH-06 | CWE-613 |
| AUTH-07 | CWE-613 |
| AUTHZ-01, AUTHZ-02, FILE-03 | CWE-639 |
| AUTHZ-03, AUTHZ-07 | CWE-285 |
| AUTHZ-04 | CWE-269 |
| AUTHZ-05 | CWE-639 |
| AUTHZ-06 | CWE-566 |
| INJ-01, INJ-02 | CWE-89 |
| INJ-03, INJ-04, INJ-05 | CWE-79 |
| INJ-06 | CWE-20 |
| CSRF-01, CSRF-02 | CWE-352 |
| SESS-01 | CWE-1004 / CWE-1275 |
| FILE-01 | CWE-434 |
| FILE-02 | CWE-400 |
| FILE-04 | CWE-646 |
| API-02 | CWE-213 |
| API-03 | CWE-915 |
| API-04 | CWE-650 |
| API-05 | CWE-770 |
| API-06, CFG-03 | CWE-209 |
| API-07 | CWE-942 |
| API-08 | CWE-276 |
| CFG-01 | CWE-693 |
| CFG-02 | CWE-1021 / CWE-693 |
| CFG-04 | CWE-530 |
| CFG-05 | CWE-548 |
| BL-01 to BL-05 | CWE-840 / CWE-841 |
| DEP-01 | CWE-1104 |
| ADD-01 | CWE-601 |
| ADD-02 | CWE-918 |
| ADD-03 | CWE-778 |
| ADD-04 | CWE-312 / CWE-598 |
