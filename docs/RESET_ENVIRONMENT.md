# Resetting the Environment

SecureCRM Lab separates **seeded demo records** from **tester-created records** so you can work for days without losing your own data, and still return to a clean state on demand.

## How demo data is identified

Every business table (organizations, users, teams, clients, contacts, leads, opportunities, support tickets, tasks, activities, documents, audit logs) has an `is_demo` boolean column.

| Record | `is_demo` |
|---|---|
| Created by the seeders | `true` |
| Created through the UI or API | `false` (default) |

Normal application use **never** deletes tester-created data.

## Options

### 1. Re-seed demo data and keep tester data

```bash
php artisan db:seed --class=DemoDataSeeder
```

- Deterministic: the same seed produces the same organizations, accounts and records.
- Idempotent: organizations and users are updated in place (matched by slug or email, so their IDs stay stable). Other demo records are deleted and recreated, together with their sample files.
- Records with `is_demo = false` are kept.

> [!NOTE]
> Tester records that depend on a demo parent can be removed by foreign-key cascades. For example, a contact a tester added to a seeded client is deleted along with that client.

### 2. Full reset

```bash
php artisan demo:reset          # asks for confirmation
php artisan demo:reset --force  # no prompt (scripts / CI)
```

The command:

1. refuses to run when `APP_ENV=production`
2. deletes stored documents in `storage/app/private/documents`
3. runs `php artisan migrate:fresh --seed --force`, which drops **all** tables, including tester data
4. clears caches (`optimize:clear`)
5. prints the demo account table

With Docker:

```bash
docker compose exec app php artisan demo:reset --force
```

### 3. From the UI (Super Administrator)

Sign in as `superadmin@securecrm.test`, open **System Settings → Demo data reset**, type `RESET` to confirm, and submit. This runs `demo:reset --force` and signs you out. Only users holding the `system.reset` permission (Super Administrators) can use it.

### 4. Initial install

```bash
php artisan migrate --seed
```

`DatabaseSeeder` runs `RolesAndPermissionsSeeder` followed by `DemoDataSeeder`.

## What the seed contains

| Data | Count |
|---|---|
| Organizations | 5 |
| Users (all roles) | 28 |
| Roles / permissions | 7 / 41 |
| Teams / memberships | 10 / 14 |
| Clients | 102 |
| Contacts | 203 |
| Leads | 55 (15 converted) |
| Opportunities | 34 (6 awaiting discount approval) |
| Support tickets | 32 |
| Tasks | 105 (about 30 overdue) |
| Activities | 238 |
| Documents | 31 sample files |
| Notifications | ~90 |
| Audit log entries | ~180 |

See [DEMO_ACCOUNTS.md](DEMO_ACCOUNTS.md) for the accounts.

## Lab-generated artifacts

Vulnerable-mode cases may create files, for example quick uploads in `storage/app/private/documents` or synthetic exports in `storage/app/private/lab-uploads`. A full `demo:reset` removes uploaded documents. You can delete `storage/app/private/lab-uploads` at any time; the lab recreates its synthetic files on demand.
