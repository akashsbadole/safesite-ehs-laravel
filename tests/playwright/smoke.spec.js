import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('SafeSite EHS smoke', () => {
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

  test('AI photo page has drag-drop capture UI', async ({ page }) => {
    await login(page);
    await page.goto('/ai/photo');
    await expect(page.getByText('Drop a photo here, or tap to upload / capture')).toBeVisible();
    await expect(page.locator('input[name="photo"]')).toHaveCount(1);
    await expect(page.getByRole('button', { name: /Analyse photo with AI/i })).toBeVisible();
  });

  test('shift safety audit report renders and offers download', async ({ page }) => {
    await login(page);
    await page.goto('/reports/shift-audit');
    await expect(page.getByRole('heading', { name: 'Shift Safety Audit Report' })).toBeVisible();
    await expect(page.getByRole('link', { name: /Download/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /Print \/ Save as PDF/i })).toBeVisible();
  });

  test('admin settings shows notification delivery controls', async ({ page }) => {
    await login(page);
    await page.goto('/admin/settings');
    await expect(page.getByLabel('Webhook URL (optional)')).toBeVisible();
    await expect(page.locator('input[name="notification_mail"]')).toBeVisible();
  });

  test('session-auth analyze-safety alias validates payload', async ({ page }) => {
    await login(page);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const res = await page.request.post('/analyze-safety', {
      data: { inspection_type: 'PPE Check', demo: true, photo_base64: 'not-an-image' },
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token || '' },
    });
    expect(res.status()).toBe(422);
    const body = await res.json();
    expect(String(body.message || '')).toContain('Invalid base64 image payload');
  });
});
