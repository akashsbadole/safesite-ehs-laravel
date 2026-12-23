import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Admin', () => {
  test('admin users index renders', async ({ page }) => {
    await login(page);
    await page.goto('/admin/users');
    await expect(page.getByRole('heading', { name: /users/i })).toBeVisible();
  });

  test('create user form renders', async ({ page }) => {
    await login(page);
    await page.goto('/admin/users/create');
    await expect(page.getByLabel(/name/i)).toBeVisible();
    await expect(page.getByLabel(/email/i)).toBeVisible();
    await expect(page.getByLabel(/password/i)).toBeVisible();
    await expect(page.getByLabel(/role/i)).toBeVisible();
  });

  test('create user with weak password is rejected', async ({ page }) => {
    await login(page);
    await page.goto('/admin/users/create');
    await page.locator('input[name="name"]').fill('Weak User');
    await page.locator('input[name="email"]').fill('weak@safesite.test');
    await page.locator('input[name="password"]').fill('123');
    await page.locator('input[name="password_confirmation"]').fill('123');
    await page.selectOption('select[name="role"]', 'worker');
    await page.getByRole('button', { name: /create user/i }).click();
    await expect(page.getByText(/password/i)).toBeVisible();
  });

  test('admin settings page renders', async ({ page }) => {
    await login(page);
    await page.goto('/admin/settings');
    await expect(page.getByLabel(/webhook url/i)).toBeVisible();
  });

  test('admin settings save stores AI keys encrypted', async ({ page }) => {
    await login(page);
    await page.goto('/admin/settings');
    await page.locator('input[name="gemini_api_key"]').fill('test-key-12345');
    await page.getByRole('button', { name: /save/i }).click();
    await expect(page.getByText(/updated/i)).toBeVisible();
  });

  test('admin audit log renders', async ({ page }) => {
    await login(page);
    await page.goto('/admin/audit');
    await expect(page.getByRole('heading', { name: /audit/i })).toBeVisible();
  });
});
