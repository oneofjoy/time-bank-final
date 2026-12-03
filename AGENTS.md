# AGENTS.md — TimeBank

## 1. Project context and objective

TimeBank is a community skill-exchange web application developed for the IS556 Web Design and Development final project at Universitas Multimedia Nusantara (Odd Semester 2026/2027).

Members teach skills to earn Time Credits and spend those credits to learn from other members. One account can act as both learner and tutor. One hour equals 1 Time Credit; 30 minutes equals 0.5 Time Credits. Time Credits are internal units, not money or a payment gateway.

The goal is a working, demonstrable web application that satisfies the course outcomes for relational databases, PHP server-side development, CRUD, authentication, file validation and management, responsive and interactive interfaces, web frameworks, SEO, and application presentation. Prioritize a complete end-to-end workflow over unnecessary production-scale features.

Use English for application copy, code identifiers, and technical documentation unless the project owner requests otherwise. Follow `DESIGN.md` for all visual design decisions; this file defines engineering scope and workflow only.

## 2. Current state and immediate scope

The existing static frontend lives under `landing/` in `Time-Bank-Final`. It contains:

- A public landing page with eight sections, shared navigation and footer, and sample skill content.
- Landing links to the Blade Login and Register forms. The original form designs remain in the source tree as visual references.
- HTML, CSS, vanilla JavaScript, and Tailwind CSS v4.3.5 built with the Tailwind CLI.
- Local assets, a fragment loader, and a generated local fragment bundle.

The repository uses Laravel 12. The root route redirects to the published static landing page. Workspace assets use Vite and Tailwind under `resources/`. MySQL connection settings are configured in `.env.example`. Phase 2 provides the domain schema and sample data. Phase 3 provides session authentication and a protected workspace entry.

**Current phase: Phase 3 — Authentication and authorization.** Maintain the documented schema, sample data, session-based account flows, and static landing. Workspace navigation and domain workflows follow in their scheduled phases.

The older PHP TimeBank implementation may be consulted as a reference for user flows and business rules, not as the source of truth for the new repository. Do not blindly copy its database or endpoints.

## 3. Agent working rules

- Read this file, `DESIGN.md` when UI is involved, the current source tree, relevant manifests, and affected files before changing code. Prefer actual repository state to assumptions from earlier project versions.
- For nontrivial work, state the scope, affected files, and a short implementation plan. Execute only the requested phase or feature; avoid unrelated refactoring.
- Preserve existing work, including uncommitted changes. Inspect Git status before restructuring. Do not overwrite a nonempty project with a Laravel installer, delete the existing frontend, or create a nested Git repository inadvertently.
- Use existing dependencies and conventions where possible. Add dependencies only when needed; keep manifests and lockfiles consistent. Do not upgrade working dependencies merely because newer versions exist.
- Never hardcode secrets, expose `.env`, commit credentials, or copy secrets into public directories. Supply placeholders in `.env.example` when configuration changes.
- Obtain explicit approval before destructive database operations, deleting user files, rewriting Git history, pushing remotely, or deploying. Never run `migrate:fresh`, `db:wipe`, or equivalent against an unknown database.
- Do not claim a feature is complete merely because a UI placeholder exists. Clearly distinguish mock data, implemented functionality, and verified behavior.
- Run appropriate checks after changes and report actual results, blockers, modified files, and any remaining steps. Do not claim unexecuted tests passed.
- Update documentation when behavior or architecture changes. Do not silently expand the scope or implement optional features ahead of required ones.

## 4. Technical stack and architecture

Use a single repository, a single Laravel application, and a single MySQL database, with one deployment/domain as the intended target. The public website remains static; authenticated features are server-rendered through Laravel Blade. Do not introduce a separate frontend application or REST API architecture without an explicit need.

