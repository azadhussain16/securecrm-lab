# Remediation Guide

> **Instructor / developer reference – spoilers.** For each Security Lab case this guide gives the root cause, where the vulnerable code and the secure baseline live, how to fix it and how to verify the fix.

## General workflow

1. **Reproduce** the finding in vulnerable mode (`LAB_MODE=vulnerable`).
2. **Fix** it:
   - **Toggle** (where one exists): set the `LAB_VULN_*` variable to `false`. The lab code falls back to secure behaviour.
   - **Code fix:** edit the lab implementation under `app/Lab/**` so it matches the secure baseline described below.
   - **Remove the override:** delete or comment out the lab route in `app/Lab/routes/*.php`. The secure route in `routes/web.php` / `routes/api.php` then applies again, because lab routes only override when they are registered.
3. Run `php artisan optimize:clear`.
4. **Retest** with the original reproduction steps, and run `php artisan test`.
5. **Confirm the baseline:** `LAB_MODE=safe` disables every case at once.

Toggle variables map to `config('securecrm.vulns.*')`. See [INSTALLATION.md](INSTALLATION.md#configuration-reference).

---

## A. Authentication

### SCL-AUTH-01: Weak password policy
- **Root cause:** lab password endpoints validate with `min:4` and no complexity rules.
- **Vulnerable code:** `app/Lab/Http/Controllers/ProfileController.php` (`password`), `app/Lab/Http/Controllers/Auth/PasswordResetController.php`, `app/Lab/Http/Controllers/Api/V0/UserController.php` (`store`).
- **Secure baseline:** `App\Support\PasswordRules::strong()` (min 10, mixed case, numbers, symbols), used by `ProfileController`, `UserController`, `Auth\PasswordResetController` and `Api\V1\UserController`.
- **Fix:** use `PasswordRules::strong()` on every password-setting path. Consider adding `->uncompromised()`.
- **Verify:** setting the password `test` is rejected with 422 and a policy message.
- **Toggle:** `LAB_VULN_WEAK_PASSWORDS`

### SCL-AUTH-02: User enumeration
- **Root cause:** different messages for unknown email and wrong password; the reset flow says when a user doesn't exist; `/api/v0/users/check` answers `exists`.
- **Vulnerable code:** `app/Lab/Http/Controllers/Auth/LoginController.php`, `Auth/PasswordResetController.php`, `Api/V0/AuthController.php` (`login`, `check`).
- **Secure baseline:** `App\Http\Controllers\Auth\LoginController` ("These credentials do not match our records.") and `Auth\PasswordResetController::email` ("If an account exists…").
- **Fix:** return one generic message, the same status and similar timing (`Auth::attempt` always hashes). Remove the existence-check endpoint.
- **Verify:** responses for existing and non-existing emails are identical (use Burp Comparer).
- **Toggle:** `LAB_VULN_USER_ENUM` (web); remove the v0 route for the API.

### SCL-AUTH-03: No rate limiting or lockout
- **Root cause:** the lab login does not use `RateLimiter`, and the route has no `throttle` middleware.
- **Vulnerable code:** `app/Lab/Http/Controllers/Auth/LoginController.php`, `app/Lab/routes/web-core.php`, `Api/V0/AuthController.php`.
- **Secure baseline:** `Auth\LoginController` (5 attempts per email + IP, 300-second decay, `login_locked` audit) plus `throttle:20,1` on the route; API v1 login uses `throttle:5,1`.
- **Fix:** add `RateLimiter` checks keyed on email + IP and route throttling; log and alert on lockouts.
- **Verify:** the sixth rapid failed attempt returns "Too many login attempts".
- **Toggle:** `LAB_VULN_NO_LOGIN_THROTTLE`

### SCL-AUTH-04: Insecure password reset
- **Root cause:** the token is derived from email + hour (`md5`), stored in plain text, never expires and is reusable; the link is built from the request `Host` header and logged.
- **Vulnerable code:** `app/Lab/Http/Controllers/Auth/PasswordResetController.php`.
- **Secure baseline:** `Auth\PasswordResetController` using Laravel's `Password` broker (random 64-character token, hashed at rest, 60-minute expiry, deleted after use); links built with `route()` from `APP_URL`.
- **Fix:** use the broker; never trust `Host` (configure trusted hosts); never log tokens.
- **Verify:** tokens are random and single-use, expire, and links always point to `APP_URL`.
- **Toggle:** `LAB_VULN_INSECURE_RESET`

### SCL-AUTH-05: Session fixation
- **Root cause:** the lab login skips `$request->session()->regenerate()`.
- **Vulnerable code:** `app/Lab/Http/Controllers/Auth/LoginController.php`.
- **Secure baseline:** `Auth\LoginController::login` regenerates the session after authentication.
- **Fix:** regenerate the session ID on every privilege change (login, role change).
- **Verify:** the session cookie value changes after login.
- **Toggle:** `LAB_VULN_SESSION_FIXATION`

### SCL-AUTH-06: Inadequate logout
- **Root cause:** logout only expires the client cookie; the server-side session remains authenticated.
- **Vulnerable code:** `app/Lab/Http/Controllers/Auth/LoginController.php` (`logout`).
- **Secure baseline:** `Auth\LoginController::logout`: `Auth::logout()`, `session()->invalidate()`, `regenerateToken()`.
- **Fix:** invalidate the server session; also revoke remember-me and API tokens where appropriate.
- **Verify:** replaying the old session cookie after logout redirects to `/login`.
- **Toggle:** `LAB_VULN_WEAK_LOGOUT`

### SCL-AUTH-07: Excessive session lifetime
- **Root cause:** `LabServiceProvider` sets `session.lifetime = 43200` (30 days) and `expire_on_close = false`.
- **Vulnerable code:** `app/Lab/Providers/LabServiceProvider.php`.
- **Secure baseline:** `config/session.php` (`SESSION_LIFETIME=120`).
- **Fix:** use a short idle timeout, consider an absolute timeout, and re-authenticate for sensitive actions.
- **Verify:** the session cookie `Max-Age` is about 7200 seconds, and the session expires after the idle period.
- **Toggle:** `LAB_VULN_INSECURE_COOKIES`

## B. Authorization

### SCL-AUTHZ-01: IDOR in printable client profile
- **Root cause:** `Client::acrossTenants()->findOrFail($id)` with no policy check.
- **Vulnerable code:** `app/Lab/Http/Controllers/Modules/LabClientController.php` (`print`).
- **Secure baseline:** `ClientController::show`, which uses tenant-scoped route model binding and `$this->authorize('view', $client)` (`ClientPolicy` + `HasVisibility`).
- **Fix:** bind `{client}` through the scoped model and authorize `view`.
- **Verify:** another tenant's ID returns 404; an unassigned same-tenant client returns 403.
- **Toggle:** none (remove the route or fix the code).

### SCL-AUTHZ-02: BOLA in the legacy API
- **Root cause:** v0 controllers use `acrossTenants()` and no policies.
- **Vulnerable code:** `app/Lab/Http/Controllers/Api/V0/ClientController.php`, `OpportunityController.php`, `UserController.php`.
- **Secure baseline:** `App\Http\Controllers\Api\V1\*`: scoped binding, `$this->authorize()`, `visibleTo()`.
- **Fix:** apply the tenant scope and policies to every lookup; retire v0.
- **Verify:** a token from tenant A cannot read tenant B IDs (404).
- **Toggle:** none.

### SCL-AUTHZ-03: Broken function level authorization
- **Root cause:** v0 user create and delete have no permission checks.
- **Vulnerable code:** `app/Lab/Http/Controllers/Api/V0/UserController.php` (`store`, `destroy`).
- **Secure baseline:** `Api\V1\UserController` and `UserController`, which authorize `create` / `delete` (`users.manage`) through `UserPolicy`.
- **Fix:** authorize every function.
- **Verify:** a Sales or Auditor token gets 403.
- **Toggle:** none.

### SCL-AUTHZ-04: Vertical privilege escalation through profile update
- **Root cause:** the lab profile update honours a `role` input and calls `syncRoles()`.
- **Vulnerable code:** `app/Lab/Http/Controllers/ProfileController.php` (`update`).
- **Secure baseline:** `App\Http\Controllers\ProfileController::update` only accepts name, phone, job title and bio; role changes go only through `UserController` with `UserPolicy::assignRole`.
- **Fix:** whitelist the fields; ignore or reject `role`.
- **Verify:** adding `role=org-admin` to the request leaves the role unchanged.
- **Toggle:** none.

### SCL-AUTHZ-05: Horizontal privilege escalation on tasks
- **Root cause:** `GET /tasks/{id}/complete` looks the task up across tenants with no policy check.
- **Vulnerable code:** `app/Lab/Http/Controllers/Modules/LabTaskController.php`.
- **Secure baseline:** `TaskController::status` (POST, CSRF, `authorize('update', $task)`).
- **Fix:** use a POST route with scoped binding and policy authorization.
- **Verify:** completing another user's task returns 403 or 404.
- **Toggle:** none.

### SCL-AUTHZ-06: Tenant bypass in client export
- **Root cause:** the `organization_id` query parameter selects the tenant.
- **Vulnerable code:** `LabClientController::export`.
- **Secure baseline:** `ReportController::export('clients')` derives the tenant from the authenticated user (`TenantScope`) and requires `reports.export`.
- **Fix:** never accept a tenant identifier from the client.
- **Verify:** the `organization_id` parameter is ignored and only your own tenant's rows are exported.
- **Toggle:** none.

### SCL-AUTHZ-07: Unprotected administrative functions
- **Root cause:** the admin export and system-info routes only use `auth`.
- **Vulnerable code:** `app/Lab/Http/Controllers/AdminController.php`, `app/Lab/routes/web-core.php`.
- **Secure baseline:** admin features such as `OrganizationController`, `UserController` and `SettingsController` authorize through policies and permissions (`organizations.manage`, `users.manage`, `system.settings`).
- **Fix:** add `permission:` middleware or policy checks; avoid exposing system internals at all.
- **Verify:** non-admins get 403.
- **Toggle:** none.

## C. Injection

### SCL-INJ-01: SQL injection in client lookup
- **Root cause:** `DB::select("… LIKE '%".$q."%' …")` concatenates the input into the query.
- **Vulnerable code:** `LabClientController::lookup`.
- **Secure baseline:** `SearchController`: query builder with bound parameters, LIKE wildcards escaped, `visibleTo()`.
- **Fix:** `Client::visibleTo($user)->where('company_name', 'like', '%'.$escaped.'%')->limit(10)`.
- **Verify:** a quote character returns no error, and boolean or UNION payloads have no effect (sqlmap finds nothing).
- **Toggle:** none.

### SCL-INJ-02: SQL injection in the API sort parameter
- **Root cause:** `orderByRaw($request->sort)`.
- **Vulnerable code:** `Api/V0/ClientController::index`.
- **Secure baseline:** `Controller::applySort()`, which whitelists columns and directions.
- **Fix:** whitelist sortable columns and use `orderBy($column, $dir)`.
- **Verify:** unknown sort values fall back to the default; no SQL errors.
- **Toggle:** none.

### SCL-INJ-03: Stored XSS in client notes
- **Root cause:** the lab note endpoint stores `properties.format = html`, and `lab.partials.rich-text` renders it with `{!! !!}`.
- **Vulnerable code:** `LabClientController::note`, `resources/views/lab/partials/rich-text.blade.php` (included from `activities/_item.blade.php` only when `Lab::enabled()`).
- **Secure baseline:** `ClientController::note` plus `activities/_item.blade.php`, which escapes with `{{ }}`; nonce-based CSP in `SecurityHeaders`.
- **Fix:** escape the output, or sanitise with an allow-list HTML purifier; keep a strict CSP.
- **Verify:** markup is shown as text and no script executes.
- **Toggle:** none (`LAB_VULN_MISSING_HEADERS=false` restores the CSP as defence in depth).

### SCL-INJ-04: Reflected XSS in Help Center search
- **Root cause:** the `topic` parameter is echoed unescaped.
- **Vulnerable code:** `app/Lab/Http/Controllers/HelpCenterController.php`, `resources/views/lab/help/index.blade.php`.
- **Secure baseline:** `search/index.blade.php` escapes the query.
- **Fix:** use `{{ $topic }}`.
- **Verify:** `?topic=<b>x</b>` renders literally.
- **Toggle:** none.

### SCL-INJ-05: DOM-based XSS
- **Root cause:** `resources/js/lab/help.js` writes `location.hash` with `.html()` / `innerHTML`.
- **Vulnerable code:** `resources/js/lab/help.js`.
- **Secure baseline:** `resources/js/app.js` uses `.text()` for user-controlled data (for example toasts).
- **Fix:** use `textContent` / `.text()` and validate the fragment against known article IDs.
- **Verify:** a crafted fragment is not interpreted as HTML.
- **Toggle:** none.

### SCL-INJ-06: Improper input validation on opportunities
- **Root cause:** the v0 PATCH uses `forceFill()` on unvalidated fields.
- **Vulnerable code:** `Api/V0/OpportunityController::update`.
- **Secure baseline:** `OpportunityController` and `Api\V1\OpportunityController`: amount 0–100,000,000, discount 0–40, enumerated stage, approval reset.
- **Fix:** validate types, ranges and enums.
- **Verify:** a negative amount or a discount of 100 returns 422.
- **Toggle:** none.

## D. CSRF and session

### SCL-CSRF-01: Missing CSRF protection on profile update
- **Root cause:** the lab route uses `withoutMiddleware(PreventRequestForgery::class)`.
- **Vulnerable code:** `app/Lab/routes/web-core.php`.
- **Secure baseline:** the web middleware group verifies CSRF tokens; a request without a token gets 419.
- **Fix:** remove the exemption; keep `SameSite=Lax` cookies.
- **Verify:** a cross-site form post returns 419.
- **Toggle:** none.

### SCL-CSRF-02: State change via GET
- **Root cause:** a task completion endpoint is exposed over GET.
- **Vulnerable code:** `LabTaskController::complete`.
- **Secure baseline:** `POST /tasks/{task}/status` (`TaskController::status`).
- **Fix:** use POST/PATCH with CSRF protection.
- **Verify:** GET no longer changes state (404 or 405).
- **Toggle:** none.

### SCL-SESS-01: Insecure cookie attributes
- **Root cause:** `LabServiceProvider` sets `session.http_only = false`, `same_site = null` and `secure = false`.
- **Vulnerable code:** `app/Lab/Providers/LabServiceProvider.php`.
- **Secure baseline:** `config/session.php`: HttpOnly, SameSite=Lax; set `SESSION_SECURE_COOKIE=true` behind HTTPS.
- **Fix:** restore secure defaults.
- **Verify:** `Set-Cookie` includes `HttpOnly; SameSite=Lax`, and `document.cookie` does not show the session cookie.
- **Toggle:** `LAB_VULN_INSECURE_COOKIES`

## E. File upload

### SCL-FILE-01 / SCL-FILE-02 / SCL-FILE-04: Quick upload
- **Root cause:**
  - only an extension deny-list is applied
  - the client MIME type (`getClientMimeType()`) is trusted
  - the size limit is 50 MB
  - the original file name is stored verbatim
- **Vulnerable code:** `app/Lab/Http/Controllers/Modules/LabDocumentController.php` (`quickUpload`).
- **Secure baseline:** `DocumentController::store` and `Api\V1\DocumentController::store`:
  - allow-list in `Document::ALLOWED_TYPES`
  - the detected MIME type must match the extension
  - double extensions rejected
  - `Document::MAX_SIZE_KB` (5 MB)
  - UUID storage names and a sanitised display name
- **Fix:** reuse the baseline validation; serve every file as an attachment with `nosniff`.
- **Verify:** `.html`, `.svg` and oversize uploads are rejected (422).
- **Toggle:** none.

### SCL-FILE-03: Predictable, unauthenticated document URLs
- **Root cause:** `/files/{id}/{name}` has no auth or policy check and serves files inline with the stored MIME type.
- **Vulnerable code:** `LabDocumentController::serve`.
- **Secure baseline:** `DocumentController::download`: authentication, `DocumentPolicy::download`, `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`, audit event.
- **Fix:** require authorization; use signed, expiring URLs for sharing.
- **Verify:** unauthenticated requests redirect to login or return 401/403, and other tenants' IDs return 404.
- **Toggle:** none.

## F. API security

### SCL-API-01: Missing authentication
- **Vulnerable code:** `Api/V0/AuthController` (`stats`, `check`), outside the `auth:sanctum` group in `app/Lab/routes/api-v0.php`.
- **Secure baseline:** `routes/api.php`: everything except login sits behind `auth:sanctum` + `active`.
- **Fix:** move the endpoints into an authenticated, authorized group, or remove them.
- **Verify:** requests without a token get 401.

### SCL-API-02: Excessive data exposure
- **Root cause:** raw models are returned with `makeVisible(['password', 'remember_token'])` and the organization's `api_key`.
- **Vulnerable code:** `Api/V0/UserController::show`, `ClientController`, `AuthController::stats`.
- **Secure baseline:** `App\Http\Resources\*` (for example `UserResource`, and `ClientResource`, which hides `tax_id` and `internal_notes` from roles that should not see them).
- **Fix:** return API Resources with explicit fields.
- **Verify:** no hashes, tokens or keys appear in any response.

### SCL-API-03: Mass assignment
- **Root cause:** `forceFill($request->except('id'))` and `syncRoles($request->role)`.
- **Vulnerable code:** `Api/V0/UserController::update`, `ClientController::handle` (PUT/PATCH).
- **Secure baseline:** `Api\V1\UserController::update`, which validates a whitelist and authorizes role assignment.
- **Fix:** validate and whitelist the input; never `forceFill` request data.
- **Verify:** `organization_id`, `is_active` and `role` in the body are ignored or rejected.

### SCL-API-04: Improper HTTP method restriction
- **Root cause:** `Route::any('/clients/{id}')` honours `_method=DELETE`, even on GET.
- **Vulnerable code:** `app/Lab/routes/api-v0.php`, `Api/V0/ClientController::handle`.
- **Secure baseline:** `Route::apiResource()` with explicit verbs in `routes/api.php`.
- **Fix:** register explicit verbs and disable method override for APIs.
- **Verify:** `GET ?_method=DELETE` no longer deletes; unsupported verbs get 405.

### SCL-API-05: No rate limiting, non-expiring tokens
- **Root cause:** no `throttle` middleware on v0; tokens are created with `expires_at = null`.
- **Vulnerable code:** `app/Lab/routes/api-v0.php`, `Api/V0/AuthController::login`.
- **Secure baseline:** `throttle:5,1` (login) and `throttle:60,1` (resources); v1 tokens expire (`sanctum.expiration`, or 480 minutes).
- **Fix:** add throttling and token expiry.
- **Verify:** bursts get 429, and tokens show an `expires_at`.

### SCL-API-06: Information leakage in errors
- **Root cause:** the v0 base controller returns the exception class, message, file, line and trace.
- **Vulnerable code:** `app/Lab/Http/Controllers/Api/V0/LegacyApiController.php`.
- **Secure baseline:** Laravel's JSON exception rendering with `APP_DEBUG=false` (generic messages).
- **Fix:** log details server-side and return generic errors.
- **Verify:** errors contain no paths or traces.
- **Toggle:** `LAB_VULN_VERBOSE_ERRORS`

### SCL-API-07: Permissive CORS
- **Root cause:** `LegacyApiCors` reflects any `Origin` with `Access-Control-Allow-Credentials: true`.
- **Vulnerable code:** `app/Lab/Http/Middleware/LegacyApiCors.php`.
- **Secure baseline:** `config/cors.php` (Laravel default, no credentialed wildcard).
- **Fix:** allow-list trusted origins.
- **Verify:** an arbitrary Origin is not reflected.
- **Toggle:** `LAB_VULN_PERMISSIVE_CORS`

### SCL-API-08: Weak access-control defaults
- **Root cause:** a missing `role` defaults to `org-admin`.
- **Vulnerable code:** `Api/V0/UserController::store`.
- **Secure baseline:** `UserController::store` and `Api\V1\UserController::store` require an explicit role that passes the `assignRole` policy.
- **Fix:** default to least privilege, or require a role.
- **Verify:** a user created without a role has no administrative permissions.

## G. Security misconfiguration

### SCL-CFG-01 / SCL-CFG-02: Missing headers and weak CSP
- **Root cause:** `WeakenSecurityHeaders` removes the hardening headers, adds `X-Powered-By` and `Server`, and replaces the CSP with `default-src * 'unsafe-inline' 'unsafe-eval'`.
- **Vulnerable code:** `app/Lab/Http/Middleware/WeakenSecurityHeaders.php`.
- **Secure baseline:** `App\Http\Middleware\SecurityHeaders` (nonce-based CSP, XFO DENY, nosniff, Referrer-Policy, Permissions-Policy, COOP, HSTS on HTTPS).
- **Fix:** keep the secure middleware; set `expose_php=Off`.
- **Verify:** response headers match the baseline.
- **Toggle:** `LAB_VULN_MISSING_HEADERS`

### SCL-CFG-03: Verbose errors and debug mode
- **Root cause:** `LabServiceProvider` forces `app.debug = true`.
- **Secure baseline:** `APP_DEBUG=false`.
- **Fix:** disable debug outside development.
- **Verify:** errors show a generic page.
- **Toggle:** `LAB_VULN_VERBOSE_ERRORS`

### SCL-CFG-04: Exposed backup and test artifacts
- **Root cause:** routes serve synthetic `.sql.bak`, `.env.bak` and `test.php` artifacts from `app/Lab/fixtures`.
- **Vulnerable code:** `app/Lab/Http/Controllers/ArtifactController.php`.
- **Fix:** never keep backups or test files in deployable paths; deny dotfiles and backups at the web server.
- **Verify:** the artifacts return 404.

### SCL-CFG-05: Directory listing
- **Root cause:** `/uploads/` renders an index of `storage/app/private/lab-uploads`.
- **Vulnerable code:** `ArtifactController::uploadsIndex` / `uploadsFile`.
- **Fix:** disable autoindex; serve files only through authorized controllers.
- **Verify:** `/uploads/` returns 404.

## H. Business logic

### SCL-BL-01: Unauthorized ownership change
- **Vulnerable code:** `LabClientController::transfer` (no policy, cross-tenant lookup, any target user).
- **Secure baseline:** `ClientController::transfer`: `ClientPolicy::transfer` (`clients.transfer`), and the target must be an active user in the same organization; notification and activity logged.
- **Verify:** a Sales user gets 403, and a cross-tenant target fails validation.

### SCL-BL-02: Approval workflow bypass
- **Vulnerable code:** `LabOpportunityController::stage` (no approval check).
- **Secure baseline:** `OpportunityController::stage`, which blocks `closed_won` while `requiresApproval()` and `approval_status !== 'approved'`.
- **Verify:** closing an unapproved 20%-discount deal returns 422.

### SCL-BL-03: Self-approval
- **Vulnerable code:** `LabOpportunityController::approve`.
- **Secure baseline:** `OpportunityPolicy::approve` (`opportunities.approve` and `owner_id !== user`).
- **Verify:** an owner, or a user without the permission, gets 403.

### SCL-BL-04: Unvalidated lead status transitions
- **Vulnerable code:** `LabLeadController::status`.
- **Secure baseline:** `LeadController::status`, which uses `Lead::canTransitionTo()` (`Lead::TRANSITIONS`) and `LeadPolicy`; `converted` is only reachable through `convert`.
- **Verify:** `converted → new` returns 422.

### SCL-BL-05: Opportunity value manipulation
- **Vulnerable code:** `LabOpportunityController::update`.
- **Secure baseline:** `OpportunityController::update`: discount ≤ `Opportunity::MAX_DISCOUNT` (40); changing the amount or discount resets approval to pending.
- **Verify:** a discount above 40 returns 422, and a value change sets `approval_status = pending`.

## I. Components

### SCL-DEP-01: jQuery 3.4.1
- **Root cause:** the npm alias `"jquery-legacy": "npm:jquery@3.4.1"` is loaded by `resources/js/lab/help.js`.
- **Fix:** remove the alias and use the main bundle's jQuery (3.5.0 or later; currently 3.8.0).
- **Verify:** `npm audit` reports 0 vulnerabilities, and retire.js finds nothing on `/help`.
- See [DEPENDENCIES.md](DEPENDENCIES.md).

## J. Additional

### SCL-ADD-01: Open redirect
- **Vulnerable code:** `app/Lab/Http/Controllers/Auth/LoginController.php` (`redirect` input), `app/Lab/Http/Controllers/RedirectController.php` (`/out`).
- **Secure baseline:** `Auth\LoginController` uses `redirect()->intended(route('dashboard'))` and ignores client redirect targets.
- **Fix:** allow only relative paths or allow-listed hosts.
- **Verify:** an external URL redirects to the dashboard instead.
- **Toggle:** `LAB_VULN_OPEN_REDIRECT`

### SCL-ADD-02: SSRF to the internal metadata mock
- **Root cause:** a user-supplied URL is fetched server-side, and the internal-only `/_internal/metadata` is reachable through it. For safety, the fetch is restricted to `securecrm.mock_service_hosts`.
- **Vulnerable code:** `LabClientController::websitePreview`, `app/Lab/Services/MockMetadataService.php`.
- **Fix:** allow-list external hosts; resolve DNS and block loopback, private and link-local ranges; disable redirects; prefer client-side previews.
- **Verify:** internal URLs are refused.

### SCL-ADD-03: Insufficient logging
- **Root cause:** lab login failures and v0 actions do not call `AuditLogger`.
- **Secure baseline:** `Auth\LoginController::logFailure`, the `Auditable` trait and `AuditLogger::event`.
- **Fix:** log authentication events and state changes, and alert on anomalies.
- **Verify:** actions appear in **Audit Logs**.

### SCL-ADD-04: Sensitive data in URLs and logs
- **Root cause:** reset tokens are logged and stored in plain text; long-lived tokens.
- **Vulnerable code:** `Auth/PasswordResetController.php` (lab), `Api/V0/AuthController.php`.
- **Fix:** hash stored tokens, never log secrets, keep lifetimes short.
- **Toggle:** `LAB_VULN_INSECURE_RESET`
