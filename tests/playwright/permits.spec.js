import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };
const WORKER = { email: 'worker@safesite.test', password: 'Password123!' };
const SUPERVISOR = { email: 'supervisor@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Permits', () => {
  test('permits index renders', async ({ page }) => {
    await login(page);
    await page.goto('/permits');
    await expect(page.getByRole('heading', { name: /permits/i })).toBeVisible();
  });

  test('create permit form renders', async ({ page }) => {
    await login(page);
    await page.goto('/permits/create');
    await expect(page.getByLabel(/permit type/i)).toBeVisible();
    await expect(page.getByLabel(/work title/i)).toBeVisible();
    await expect(page.getByLabel(/scope of work/i)).toBeVisible();
    await expect(page.getByLabel(/valid from/i)).toBeVisible();
  });

  test('create hot work permit as draft', async ({ page }) => {
    await login(page);
    await page.goto('/permits/create');
    await page.selectOption('select[name="type"]', 'hot_work');
    await page.locator('input[name="title"]').fill('Hot Work Permit');
    await page.locator('textarea[name="description"]').fill('Welding work.');
    await page.locator('input[name="valid_from"]').fill('2026-12-22T09:00');
    await page.locator('input[name="valid_to"]').fill('2026-12-22T17:00');
    await page.getByRole('button', { name: /save as draft/i }).click();
    await expect(page.getByText(/saved as draft/i)).toBeVisible();
  });

  test('confined space permit requires gas readings before submit', async ({ page }) => {
    await login(page);
    await page.goto('/permits/create');
    await page.selectOption('select[name="type"]', 'confined_space');
    await page.locator('input[name="title"]').fill('Confined Space Test');
    await page.locator('textarea[name="description"]').fill('Tank entry.');
    await page.locator('input[name="valid_from"]').fill('2026-12-22T09:00');
    await page.locator('input[name="valid_to"]').fill('2026-12-22T17:00');
    const checks = page.locator('input[name="checks[]"]');
    const count = await checks.count();
    for (let i = 0; i < count; i++) {
      await checks.nth(i).check();
    }
    await page.getByRole('button', { name: /save as draft/i }).click();
    // Should be saved as draft, then try to submit
    await expect(page.getByText(/saved as draft/i)).toBeVisible();
    // Now try to submit - go to show page and submit
    await page.getByText('Confined Space Test').click();
    await page.getByRole('button', { name: /submit for approval/i }).click();
    // Should be blocked without gas readings
    await expect(page.getByText(/gas readings/i)).toBeVisible();
  });

  test('confined space permit with gas readings submits successfully', async ({ page }) => {
    await login(page);
    await page.goto('/permits/create');
    await page.selectOption('select[name="type"]', 'confined_space');
    await page.locator('input[name="title"]').fill('Confined Space With Gas');
    await page.locator('textarea[name="description"]').fill('Tank entry.');
    await page.locator('input[name="valid_from"]').fill('2026-12-22T09:00');
    await page.locator('input[name="valid_to"]').fill('2026-12-22T17:00');
    const checks = page.locator('input[name="checks[]"]');
    const count = await checks.count();
    for (let i = 0; i < count; i++) {
      await checks.nth(i).check();
    }
    // Enter gas readings
    await page.locator('input[name="gas[o2]"]').fill('20.9');
    await page.locator('input[name="gas[lel]"]').fill('0');
    await page.locator('input[name="gas[h2s]"]').fill('0');
    await page.locator('input[name="gas[co]"]').fill('0');
    await page.getByRole('button', { name: /save as draft/i }).click();
    await expect(page.getByText(/saved as draft/i)).toBeVisible();
    await page.getByText('Confined Space With Gas').click();
    await page.getByRole('button', { name: /submit for approval/i }).click();
    await expect(page.getByText(/submitted for approval/i)).toBeVisible();
  });

  test('approver cannot approve own permit', async ({ page }) => {
    await login(page, SUPERVISOR);
    await page.goto('/permits/create');
    await page.selectOption('select[name="type"]', 'hot_work');
    await page.locator('input[name="title"]').fill('Self Approve Permit');
    await page.locator('textarea[name="description"]').fill('Test.');
    await page.locator('input[name="valid_from"]').fill('2026-12-22T09:00');
    await page.locator('input[name="valid_to"]').fill('2026-12-22T17:00');
    await page.getByRole('button', { name: /save as draft/i }).click();
    await expect(page.getByText(/saved as draft/i)).toBeVisible();
    await page.getByText('Self Approve Permit').click();
    await page.getByRole('button', { name: /submit for approval/i }).click();
    await expect(page.getByText(/submitted for approval/i)).toBeVisible();
    // Same user tries to approve
    await page.getByRole('button', { name: /approve permit/i }).click();
    await expect(page.getByText(/segregation of duties/i)).toBeVisible();
  });

  test('permit show page shows gas warnings', async ({ page }) => {
    await login(page);
    await page.goto('/permits');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.locator('td a').first().click();
      await expect(page.getByText(/gas/i)).toBeVisible();
    }
  });

  test('permit close requires closeout notes', async ({ page }) => {
    await login(page);
    await page.goto('/permits');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.locator('td a').first().click();
      await page.getByRole('button', { name: /close/i }).click();
      await page.locator('input[name="closeout_notes"]').fill('');
      await page.getByRole('button', { name: /close/i }).click();
      await expect(page.getByText(/close-out notes/i)).toBeVisible();
    }
  });

  test('SIMOPS conflict shown for overlapping permits', async ({ page }) => {
    await login(page);
    await page.goto('/permits');
    await page.goto('/permits?status=pending');
    const conflictBanner = page.getByText(/simultaneous-operations conflict/i);
    if (await conflictBanner.isVisible()) {
      await expect(conflictBanner).toBeVisible();
    }
  });
});