| Area | Technology / approach |
| --- | --- |
| Public landing page | Existing HTML, CSS, vanilla JavaScript, Tailwind CLI |
| Authentication pages | Laravel Blade, reusing existing Login and Register markup and behavior where appropriate |
| Member workspace | Laravel Blade, Tailwind CSS, vanilla JavaScript |
| Admin workspace | Laravel Blade, Tailwind CSS, vanilla JavaScript; optional after core scope |
| Server-side framework | PHP Laravel, MVC, standard framework conventions |
| Database | MySQL, Laravel migrations, Eloquent ORM |
| Authentication | Laravel session-based web authentication, middleware, policies |
| Workspace asset pipeline | Vite and Tailwind CSS |
| Landing asset pipeline | Preserve the existing pinned Tailwind CLI build initially |
| File management | Laravel Storage and authorized upload/download actions |
| Testing | Laravel feature/unit tests using the configured PHPUnit or Pest runner, plus manual browser checks |
| Version control | Git; preserve package and Composer lockfiles |

Select a supported Laravel version compatible with the installed PHP and Composer after checking the environment. Do not assume a particular Laravel major version or install a starter kit that introduces React, Vue, Inertia, Livewire, or Alpine.js by default. Those technologies, Docker, and microservices are outside the current scope. Node.js is a build dependency, not a separate backend.

## 5. Repository architecture

### Static frontend source

Files under `landing/` retain the following internal structure. Paths are case-sensitive on Linux.

```text
landing/
├── index.html
├── Assets/
├── Pages/
│   ├── Auth/
│   │   ├── Login/index.html
│   │   ├── Register/index.html
│   │   ├── auth.css
│   │   ├── auth.js
│   │   └── auth-fluid.js
│   └── Home/
│       ├── home.css
│       ├── home.js
│       └── Sections/
├── Shared/
│   ├── Navbar/
│   ├── Footer/
│   └── Shader/
├── css/
│   ├── tailwind.css
│   ├── global.css
│   ├── tokens.css
│   ├── typography/
│   └── site.css                 # Generated
├── js/
│   ├── include.js
│   ├── build-local-components.mjs
│   └── local-components.js      # Generated
├── package.json
└── package-lock.json
```

### Laravel structure and future directories

```text
Time-Bank-Final/
├── app/
│   ├── Http/Controllers/
│   ├── Http/Requests/
│   ├── Models/
│   ├── Policies/
│   └── Services/                # Only for nontrivial domain logic
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
├── landing/                     # Existing static frontend source
│   ├── index.html
│   ├── Assets/
│   ├── Pages/
│   ├── Shared/
│   ├── css/
│   ├── js/
│   ├── package.json
│   └── package-lock.json
├── public/
│   ├── landing/                 # Published static assets only
│   └── index.php
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── components/
│   │   ├── auth/
│   │   ├── workspace/
│   │   └── admin/               # Add only when needed
│   ├── css/
│   └── js/
├── routes/web.php
├── storage/
├── tests/
├── docs/
├── .env.example
├── AGENTS.md
├── DESIGN.md
├── README.md
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
└── vite.config.js
```

Create feature-specific directories as needed. `npm run build:landing` rebuilds the source and publishes the allowlisted runtime files to `public/landing/`. Laravel renders the account forms from `resources/views/auth/`. The public output retains their shared shader and CSS.

The web server document root must be Laravel's `public/` directory. Keep the existing static landing page accessible through a same-origin URL. Use a tested route or redirect for `/` and adjust asset/fragment paths if necessary. Do not let a static index file shadow Laravel routes. Use a repeatable build/publish process instead of manually editing duplicate generated files. Keep separate landing and workspace asset entry points to prevent unintended CSS conflicts.

## 6. Existing landing page contracts

Preserve the existing section order, anchor IDs, component loading, and functional navigation unless the owner requests changes.

| Fragment | Section ID |
| --- | --- |
| Hero | `hero` |
| About | `about` |
| HowItWorks | `how-it-works` |
| Explore | `explore-preview` |
| Participation | `participate` |
| Experience | `experience` |
| FAQ | `faq` |
| CTA | `get-started` |

