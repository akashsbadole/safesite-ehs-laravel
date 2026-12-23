import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Reports', () => {
  test('reports index renders with KPIs', async ({ page }) => {
    await login(page);
    await page.goto('/reports');
    await expect(page.getByRole('heading', { name: /safety performance report/i })).toBeVisible();
    await expect(page.getByText(/days since LTI/i)).toBeVisible();
  });

  test('reports with date range', async ({ page }) => {
    await login(page);
    await page.goto('/reports');
    await page.locator('input[name="from"]').fill('2026-12-01');
    await page.locator('input[name="to"]').fill('2026-12-22');
    await page.getByRole('button', { name: /apply/i }).click();
    await expect(page.getByRole('heading', { name: /safety performance report/i })).toBeVisible();
  });

  test('shift audit report renders', async ({ page }) => {
    await login(page);
    await page.goto('/reports/shift-audit');
    await expect(page.getByRole('heading', { name: /shift safety audit report/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /download/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /print \/ save as pdf/i })).toBeVisible();
  });

  test('shift audit download produces HTML attachment', async ({ page }) => {
    await login(page);
    // Use direct API request for download
    const res = await page.request.get('/reports/shift-audit?download=1');
    expect(res.status()).toBe(200);
    const contentType = res.headers()['content-type'] || '';
    expect(contentType).toContain('text/html');
  });
});
