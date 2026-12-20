# Member features · Phase 5

## What members can do

- **My Profile** updates the display name, bio, and profile picture. The workspace topbar and account menu use the current image with an initials fallback.
- **Settings** updates the name, username, and email. Changes to username or email require the current password. A password change requires the current password, at least 12 characters, a distinct value, and matching confirmation. The current session ID and CSRF token rotate, and workspace sessions with the old password stamp expire.
- **My Skills** lists the member's offerings. Members can view, create, edit, activate, deactivate, and delete eligible offerings after confirmation. Choose a catalog category or Other, a skill level, and any whole-minute duration between 15 and 120. Existing bookings keep their original skill title, scheduled times, and maximum cost.
- **Availability** lists teaching slots and lets members add, edit, and remove eligible records. Slot forms use an owned active skill to choose the duration. Slots belong to the tutor and can serve any of their active skills with the same duration. Members enter and see slot times in WIB.
- **Explore Skills** searches active offerings from other members by title, description, or tutor name. It combines category, level, and duration filters, supports recent and title order, and keeps the validated query when paginating. The details page shows public tutor information, credit cost, and eligible future slots.
- **Overview** shows real offering counts, active offerings, and future slots without booking conflicts. Its direct actions link to the skill form, availability, and profile.

## Routes

All routes below are authenticated and use the existing session and CSRF middleware. The existing sidebar names remain valid. Subpages highlight their parent sidebar link.

| Path | Method | Added or updated route name |
| --- | --- | --- |
| `/app/profile` | GET, PATCH | `workspace.profile`, `workspace.profile.update` |
| `/app/settings` | GET, PATCH | `workspace.settings`, `workspace.settings.update` |
| `/app/settings/password` | PUT | `workspace.settings.password` |
| `/app/skills` | GET, POST | `workspace.skills`, `workspace.skills.store` |
| `/app/skills/create` | GET | `workspace.skills.create` |
| `/app/skills/{skill}` | GET, PATCH, DELETE | `workspace.skills.show`, `workspace.skills.update`, `workspace.skills.destroy` |
| `/app/skills/{skill}/edit` | GET | `workspace.skills.edit` |
| `/app/skills/{skill}/status` | PATCH | `workspace.skills.status` |
| `/app/availability` | GET, POST | `workspace.availability`, `workspace.availability.store` |
| `/app/availability/create` | GET | `workspace.availability.create` |
| `/app/availability/{slot}` | PATCH, DELETE | `workspace.availability.update`, `workspace.availability.destroy` |
| `/app/availability/{slot}/edit` | GET | `workspace.availability.edit` |
| `/app/explore` | GET | `workspace.explore` |
| `/app/explore/{skill}` | GET | `workspace.explore.show` |
| `/app/media/avatars/{member}` | GET | `workspace.media.avatar` |
| `/app/media/skills/{skill}` | GET | `workspace.media.skill` |

## Implementation and integrity

- Controllers are `ProfileController`, `AccountSettingsController`, `SkillOfferingController`, `AvailabilityController`, and `ExploreSkillController`. `WorkspaceController` provides the dashboard counts.
- Form Requests under `app/Http/Requests/Workspace/` are `UpdateProfileRequest`, `UpdateAccountRequest`, `UpdatePasswordRequest`, `SaveSkillRequest`, `SaveAvailabilityRequest`, and `ExploreSkillsRequest`. Account identifiers are normalized to lowercase and checked for uniqueness. Account and password mutations have separate per-member throttles. Server code chooses ownership using the signed-in account. `SkillOfferingPolicy` and `AvailabilityPolicy` guard management routes after model binding.
- `MemberImages` accepts JPEG, PNG, and WebP up to 2 MB per image and 4096 × 4096 pixels. Validation checks the actual image, MIME and extension. Laravel Storage generates the filename on the private local disk. Authenticated media endpoints stream images by model. Cover images are visible to their owners and signed-in members viewing active offerings. Avatars are visible to their owner and to signed-in members when the tutor has an active offering.
- File replacement stores the new image, commits the database reference, then deletes the obsolete managed file. A failed database write removes the new upload and retains the previous reference. Use the workspace forms, which preview selected images before saving, to manage avatars and covers.
- `TeachingAvailability` locks the member and affected row before checking overlaps and writing. A slot must start in the future, end after its start, and match the selected skill's duration. Adjacent slots are allowed. Conflicts are checked against teaching slots and blocking bookings in both the tutor and learner roles. Once a slot's scheduled start has passed and its booking is complete, the remaining scheduled time can be used for a new slot. Slots with booking history keep their original times and records. A cancelled booking may still leave the original slot eligible in Explore when no other booking blocks it.
- The finalized schema was sufficient. Phase 5 adds no migrations and uses the existing category seeder. The Laravel views keep the shared Phase 4 layout, components, colors, and typography. New visual code lives in `resources/views/workspace/`, workspace Blade components, `resources/css/workspace.css`, and `resources/js/workspace-forms.js`.

## Verification and Phase 6

The Laravel suite passed 56 tests and 844 assertions on isolated SQLite, including all 39 existing tests. Laravel verified seven applied migrations and three seeded categories on development MariaDB. A read-only smoke check exercised the eligible-slot and literal-search queries on MariaDB. Vite production compilation and Laravel Pint passed.

Chrome used an independent SQLite database and two test accounts. The run verified avatar validation, preview, upload, replacement and removal, account and password changes, skill CRUD and visibility, slot creation and editing, overlap rejection, and Explore search, combined filters, empty states, detail navigation and eligible slots. Eight workspace views ran without horizontal overflow at 320, 390, 768, and 1440 px. Keyboard activation, validation focus, active sidebar links, and flash feedback passed. Production assets loaded without failed network requests or console errors.

All 40 published landing files matched their source. `DESIGN.md` matched its Phase 4 hash. Verification used read queries against the development database.

Phase 6 connects skill details to booking, cancellation, session transitions, the member schedule, and credit settlement. [Booking and credit workflow](BOOKING_AND_CREDITS.md)

## File inventory

- Backend changes include the workspace routes, controllers and requests above, `Availability` and `Booking` query scopes, the two ownership policies, both services, and `app/Support/FormInput.php` for safe re-rendering of form values.
- New pages are `skill-form.blade.php`, `skill-show.blade.php`, `availability-form.blade.php`, and `explore-show.blade.php`. Existing workspace pages, breadcrumb navigation, avatar, skill card, and input components were extended. Field errors, form summaries, and shared skill details are new workspace components.
- `resources/js/workspace-forms.js` is imported by the existing Vite workspace entry. Styles remain in `resources/css/workspace.css`.
- Tests are `ProfileManagementTest`, `AccountSettingsTest`, `SkillManagementTest`, `AvailabilityManagementTest`, and `ExploreSkillsTest`. The landing regression now checks that the later booking route remains unassigned.
- Documentation updates cover `README.md`, `docs/ROADMAP.md`, `docs/USER_FLOW.md`, `docs/BUSINESS_RULES.md`, and `docs/WORKSPACE.md`.
