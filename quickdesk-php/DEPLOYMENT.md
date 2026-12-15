# Deployment notes

1. Choose hosting that explicitly supports PHP 8.1+ and MySQL/MariaDB.
2. Prefer setting the domain's document root to this project's `public/` directory.
3. Create a production database and user with only the permissions needed for this app.
4. Import `database/quickdesk.sql` using the host's database tool.
5. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_ENV=production`, and `APP_URL` in hosting environment variables.
6. Upload project files. Keep `config/`, `database/`, `scripts/`, `.env`, and `storage/` outside the public document root where possible.
7. If the host only allows a `public_html` document root, upload the contents of `public/` into `public_html` and place the remaining directories outside `public_html`; adjust `ROOT_PATH` in the public entry files to the private project directory. Ask the host's support if unsure.
8. Run `php scripts/create_admin.php admin@yourdomain.com "Use-A-Long-Unique-Password"` from a terminal/SSH session. If SSH is unavailable, use a one-time local CLI run against the production database only if you can do so securely; do not expose an admin-creation PHP script publicly.
9. Verify HTTPS, registration, login, booking, token uniqueness, admin status transitions, and database permissions.
10. Remove or disable the admin creation script once the admin account exists.

## Important
- The PHP built-in server is for development, not production.
- This starter has no password reset, email verification, Google OAuth, live push updates, or rate limiting yet.
- The estimated wait is approximate. Review queue rules and slot capacity before using this with real students.
