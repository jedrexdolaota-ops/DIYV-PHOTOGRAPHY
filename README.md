# Diyv Photography

A PHP-rendered photography portfolio and booking application backed by a separately
running FastAPI REST API and MySQL. PHP pages do not connect to MySQL: they submit
user actions to the API over HTTP, and the API is the only application database
client.

## Features

- Public home, services, portfolio, availability, and contact pages.
- Client registration and login, bcrypt password hashes, eight-hour JWTs, and
  server-side PHP sessions that keep the JWT out of browser storage.
- Client-owned profile and booking reads/updates, with booking cancellation.
- Admin booking status changes, date availability controls, reports, client/message
  views, service and portfolio CRUD, and site-logo uploads.
- Request validation in PHP forms and Pydantic API schemas; prepared MySQL
  statements, role/ownership checks, CSRF-protected forms, and helpful API errors.

## Requirements

- Windows with XAMPP (Apache, PHP with cURL and Fileinfo, and MySQL).
- Python 3.10 or newer.
- MySQL database access for the API.

## Setup

1. Start Apache and MySQL from the XAMPP Control Panel.
2. In phpMyAdmin, import [`diyv photography.sql`](./diyv%20photography.sql).
   This creates `photography_db`, its related tables and indexes, and initial
   service and portfolio rows. Re-importing is safe for existing tables and uses
   `INSERT IGNORE` for the sample content.
3. Create the local environment file:

   ```powershell
   Copy-Item .env.example .env
   ```

   `backend.main` loads the database and JWT settings from this file. Change
   `DIYV_JWT_SECRET` to a unique random secret. For example:

   ```powershell
   python -c "import secrets; print(secrets.token_urlsafe(48))"
   ```

   Put the generated value in `.env`. Set `DIYV_DB_HOST`, `DIYV_DB_PORT`,
   `DIYV_DB_NAME`, `DIYV_DB_USER`, and `DIYV_DB_PASSWORD` to match MySQL. The
   empty password is only the usual local XAMPP default; use a dedicated,
   password-protected MySQL account outside a local development environment.
   PHP uses `DIYV_API_URL` from the Apache process environment (not from `.env`);
   its default already targets `http://127.0.0.1:8000`. If the API uses a
   different URL, configure it in the Apache configuration and restart Apache,
   for example:

   ```apache
   SetEnv DIYV_API_URL http://127.0.0.1:8011
   ```
4. In PowerShell, create a Python environment and install the backend packages:

   ```powershell
   Set-Location -LiteralPath 'C:\xampp\htdocs\diyv photography API'
   python -m venv .venv
   .\.venv\Scripts\python.exe -m pip install -r backend\requirements.txt
   ```

5. Start FastAPI from the project root so it loads `.env`:

   ```powershell
   .\.venv\Scripts\python.exe -m uvicorn backend.main:app --host 127.0.0.1 --port 8000
   ```

   The API health check is at `http://127.0.0.1:8000/health`; interactive API
   documentation is at `http://127.0.0.1:8000/docs`.
6. Open the application in a browser at
   `http://localhost/diyv%20photography%20API/html/index.php` (adjust the URL if
   the project folder has a different name under `htdocs`; if renamed, update
   the `RewriteBase` in `html/.htaccess` too). PHP calls the API at
   `DIYV_API_URL`, which defaults to `http://127.0.0.1:8000`.
7. Register a client account. To grant that account administrator access, run
   this once in phpMyAdmin after substituting its email:

   ```sql
   INSERT INTO admins (name, email, password_hash)
   SELECT name, email, password_hash
   FROM users
   WHERE email = 'your-account@example.com' AND role = 'client';
   ```

   If an older installation kept administrators in `users` with `role = 'admin'`,
   copy those existing hashes into the separate admin table once:

   ```sql
   INSERT IGNORE INTO admins (name, email, password_hash)
   SELECT name, email, password_hash FROM users WHERE role = 'admin';
   ```

   Then sign in through `html/admin-login.php`. Admins are separate from client
   accounts and have no public self-registration route.

## Database and application boundaries

- `users` stores client identities and profile information; `admins` stores
  administrator login credentials.
- `bookings.user_id` and `contact_messages.user_id` reference client accounts.
  Foreign keys retain booking/message history if an account is removed.
- `services`, `portfolio_photos`, `site_settings`, and `booking_date_blocks`
  back the site content and availability features.
- API SQL uses MySQL Connector/Python parameter binding. Booking-date updates use
  MySQL named locks so a new booking cannot race an admin date-block operation.
- API access tokens are signed with `DIYV_JWT_SECRET`, expire after eight hours,
  and are sent by PHP as `Authorization: Bearer ...`. API admin routes enforce
  the admin role; client booking/profile routes derive the owner from the token.
- CORS allows only the origins in `DIYV_CORS_ORIGINS` (localhost XAMPP origins by
  default). PHP-to-API requests are server-to-server and do not depend on CORS.
- Contact messages, bookings, profiles, and admin content are stored in MySQL.
  The appearance palette is a browser-local preference, not a business record.

See [`docs/API.md`](./docs/API.md) for the endpoint catalog,
[`docs/erd.mmd`](./docs/erd.mmd) for the database ERD, and
[`docs/architecture.mmd`](./docs/architecture.mmd) for the application diagram.

## Tests

Run focused FastAPI tests:

```powershell
.\.venv\Scripts\python.exe -m pytest backend\test_main.py -q
```

Run PHP syntax checks with XAMPP's PHP binary:

```powershell
Get-ChildItem html -Filter '*.php' -Recurse |
  ForEach-Object { & 'C:\xampp\php\php.exe' -l $_.FullName }
& 'C:\xampp\php\php.exe' -l includes\bootstrap.php
```

Browser smoke tests are in `others/tests/smoke.spec.js`. Set
`PLAYWRIGHT_BASE_URL` to the application's actual local URL before running them.
Tests that exercise MySQL directly require the configured MySQL service.

## Individual oral-defense walkthrough

1. Register and log in as a client; show the returned bearer token is kept by the
   server-side PHP session and that API requests carry it in the Authorization
   header.
2. Submit a booking, then show the saved record in **My Bookings** and the admin
   dashboard. Try an occupied date and cancel a pending booking.
3. Submit a contact message and view it in the admin dashboard.
4. Log in as an admin; update a booking, close/open a future date, and edit a
   service or portfolio item. Refresh the public pages to show database-backed
   changes.
5. In `/docs` or the tests, demonstrate a missing/invalid token (401), client
   access to an admin route (403), an invalid record ID (404), a conflicting
   booking or duplicate record (409), and invalid field values (422).
