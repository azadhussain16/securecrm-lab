# Installation

> [!WARNING]
> SecureCRM Lab can run with intentional vulnerabilities. Install it only on your own workstation or in an isolated private network. Never deploy it to a public or shared server.

There are two ways to install: **Docker** (recommended) and a **manual Laravel** install. Both result in a fully seeded environment with demo accounts.

- [Docker installation](#docker-installation)
- [Manual installation](#manual-installation)
- [Configuration reference](#configuration-reference)
- [Enabling vulnerable mode](#enabling-vulnerable-mode)
- [Verifying the installation](#verifying-the-installation)
- [Uninstalling](#uninstalling)

---

## Docker installation

### Requirements

- Docker Engine 24+ (or Docker Desktop) with Docker Compose v2
- About 2 GB of free disk space

### Steps

```bash
git clone https://github.com/azadhussain16/securecrm-lab.git
cd securecrm-lab
cp .env.example .env
docker compose up -d --build
```

The first start initializes everything automatically:

1. installs Composer and npm dependencies and builds the frontend assets
2. generates `APP_KEY` if it is empty
3. waits for MySQL, then runs `php artisan migrate --seed`, which creates the schema, roles, permissions, demo organizations, accounts and data
4. generates the Swagger/OpenAPI documentation

Follow the progress with:

```bash
docker compose logs -f
```

When initialization has finished, open **<http://127.0.0.1:8080>** and sign in with one of the [demo accounts](DEMO_ACCOUNTS.md) (password `Demo@12345`).

### Network exposure

All published ports are bound to the loopback interface (`127.0.0.1:<port>:<port>`), so the lab is not reachable from other machines. **Do not change the bindings to `0.0.0.0`.** If you need access from another machine in your private lab, use an SSH tunnel instead.

### Common Docker commands

The application service is called `app` in `docker-compose.yml`. Adjust these commands if you rename it.

```bash
docker compose exec app php artisan demo:reset --force   # rebuild demo data
docker compose exec app php artisan test                 # run tests
docker compose exec app php artisan l5-swagger:generate  # regenerate API docs
docker compose down                                      # stop
docker compose down -v                                   # stop and delete the database volume
```

---

## Manual installation

### Requirements

| Component | Version |
|---|---|
| PHP | 8.4 or newer (8.5 tested) with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`, `bcmath` (optional) |
| Composer | 2.x |
| Node.js / npm | Node 20+ |
| MySQL | 8.0+ |

### 1. Get the code and dependencies

```bash
git clone https://github.com/azadhussain16/securecrm-lab.git
cd securecrm-lab
composer install
npm ci
npm run build
```

### 2. Create the database

```sql
CREATE DATABASE securecrm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'securecrm'@'localhost' IDENTIFIED BY 'change-me-local-only';
GRANT ALL ON securecrm.* TO 'securecrm'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=securecrm
DB_USERNAME=securecrm
DB_PASSWORD=change-me-local-only
LAB_MODE=safe
```

### 4. Migrate, seed and generate API docs

```bash
php artisan migrate --seed
php artisan l5-swagger:generate
```

### 5. Run

```bash
php artisan serve          # http://127.0.0.1:8000
```

For frontend development, run `npm run dev` in a second terminal.

Optional: schedule task reminders by running `php artisan schedule:work`, or invoke `php artisan tasks:remind` manually.

---

## Configuration reference

| Variable | Default | Description |
|---|---|---|
| `LAB_MODE` | `safe` | `safe` = secure baseline only; `vulnerable` = enable the Security Lab (explicit opt-in) |
| `LAB_ALLOWED_NETWORKS` | `127.0.0.0/8,::1/128,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16` | Client networks accepted in vulnerable mode |
| `LAB_VULN_*` | `true` | Per-weakness toggles (vulnerable mode only), see below |
| `DEMO_PASSWORD` | `Demo@12345` | Password given to all seeded accounts |
| `SHOW_DEMO_ACCOUNTS` | `true` | Show demo credentials on the login page |
| `MAIL_MAILER` | `log` | Mail is written to `storage/logs/laravel.log` and never sent |
| `APP_DEBUG` | `false` recommended | Keep `false` for the secure baseline |

Per-weakness toggles defined in [`config/securecrm.php`](../config/securecrm.php):

| Variable | Lab case(s) |
|---|---|
| `LAB_VULN_WEAK_PASSWORDS` | SCL-AUTH-01 |
| `LAB_VULN_USER_ENUM` | SCL-AUTH-02 |
| `LAB_VULN_NO_LOGIN_THROTTLE` | SCL-AUTH-03 |
| `LAB_VULN_INSECURE_RESET` | SCL-AUTH-04, SCL-ADD-04 |
| `LAB_VULN_SESSION_FIXATION` | SCL-AUTH-05 |
| `LAB_VULN_WEAK_LOGOUT` | SCL-AUTH-06 |
| `LAB_VULN_INSECURE_COOKIES` | SCL-AUTH-07, SCL-SESS-01 |
| `LAB_VULN_MISSING_HEADERS` | SCL-CFG-01, SCL-CFG-02 |
| `LAB_VULN_PERMISSIVE_CORS` | SCL-API-07 |
| `LAB_VULN_VERBOSE_ERRORS` | SCL-CFG-03, SCL-API-06 |
| `LAB_VULN_OPEN_REDIRECT` | SCL-ADD-01 |

Cases without a toggle are active whenever vulnerable mode is on, and are disabled by `LAB_MODE=safe`.

---

## Enabling vulnerable mode

1. Make sure the instance is local or private and contains no real data.
2. Set `LAB_MODE=vulnerable` in `.env`.
3. Clear cached configuration: `php artisan optimize:clear` (Docker: `docker compose exec app php artisan optimize:clear`, or restart the stack).

> [!NOTE]
> `php artisan serve` does not forward custom environment variables to its PHP worker, so `LAB_MODE=vulnerable php artisan serve` does **not** work. Put the value in `.env`.

Safety behaviour:

- When `APP_ENV=production` and `LAB_MODE=vulnerable`, the application throws on boot and refuses to start.
- In vulnerable mode, requests from outside `LAB_ALLOWED_NETWORKS` receive `403`.

To return to the secure baseline, set `LAB_MODE=safe` and clear the configuration again.

---

## Verifying the installation

| Check | Expected |
|---|---|
| Open `/login` | Login page with the demo accounts panel |
| Sign in as `admin@acme.test` / `Demo@12345` | Dashboard with populated charts and statistics |
| Open `/api/documentation` | Swagger UI for API v1 |
| `php artisan test` | All tests pass |
| `php artisan route:list --path=api/v0` with `LAB_MODE=safe` | No routes (the lab is off) |

---

## Uninstalling

- **Docker:** `docker compose down -v`, then delete the folder.
- **Manual:** drop the `securecrm` database and user, then delete the folder.

See also: [RESET_ENVIRONMENT.md](RESET_ENVIRONMENT.md) · [FAQ.md](FAQ.md)
