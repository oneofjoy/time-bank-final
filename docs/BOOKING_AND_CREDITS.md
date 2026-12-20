# Booking, sessions, and Time Credits · Phase 6

## Member workflow

1. A member opens an active offering from another tutor in Explore Skills and selects a future slot. The review shows the tutor, scheduled time, agreed duration, required credits, and the learner’s available balance.
2. Booking saves the offering title, tutor, learner, slot, time range, and duration as agreed terms. It creates one learning session and reserves the cost in the learner’s Time Wallet. My Learning, My Teaching, and both schedules link to the same booking.
3. The tutor may add an external HTTP or HTTPS meeting link to a scheduled or ongoing session. Participants can open the link in those states. Validation rejects unsafe schemes and embedded credentials. Details require participant authorization and use a private, no-store response.
4. The tutor can select **Start session early** in Session Details when neither participant is in another session or has a booking that overlaps the time before the scheduled start. Starting moves the session to In progress and closes cancellation. After the tutor ends the session, the learner submits a rating from 1 to 5 with an optional comment. The review pays the tutor for whole minutes from the later of the actual and scheduled starts, up to the booked duration, and returns the unused reservation to the learner.
5. Both participants may cancel a scheduled booking strictly before its start. A full refund restores the learner’s balance and an eligible slot can be booked again. My Learning and My Teaching preserve cancelled history.

| Current state | Action | Authorized member | Next state |
| --- | --- | --- | --- |
| Scheduled | Start, including early when both participants are free | Tutor | In progress |
| Scheduled | Cancel before scheduled time | Learner or tutor | Cancelled |
| In progress | End session, including before the scheduled end | Tutor | Awaiting confirmation |
| Awaiting confirmation | Submit a review and settle credits | Learner | Completed |

The existing booking enum is the lifecycle authority. Learning-session timestamps record actual start, end, and confirmation. Cancellation records the actor and server timestamp. Completed and cancelled states are terminal.

## Ledger and transaction integrity

Balances, costs, and transaction deltas use integer minutes. Sixty minutes equal one Time Credit. A booking uses its exact slot length and the active offering’s 15–120 minute duration. Subsequent edits to the offering preserve the booking’s terms. The full booked cost stays reserved until review or eligible cancellation. A session with less than one billable minute has a zero-cost settlement after review.

| Entry | Wallet | Available minutes | Reserved minutes |
| --- | --- | --- | --- |
| Starter grant | Member | +grant | 0 |
| Reserve | Learner | −cost | +cost |
| Settlement debit | Learner | +unused minutes | −booked cost |
| Settlement credit | Tutor | +billed minutes | 0 |
| Refund | Learner | +cost | −cost |

`BookingWorkflow` applies role and state checks inside transactions. Participant rows are locked by ascending user ID. Creation then locks the offering, slot, and learner wallet before writing the booking, session, and reservation. Lifecycle writes lock the booking and session, and cancellation also locks the slot before the booking. Settlement locks both wallets in ascending wallet ID. Availability and offering changes use the same tutor-row lock. The shared overlap check covers scheduled, ongoing, and unconfirmed bookings in both learner and tutor roles. It includes the time before the scheduled start while a session is in progress. Adjacent time intervals are allowed.

`CreditLedger` checks the actual balance and validates that the original reservation is the only booking movement before a refund or settlement. Balances and append-only entries commit together. Exceptions roll back the complete change, and transient database conflicts receive transaction retries. The existing unique slot claim and booking-movement keys backstop duplicate creation, settlement, and refunds. Repeating a completed or cancelled action is rejected. Deliberately rebooking an eligible cancelled slot creates a separate booking and reserve entry.

Time Wallet totals use the net payment after unused credits return to the learner. My Schedule defaults to scheduled and active appointments from the current WIB date. Supply a date range to include completed appointments. Cancelled bookings appear in the role histories. Overview totals use the recorded billable minutes where available and elapsed minutes for older completed sessions without billing data.

## Routes and implementation

All routes are authenticated. Mutations use CSRF and model binding where appropriate. The canonical session identifier is the booking ID.