- Keep `index.html` as the document shell with the existing `template[data-include]` mounts. Preserve section-local files and shared Navbar, Footer, and Shader modules.
- `js/include.js` loads fragments over HTTP and uses `js/local-components.js` for direct file previews. Wait for `window.timeBankComponentsReady` before accessing mounted content. Preserve existing hash restoration behavior.
- Fragment URLs are resolved relative to the assembled document; account for this when publishing under `/landing/`. Preserve case-sensitive file paths and local assets.
- `css/tailwind.css` declares its source files and composes the landing styles; `css/site.css` and `js/local-components.js` are generated. Change sources, not generated outputs.
- Preserve `data-credit-minutes` and the existing credit formatter in `Pages/Home/home.js`. Keep initial text readable without JavaScript.
- Keep unconnected sample data clearly marked. The landing's account links target Laravel `/login` and `/register`.
- Use `DESIGN.md` for section styling, design tokens, typography, motion, and layout requirements.

## 7. Roles, navigation and scope

Guest is an unauthenticated access state, not a stored user role. A member can both teach and learn. An administrator is a separate privileged role only if the optional admin module is implemented.

Public and authenticated pages must remain distinct. The public site retains its existing navigation. After successful authentication, members enter a shared workspace with persistent navigation between learning and teaching modules. Use Blade layouts/components for the workspace shell, not duplicated markup per page.

Proposed routes (finalize during system planning; do not scaffold all routes during environment setup):

| Access | Route / module | Purpose |
| --- | --- | --- |
| Public | `/` | Static landing page |
| Guest | `/login`, `/register` | Authentication |
| Member | `/app` | Overview |
| Member | `/app/explore` | Browse and search skill offerings; booking |
| Member | `/app/learning` | Sessions as learner |
| Member | `/app/teaching` | Sessions as tutor |
| Member | `/app/skills` | Manage own offerings |
| Member | `/app/availability` | Manage teaching slots |
| Member | `/app/schedule` | Combined learning/teaching schedule |
| Member | `/app/wallet` | Credit balance and transaction history |
| Member | `/app/profile`, `/app/settings` | Profile and account management |
| Admin (optional) | `/admin` | Administrative management |

Use named Laravel routes, `auth`/`guest` middleware, and ownership/role checks. Route protection must apply on the server, not just through hidden navigation. Use a POST action for logout. Redirect successful login to the workspace or a validated intended route.

### P0 — Final project core (required by the proposed MVP)

| Module | Acceptance criteria |
| --- | --- |
| Public site | Existing landing page works; meaningful links and basic SEO |
| Authentication | Register, log in, log out; validated inputs, hashed passwords, protected routes |
| Workspace | Shared workspace layout; accessible navigation between implemented modules |
| Profile/settings | Read and update own profile/account; upload or replace avatar; password change |
| My Skills | Create, read, update, and delete own skill offerings where safe; archive offerings with historical bookings |
| Explore | Read actual database-backed skill offerings; search, filter, details |
| Availability | Create/manage teaching slots and reject conflicting bookings |
| Booking | Book an available slot, validate credits, cancel under defined rules |
| Learning/Teaching | List role-specific sessions; start/end/confirm completion with valid transitions |
| Wallet | Initial credits, hold/release/refund, transaction history, consistent balances |
| Schedule | View upcoming learning and teaching sessions |
| File management | Authorized upload, view/download, replace, delete learning materials; file validation |
| Overview | Show real summaries derived from implemented modules; no fabricated statistics |
| Finalization | Responsive and functional checks, deployment, documentation, presentation/demo |

### P1 — Optional after P0 passes verification

Reviews and ratings, basic admin dashboard, user/category management, session and transaction monitoring, in-app notifications. Implement only if time and the instructor's requirements permit.

### P2 — Deferred

Real-time chat, built-in video conferencing, AI recommendations, advanced analytics, third-party calendar integration, gamification, mobile applications, complex dispute handling, payments, and production-scale distributed infrastructure. Use a meeting link if needed for the learning workflow rather than implementing video infrastructure.

The RPKPS is the academic reference; this feature prioritization is a project decision, not an official rubric. A more specific final examination sheet or instructor instruction takes precedence. Confirm any explicit jQuery/Bootstrap or encryption demonstration requirement before final submission.

