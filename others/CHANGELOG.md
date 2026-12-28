# Changelog

## Unreleased

- Convert all website pages to PHP and replace browser-only account and booking storage with MySQL persistence.
- Add the `photography_db` schema, PDO/session helpers, CSRF validation, registration/login, client profiles/bookings, contact messages, and admin booking management.
- Add XAMPP setup instructions and update Playwright smoke tests for the PHP routes.
- Fix: restored booking form and page flow (`html/booking.html`) so `initBookingForm()` can run.
- Fix: added `#myBookings` and `#adminBookings` containers for JS rendering in dashboards.
- Fix: removed duplicated nav blocks from `html/booking.html`, `html/contact.html`, and `html/services.html` to avoid duplicate IDs and event conflicts.
- Perf/UX: applied high-density CSS refactor for spacing, focus outlines, and visual cleanup (`css/style.css`).
- Test: added Playwright smoke tests (`others/tests/smoke.spec.js`) and `others/playwright.config.js`.
- Dev: added `package.json` and `others/README-PLAYWRIGHT.md` for running tests.
