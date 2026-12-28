# Playwright smoke tests

## Prerequisites

- Node.js and Playwright Test
- XAMPP Apache and MySQL running
- The `photography_db` schema imported from the project-root `diyv photography.sql`

Run from the project root:

```bash
npx playwright install chromium
npx playwright test -c others/playwright.config.js
```

Set `PLAYWRIGHT_BASE_URL` if Apache serves the project from a different URL:

```powershell
$env:PLAYWRIGHT_BASE_URL = 'http://localhost/my-project/'
npx playwright test -c others/playwright.config.js
```

Tests use the PHP routes under `html/`, including server-side authentication
guards and redirects from legacy `.html` URLs. PHP pages cannot be tested with
`file://` URLs.
