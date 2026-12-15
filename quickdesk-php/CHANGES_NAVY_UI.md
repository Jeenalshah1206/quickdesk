# Quick Desk — Navy university SaaS UI (2026-12-15)

Redesign requested: modern, professional, clean college service portal —
white/light background, navy/blue primary, rounded cards, subtle shadows,
consistent header, sidebar and footer, responsive, accessible, not childish.

## What changed (UI layer only)
- `public/assets/css/style.css` — complete new design system (Inter, navy
  `#0a2540`, blue `#1d6fe0`, light background `#f6f8fc`), covering home,
  login/register/forgot/reset, booking, My Tokens dashboard, profile and
  admin queue. Focus-visible rings, 44px+ touch targets, reduced-motion
  support, tables scroll on small screens.
- `includes/header.php` — sticky white header, active nav states, skip link,
  and a left sidebar (user card, navigation, service-corner note) shown to
  logged-in students/admins on desktop.
- `includes/footer.php` — navy footer with links; mobile bottom navigation
  (Home, Services, Book, My Tokens/Queue, Profile) with inline SVG icons.
- `public/index.php` — homepage markup/copy only: institute eyebrow, clear
  headline, example ticket card (still labelled EXAMPLE), service search,
  service cards with Book buttons, "How it works" steps, navy CTA band.
  The PHP at the top of the file is unchanged.
- `README.md` — description updated.

## What did NOT change
Every backend/logic file is byte-identical to the previous build, whose
P0 version was live-tested 30/30 on PHP 8.3 + MariaDB (2026-12-12):
`config/`, `database/` (same 6 tables, same 6 seeded services),
`includes/functions.php`, booking/token/capacity logic in
`public/book-service.php`, `dashboard.php`, `admin/index.php`, auth pages,
`public/api/`, `cancel-booking.php`, `logout.php`, `scripts/create_admin.php`
and `public/assets/js/app.js` (slot seats-left, call-alert polling, search).

So: student + admin authentication, race-safe per-service-per-day tokens
(FEE/DOC/GEN/SCH/IDC/OTH), slot capacity, duplicate block, past-slot/Sunday
blocking, live queue position, student cancel, call alert, forgot/reset
password and the admin queue state machine all behave exactly as before.
No database migration is needed for this UI update.

## Run (XAMPP)
1. Unzip into `C:\xampp\htdocs\quickdesk-php`
2. Start Apache + MySQL, import `database/quickdesk.sql` in phpMyAdmin
   (skip if your `quickdesk` database already exists)
3. Copy `.env.example` to `.env`
4. Open `http://localhost/quickdesk-php/`
5. First admin: `php scripts/create_admin.php admin@yourcollege.edu "ChangeThisPassword123!"`
