# MVP business rules

## Accounts and skills

- Roles are member and admin. Users may access their own records and resources shared with them through a booking. Guest access is unauthenticated.
- Email and username are unique. The user model stores both in lowercase. Registration will normalize both before validation. Each member gets a profile, a wallet, and one automatic starter credit grant. The default is 60 minutes and is configurable with `TIMEBANK_STARTER_CREDIT_MINUTES`.
- Levels are beginner, intermediate, and advanced. Durations are 30, 60, 90, and 120 minutes. A duration change requires updating the application whitelist and adding a migration for the existing row checks. Deactivate an offering with booking history. Hard deletion is possible only when foreign keys permit it and the owner is authorized.

## Availability, booking, and sessions

Store timestamps in UTC. Display them in the application timezone. Availability belongs to a tutor. A booking uses the entire selected slot, and its length must match the offering's duration. Treat intervals as start-inclusive and end-exclusive. Adjacent slots are allowed. An upcoming, unclaimed slot and a sufficient available balance allow immediate confirmation.

The Phase 5 slot form uses an owned active offering to validate the duration. The saved slot can serve any active offering from the same tutor with an equal duration. Slot times and rows with booking history are preserved. A cancelled booking can leave the original slot available for future booking if the time and schedule checks still pass.

| Transition | Actor and conditions |
| --- | --- |
| scheduled → in_progress | Assigned tutor, at or after the scheduled start |
| scheduled → cancelled | Assigned tutor or learner, before the scheduled start |
| in_progress → awaiting_confirmation | Assigned tutor |
| awaiting_confirmation → completed | Assigned learner |
| completed or cancelled | Terminal |

The booking owns the lifecycle state. The learning session stores actual times and an optional external meeting URL. Participant access to the meeting URL requires server-side authorization. No-show resolution and automatic completion are deferred. A session awaiting confirmation may hold credits indefinitely. There is no partial refund, cancellation penalty, or dispute workflow in the MVP.

## Credit accounting

All values are integer minutes. Available balance is spendable. Reserved balance is committed to bookings. Booking, cancellation, and confirmation update the ledger and wallet balances within the same transaction.

| Movement | Available delta | Reserved delta |
| --- | --- | --- |
| starter_grant | +grant | 0 |
| reserve | −cost | +cost |
| refund | +cost | −cost |
| settlement_debit | 0 | −cost |
| settlement_credit | +cost | 0 |

Each booking uses its server-calculated duration as the cost. Settlement records the learner debit and the tutor credit together. Cancellation records the learner refund. Database keys enforce one grant per wallet, one movement of each kind per booking, and mutual exclusion between refunds and either settlement entry.

Booking and availability changes lock affected user rows in ascending ID order before checking overlaps across learner and tutor bookings. Session mutations re-read the booking and session under lock, and cancellation locks the slot first. Settlement locks both wallets in ascending wallet ID order. The service checks reservation ownership and amounts before writing the ledger outcome. The database constraints supply unique slot claims and credit outcomes. [Booking workflow and lock order](BOOKING_AND_CREDITS.md)

## Learning materials

The assigned tutor can manage files while a booking is scheduled, in progress, or awaiting confirmation. Both participants can list and download files in those states. Completed materials are read-only for both participants. When a booking is cancelled, only the tutor can view, download, or remove retained files.

PDF, DOCX, PPTX, JPG/JPEG, and PNG are accepted up to 10 MiB per file. The server validates file content, type, and size. Files use generated keys on Laravel’s private local disk. Downloads require current participant authorization. [Learning materials policy and workflow](LEARNING_MATERIALS.md)
