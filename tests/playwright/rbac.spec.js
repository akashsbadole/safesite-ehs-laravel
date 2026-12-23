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

test.describe('RBAC', () => {
  test('worker cannot access admin routes', async ({ page }) => {
    await login(page, WORKER);
    const res = await page.request.get('/admin/users');
    expect(res.status()).toBe(403);
  });

  test('worker can create incidents', async ({ page }) => {
    await login(page, WORKER);
    const res = await page.request.get('/incidents/create');
    expect(res.status()).toBe(200);
  });

  test('admin can access all modules', async ({ page }) => {
    await login(page, ADMIN);
    const modules = ['/incidents', '/capas', '/permits', '/inspections', '/risk', '/training', '/schedules', '/reports', '/admin/users', '/admin/settings'];
    for (const module of modules) {
      const res = await page.request.get(module);
      expect(res.status()).toBe(200);
    }
  });

  test('dashboard shows role-appropriate KPIs', async ({ page }) => {
    await login(page, WORKER);
    await expect(page.getByText('Days without LTI')).toBeVisible();
    await expect(page.getByText('TRIR (12 months)')).toBeVisible();
  });

  test('unauthenticated API requests return 401', async ({ page }) => {
    const res = await page.request.get('/api/v1/kpis');
    expect(res.status()).toBe(401);
  });
});
