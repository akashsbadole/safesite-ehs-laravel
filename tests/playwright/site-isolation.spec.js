import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };
const KIRAN = { email: 'kiran@safesite.test', password: 'Password123!' }; // site 2 user

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Site Isolation', () => {
  test('site-2 user cannot access site-1 incident', async ({ page }) => {
    await login(page, KIRAN);
    await page.goto('/incidents');
    await expect(page.getByRole('heading', { name: /incidents/i })).toBeVisible();
    // Try to access a site-1 incident directly - should 404
    const res = await page.request.get('/incidents/1');
    expect(res.status()).toBe(404);
  });

  test('site-2 user cannot access site-1 CAPA', async ({ page }) => {
    await login(page, KIRAN);
    const res = await page.request.get('/capas/1');
    expect(res.status()).toBe(404);
  });

  test('site-2 user cannot access site-1 permit', async ({ page }) => {
    await login(page, KIRAN);
    const res = await page.request.get('/permits/1');
    expect(res.status()).toBe(404);
  });
});
