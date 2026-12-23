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

test.describe('Incidents', () => {
  test('incidents index renders', async ({ page }) => {
    await login(page);
    await page.goto('/incidents');
    await expect(page.getByRole('heading', { name: /incidents/i })).toBeVisible();
  });

  test('create incident form renders', async ({ page }) => {
    await login(page);
    await page.goto('/incidents/create');
    await expect(page.getByLabel(/type/i)).toBeVisible();
    await expect(page.getByLabel(/severity/i)).toBeVisible();
    await expect(page.getByLabel(/short title/i)).toBeVisible();
    await expect(page.getByLabel(/what happened/i)).toBeVisible();
  });

  test('create near-miss incident via UI', async ({ page }) => {
    await login(page);
    await page.goto('/incidents/create');
    await page.selectOption('select[name="type"]', 'near_miss');
    await page.selectOption('select[name="severity"]', 'low');
    await page.locator('input[name="title"]').fill('Test near miss');
    await page.locator('textarea[name="description"]').fill('A near miss occurred.');
    await page.locator('input[name="occurred_at"]').fill('2026-12-20T10:00');
    await page.getByRole('button', { name: /submit report/i }).click();
    await expect(page.getByText(/incident reported/i)).toBeVisible();
  });

  test('create incident via API', async ({ page }) => {
    await login(page);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const res = await page.request.post('/incidents', {
      data: {
        type: 'near_miss',
        severity: 'low',
        occurred_at: '2026-12-20T10:00',
        title: 'API near miss',
        description: 'Created via API test.',
      },
      headers: { 'X-CSRF-TOKEN': token || '' },
    });
    expect(res.status()).toBe(302);
  });

  test('LTI incident requires injured person via API', async ({ page }) => {
    await login(page);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const res = await page.request.post('/incidents', {
      data: {
        type: 'lost_time',
        severity: 'high',
        occurred_at: '2026-12-20T09:30',
        title: 'LTI without injured person',
        description: 'Worker injured.',
        lost_days: '2',
      },
      headers: { 'X-CSRF-TOKEN': token || '' },
    });
    expect(res.status()).toBe(422);
    const body = await res.json();
    expect(String(body.message || '')).toContain('injured person');
  });

  test('view incident page shows details', async ({ page }) => {
    await login(page);
    await page.goto('/incidents');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.locator('td a').first().click();
      await expect(page.getByText(/reference/i)).toBeVisible();
    }
  });

  test('investigate incident with root cause', async ({ page }) => {
    await login(page);
    await page.goto('/incidents');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.locator('td a').first().click();
      await page.selectOption('select[name="status"]', 'closed');
      await page.locator('textarea[name="root_cause"]').fill('Equipment failure.');
      await page.getByRole('button', { name: /save investigation/i }).click();
      await expect(page.getByText(/investigation saved/i)).toBeVisible();
    }
  });

  test('closing incident without root cause is blocked', async ({ page }) => {
    await login(page);
    await page.goto('/incidents');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.locator('td a').first().click();
      await page.selectOption('select[name="status"]', 'closed');
      await page.getByRole('button', { name: /save investigation/i }).click();
      await expect(page.getByText(/root cause/i)).toBeVisible();
    }
  });

  test('raise CAPA from incident', async ({ page }) => {
    await login(page);
    await page.goto('/incidents');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.locator('td a').first().click();
      const capaForm = page.locator('form[action*="capa"]');
      if ((await capaForm.count()) > 0) {
        await capaForm.getByRole('button', { name: /create CAPA/i }).click();
        await expect(page.getByText(/created/i)).toBeVisible();
      }
    }
  });
});
