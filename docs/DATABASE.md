# Database

SecureCRM Lab uses **MySQL 8** (InnoDB, `utf8mb4`) with Laravel migrations in [`database/migrations`](../database/migrations). Every tenant-owned table carries `organization_id` (foreign key and index) and `is_demo` (seeded-data marker).

## Entity-relationship diagram

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ USERS : employs
    ORGANIZATIONS ||--o{ TEAMS : has
    ORGANIZATIONS ||--o{ CLIENTS : owns
    ORGANIZATIONS ||--o{ LEADS : owns
    ORGANIZATIONS ||--o{ OPPORTUNITIES : owns
    ORGANIZATIONS ||--o{ SUPPORT_TICKETS : owns
    ORGANIZATIONS ||--o{ TASKS : owns
    ORGANIZATIONS ||--o{ ACTIVITIES : owns
    ORGANIZATIONS ||--o{ DOCUMENTS : owns
    ORGANIZATIONS ||--o{ AUDIT_LOGS : scopes
    ORGANIZATIONS ||--o{ SETTINGS : configures

    USERS ||--o{ TEAM_MEMBERS : "member of"
    TEAMS ||--o{ TEAM_MEMBERS : contains
    USERS ||--o{ TEAMS : manages

    USERS ||--o{ CLIENTS : "account manager"
    CLIENTS ||--o{ CONTACTS : has
    CLIENTS ||--o{ OPPORTUNITIES : has
    CLIENTS ||--o{ SUPPORT_TICKETS : raises
    CONTACTS ||--o{ SUPPORT_TICKETS : "reported by"

    USERS ||--o{ LEADS : "assigned to"
    LEADS |o--o| CLIENTS : "converted to"
    LEADS ||--o{ OPPORTUNITIES : generates
    USERS ||--o{ OPPORTUNITIES : owns
    USERS ||--o{ OPPORTUNITIES : approves
    USERS ||--o{ SUPPORT_TICKETS : "assigned to"

    USERS ||--o{ TASKS : "assigned / created"
    USERS ||--o{ ACTIVITIES : performs
    USERS ||--o{ DOCUMENTS : owns
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ NOTIFICATIONS : receives

    ROLES ||--o{ MODEL_HAS_ROLES : assigned
    USERS ||--o{ MODEL_HAS_ROLES : holds
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : "granted by"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "API tokens"

    ORGANIZATIONS {
        bigint id PK
        string name
        string slug UK
        enum plan "starter|professional|enterprise"
        enum status "active|trial|suspended"
        int max_users
        string api_key UK "hidden"
        json preferences
        bool is_demo
    }
    USERS {
        bigint id PK
        bigint organization_id FK "null = system user"
        string name
        string email UK
        string password "bcrypt"
        bool is_active
        timestamp last_login_at
        string last_login_ip
        bool is_demo
    }
    TEAMS {
        bigint id PK
        bigint organization_id FK
        string name
        bigint manager_id FK
    }
    TEAM_MEMBERS {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        enum role "member|lead"
    }
    CLIENTS {
        bigint id PK
        bigint organization_id FK
        bigint account_manager_id FK
        string client_code "unique per org"
        string company_name
        enum status "prospect|active|inactive|churned"
        enum tier "bronze|silver|gold|platinum"
        string tax_id "sensitive"
        decimal credit_limit
        text internal_notes
        bigint created_by FK
    }
    CONTACTS {
        bigint id PK
        bigint organization_id FK
        bigint client_id FK
        string first_name
        string last_name
        bool is_primary
        date date_of_birth "sensitive"
    }
    LEADS {
        bigint id PK
        bigint organization_id FK
        bigint assigned_to FK
        enum source
        enum status "new|contacted|qualified|unqualified|converted|lost"
        enum rating "hot|warm|cold"
        decimal estimated_value
        bigint converted_client_id FK
    }
    OPPORTUNITIES {
        bigint id PK
        bigint organization_id FK
        bigint client_id FK
        bigint lead_id FK
        bigint owner_id FK
        decimal amount
        enum stage
        decimal discount_percent
        enum approval_status "not_required|pending|approved|rejected"
        bigint approved_by FK
        date expected_close_date
    }
    SUPPORT_TICKETS {
        bigint id PK
        bigint organization_id FK
        bigint client_id FK
        bigint contact_id FK
        bigint assigned_to FK
        string reference UK
        enum priority
        enum status
    }
    TASKS {
        bigint id PK
        bigint organization_id FK
        bigint assigned_to FK
        bigint created_by FK
        string taskable_type "morph"
        bigint taskable_id "morph"
        enum priority
        enum status
        datetime due_date
    }
    ACTIVITIES {
        bigint id PK
        bigint organization_id FK
        bigint user_id FK
        string subject_type "morph"
        bigint subject_id "morph"
        enum type
        text description
        json properties
        bool is_internal
    }
    DOCUMENTS {
        bigint id PK
        bigint organization_id FK
        bigint owner_id FK
        string documentable_type "morph"
        bigint documentable_id "morph"
        enum category
        string stored_name "uuid"
        string path
        string mime_type
        string checksum "sha256"
        enum visibility "private|team|organization"
    }
    AUDIT_LOGS {
        bigint id PK
        bigint organization_id FK
        bigint user_id FK
        string event
        string auditable_type "morph"
        json old_values
        json new_values
        string ip_address
        timestamp created_at
    }
    NOTIFICATIONS {
        uuid id PK
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
    }
    SETTINGS {
        bigint id PK
        bigint organization_id FK "null = system"
        string key
        text value
    }
```

## Tables

### Tenancy and identity

| Table | Purpose | Key columns and constraints |
|---|---|---|
| `organizations` | Tenants | `slug` unique, `api_key` unique (hidden from serialization), `plan`, `status` (indexed), `max_users`, soft deletes |
| `users` | Accounts | `organization_id` → organizations (null on delete; null for super admins), `email` unique, `is_active`, `last_login_at`, `last_login_ip`, `password_changed_at` |
| `teams` | Sales and support teams | `organization_id` (cascade), `manager_id` → users, unique (`organization_id`, `name`) |
| `team_members` | Team membership | unique (`team_id`, `user_id`), `role` member/lead |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | RBAC (spatie/laravel-permission) | 7 roles, 41 permissions |
| `personal_access_tokens` | Sanctum API tokens | hashed token, abilities, `expires_at` |
| `password_reset_tokens` | Password reset (hashed tokens in the secure baseline) | `email` primary key |
| `sessions` | Database session store | `user_id`, `ip_address`, `last_activity` |

### CRM

| Table | Purpose | Key columns and constraints |
|---|---|---|
| `clients` | Customer companies | unique (`organization_id`, `client_code`), index (`organization_id`, `status`), `account_manager_id`, `created_by`, soft deletes |
| `contacts` | People at clients | `client_id` (cascade), `is_primary` |
| `leads` | Prospects | index (`organization_id`, `status`), `assigned_to`, `converted_client_id` → clients, soft deletes |
| `opportunities` | Deals | index (`organization_id`, `stage`), `client_id`, `lead_id`, `owner_id`, `approved_by`, discount and approval columns, soft deletes |
| `support_tickets` | Support requests | `reference` unique, index (`organization_id`, `status`) |
| `tasks` | To-dos | polymorphic `taskable` (client / lead / opportunity), indexes (`organization_id`, `status`) and (`assigned_to`, `status`) |
| `activities` | Timeline entries (call, email, meeting, note, comment, status_change, system) | polymorphic `subject`, `properties` JSON, `is_internal`, index (`organization_id`, `created_at`) |
| `documents` | File metadata (files live on the private `local` disk) | polymorphic `documentable`, `stored_name` (UUID), `checksum` (SHA-256), `visibility`, `download_count`, soft deletes |

### Platform

| Table | Purpose |
|---|---|
| `audit_logs` | Append-only audit trail: `event`, polymorphic `auditable`, `old_values` / `new_values` JSON, `url`, `method`, `ip_address`, `user_agent`, `created_at`; indexes on `event`, `created_at`, (`organization_id`, `created_at`) |
| `notifications` | Laravel database notifications (UUID key, JSON `data`) |
| `settings` | Key/value settings; unique (`organization_id`, `key`); `organization_id = null` means system-wide |
| `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Laravel infrastructure |

## Relationship rules

- **Foreign keys:** deleting an organization cascades to its teams, clients, contacts, leads, opportunities, tickets, tasks, activities, documents and settings. User references use `nullOnDelete`, so records survive when a user is deleted.
- **Polymorphic relations:** these use Laravel's morph columns (`*_type`, `*_id`): tasks → client / lead / opportunity, activities → any subject, documents → client / lead / opportunity, audit logs → any model.
- **Tenant integrity:** the secure baseline validates that every referenced user, client or contact belongs to the same organization (for example `Rule::exists('users','id')->where('organization_id', …)`).
- **Soft deletes:** clients, leads, opportunities, documents and organizations are soft-deleted.

## Demo data marker

`is_demo = true` marks rows created by `DemoDataSeeder`. Re-seeding deletes and recreates only those rows; tester-created rows (`is_demo = false`) are preserved. See [RESET_ENVIRONMENT.md](RESET_ENVIRONMENT.md).
