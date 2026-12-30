# Hiker Attendance: Walk-in Check-in and Check-out

Records guests who arrive at a basecamp in person, and their return.

## Flow

1. **Walk-in check-in** — staff open `Check-in tamu` (`/admin/check-ins/create`) and enter the
   leader's name, phone, optional email, party size, emergency contact, trail, and expected
   return. Saving creates a reservation that is `in_progress` immediately, with code
   `WLK-XXXXXXXX`. The check-in time is the server time at save.
2. **Guest check-out request** — back at the basecamp, the guest opens `/checkout` on the
   basecamp portal and enters the code plus the leader's phone number. Participants move to
   `checkout_pending` and the request time is stored.
3. **Staff check-out** — staff open `Check-out` on the reservation, confirm the party is down
   and inspected, and save. Participants become `checked_out` with the verifying user and time;
   the reservation becomes `completed` once nobody is still on the trail. Staff can do this
   without a guest request (manual check-out) and for selected participants only.

## Rules

- Permissions: `reservations.checkin` for walk-ins, `reservations.checkout` for check-out, both
  limited to basecamps in the user's scope. `AuthorizationSeeder` grants both to
  `basecamp_staff`, and through it to `basecamp_admin` and `mountain_admin`.
- Party size is a head count (`reservations.party_size`, 1–200). Member names are optional, one
  per line; named members get their own participant row and can be checked out individually.
- Quota counts the larger of party size and participant rows. A walk-in is refused when the
  day's configured quota would be exceeded, when the trail, basecamp, or mountain is inactive,
  or when a closure overlaps the trip. A day with no quota record does not block walk-ins.
- Times come from `hiker_check_logs` (`check_in`, `checkout_requested`, `check_out`), which is
  append-only. A whole group shares one `group_operation_id`.
- The public endpoint (`POST /api/public/checkout`) resolves the basecamp from the hostname,
  returns the same error for every mismatch, and allows 5 attempts per minute per code.
- A guest request never completes a check-out; `checked_out` always carries a staff verifier.

## Unresolved decisions

- Staff confirm inspection with a checkbox. Linking check-out to recorded waste inspections
  waits for the inspection module.
- Each walk-in creates a new hiker profile; returning hikers are not matched to old profiles.
- Reservations booked in advance (`confirmed`) still have no check-in step.
- Overdue trips (past expected return, not checked out) are not flagged yet.
