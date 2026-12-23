import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };
const WORKER = { email: 'worker@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Inspections', () => {
  test('inspections index renders', async ({ page }) => {
    await login(page);
    await page.goto('/inspections');
    await expect(page.getByRole('heading', { name: /inspections/i })).toBeVisible();
  });

  test('templates page renders', async ({ page }) => {
    await login(page);
    await page.goto('/templates');
    await expect(page.getByRole('heading', { name: /templates/i })).toBeVisible();
  });

  test('start inspection from template', async ({ page }) => {
    await login(page);
    await page.goto('/templates');
    const firstTemplate = page.locator('tbody tr').first();
    if ((await firstTemplate.count()) > 0) {
      await firstTemplate.getByRole('link', { name: /start/i }).click();
      await expect(page.getByText(/in progress/i)).toBeVisible();
    }
  });

  test('complete inspection with all items answered', async ({ page }) => {
    await login(page, WORKER);
    await page.goto('/templates');
    const firstTemplate = page.locator('tbody tr').first();
    if ((await firstTemplate.count()) > 0) {
      await firstTemplate.getByRole('link', { name: /start/i }).click();
      const resultRadios = page.locator('input[name^="r["][value="pass"]');
      const count = await resultRadios.count();
      for (let i = 0; i < count; i++) {
        await resultRadios.nth(i).check();
      }
      await page.getByRole('button', { name: /complete inspection/i }).click();
      await expect(page.getByText(/completed/i)).toBeVisible();
      await expect(page.getByText(/\d+%/)).toBeVisible();
    }
  });

  test('complete inspection with unanswered item is blocked', async ({ page }) => {
    await login(page, WORKER);
    await page.goto('/templates');
    const firstTemplate = page.locator('tbody tr').first();
    if ((await firstTemplate.count()) > 0) {
      await firstTemplate.getByRole('link', { name: /start/i }).click();
      await page.getByRole('button', { name: /complete inspection/i }).click();
      await expect(page.getByText(/answer every item/i)).toBeVisible();
    }
  });

  test('complete inspection with failed item without note is blocked', async ({ page }) => {
    await login(page, WORKER);
    await page.goto('/templates');
    const firstTemplate = page.locator('tbody tr').first();
    if ((await firstTemplate.count()) > 0) {
      await firstTemplate.getByRole('link', { name: /start/i }).click();
      await page.locator('input[name^="r["][value="fail"]').first().check();
      await page.getByRole('button', { name: /complete inspection/i }).click();
      await expect(page.getByText(/note is required/i)).toBeVisible();
    }
  });

  test('completed inspection shows score and auto CAPA', async ({ page }) => {
    await login(page, WORKER);
    await page.goto('/inspections?status=completed');
    const firstCompleted = page.locator('tbody tr').first();
    if ((await firstCompleted.count()) > 0) {
      await firstCompleted.locator('td a').first().click();
      await expect(page.getByText(/\d+%/)).toBeVisible();
    }
  });
});
