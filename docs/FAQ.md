# FAQ

### Is it safe to run SecureCRM Lab?

In the default **safe mode** it behaves like a normally secured Laravel application. In **vulnerable mode** it is intentionally insecure, so run it only on your own machine or in an isolated private network, never on the internet and never with real data. Docker ports are bound to `127.0.0.1`, vulnerable mode refuses to start with `APP_ENV=production`, and it rejects clients outside private networks.

### How do I switch the vulnerabilities on?

Set `LAB_MODE=vulnerable` in `.env` and run `php artisan optimize:clear` (or restart the containers). See [INSTALLATION.md](INSTALLATION.md#enabling-vulnerable-mode).

### I set `LAB_MODE=vulnerable` on the command line and nothing changed.

`php artisan serve` does not pass custom environment variables to its PHP worker process. Put the value in `.env`.

### Where is the list of vulnerabilities?

Testers should discover them using the [Security Testing Guide](SECURITY_TESTING_GUIDE.md). Instructors and developers can read the [Vulnerability Register](VULNERABILITY_REGISTER.md). In vulnerable mode the Super Administrator can also open the internal register page, which is not linked anywhere in the UI.

### Can I disable a single weakness to test my fix?

Yes. Many cases have a `LAB_VULN_*` toggle (see [INSTALLATION.md](INSTALLATION.md#configuration-reference)). For the others, fix or remove the lab code under `app/Lab`. Details are in [REMEDIATION_GUIDE.md](REMEDIATION_GUIDE.md).

### What is the password for the demo accounts?

`Demo@12345` for every account. See [DEMO_ACCOUNTS.md](DEMO_ACCOUNTS.md).

### Will my test data be deleted?

Not during normal use. Re-seeding (`db:seed --class=DemoDataSeeder`) only replaces seeded records (`is_demo = true`). A full `php artisan demo:reset` deletes everything. See [RESET_ENVIRONMENT.md](RESET_ENVIRONMENT.md).

### Are any emails sent?

No. `MAIL_MAILER=log` writes messages, such as password reset links, to `storage/logs/laravel.log`. Notifications are in-app only.

### Does the SSRF case let the server reach the internet?

No. Server-side fetches are restricted to the local mock service hosts configured in `config/securecrm.php`.

### Can uploaded files be executed on the server?

No. Uploads are stored under `storage/app/private` with random names, outside the public web root, and are never executed or included by PHP. Some lab cases serve uploaded content back to the browser, which is a client-side risk inside your lab browser only.

### Why does `npm audit` report a vulnerability?

The project deliberately includes `jquery-legacy` (jQuery 3.4.1) for case SCL-DEP-01. That is the only expected advisory. See [DEPENDENCIES.md](DEPENDENCIES.md).

### Uploads fail with "unable to create a temporary file".

PHP can't write to the system temp directory. Set `upload_tmp_dir` to a writable folder, such as `storage/framework/tmp`, in `php.ini`, or start PHP with `-d upload_tmp_dir=storage/framework/tmp`.

### The page has no styling, or I get "Vite manifest not found".

Run `npm ci && npm run build`.

### The API documentation is empty.

Run `php artisan l5-swagger:generate`. Swagger UI documents API **v1** only.

### Can I use SQLite instead of MySQL?

The automated tests run on SQLite in memory, but the application, the seeders and some lab cases (including the raw SQL ones) target **MySQL 8**. Use MySQL for the lab.

### Can I use this in a class or CTF?

Yes, that's what it is for. It is MIT licensed. Run each student's instance locally or in isolated containers, and reset between sessions with `php artisan demo:reset --force`.

### How do I report a real security problem in the project?

Follow [SECURITY.md](../SECURITY.md). Use private reporting for real issues, such as a safe-mode bypass, and don't report intentional training vulnerabilities.
