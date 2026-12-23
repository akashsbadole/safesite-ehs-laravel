import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Profile & API Tokens', () => {
  test('profile page renders', async ({ page }) => {
    await login(page);
    await page.goto('/profile');
    await expect(page.getByLabel(/name/i)).toBeVisible();
    await expect(page.getByLabel(/phone/i)).toBeVisible();
  });

  test('update profile', async ({ page }) => {
    await login(page);
    await page.goto('/profile');
    await page.locator('input[name="name"]').fill('Updated Name');
    await page.getByRole('button', { name: /save profile/i }).click();
    await expect(page.getByText(/updated/i)).toBeVisible();
  });

  test('create API token shows plain text once', async ({ page }) => {
    await login(page);
    await page.goto('/profile');
    // Use the token name input (has placeholder, not the profile name field)
    await page.locator('input[placeholder="Token name, e.g. Power BI"]').fill('Test Token');
    await page.getByRole('button', { name: /create/i }).click();
    await expect(page.getByText(/copy it now/i)).toBeVisible();
    await expect(page.getByText(/ehs_/i)).toBeVisible();
  });

  test('revoke API token', async ({ page }) => {
    await login(page);
    await page.goto('/profile');
    const firstToken = page.locator('tbody tr').first();
    if ((await firstToken.count()) > 0) {
      await firstToken.getByRole('button', { name: /revoke/i }).click();
      await page.getByRole('button', { name: /ok/i }).click();
      await expect(page.getByText(/revoked/i)).toBeVisible();
    }
  });

  test('API without token returns 401', async ({ page }) => {
    const res = await page.request.get('/api/v1/kpis');
    expect(res.status()).toBe(401);
  });
});
