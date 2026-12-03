# IS556 project traceability

This matrix maps working repository features to the outcomes summarized in the project notes. The official final examination worksheet and marking rubric were unavailable during Phase 8. Any explicit Bootstrap, jQuery or reversible-encryption demonstration requirements remain to be confirmed.

| Area | Status | Implementation and evidence |
| --- | --- | --- |
| HTML and CSS | Implemented | Eight-section semantic static landing, modular source, Blade forms, and Tailwind builds in landing and workspace. `LandingTest`. |
| Responsive and interactive interface | Implemented, local checks | Shared member and admin navigation, form feedback and dialogs with native JavaScript. See [browser verification](TESTING.md). |
| PHP server-side framework | Implemented | Laravel 12 routes, Form Requests, controllers, Eloquent, policies and Blade. |
| Relational database design | Implemented | MySQL-compatible migrations, ERD, foreign keys and checks, verified MariaDB concurrency. [Database documentation](DATABASE.md). |
| CRUD | Implemented | Profile, offerings, teaching availability, categories and materials. `SkillManagementTest`, `AdminWorkspaceTest`, `SessionMaterialTest`. |
| Authentication and sessions | Implemented | Registration, secure login and logout, policies, role-aware workspaces, settings, password change. `AuthenticationTest`, `RegistrationTest`, `AccountSettingsTest`. |
| Hashing and encryption | Implemented for current requirements | Laravel password hashing and encrypted session configuration. Password hashes are one-way. A separate reversible-data feature has no current requirements. |
| File validation and management | Implemented | Validated private files, authorized download, replace, delete, and consistency audit. `SessionMaterialTest`. |
| SEO | Implemented locally | Crawlable static output, metadata, configured canonical URLs and sitemap, private noindex. Final domain verification is pending. |
| Innovation and exchange workflow | Implemented | A member can teach and learn with integer-minute Time Credit reservations, settlements and refunds. `BookingWorkflowTest` and the MariaDB integration script. |
| Academic demonstration | Verified locally | Six scenarios on a synthetic dataset. `AcademicDemoTest` and the [demo evidence](TESTING.md). |
| Submission deliverables | Pending | Production deployment, official rubric confirmation, final project report and slides follow their scheduled phases. |
