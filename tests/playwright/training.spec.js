import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Training', () => {
  test('training matrix renders', async ({ page }) => {
    await login(page);
    await page.goto('/training');
    await expect(page.getByRole('heading', { name: /training & competency matrix/i })).toBeVisible();
  });

  test('training matrix shows compliance percentage', async ({ page }) => {
    await login(page);
    await page.goto('/training');
    await expect(page.getByText(/\d+%/)).toBeVisible();
  });

  test('add training record', async ({ page }) => {
    await login(page);
    await page.goto('/training');
    await page.locator('select[name="user_id"]').selectOption({ index: 1 });
    await page.locator('select[name="course_id"]').selectOption({ index: 1 });
    await page.locator('input[name="completed_on"]').fill('2026-12-20');
    await page.locator('input[name="certificate_no"]').fill('CERT-001');
    await page.getByRole('button', { name: /save record/i }).click();
    await expect(page.getByText(/saved/i)).toBeVisible();
  });

  test('training record with future date is rejected', async ({ page }) => {
    await login(page);
    await page.goto('/training');
    await page.locator('select[name="user_id"]').selectOption({ index: 1 });
    await page.locator('select[name="course_id"]').selectOption({ index: 1 });
    await page.locator('input[name="completed_on"]').fill('2027-12-20');
    await page.getByRole('button', { name: /save record/i }).click();
    await expect(page.getByText(/before or equal/i)).toBeVisible();
  });

  test('training CSV export', async ({ page }) => {
    await login(page);
    const res = await page.request.get('/training?export=csv');
    expect(res.status()).toBe(200);
  });

  test('person profile page renders', async ({ page }) => {
    await login(page);
    await page.goto('/training/people/1');
    await expect(page.getByRole('heading', { name: /person/i })).toBeVisible();
  });
});
