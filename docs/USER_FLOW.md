# User flows

## Available through Phase 7

1. A guest opens the landing page and registers or signs in. Registration creates the member, profile, wallet, and starter grant together. An authenticated member opens Overview or returns to the protected page they originally requested.
2. The member can switch between Learning and Teaching through the same sidebar. Overview shows their available and reserved credits, upcoming and completed sessions, and latest wallet activity. The Time Wallet page shows their transaction history.
3. The member updates their profile, picture, account information, or password. A change to their username or email requires their current password. Sign-out is available from the topbar.
4. The member chooses a category or Other, sets a level and a duration between 15 and 120 minutes, and sets visibility. They add a teaching slot with a matching duration and can edit or remove an eligible unused slot.
5. Another member searches or filters Explore Skills, reviews a slot and its cost, and books it. TimeBank reserves the credits and lists the appointment under both participants’ schedules.
6. The tutor can share an external meeting link, start the session early if both participants are free, and end it when finished. The learner submits a rating with an optional comment. TimeBank pays the tutor for billable minutes from the scheduled start or later and returns the unused reservation to the learner.
7. Either participant can cancel while the booking is still scheduled and its start time is in the future. TimeBank returns the held credits to the learner and retains the booking history. The slot is available again if it still meets eligibility rules.
8. The tutor uploads, replaces, or removes files from Session Details. Both participants can download materials while eligible and after completion. If the booking is cancelled, learner access ends and the tutor can remove retained files.

## Full MVP flows

1. **Join.** A guest visits the landing page and registers. TimeBank creates the member, profile, wallet, and one starter grant in a single transaction. The new member is signed in automatically and enters the workspace.
2. **Offer a skill.** A member selects a category, level, and duration, then publishes the offering and creates availability. The member can deactivate the offering with its booking history intact.
3. **Book.** A learner searches active offerings, views the tutor and skill, and selects an available slot. The server checks both members' schedules, reserves the duration in minutes, and confirms the booking immediately. Both members see it in their schedules.
4. **Teach and review.** The tutor can start the session before the scheduled time when both participants are free. Participants can open the meeting URL and use authorized learning materials. The learner reviews the session to settle payment based on whole billable minutes up to the booked duration.
5. **Cancel.** An assigned participant can cancel before the scheduled start while the booking is scheduled. The held minutes return to the learner, the slot can be booked again if still eligible, and the original booking remains in history.
6. **Review activity.** Members see teaching and learning views in the same workspace, with a combined schedule and separate available and reserved balances. Administrators can monitor activity after the core member flow ships.

## Learning activity on Overview

Overview shows each member’s completed lessons as a learner across the latest 365 calendar days, including today. A lesson counts on its scheduled start date in the workspace timezone. Switch from Calendar to 3D skyline to see the same days rise into bars. Drag sideways to rotate the skyline, then double-click or choose Reset view to return to the starting angle. On narrow screens the chart shows up to 26 weeks at a time. Find a day and arrow-key navigation can move the chart to any date in the year. Use the streak and busiest-day controls to highlight those dates. Sound is off until enabled from the chart.