## 8. Data model and domain rules

Maintain [the ERD and data dictionary](docs/DATABASE.md) with the migrations. Document changes to attributes, keys, relationships, status transitions, and constraints before applying incompatible schema changes. The Phase 2 entities are:

`users`, `user_profiles`, `skill_categories`, `skill_offerings`, `availabilities`, `bookings`, `learning_sessions`, `session_materials`, `wallets`, and `credit_transactions`. Reviews are deferred.

Use `learning_sessions` instead of `sessions` to avoid a possible conflict with Laravel's authentication session table. Keep framework tables separate from domain tables. Use migrations as the schema source of truth, foreign keys, unique constraints, indexes, and safe deletion rules. Use factories/seeders for reproducible demonstration data; do not embed real personal data.

### Time Credit and session rules

- Store credits in integer minutes. Display minutes as hours or Time Credits. The [MVP rules](docs/BUSINESS_RULES.md) define supported durations, starter credits, and cancellation.
- One account can be both learner and tutor, but a member cannot book their own offering. Validate slot availability, active offering, ownership, and sufficient available credit on the server.
- The booking owns the lifecycle: scheduled → in progress → awaiting confirmation → completed. Eligible scheduled bookings can be cancelled before the session starts.
- Hold the learner's credits when booking; transfer held credits to the tutor after authorized completion; refund them on a permitted cancellation. Do not mint extra credits or allow negative balances.
- Use database transactions and appropriate locking/constraints for booking, credit hold, settlement, and refund. Prevent double booking, duplicate settlement, and repeated starter credit claims. Keep an auditable transaction history; do not edit or delete settled history to change balances.
- Derive credit cost from the server-side booking duration, never a client-submitted price or balance. Preserve historical booking details when offerings are edited.
- Issue starter credits automatically once during registration. Follow the documented MVP limitations for no-shows and unresolved confirmations.

## 9. Backend, validation and security conventions

- Use standard Laravel MVC conventions. Keep controllers focused on HTTP orchestration, use Form Requests for nontrivial validation, Eloquent models for relationships, policies for resource authorization, and services for shared transactional booking/wallet/session logic when needed.
- Use Eloquent or parameterized query builder operations. Avoid concatenated SQL, unvalidated mass assignment, and trust in client-side IDs, roles, or computed values.
- Use Laravel's password hashing facilities, session regeneration on login, session invalidation and CSRF token regeneration on logout, login rate limiting, and CSRF protection on state-changing web requests. Password hashing is not reversible encryption; use Laravel's encryption facilities only for a justified reversible-data use case.
- Escape untrusted output with Blade's normal escaped rendering. Avoid raw HTML rendering of user content. Never expose sensitive data through logs or responses.
- Validate file type/content, size, and access permissions on the server. Generate storage names; do not trust client filenames or paths. Keep private learning materials outside publicly accessible storage and serve them through authorized downloads. Handle replacement/deletion and storage failures consistently.
- Use clear error responses, preserve safe form input, and never expose stack traces in production. Enforce authorization and validation even if the UI already restricts actions.
- Use native JavaScript for browser behavior; use `fetch()` only where useful, with correct CSRF handling for mutations and failure handling. Do not build a separate SPA or API just to move between workspace pages.
- Use semantic HTML, native links/buttons/forms, meaningful labels, accessible errors, keyboard operation, and responsive behavior. See `DESIGN.md` for visual rules.

## 10. Development phases and completion gates

Execute one phase at a time unless the owner authorizes a change. The sequence reflects the academic emphasis on backend, CRUD, authentication, and file management.

