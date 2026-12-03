# Phase 2 database design plan

The continuation supersedes the initial draft. Phase 2 retains the Phase 1 landing, routes, and build setup while adding the domain under `database/` and `app/Models/`.

1. Finalize the [requirements](REQUIREMENTS.md), [user flows](USER_FLOW.md), [business rules](BUSINESS_RULES.md), and [roadmap](ROADMAP.md).
2. Record the ERD, domain columns, keys, and integrity rules in the [database reference](DATABASE.md).
3. Create Laravel's framework tables and the domain migrations in dependency order. Add Eloquent models, factories, and local sample fixtures.
4. Verify migration and rollback, repeatable seeding, relationship and constraint behavior, and Phase 1 tests in isolated SQLite and MariaDB environments where available. Keep the application development database separate from test runs.

Phase 3 owns account registration and authentication. Later phases implement the services that authorize requests, coordinate row locks, and atomically update bookings, sessions, wallets, and the credit ledger.

## Implementation record

| Area | Created or updated files |
| --- | --- |
| System design | `docs/REQUIREMENTS.md`, `docs/USER_FLOW.md`, `docs/BUSINESS_RULES.md`, `docs/DATABASE.md`, `docs/ROADMAP.md`, and this plan |
| Database | Seven migrations and `database/migrations/Support/CheckedTable.php`. Three migrations restore Laravel's initial technical schema and extend `users` with username and role. Four migrations add the member catalog, bookings, credit ledger, and materials. |
| Application models | Updated `User`. Added `UserProfile`, `SkillCategory`, `SkillOffering`, `Availability`, `Booking`, `LearningSession`, `Wallet`, `CreditTransaction`, and `SessionMaterial` under `app/Models/`. Added four enums under `app/Enums/`. |
| Sample data | Updated `UserFactory` and added eight domain factories under `database/factories/`. Updated `DatabaseSeeder` and added `SkillCategorySeeder` and `TimeBankDemoSeeder`. |
| Configuration and tests | Added `config/timebank.php` and `tests/Feature/DomainDatabaseTest.php`. Updated `.env.example`, `AGENTS.md`, and `README.md`. |

At the default starter grant, the demo produces two members, two offerings, four availability slots, four bookings with learning sessions, and nine ledger entries. Ari has 30 available minutes and zero reserved. Nora has 30 available and 60 reserved. The four bookings demonstrate an upcoming session, an ended session awaiting confirmation, a completed transfer, and a cancellation with a full refund.

## Verification and completion checklist

- [x] Requirements, flows, rules, ERD, data dictionary, and roadmap documented.
- [x] Ten domain tables, their Eloquent models, and synthetic fixtures implemented. The existing Laravel technical tables are defined by the base migrations.
- [x] Seven migrations ran and rolled back in SQLite 3.39.2 and MariaDB 10.4.32 using isolated databases. MariaDB was exercised through Laravel's `mysql` driver.
- [x] The 13-test feature suite passed with 223 assertions on each engine. It covers foreign keys, uniqueness, slot reuse after cancellation, ledger idempotency, demo balance reconciliation, historical data protection, and the Phase 1 routes.
- [x] The ten Mermaid entities were checked against the migrated columns and foreign keys in SQLite. The landing bundle and published files were checked against their sources. `DESIGN.md` retains its original checksum.
- [x] Connected Laravel to the actual XAMPP development database using its dedicated account and applied all seven migrations.
- [x] Verified the development schema, demo relationships, ledger, settlement, refunds, and repeatable seeders against MariaDB.
- [x] Reran isolated tests and the landing regression checks after database integration.

## XAMPP integration and final result

**Phase 2 is complete.** The original error 1045 occurred because the XAMPP instance had no `timebank` account. With local administrator authorization, the development database was created with `utf8mb4` and `utf8mb4_unicode_ci`. A dedicated `timebank@127.0.0.1` account was created and tested using Laravel's `mysql` driver against MariaDB 10.4.32 on port 3306. Its privileges are scoped to `timebank.*`: SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, and REFERENCES. The credential is stored only in the local `.env`.

| Check | Verified result |
| --- | --- |
| Migration status | Applied all seven existing migrations to an initially empty development database. All report `Ran`. |
| Schema | 18 tables, including 10 domain tables and 8 Laravel technical tables. Verified 129 columns, 15 foreign keys and their deletion behavior, 48 expected index signatures, and 14 named row checks. |
| Seed inventory | 2 users and profiles, 3 categories, 2 offerings, 4 slots, 4 bookings and associated sessions, 2 wallets, 9 credit transactions, and an empty session materials table. |
| Eloquent and balances | Verified account, catalog, slot, booking, session, and ledger relationships. Each wallet has one starter grant. The booked and awaiting-confirmation sessions account for 60 reserved minutes. The completed debit and credit match, and the cancellation released its 30-minute hold. |
| Repeat seeding | Both category and demo seeders were run twice. The second run preserved the domain data snapshot and balances. |
| Automated regression | Verified SQLite 3.39.2 `:memory:` as the test target before running PHPUnit. All 13 tests passed with 223 assertions after XAMPP integration. |
| Landing and assets | Laravel and Vite development servers started. A fresh Tailwind CLI and Vite production build passed. Chrome at 390px and 1440px loaded all eight sections, fonts, images, fragments, and account previews without resource or browser errors. All 43 published files matched their sources. `DESIGN.md` retained its original checksum. |

Commands executed included `php artisan config:clear`, `php artisan migrate`, `php artisan migrate:status`, `php artisan db:seed`, `php artisan db:seed --class=TimeBankDemoSeeder`, `php artisan test`, `php artisan serve`, `npm.cmd run build`, and `npm.cmd run dev`. Schema and ledger verification used read-only queries after seeding. Provisioning changed the local `.env`. This finalization also updated `README.md`, `docs/DATABASE.md`, `docs/ROADMAP.md`, and this plan.

The working directory has no Git metadata. Phase 3 is ready to build authentication and authorization on the verified schema. Registration will create the member, profile, wallet, and one starter grant in a transaction. Cross-slot scheduling, participant authorization for domain resources, and atomic wallet workflows are application-level responsibilities assigned to later phases.
