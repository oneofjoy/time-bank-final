# Phase 8 security audit

Review date: 3 December 2026. The review covered local TimeBank code, an isolated test database, and read-only development data checks. Findings use [OWASP ASVS](https://owasp.org/projects/ASVS) as a review reference. This is application-level evidence rather than an ASVS certification or a hosting audit.

## Findings and treatment

| Severity | Finding and outcome |
| --- | --- |
| Critical / High | The reviewed local application paths had no confirmed finding in these bands. Hosting configuration and external exposure remain outside this review. |
| Medium | Public registration previously lacked the route-level throttling used by login. It now allows 10 requests per minute per IP. Login retains per-identifier throttling plus the route limit. |
| Low | Registration passed user password text directly to a hash-aware model cast. Registration now hashes plaintext explicitly, including input that resembles an existing hash. |
| Low | Authenticated HTML lacked uniform framing, MIME-sniffing, referrer, and private cache/index controls. Laravel now sends these controls on workspace and auth responses. Apache configuration also denies dot-path requests other than `.well-known`. |
| Configuration | The production template sets secure, HTTP-only, SameSite Lax session cookies, enables session encryption, disables debug output, and uses daily warning-level logs. The HTTPS endpoint, server overrides, secrets, and default site behavior remain Phase 10 checks. |

## Authorization matrix

| Action | Guest | Member | Administrator |
| --- | --- | --- | --- |
| Public landing | Available | Available | Available |
| Sign in or register | Available, registration creates a member | Redirect to member workspace | Redirect to admin workspace |
| Member profile, skills, availability, and wallet | Login required | Own records under route middleware and policies | Same member-side ownership checks when using a member route |
| Booking details and materials | Login required | Participant access, roles and status govern mutations | Same participant checks, with no administrator override |
| Admin read views | Login required | Forbidden | Available |
| Admin category create/update/delete | Login required | Forbidden | Available, deletion requires confirmation and an unused category |
| Admin offering deactivation | Login required | Forbidden | Available with confirmation, retains bookings and credits |
| Manual credit changes, session overrides, account suspension or role changes through the UI | No route | No route | No route |

The administrator gate checks the persisted account role. Interactive provisioning requires a new unique username and email, validates the password, and hashes it. Admin registration through the public form is impossible. Guest and member dashboard redirects are tested. Login validates same-origin intended redirects and checks whether the destination matches the role. Logout uses POST, invalidates the session, and rotates its CSRF token.

## Evidence by control

- Routes use Laravel's session authentication, CSRF protection, and policies. Feature tests cover password changes, ownership violations, role injection, invalid credentials, and unauthorized download requests.
- Form requests validate input server-side. Eloquent and bound SQL provide query parameters. Blade escapes user-controlled text. Meeting URL validation is limited to the existing HTTPS provider rules. No admin action displays the meeting link, password hash, session token, or internal storage path.
- Materials validate size, extension, and server-detected content. Office containers are checked for expected parts and reject unsafe archive entries. Generated private paths and authorized attachment responses prevent direct public access. File lifecycle tests cover replacement rollback and rejection after completion.
- Booking tests verify same-slot conflicts, cross-role scheduling, insufficient funds, invalid state transitions, duplicate refunds and settlement, and rollback. MariaDB integration exercises real competing transactions. The read-only development audit reported zero findings across 12 checks. See [testing and database evidence](TESTING.md).
- Apache should point at Laravel's public directory. Production requires a preserved application key, restricted secret access, an HTTPS connection, and a verified host configuration. See [deployment preparation](DEPLOYMENT.md).

## Dependency checks

| Check | Observed result |
| --- | --- |
| `composer audit --locked --format=json` | Zero advisories and zero abandoned packages for the lockfile. |
| Root and landing `npm audit --json` | Bulk audit endpoint reset the connection on both lockfiles. No npm registry verdict was returned. |
| GitHub global advisory API | Checked 131 unique exact name and version pairs from both lockfiles. The sole match, [GHSA-fc5q-39xc-vjpf](https://github.com/advisories/GHSA-fc5q-39xc-vjpf), was withdrawn by GitHub. |
| Confirmed Vite advisory | The existing Vite 7.3.8 lock is the fixed 7.x version for [GHSA-p4f5-76q4-ffq7](https://github.com/vitejs/vite/security/advisories/GHSA-p4f5-76q4-ffq7). |

No dependency upgrade was needed based on these results. Run both registry audits again from the deployment environment. See [GitHub Advisory API](https://docs.github.com/en/rest/security-advisories/global-advisories).

## Remaining scope

Account suspension needs a safe policy for future sessions, in-progress sessions, pending confirmations, and reserved credit. The database currently has no suspension state. Administrators can deactivate an offering, and its owner retains the existing ability to republish it. A durable moderation lock would require a separate documented state. Category activation also has no schema field. The application checks accepted file structures and ownership. Malware scanning, production TLS and headers, and production monitoring require separate verification.
