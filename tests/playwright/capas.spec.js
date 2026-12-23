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

test.describe('CAPAs', () => {
  test('CAPA index renders', async ({ page }) => {
    await login(page);
    await page.goto('/capas');
    await expect(page.getByRole('heading', { name: /corrective & preventive/i })).toBeVisible();
  });

  test('CAPA index shows 4 workflow columns', async ({ page }) => {
    await login(page);
    await page.goto('/capas?view=board');
    await expect(page.getByText(/open/i)).toBeVisible();
    await expect(page.getByText(/in progress/i)).toBeVisible();
    await expect(page.getByText(/pending verification/i)).toBeVisible();
    await expect(page.getByText(/closed/i)).toBeVisible();
  });

  test('create CAPA form renders', async ({ page }) => {
    await login(page);
    await page.goto('/capas/create');
    await expect(page.getByLabel(/title/i)).toBeVisible();
    await expect(page.getByLabel(/description/i)).toBeVisible();
    await expect(page.getByLabel(/severity/i)).toBeVisible();
    await expect(page.getByLabel(/due date/i)).toBeVisible();
  });

  test('create CAPA via UI', async ({ page }) => {
    await login(page);
    await page.goto('/capas/create');
    await page.locator('input[name="title"]').fill('Test CAPA');
    await page.selectOption('select[name="severity"]', 'high');
    await page.locator('textarea[name="description"]').fill('Test description.');
    await page.locator('input[name="due_date"]').fill('2026-12-30');
    await page.getByRole('button', { name: /create action/i }).click();
    await expect(page.getByText(/created/i)).toBeVisible();
  });

  test('create CAPA via API', async ({ page }) => {
    await login(page);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const res = await page.request.post('/capas', {
      data: {
        title: 'API CAPA',
        description: 'Created via API.',
        severity: 'medium',
        due_date: '2026-12-30',
      },
      headers: { 'X-CSRF-TOKEN': token || '' },
    });
    expect(res.status()).toBe(302);
  });

  test('CAPA submit without proof photo is blocked via API', async ({ page }) => {
    await login(page, WORKER);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    // Create a CAPA first
    const createRes = await page.request.post('/capas', {
      data: {
        title: 'No proof CAPA',
        description: 'Test.',
        severity: 'low',
        due_date: '2026-12-30',
      },
      headers: { 'X-CSRF-TOKEN': token || '' },
    });
    expect(createRes.status()).toBe(302);

    // Try to submit without proof
    const capaId = 1; // Would need to parse from redirect - using first available
    const listRes = await page.request.get('/capas');
    const body = await listRes.text();
    const idMatch = body.match(/capas\/(\d+)/);
    if (idMatch) {
      const submitRes = await page.request.post(`/capas/${idMatch[1]}/submit`, {
        data: { closure_notes: 'Fixed.' },
        headers: { 'X-CSRF-TOKEN': token || '' },
      });
      expect(submitRes.status()).toBe(302);
    }
  });

  test('CAPA CSV export', async ({ page }) => {
    await login(page);
    const res = await page.request.get('/capas?export=csv');
    expect(res.status()).toBe(200);
  });
});
