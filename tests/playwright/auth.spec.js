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

test.describe('Authentication', () => {
  test('redirects guests to login', async ({ page }) => {
    await page.goto('/');
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('button', { name: 'Sign in' })).toBeVisible();
  });

  test('admin can log in and see dashboard KPIs', async ({ page }) => {
    await login(page);
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByText('Days without LTI')).toBeVisible();
    await expect(page.getByText('TRIR (12 months)')).toBeVisible();
    await expect(page.getByText('Average Site Safety Score')).toBeVisible();
    await expect(page.getByText('Open Critical Hazards')).toBeVisible();
    await expect(page.getByText('Checklist Completion')).toBeVisible();
    await expect(page.getByText('Recent AI audit feed')).toBeVisible();
  });

  test('worker can log in and see dashboard', async ({ page }) => {
    await login(page, WORKER);
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByText('Days without LTI')).toBeVisible();
  });

  test('rejects invalid credentials', async ({ page }) => {
    await page.goto('/login');
    await page.locator('input[name="email"]').fill(ADMIN.email);
    await page.locator('input[name="password"]').fill('wrongpassword');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.getByText(/do not match our records/i)).toBeVisible();
    await expect(page).toHaveURL(/\/login$/);
  });

  test('lockout after 6 failed attempts blocks login', async ({ page }) => {
    await page.goto('/login');
    for (let i = 0; i < 6; i++) {
      await page.locator('input[name="email"]').fill('nonexistent@safesite.test');
      await page.locator('input[name="password"]').fill('wrongpassword');
      await page.getByRole('button', { name: 'Sign in' }).click();
    }
    await expect(page.getByText(/too many attempts/i)).toBeVisible();
  });

  test('registration returns 404 when disabled', async ({ page }) => {
    const res = await page.request.get('/register');
    expect(res.status()).toBe(404);
  });

  test('setup returns 404 when users exist', async ({ page }) => {
    const res = await page.request.get('/setup');
    expect(res.status()).toBe(404);
  });

  test('password reset request page renders', async ({ page }) => {
    await page.goto('/forgot-password');
    await expect(page.getByLabel(/email/i)).toBeVisible();
    await expect(page.getByRole('button', { name: /email reset link/i })).toBeVisible();
  });

  test('logs out successfully', async ({ page }) => {
    await login(page);
    // Use direct POST to logout endpoint (Alpine.js dropdown requires JS init)
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    await page.request.post('/logout', {
      headers: { 'X-CSRF-TOKEN': token || '' },
    });
    await expect(page).toHaveURL(/\/login$/);
  });
});