| Phase | Scope | Completion gate |
| --- | --- | --- |
| 0 — Existing frontend | Landing and account UI previews | Existing frontend builds and renders; preserve it |
| 1 — Laravel environment | Check prerequisites, safely initialize Laravel, configure MySQL connectivity and Vite/Tailwind, integrate static landing | Laravel starts, public landing works, build succeeds, no existing work lost |
| 2 — System and database | Refine user flows, MVP, business rules, ERD, migrations, models, seeders | Schema reviewed and migrations and demo data verified on a development database |
| 3 — Authentication | Migrate existing auth UI to Blade; register/login/logout, authorization | Valid and invalid auth flows tested; protected routes enforced |
| 4 — Workspace foundation | Shared layout, sidebar, navigation, placeholder pages | Members can navigate protected pages; placeholders explicitly identified |
| 5 — Profile, skills, availability | Profile and avatar, offering CRUD, explore/search, teaching slots | Database-backed CRUD and ownership checks pass |
| 6 — Booking, sessions, wallet | Booking, hold/refund/settlement, learning/teaching, schedule | Two-member end-to-end credit exchange works; duplicate/conflict cases rejected |
| 7 — File management | Learning material upload, download, replacement and deletion | Allowed uploads work; invalid or unauthorized access rejected |
| 8 — Finalization | Real overview, optional admin, SEO, tests, online deployment, documentation/PPT | Core requirements verified; demo ready; submission deliverables prepared |

For each feature after setup, follow a vertical slice: requirements and data dependencies → migration/model (if needed) → validation and authorization → controller/service → route → Blade/JavaScript → tests → documentation. Do not build every page with fake data and postpone all backend integration to the end.

## 11. Environment setup and verification

### Before initialization

On Windows/PowerShell, check:

```powershell
php -v
composer -V
node -v
npm.cmd -v
git --version
mysql --version
```

If MySQL is not in PATH, check the installed MySQL/XAMPP service and client location instead of assuming it is missing. Verify required PHP extensions, CLI PHP location, and compatibility with the selected Laravel version. Inspect the existing root and Git status. Choose a safe initialization/staging strategy before running an installer in a nonempty directory. Do not commit the original frontend backup, `node_modules/`, `vendor/`, or environment secrets.

### Existing landing build

Run these from `landing/`. Use the pinned package lock and `npm.cmd` on Windows where needed.

```powershell
npm.cmd ci
npm.cmd run build
node js/build-local-components.mjs --check
```

The `build` script compiles CSS and regenerates the local fragment bundle. `npm.cmd run build:css` builds only CSS; `npm.cmd run watch:css` watches CSS. Run `npm.cmd run build:landing` at the Laravel root to publish the landing page after editing its source. Check the eight sections, anchor links, shared component loading, and browser console. Open `landing/index.html` for a direct `file://` preview. Use the Laravel HTTP server for the integrated application.

### Laravel checks (after installation)

Run from the Laravel root when the relevant files exist:

```powershell
php artisan --version
php artisan route:list
php artisan serve
npm.cmd run dev
```

Use separate terminals for the development server and Vite if needed. For production build verification, use `npm.cmd run build` in the Laravel root. After the database is configured and the owner approves migrations, use `php artisan migrate:status` and appropriate migration commands. Use `php artisan test` when a test runner is configured. Use project-configured formatting/lint commands where present. Do not treat this command list as permission to perform destructive migrations or deployment.

## 12. Final project verification and deliverables

At minimum, verify registration/login/logout, unauthorized route access, complete offering CRUD, search/filter, invalid file uploads, authorized downloads, booking conflicts, insufficient credits, cancellation refunds, successful settlement, duplicate completion requests, and responsive navigation. Use two seeded demo members and a reproducible booking/session scenario.

Prepare an online web application, project source, project document, and presentation slides for the group final project. Include an installation guide, `.env.example`, migrations/seeders, ERD, system architecture, user flows, feature and test evidence, and deployment URL. Never include production credentials or personal user data. Public SEO should include meaningful title/description, semantic HTML, and appropriate robots/sitemap behavior; private workspace data must remain inaccessible regardless of indexing rules.

Maintain concise documentation in `docs/` as needed: requirements/scope, architecture, database/ERD, business rules, and testing/demo instructions. Keep setup and run commands in `README.md`. Do not create redundant documents or claim academic compliance until the actual final exam instructions have been checked.
