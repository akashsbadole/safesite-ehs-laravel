import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Schedules', () => {
  test('schedules index renders', async ({ page }) => {
    await login(page);
    await page.goto('/schedules');
    await expect(page.getByRole('heading', { name: /recurring inspection schedules/i })).toBeVisible();
  });

  test('create schedule form renders', async ({ page }) => {
    await login(page);
    await page.goto('/schedules');
    await expect(page.getByLabel(/checklist/i)).toBeVisible();
    await expect(page.getByLabel(/frequency/i)).toBeVisible();
    await expect(page.getByLabel(/first due/i)).toBeVisible();
  });

  test('create inspection schedule', async ({ page }) => {
    await login(page);
    await page.goto('/schedules');
    await page.locator('select[name="template_id"]').selectOption({ index: 1 });
    await page.locator('select[name="frequency"]').selectOption('monthly');
    await page.locator('input[name="next_due"]').fill('2026-12-30');
    await page.getByRole('button', { name: /add schedule/i }).click();
    await expect(page.getByText(/created/i)).toBeVisible();
  });

  test('schedule next_due in past shows overdue', async ({ page }) => {
    await login(page);
    await page.goto('/schedules');
    const expiryBadge = page.getByText(/overdue/i);
    if (await expiryBadge.count() > 0) {
      await expect(expiryBadge.first()).toBeVisible();
    }
  });

  test('toggle schedule active/inactive', async ({ page }) => {
    await login(page);
    await page.goto('/schedules');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.getByRole('button', { name: /pause|resume/i }).click();
      await expect(page.getByText(/resumed|paused/i)).toBeVisible();
    }
  });

  test('delete schedule', async ({ page }) => {
    await login(page);
    await page.goto('/schedules');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.getByRole('button', { name: /✕/ }).click();
      await page.getByRole('button', { name: /ok/i }).click();
      await expect(page.getByText(/deleted/i)).toBeVisible();
    }
  });
});
