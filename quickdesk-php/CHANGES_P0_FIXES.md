# QuickDesk — P0 fixes applied

This build fixes every P0 mistake from the user-testing report.

| P0 mistake | Fix | Where |
|---|---|---|
| Fake "Updated live*" hero ticket (A-024) | Labelled EXAMPLE, token GEN-024, "Your real token appears after booking"; fake avatar stack removed | `public/index.php` |
| No forgot password; password typo locks account | Confirm-password on registration; forgot/reset flow with 1-hour single-use hashed token (emailed in production, shown on screen only when `APP_ENV` is not production) | `public/register.php`, `public/forgot-password.php`, `public/reset-password.php`, `password_resets` table |
| Past slots and Sundays bookable | Server blocks past slots, Sundays, and `CLOSED_DATES` holidays; invalid calendar dates rejected | `includes/functions.php` `booking_window_error()`, `public/book-service.php` |
| Duplicate bookings / no slot capacity / double-click | One active booking per student per service per day (student row locked in the transaction); slot capacity `floor(30 / average_minutes)` counted under the token-counter lock; seats-left shown live and full/past slots disabled; submit buttons disable on click | `public/book-service.php`, `public/api/slot-availability.php`, `public/assets/js/app.js` |
| Admin cannot see student note | Note and student ID shown in the admin table | `public/admin/index.php` |
| Wait estimate frozen, no queue position | Dashboard recomputes students ahead (queue order: earlier slot, then token) and estimated wait on every load | `public/dashboard.php` |
| "Call token" notifies nobody | Dashboard polls status every 20 seconds; in-page alert + browser notification when called (tab must stay open; no SMS/email/push) | `public/api/booking-status.php`, `public/assets/js/app.js`, `public/dashboard.php` |
| No student cancel | Cancel button for waiting/called bookings (owner-only, server-checked) plus Rebook link with the service preselected | `public/cancel-booking.php`, `public/dashboard.php` |
| Queue ordered by token, ignoring slot | Admin order: called/in-service, then time slot, then token | `public/admin/index.php` |
| Admin actions lose the selected date | Date carried through POST and redirect | `public/admin/index.php` |
| XAMPP setup broken (empty DB password overridden to `root`; absolute paths break in subfolders) | Empty `DB_PASS` respected; all links/assets/redirects use a computed base path; root `index.php` forwards `localhost/quickdesk-php/` to `public/`; root `.htaccess` blocks config/database/scripts/storage/includes | `config/database.php`, `config/bootstrap.php`, `includes/functions.php` `url()`, `index.php`, `.htaccess` |

Also fixed while in the same code (from the P1 list): clicked service is preselected and login returns to the booking page; token codes no longer collide (FEE/DOC/GEN/SCH/IDC/OTH); re-running the seed no longer duplicates services (unique key on `services.name`); duplicate student ID gives a friendly error; admin state transitions are enforced on the server; admin cannot book student tokens; CSRF token rotates after login; DB-down errors are handled instead of raw 500s; document checklist shown per service.

## Upgrade an existing database
Back up, then run `database/migration_p0_fixes.sql` once. Fresh installs just import `database/quickdesk.sql` as before.

## Honest limits
- Call alerts need the dashboard tab open. SMS/email/push are not included.
- Password-reset email needs a working mail setup and `APP_URL` set; in local demo mode the link is shown on screen instead (never in production).
- Slot capacity is derived from `average_minutes`; change a service's average minutes to change its capacity.


## UI update — Brew & Bliss style + glassmorphism
- Cream/espresso-brown theme with serif headings and script hero line, pill search bar that filters services, circular category chips, Popular Picks cards with tags and round + booking buttons, tan promo banner, and a floating frosted-glass bottom navigation (Home, Services, raised Book button, My Tokens/Queue, Profile).
- Glassmorphism throughout: translucent cream surfaces with backdrop blur over warm blurred colour orbs, white edge highlights, soft shadows, and a near-opaque fallback where backdrop-filter is unsupported.
- New `public/profile.php` page (name, email, student ID, account type, active bookings, My Tokens/Book/Log out; admins get Open admin queue), linked from the top nav and bottom nav. My Tokens is the dashboard, linked from both navs; logged-out taps go to login and return after sign-in.
