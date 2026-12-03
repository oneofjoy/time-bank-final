# Learning materials · Phase 7

Members access materials from Session Details or the **Materials** link in My Teaching and My Learning. Tutors select one file per form, review its name and size, and submit it. The list shows the safe display filename, type, size, upload date, and uploader, with separate download, replace, and confirmed delete actions.

## Permissions

| Booking status | Assigned tutor | Assigned learner |
| --- | --- | --- |
| Scheduled | List, download, upload, replace, delete | List and download |
| In progress | List, download, upload, replace, delete | List and download |
| Awaiting confirmation | List, download, upload, replace, delete | List and download |
| Completed | List and download | List and download |
| Cancelled | List, download, and delete retained files | Access revoked |

The current booking status controls permissions. Completed materials are read-only. Cancelled-session files remain available to the assigned tutor for cleanup. There is no automated purge. Unrelated members, including admins without a participant assignment, have no access. The policy checks the assignment independently from route binding. Material IDs are resolved through the requested booking’s learning session.

## File validation and configuration

- Accepted files are PDF, DOCX, PPTX, JPG/JPEG, and PNG, up to **10 MiB (10,485,760 bytes) per file**. Uploads must succeed and contain data.
- The server checks the client filename’s final extension against content detected with PHP Fileinfo, plus PDF header and trailer or image structure. OOXML may identify as ZIP, so DOCX and PPTX also need a matching content-type override, Office document relationship, and XML document root. Office package checks reject encrypted archives, macros, traversal-like archive entries, and duplicates. They cap archives at 2,048 entries and 100 MiB of expanded content. The server reads only the required XML parts and never extracts the archive.
- Enable PHP Fileinfo, ZIP, and DOM. The HTTP runtime should have `file_uploads=On`, at least `upload_max_filesize=10M`, and a `post_max_size` larger than the file limit to allow multipart overhead. A request rejected by Laravel’s POST-size check receives a 413 response with file guidance.
- The verified XAMPP CLI and HTTP runtimes had uploads enabled, a 40M upload limit, 40M POST limit, 20 files per request, and a 512M memory limit. Apache 2.0 Handler and Laravel’s `cli-server` used a 120-second execution limit. CLI reported 0. ZIP was enabled in each. Effective Apache settings were checked independently from the CLI. The application allows a single file per submission.
- File mutations use a per-member rate limit of 20 per minute. The file picker gives type and size hints, and the submit button enters a pending state. Server validation applies to all submissions.

## Storage and consistency

Learning materials use Laravel Storage’s private `local` disk. Relative keys follow the pattern `learning-materials/{session-id}/{generated-name}.{extension}`. The existing `session_materials` table stores session and uploader IDs, the safe original display name, hidden relative key, canonical MIME and extension, size in bytes, and timestamps. The payload lives on disk.

A valid upload or replacement is written to a fresh private key first. Within a database transaction, the server locks participant rows in ID order, then the booking and session, and finally the existing material if applicable. It rechecks the current permissions before saving metadata. Failed writes remove their staged files. A successful replacement switches the metadata first and then removes the old file. Deletion commits the metadata removal before attempting physical cleanup. Missing files and repeated deletes are handled without deleting unrelated records. Filesystem cleanup failures are logged using record identifiers. An orphan can still require reconciliation after a process crash or filesystem failure.

Downloads lock and recheck the booking, session, and material before opening a file handle. The server accepts only managed paths and streams an attachment with the safe filename, canonical MIME, `nosniff`, and private `no-store` headers. Missing files appear as unavailable. The code does not expose storage keys as download URLs. The web server’s document root should point to Laravel’s public directory.

Content validation is not malware scanning. Valid documents can still contain harmful content or links. There is no inline document renderer, archive extraction, or malware scanner in this phase.

## Routes and implementation

All routes use the existing authenticated workspace and CSRF protection for mutations. They use the canonical Phase 6 booking identifier.

| Method | Path | Named route |
| --- | --- | --- |
| POST | `/app/bookings/{booking}/materials` | `workspace.materials.store` |
| GET | `/app/bookings/{booking}/materials/{material}/download` | `workspace.materials.download` |
| PATCH | `/app/bookings/{booking}/materials/{material}` | `workspace.materials.update` |
| DELETE | `/app/bookings/{booking}/materials/{material}` | `workspace.materials.destroy` |

- Added `SessionMaterialController`, `SaveSessionMaterialRequest`, `SessionMaterialContent`, and `SessionMaterialService`. Extended `BookingPolicy`, `BookingController`, `SessionMaterial`, the routes, the material configuration, and upload-size error handling.
- Added reusable Blade material list and form components. Extended the session history links, Session Details, workspace icon, modal confirmation action, JavaScript, and styles.
- Added `SessionMaterialTest` with real PDF, ZIP-based Office, JPEG, and PNG fixtures, private Storage fakes, authorization checks, and injected metadata failures. The existing schema supports the implementation.

## Verification

| Check | Result |
| --- | --- |
| SQLite feature suite | **84 passed, 1,251 assertions**, including the 68 tests from Phases 1–6. The new tests cover all six accepted extensions, malformed and oversized files, guest and participant access, cross-booking references, missing files, replacement, deletion, write failures, and lifecycle rules. |
| Chrome with two synthetic accounts | The tutor uploaded a real PDF of exactly 10 MiB and the learner downloaded byte-identical contents. The run verified validation feedback, private storage, replacement download, removal of superseded files, deletion, and rejection of direct public and cross-booking downloads. |
| Booking lifecycle and credits | Chrome exercised material upload during an active session, read-only downloads after completion, learner access revoked on cancellation, and tutor cleanup. Wallet balances and ledger entries matched the booking, refund, and settlement flow. |
| Browser layout | Four workspace views checked at 320, 390, 768, and 1440 px. Keyboard dialog activation, feedback, and production asset loading passed. No overflow, console exceptions, or unexpected failed requests were observed. |
| Build and scope | Vite production build and Laravel Pint passed. The published landing files and `DESIGN.md` hash were verified. The XAMPP development database was checked with read queries, while browser and automated writes used isolated SQLite. |

Phase 8 can use this workflow for final demo and regression coverage.
