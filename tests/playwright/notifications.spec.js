import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Notifications', () => {
  test('notifications index renders', async ({ page }) => {
    await login(page);
    await page.goto('/notifications');
    await expect(page.getByRole('heading', { name: /notifications/i })).toBeVisible();
  });

  test('mark all notifications as read', async ({ page }) => {
    await login(page);
    await page.goto('/notifications');
    await page.getByRole('button', { name: /mark all as read/i }).click();
    await expect(page.getByText(/all notifications marked as read/i)).toBeVisible();
  });

  test('open a notification redirects to its URL', async ({ page }) => {
    await login(page);
    await page.goto('/notifications');
    const firstNotification = page.locator('.flex.items-start.gap-3').first();
    if ((await firstNotification.count()) > 0) {
      await firstNotification.click();
      await expect(page.url()).not.toContain('/notifications');
    }
  });
});
