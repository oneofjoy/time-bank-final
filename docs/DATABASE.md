# Database schema

## Domain ERD

```mermaid
erDiagram
    users ||--o| user_profiles : has
    users ||--o| wallets : owns
    users ||--o{ skill_offerings : teaches
    users ||--o{ availabilities : publishes
    users ||--o{ bookings : learns
    users ||--o{ bookings : tutors
    users o|--o{ bookings : cancels
    users ||--o{ session_materials : uploads
    skill_categories ||--o{ skill_offerings : classifies
    skill_offerings ||--o{ bookings : receives
    availabilities ||--o{ bookings : holds_history
    bookings ||--o| learning_sessions : records
    bookings o|--o{ credit_transactions : accounts_for
    wallets ||--o{ credit_transactions : records
    learning_sessions ||--o{ session_materials : contains

    users {
        bigint id PK
        string name
        string username UK
        string email UK
        datetime email_verified_at
        string password
        string remember_token
        enum role
    }
    user_profiles {
        bigint id PK
        bigint user_id FK, UK
        text bio
        string avatar_path
    }
    skill_categories {
        bigint id PK
        string name UK
        string slug UK
    }
    skill_offerings {
        bigint id PK
        bigint tutor_id FK
        bigint skill_category_id FK
        string title
        text description
        enum level
        int duration_minutes
        boolean is_active
        string cover_image_path
    }
    availabilities {
        bigint id PK
        bigint tutor_id FK
        datetime starts_at
        datetime ends_at
    }
    bookings {
        bigint id PK
        bigint learner_id FK
        bigint tutor_id FK
        bigint skill_offering_id FK
        bigint availability_id FK
        string skill_title
        datetime starts_at
        datetime ends_at
        int duration_minutes
        enum status
        bigint active_availability_id UK
        bigint cancelled_by FK
        datetime cancelled_at
    }
    learning_sessions {
        bigint id PK
        bigint booking_id FK, UK
        string meeting_url
        datetime started_at
        datetime ended_at
        datetime confirmed_at
        int billed_minutes
        int learner_rating
        string learner_comment
    }
    wallets {
        bigint id PK
        bigint user_id FK, UK
        int available_minutes
        int reserved_minutes
    }
    credit_transactions {
        bigint id PK
        bigint wallet_id FK
        bigint booking_id FK
        enum type
        int available_delta_minutes
        int reserved_delta_minutes
        bigint starter_wallet_id UK
        bigint reservation_outcome_booking_id UK
        bigint tutor_outcome_booking_id UK
        datetime created_at
    }
    session_materials {
        bigint id PK
        bigint learning_session_id FK
        bigint uploaded_by FK
        string original_name
        string storage_path UK
        string mime_type
        string extension
        int size_bytes
    }
```

## Data dictionary

Each domain table has an auto-increment unsigned BIGINT primary key named `id`. Foreign keys are unsigned BIGINT. `created_at` and `updated_at` are nullable TIMESTAMP fields unless the table notes otherwise. Date and time values are written in UTC. Columns are required and have no default unless stated. SQL types below describe MySQL and MariaDB. SQLite uses equivalent affinities.

