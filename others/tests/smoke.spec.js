const { test, expect } = require('@playwright/test');

test.describe('PHP site smoke tests', () => {
  test('returns a status for each date in the client booking calendar month', async ({ request }) => {
    const response = await request.get('html/availability.php?month=2099-12');
    expect(response.ok()).toBeTruthy();

    const result = await response.json();
    expect(result.month).toBe('2099-12');
    expect(Object.keys(result.dates)).toHaveLength(31);
    for (const status of Object.values(result.dates)) {
      expect(['available', 'booked', 'closed', 'past']).toContain(status);
    }
  });

  test('renders public pages and server-backed forms', async ({ page }) => {
    await page.goto('html/login.php');
    await expect(page).toHaveTitle(/Sign In/);
    await expect(page.locator('#loginForm')).toHaveAttribute('method', 'post');
    await expect(page.locator('input[name="csrf_token"]')).not.toHaveValue('');
    await expect(page.getByRole('link', { name: 'Admin sign in' })).toHaveAttribute('href', 'admin-login.php');

    await page.goto('html/admin-login.php');
    await expect(page).toHaveTitle(/Admin Sign In/);
    await expect(page.locator('#adminLoginForm')).toHaveAttribute('method', 'post');
    await expect(page.locator('input[name="csrf_token"]')).not.toHaveValue('');

    await page.goto('html/register.php');
    await expect(page.locator('#registerForm')).toHaveAttribute('method', 'post');
    await expect(page.locator('#password')).toHaveAttribute('minlength', '8');

    await page.goto('html/booking.php');
    await expect(page).toHaveURL(/html\/login\.php\?next=booking\.php$/);
    await expect(page.locator('#loginForm input[name="next"]')).toHaveValue('booking.php');

    await page.goto('html/contact.php');
    await expect(page.locator('#contactForm')).toHaveAttribute('method', 'post');

    await page.goto('html/index.php');
    await expect(page).toHaveTitle(/Diyv Photography/);
    const siteLogo = page.locator('.nav-logo img.site-logo-image');
    await expect(siteLogo).toBeVisible();
    await expect.poll(() => siteLogo.evaluate(image => image.naturalWidth)).toBeGreaterThan(0);
  });

  test('protects client and admin dashboards and redirects old page URLs', async ({ page }) => {
    await page.goto('html/booking.php');
    await expect(page).toHaveURL(/html\/login\.php\?next=booking\.php$/);

    await page.goto('html/my-bookings.php');
    await expect(page).toHaveURL(/html\/login\.php$/);
    await expect(page.locator('#loginForm')).toBeVisible();

    await page.goto('html/admin-bookings.php');
    await expect(page).toHaveURL(/html\/login\.php$/);
    await expect(page.locator('#loginForm')).toBeVisible();

    await page.goto('html/admin-login.php');
    await expect(page.locator('#adminLoginForm')).toBeVisible();

    await page.goto('html/services.html');
    await expect(page).toHaveURL(/html\/services\.php$/);
  });
});
