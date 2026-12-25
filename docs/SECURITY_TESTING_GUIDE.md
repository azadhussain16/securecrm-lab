# Security Testing Guide

This guide prepares you to run an **authorized security assessment of your own local SecureCRM Lab instance**. It explains the application, the tooling and a methodology without giving away the answers: finding the weaknesses is the exercise.

> [!IMPORTANT]
> - Test **only** your own local or private lab instance (`127.0.0.1` or your private lab host).
> - Never point scanners, proxies or payloads at third-party systems.
> - The lab only behaves vulnerably when `LAB_MODE=vulnerable` (see [INSTALLATION.md](INSTALLATION.md#enabling-vulnerable-mode)).
> - Instructors: the answers are in [VULNERABILITY_REGISTER.md](VULNERABILITY_REGISTER.md) and [REMEDIATION_GUIDE.md](REMEDIATION_GUIDE.md).

- [1. Application architecture in brief](#1-application-architecture-in-brief)
- [2. Roles](#2-roles)
- [3. Logging in](#3-logging-in)
- [4. Using the application](#4-using-the-application)
- [5. Configuring Burp Suite or OWASP ZAP](#5-configuring-burp-suite-or-owasp-zap)
- [6. Inspecting requests and responses](#6-inspecting-requests-and-responses)
- [7. Assessing the API](#7-assessing-the-api)
- [8. Methodology checklist](#8-methodology-checklist)
- [9. Documenting findings](#9-documenting-findings)
- [10. Verifying fixes](#10-verifying-fixes)

---

## 1. Application architecture in brief

- **Stack:** Laravel 13 (PHP 8.4+), MySQL 8, Blade, Bootstrap 5 and jQuery AJAX.
- **Tenancy:** five organizations share one database. Every business record belongs to an organization, and users should only ever see their own organization's data.
- **Record visibility:** within an organization, administrators and auditors see everything, managers see their teams' records, and other users see only records assigned to them.
- **Interfaces:**
  - the web UI (session cookie and CSRF token)
  - a REST API at `/api/v1` (bearer tokens), documented with Swagger UI at `/api/documentation`
- **Business workflows:** lead qualification and conversion, opportunity stages with a discount approval step, ticket lifecycle, task assignment, document sharing.
- **Logging:** an audit log records logins and data changes, viewable by administrators and auditors.

More detail: [ARCHITECTURE.md](ARCHITECTURE.md).

## 2. Roles

| Role | Typical test perspective |
|---|---|
| Super Administrator | Platform owner. A useful baseline for "what an admin can see" |
| Organization Administrator | Tenant owner |
| Manager | Team-level access and approvals |
| Sales Executive | Low-privileged user with their own records |
| Support Executive | Limited user focused on tickets |
| Read-Only Auditor | Should never be able to modify data |
| Penetration Tester | Your default assessment account |

A strong assessment compares what **each role** can do, and what a user in **one organization** can reach in **another**.

## 3. Logging in

1. Open the lab: `http://127.0.0.1:8080` (Docker) or `http://127.0.0.1:8000` (manual).
2. Use any account from [DEMO_ACCOUNTS.md](DEMO_ACCOUNTS.md). The password is `Demo@12345`.
3. Recommended starting pair: `tester@acme.test` (your account) and `tester@globex.test` (a user in another tenant).
4. Keep several browser profiles or containers so you can stay logged in as different users at once.

## 4. Using the application

Before testing security, use the application as a normal user would and **map it**:

- Walk through every sidebar module and every button, modal, filter and export.
- Create records of your own: a client, contact, lead, opportunity, task and document.
- Follow the workflows end to end: qualify and convert a lead, move an opportunity through its stages, request an approval, resolve a ticket.
- Note every **identifier** that appears in URLs, forms and responses, and every place where **user input is stored and displayed** again.
- Check the Help Center, your profile, notifications and the API documentation.

Your records are kept until the environment is reset ([RESET_ENVIRONMENT.md](RESET_ENVIRONMENT.md)).

## 5. Configuring Burp Suite or OWASP ZAP

### Burp Suite

1. **Proxy → Options:** make sure the listener is `127.0.0.1:8080`. If the lab itself uses port 8080 (Docker), move Burp to `127.0.0.1:8081`, or change the lab port.
2. **Target → Scope:** add `http://127.0.0.1:<lab-port>` and enable "Show only in-scope items" and "Drop out-of-scope requests" in the proxy settings.
3. Configure your browser (or Burp's embedded Chromium) to use the proxy.
4. For HTTPS lab setups, install Burp's CA certificate (`http://burpsuite` → CA Certificate) in a dedicated test browser profile only.
5. Useful tools: **Repeater** (manual tampering), **Intruder** (controlled, low-rate fuzzing against your lab), **Comparer** (response differences), **Logger**, **Decoder**.

### OWASP ZAP

1. **Tools → Options → Network → Local Servers/Proxies:** `127.0.0.1:8090` (any free port).
2. Create a **Context** containing only `http://127.0.0.1:<lab-port>.*` and enable **Protected mode** so active attacks only hit in-scope URLs.
3. Add authentication to the context (form-based login at `/login`, with `email` and `password` fields and a CSRF token), or record a session manually.
4. Use the spider and AJAX spider to discover content, the passive scanner continuously, and the active scanner **only** inside the context.
5. Install ZAP's root CA certificate in a test browser profile if you use HTTPS.

> Keep scanner request rates modest. Even locally, a flood of requests makes results harder to interpret.

## 6. Inspecting requests and responses

For each request, look at:

- **Method and path:** which verbs are accepted? What happens with others?
- **Parameters:** query, form, JSON body, headers, cookies. Which are reflected, stored or used for lookups?
- **Identifiers:** sequential numbers, codes, file names.
- **State-changing requests:** are they protected against cross-site requests? Which HTTP methods do they use?
- **Responses:** status codes, error messages, response length and time differences, verbose errors, fields that the UI does not display.
- **Headers:** security headers, cookies and their attributes, caching, CORS, technology fingerprints.
- **Client-side code:** JavaScript sources and sinks, libraries and their versions, comments, hidden form fields.

Browser developer tools (Network, Application/Storage, Sources, Console) complement the proxy.

## 7. Assessing the API

1. Read the documented API at `/api/documentation` (Swagger UI).
2. Obtain a token:

   ```bash
   curl -s -X POST http://127.0.0.1:8080/api/v1/auth/login \
     -H 'Accept: application/json' \
     -d email=tester@acme.test -d password='Demo@12345' -d device_name=assessment
   ```

3. Call endpoints with `Authorization: Bearer <token>` and `Accept: application/json`, using Postman, Insomnia, curl or Burp Repeater.
4. Repeat the requests with tokens for **different roles** and **different organizations**, and with **no token**.
5. Think about the API inventory: is the documented API the only one the application serves?
6. Compare response fields with what each role should see, and try fields the documentation does not list.

## 8. Methodology checklist

Work through these areas and record evidence for every confirmed issue. The hints describe *what to check*, not *where it fails*.

### A. Authentication

- [ ] What password policy is enforced server-side, compared with what the UI suggests?
- [ ] Do login and password-reset responses differ for existing and non-existing accounts (message, status, length, timing)?
- [ ] What happens after many failed logins for one account?
- [ ] How are reset tokens generated, delivered, stored and expired? Can they be reused?
- [ ] Does the session identifier change at login? Is the session really ended at logout?
- [ ] How long does an idle session stay valid?

### B. Authorization

- [ ] Can a user read or change records that are not assigned to them? Records in another organization?
- [ ] Are there administrative pages or functions that do not check the caller's role?
- [ ] Can a user change their own privileges?
- [ ] Do parameters such as identifiers or organization references let you step outside your tenant?

### C. Injection

- [ ] Which inputs reach database queries? Test search, lookup, filter and sort features.
- [ ] Where is user input stored and later rendered to other users?
- [ ] Is any input reflected straight back in a page?
- [ ] Does any client-side script write URL-controlled data into the DOM?
- [ ] Are numeric, enumerated and range-limited fields validated server-side?

### D. CSRF and session security

- [ ] Which state-changing requests can be triggered cross-site?
- [ ] Do any state changes use GET?
- [ ] Check the cookie attributes (`HttpOnly`, `Secure`, `SameSite`, lifetime).

### E. File upload

- [ ] Which file types and sizes are actually accepted? Is validation based on the extension, the declared type or the content?
- [ ] How are uploaded files served back (inline or as an attachment, and with what content type)?
- [ ] Are document URLs guessable, and do they require authentication and ownership?
- [ ] Is file metadata (name, type) trusted and reflected?

### F. API security

- [ ] Object-level authorization on every resource and identifier.
- [ ] Function-level authorization on administrative operations.
- [ ] Excessive data exposure in responses.
- [ ] Mass assignment of fields that should not be writable.
- [ ] HTTP method handling and method override.
- [ ] Rate limiting and token lifetime.
- [ ] Error handling and information leakage.
- [ ] CORS behaviour for arbitrary origins.

### G. Security misconfiguration

- [ ] Security headers and Content Security Policy strength.
- [ ] Debug output and verbose errors.
- [ ] Forgotten files: backups, test pages, configuration copies (use content discovery with a small wordlist).
- [ ] Directory listings.

### H. Business logic

- [ ] Can record ownership be changed by someone who should not be able to?
- [ ] Can approval steps be skipped, or approved by the wrong person?
- [ ] Can monetary values or discounts be manipulated beyond business rules?
- [ ] Are workflow status transitions enforced server-side?

### I. Components

- [ ] Fingerprint client-side and server-side components and versions, then map them to public advisories (`npm audit`, retire.js, `composer audit`).

### J. Additional checks

- [ ] Redirect parameters and link handlers (open redirects).
- [ ] Features that make the server fetch a URL (SSRF). The lab only permits requests to its own local mock service.
- [ ] Are your attacks visible in the audit log? What is missing?
- [ ] Where do secrets and tokens travel or persist (URLs, logs, storage)?

## 9. Documenting findings

Use one record per finding:

```markdown
### F-01: <Concise title>

| Field | Value |
|---|---|
| Finding ID | F-01 |
| Severity | High (CVSS 3.1: 8.1, AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) |
| Category | OWASP A01:2021 Broken Access Control / API1:2023 |
| Affected URL / endpoint | `METHOD /path` (parameter `x`) |
| Affected role(s) | e.g. Sales Executive |
| Status | Open / Fixed / Retested |

**Description:** what the weakness is and why it exists.

**Steps to reproduce**
1. Log in as `tester@acme.test`.
2. Send request … (attach the raw request).
3. Observe … (attach the raw response or screenshot).

**Evidence:** request/response excerpts, screenshots (lab data only).

**Impact:** what an attacker could achieve, and against which data or tenants.

**Remediation:** a specific, actionable fix (code or configuration).

**Retest:** date, method and result after the fix.
```

Tips:

- Score with the [CVSS 3.1 calculator](https://www.first.org/cvss/calculator/3.1) and explain your vector choices.
- Map every finding to the OWASP Top 10 (2021) and, for API issues, the OWASP API Security Top 10 (2023).
- Redact tokens and session cookies in screenshots, even though they are lab values.
- Include an executive summary, scope, methodology, a findings table and an appendix of tools used.

## 10. Verifying fixes

Every lab weakness has a secure counterpart. To verify a remediation:

1. **Per-weakness toggle:** many cases can be disabled individually with a `LAB_VULN_*` variable (see [INSTALLATION.md](INSTALLATION.md#configuration-reference)). Set it to `false` in `.env`, run `php artisan optimize:clear`, then repeat the exact reproduction steps. The finding should no longer reproduce.
2. **Code fix:** apply your fix to the lab code under `app/Lab`, or replace the lab behaviour with the secure baseline implementation, then retest.
3. **Secure baseline:** set `LAB_MODE=safe` and clear the configuration. Lab-only routes must return 404, and the baseline features must enforce authentication, authorization, validation and secure headers.
4. **Regression:** run `php artisan test` so the secure baseline keeps working.
5. Record the retest result and evidence in the finding.

Reset to a clean dataset whenever needed: `php artisan demo:reset`.
