# Quick Desk — Digital Student Service Corner (PHP + MySQL + HTML/CSS/JS)

For Acropolis Institute of Technology and Research. Students book a service, receive a digital token and track their queue; staff manage the queue from the admin panel.

A deployment-oriented starter for a college student service portal.

## Features
- Student registration (with confirm password) and login (passwords hashed with `password_hash`)
- Forgot-password reset flow (1-hour, single-use token; emailed in production, shown on screen only in local demo mode)
- Student dashboard with live queue position (students ahead + estimated wait), cancel booking, and a call alert while the dashboard tab is open
- Services list (fees, documentation, general enquiry, etc.); clicking a service preselects it on the booking page
- Booking with server-generated daily tokens (FEE-001, DOC-001, GEN-001, SCH-001, IDC-001, OTH-001)
- Booking rules enforced on the server: no past slots, closed Sundays and `CLOSED_DATES` holidays, one active booking per student per service per day, and a per-slot capacity of `floor(30 / average_minutes)` students (shown as seats left on the booking page)
- Admin queue ordered by called/in-service first, then time slot, then token; student note and student ID visible; the selected date is kept after every action
- PDO prepared statements, CSRF tokens, session regeneration, role checks
- Professional university SaaS UI: navy/blue on white, consistent header + sidebar (logged in) + footer, mobile bottom navigation, accessible focus states and touch targets
- Works at a domain root (document root = `public/`) and in a subfolder such as XAMPP `htdocs/quickdesk-php/`

## Requirements
- PHP 8.1+ with PDO MySQL enabled
- MySQL 8+ or MariaDB
- Apache/Nginx or a PHP-compatible host
- PHP extensions: `pdo_mysql`

## Local setup (XAMPP is one option, not mandatory)
1. Put this folder inside your web server's document root (for XAMPP: `C:\\xampp\\htdocs\\quickdesk-php`).
2. Create a MySQL database named `quickdesk`.
3. Import `database/quickdesk.sql` in phpMyAdmin or run it with your MySQL client.
4. Copy `.env.example` to `.env` and fill in database settings.
5. Configure your server to serve this folder as the web root. For simple local testing, you may use PHP's built-in server:
   `php -S 127.0.0.1:8000 -t public`
   Note: built-in server is for local development only. For this command, the `public/` directory is the document root.
6. Open `http://127.0.0.1:8000`.

## Environment configuration
The app reads environment variables first. If your hosting does not support `.env` files automatically, set the variables in the hosting dashboard. `.env` is parsed by `config/bootstrap.php` for local development. Never commit real secrets.

Variables:
- `APP_ENV=local` or `production`
- `APP_URL=http://127.0.0.1:8000`
- `DB_HOST=127.0.0.1`
- `DB_PORT=3306`
- `DB_NAME=quickdesk`
- `DB_USER=your_db_user`
- `DB_PASS=your_db_password`
- `APP_TIMEZONE=Asia/Kolkata`
- `MAIL_FROM=no-reply@example.com` (password-reset emails)
- `CLOSED_DATES=2026-12-25,2027-01-01` (holidays; Sundays are always closed)
- `ADMIN_EMAIL=admin@example.com` (used only by the one-time setup script)

## Create the first admin
After configuring the database, run from the project directory:
`php scripts/create_admin.php admin@yourcollege.edu "ChangeThisPassword123!"`
Then sign in with that email and password. Delete or disable the setup script after creating the admin, especially on a public server.

## Deployment checklist
- Set `APP_ENV=production`
- Set database credentials in host environment variables
- Use HTTPS
- Point the domain/document root to the `public/` folder
- Ensure `storage/` and `config/` are not web-accessible (document root should be `public/`)
- Use a strong unique admin password
- Never upload `.env` with real credentials to a public repository
- Remove/disable `scripts/create_admin.php` after creating the admin
- Test registration, booking, queue updates, and admin access before sharing publicly

## Notes
- This starter uses email/password authentication. Google Sign-In and Gemini chatbot can be added after configuring their credentials securely.
- Tokens are unique per service per calendar day. For a real college rollout, decide the counter policy and desk operating hours with the administration.
- Queue position and estimated wait are recomputed from the live queue (students ahead × average service minutes) each time the dashboard loads.
- Call alerts work while the student's dashboard tab is open (in-page alert + browser notification). SMS/email/push notifications are not included.