| Method | Path | Route name |
| --- | --- | --- |
| GET | `/app/explore/{skill}/book/{slot}` | `workspace.explore.book` |
| POST | `/app/bookings` | `workspace.bookings.store` |
| GET | `/app/bookings/{booking}` | `workspace.bookings.show` |
| PATCH | `/app/bookings/{booking}/meeting` | `workspace.bookings.meeting` |
| POST | `/app/bookings/{booking}/start` | `workspace.bookings.start` |
| POST | `/app/bookings/{booking}/end` | `workspace.bookings.end` |
| POST | `/app/bookings/{booking}/confirm` | `workspace.bookings.confirm` |
| POST | `/app/bookings/{booking}/cancel` | `workspace.bookings.cancel` |
| GET | `/app/learning` | `workspace.learning` |
| GET | `/app/teaching` | `workspace.teaching` |
| GET | `/app/schedule` | `workspace.schedule` |
| GET | `/app/wallet` | `workspace.wallet` |

- Controllers are `BookingController`, `BookingSessionController`, `SessionListController`, and `WalletController`. `WorkspaceController` supplies completed counts and durations.
- Form Requests are `StoreBookingRequest`, `MeetingLinkRequest`, `SessionListRequest`, `ScheduleRequest`, and `WalletHistoryRequest`. `BookingPolicy` guards participants and their actions.
- `Booking` shares its scoped time-conflict query with `TeachingAvailability`. `LearningSession` validates safe meeting links. Booking status, credit movement labels, and time display helpers are reused by Blade views.
- Blade pages, session list and status components, native confirmation dialogs, and workspace CSS extend the existing layout. The static landing and `DESIGN.md` remain unchanged.
- The existing MariaDB and SQLite schema supports this phase. No migration is needed.

## Verification and next phase

The feature suite uses SQLite in memory. The MariaDB race script is `tests/Integration/booking-concurrency.php`. It expects a fresh migrated `timebank_phase6_<8 hex digits>` database on an isolated local MariaDB instance with a non-default port and `APP_ENV=testing`. It uses separate Laravel processes and verifies that both `FOR UPDATE` statements stay blocked while the test holds an InnoDB user-row lock. Never point the script at the development database.

| Check | Result |
| --- | --- |
| SQLite 3.39.2 | 68 feature tests passed with 1,050 assertions, including all 56 Phase 1–5 regressions. Rollback tests injected failures during reservation and after the learner debit. |
| MariaDB 10.4.32 | 6 simultaneous scenarios passed with 37 assertions. They covered the same slot, the same wallet across distinct slots, overlapping learner and tutor roles, repeated settlement, repeated cancellation, and settlement racing with cancellation. |
| Chrome | Two synthetic members completed booking, meeting setup, start, end, learner confirmation, and wallet reconciliation. A second booking tested cancellation, refund, and slot reuse. Seven views were checked at 320, 390, 768, and 1440 px. Keyboard confirmation, status, feedback, and filters passed. No page overflow, console errors, or failed requests were observed. |
| Build and scope | Vite production build and Laravel Pint passed. The 40 published landing runtime files matched their source, and the `DESIGN.md` hash matched the earlier phase. The XAMPP development database was checked for migration status. Tests used isolated databases. |

Awaiting-confirmation sessions can hold credits indefinitely. Automatic completion, no-show handling, penalties, and disputes are outside this MVP. Phase 7 integrates participant file access into Session Details. [Learning materials policy](LEARNING_MATERIALS.md)

## File inventory

- Added the four controllers, five Form Requests, policy, and two services listed above. Updated `WorkspaceController`, `TeachingAvailability`, the booking and learning-session models, both enums, `TimeCredits`, and `routes/web.php`.
- Added `booking-review.blade.php`, `booking-show.blade.php`, and Blade components for booking status, date and time, session lists, history filters, and confirmation. Updated Explore details, learning, teaching, schedule, wallet, Overview, sidebar navigation, the ledger table, and workspace CSS.
- Added `BookingWorkflowTest`, `SessionWorkspaceTest`, and the MariaDB race script. Updated the landing route regression to cover the future materials route.
- Updated the README, roadmap, user flow, business rules, and the descriptions of earlier workspace phases.