| Table | Columns besides the primary key and common timestamps | Uniqueness, indexes, and foreign keys |
| --- | --- | --- |
| `users` | `name` VARCHAR(255), `username` VARCHAR(30), `email` VARCHAR(255), `email_verified_at` nullable TIMESTAMP, `password` VARCHAR(255) containing the hash, `remember_token` nullable VARCHAR(100), `role` ENUM(member, admin) default member. | Unique username and email. |
| `user_profiles` | `user_id`, nullable TEXT `bio`, nullable VARCHAR(255) `avatar_path`. | Unique user and FK to users with cascade on deletion. |
| `skill_categories` | `name` VARCHAR(100), `slug` VARCHAR(120). | Both are unique. Categories referenced by offerings are retained. |
| `skill_offerings` | `tutor_id`, `skill_category_id`, `title` VARCHAR(150), TEXT `description`, `level` ENUM(beginner, intermediate, advanced), unsigned SMALLINT `duration_minutes`, BOOLEAN `is_active` default true, nullable VARCHAR(255) `cover_image_path`. | FKs to users and categories. Unique `(id, tutor_id)` supports booking's composite FK. Indexes on `(skill_category_id, is_active, level)` and `(tutor_id, is_active)`. Duration must be a whole number from 15 to 120 minutes. |
| `availabilities` | `tutor_id`, DATETIME `starts_at`, DATETIME `ends_at`. | FK to users. Unique keys on `(id, tutor_id)` and `(tutor_id, starts_at)`. End must follow start. |
| `bookings` | `learner_id`, `tutor_id`, `skill_offering_id`, `availability_id`, VARCHAR(150) `skill_title`, DATETIME `starts_at` and `ends_at`, unsigned SMALLINT `duration_minutes`, ENUM `status` default scheduled, nullable DATETIME `cancelled_at`, nullable `cancelled_by`, nullable generated unsigned BIGINT `active_availability_id`. | User FKs for learner, tutor, and cancellation actor. Composite FKs `(skill_offering_id, tutor_id)` and `(availability_id, tutor_id)` protect ownership. Their indexes and the cancellation FK index are explicit. Indexes on `(learner_id, starts_at, status)` and `(tutor_id, starts_at, status)` support schedule checks. The generated unique slot key contains the slot ID except for cancelled rows. The learner and tutor must be different. End must follow start and duration must be supported. Cancellation requires both audit fields, the actor must be a participant, and the cancellation time must precede the scheduled start. |
| `learning_sessions` | `booking_id`, nullable VARCHAR(2048) `meeting_url`, nullable DATETIME `started_at`, `ended_at`, and `confirmed_at`, nullable unsigned SMALLINT `billed_minutes`, nullable unsigned TINYINT `learner_rating`, nullable VARCHAR(1000) `learner_comment`. | Unique booking FK. End requires a start and cannot precede it. Confirmation requires an end and cannot precede it. The workflow saves one learner review and settles credit atomically. Booking status remains the lifecycle authority. Existing completed sessions may have empty review and billing fields. |
| `wallets` | `user_id`, unsigned INT `available_minutes` and `reserved_minutes` default 0. | Unique user FK. Both balances have explicit nonnegative checks. |
| `credit_transactions` | `wallet_id`, nullable `booking_id`, ENUM `type`, signed INT `available_delta_minutes` and `reserved_delta_minutes`, nullable generated unsigned BIGINT `starter_wallet_id`, `reservation_outcome_booking_id`, and `tutor_outcome_booking_id`. TIMESTAMP `created_at` defaults to current time. | FKs to wallets and bookings. Index on `(wallet_id, created_at)`. Unique `(booking_id, type)` prevents duplicate movements of the same kind. The three generated keys are independently unique. One keys starter grants by wallet. The other two key refunds against the learner debit and tutor credit for the same booking. A starter grant has no booking, and every other movement requires a booking. Checks enforce the allowed signed deltas for each movement. |
| `session_materials` | `learning_session_id`, `uploaded_by`, VARCHAR(255) `original_name` and `storage_path`, VARCHAR(127) `mime_type`, VARCHAR(8) `extension`, unsigned INT `size_bytes`. | FKs to the learning session and uploader, both indexed. Unique storage path and positive size check. Actual files reside on the private local disk. |

The booking enum contains scheduled, in_progress, awaiting_confirmation, completed, and cancelled. The credit movement enum contains starter_grant, reserve, refund, settlement_debit, and settlement_credit.

The profile FK is the only cascading domain deletion. Other FKs use the database's restrictive default. An offering with any booking history is protected, including after cancellation. Rows retain snapshots of the agreed title, time, duration, and participants when a catalog entry changes. Credit records have no update timestamp. Future services must treat them as append-only.

Database drivers enforce the row and key constraints. Application transactions must still prevent time overlap, keep snapshots aligned with the selected slot on creation, authorize session state changes, and reconcile exact credit movements with the participants' wallets. See [business rules](BUSINESS_RULES.md).

Laravel's technical tables are `migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, and `failed_jobs`. Reviews have no table in Phase 2.

The schema uses stored generated columns and enforced row checks. Use MySQL 8.0.16+ for these guarantees, or the tested MariaDB and SQLite versions. [MySQL CHECK constraints](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html) · [MariaDB generated columns](https://mariadb.com/docs/server/reference/sql-statements/data-definition/create/generated-columns) · [SQLite generated columns](https://sqlite.org/gencol.html)

## Verified development database

The local XAMPP database uses MariaDB 10.4.32 at `127.0.0.1:3306`. Laravel connects to `timebank` with the `mysql` driver and a dedicated database-scoped account. The schema uses `utf8mb4_unicode_ci`. All seven migrations ran and the live schema matched the documented domain tables, keys, indexes, and checks. See the [Phase 2 verification record](phase-2-plan.md) for migration and seeder results.

The automated test suite uses SQLite in memory. Keep its connection separate from the XAMPP database. Cross-slot scheduling, participant authorization, and atomic booking and wallet changes still require the application workflows specified in the [business rules](BUSINESS_RULES.md).
