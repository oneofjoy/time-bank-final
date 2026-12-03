# Member workspace · Phase 4

Members use the same workspace for learning and teaching. The public landing page and the Login and Register views retain their independent layouts and assets.

## Navigation and routes

All workspace routes use the existing Laravel session authentication middleware. The `workspace` route name remains the authentication redirect target. Authorization for the administrator area remains a separate gate.

| Sidebar group | Page | GET path | Route name |
| --- | --- | --- | --- |
| Workspace | Overview | `/app` | `workspace` |
| Workspace | Explore Skills | `/app/explore` | `workspace.explore` |
| Learning | My Learning | `/app/learning` | `workspace.learning` |
| Teaching | My Teaching | `/app/teaching` | `workspace.teaching` |
| Teaching | My Skills | `/app/skills` | `workspace.skills` |
| Teaching | Availability | `/app/availability` | `workspace.availability` |
| Management | My Schedule | `/app/schedule` | `workspace.schedule` |
| Management | Time Wallet | `/app/wallet` | `workspace.wallet` |
| Account | My Profile | `/app/profile` | `workspace.profile` |
| Account | Settings | `/app/settings` | `workspace.settings` |

The topbar account menu links to My Profile and Settings and submits the existing CSRF-protected `POST /logout` form.

## Layout and components

- `resources/views/layouts/workspace.blade.php` owns the document, sidebar, topbar, flash slot, main section, and optional script stack. Each page lives under `resources/views/workspace/`.
- `config/workspace.php` holds the sidebar hierarchy and route metadata. Sidebar items derive their active state from the current named route.
- `resources/views/components/workspace/` contains navigation groups and items, sidebar, topbar, breadcrumb, page header, avatar, button and icon button, line icons, card and statistic, badge, form field, select and textarea, modal and dropdown, flash message, empty state, table wrapper, transaction table, and a skill card prepared for Phase 5.
- `resources/css/workspace.css` compiles through the existing Tailwind and Vite pipeline. It reuses the established color tokens and local typefaces. Vite emits the workspace CSS and JS independently of the landing page.
- `resources/js/workspace.js` controls desktop collapse, the mobile drawer, dialogs, keyboard and outside dismissal of the account dropdown, and flash dismissal. `resources/js/workspace-nav.js` restores disclosure preferences separately for member and admin navigation.
- Desktop sidebar navigation is persistent from 64rem. Smaller screens use a native dialog with Escape, backdrop dismissal, and focus restoration. Without JavaScript, mobile navigation is available in a native disclosure. Cards and columns adapt to the available width. The native disclosure and dialog use normal keyboard focus, and the page includes a skip link and visible focus styles.
- Sidebar group headings expand and collapse with a native disclosure. Groups start open on first use, and navigation automatically opens the group containing the current page. The compact desktop rail keeps every existing route accessible by icon.

## Available in this phase

- Overview uses the current member's name and wallet. It counts their future scheduled bookings and completed sessions by learner and tutor role. It previews up to four upcoming bookings and four recent wallet transactions.
- Time Wallet displays available and reserved credits with a read-only, paginated ledger and a dialog explaining the credit rules. The data layer keeps integer minutes and converts them to credits for display. Session times use the application timezone.
- My Profile shows the current member's initials, name, username, email, and bio. Settings shows their username and email. The quick actions on Overview navigate to existing workspace pages.

## Modules added after the foundation

| Phase | Pages | Pending functionality |
| --- | --- | --- |
| 5 | Explore Skills, My Skills, Availability, My Profile, Settings | Profile and avatar editing, account and password management, skill catalog and filters, owned offerings, and tutor slot management. See [Member features](MEMBER_FEATURES.md). |
| 6 | My Learning, My Teaching, My Schedule, Time Wallet | Booking and session lifecycle, schedule and role histories, credit reservations, refunds and settlement. See [Booking, sessions, and Time Credits](BOOKING_AND_CREDITS.md). |

Placeholder pages show empty states and label unfinished controls. Their layouts have no effect on member data.

## File inventory

- Routing and reads in `routes/web.php`, `config/workspace.php`, `app/Http/Controllers/WorkspaceController.php`, and `app/Support/TimeCredits.php`.
- Blade layout, reusable components, and ten workspace views in `resources/views/`.
- Workspace asset entries `resources/css/workspace.css` and `resources/js/workspace.js`.
- Feature coverage in `tests/Feature/WorkspaceTest.php` and updated authentication and landing regression expectations in `tests/Feature/Auth/AuthenticationTest.php` and `tests/Feature/LandingTest.php`.
- Documentation in `README.md`, `docs/ROADMAP.md`, `docs/USER_FLOW.md`, and this guide.

## Verification

- Laravel regression suite on SQLite in memory passed all 39 tests and 607 assertions. Coverage includes all protected routes, active navigation, member data isolation, login and registration redirects, CSRF session rotation on logout, and admin authorization.
- Chrome checked all ten pages at 320, 390, 768, 1024, 1440, and 1920px without horizontal page overflow. Browser checks passed for sidebar collapse persistence, active links, reload, back and forward, the mobile drawer, the account dropdown, the credit dialog, registration, CSRF-protected logout, and login to the intended workspace page. Keyboard and overlay checks included Tab, Escape, outside dismissal, and focus restoration.
- Six foreground and background token pairs used for body copy, muted text, primary actions, active navigation, and balances measured between 5.35:1 and 12.31:1.
- Laravel Pint passed on the added and edited PHP files. The Vite production build succeeded for the workspace CSS and JS and the existing authentication JS.
- Chrome loaded the production assets without failed network requests or console errors. The browser used a separate, temporary SQLite database.
- All 40 published landing runtime files matched their source byte for byte. `DESIGN.md` matched its pre-Phase 4 hash. The test runs used SQLite.
