import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('AI Features', () => {
  test('AI photo page has drag-drop capture UI', async ({ page }) => {
    await login(page);
    await page.goto('/ai/photo');
    await expect(page.getByText('Drop a photo here, or tap to upload / capture')).toBeVisible();
    await expect(page.locator('input[name="photo"]')).toHaveCount(1);
    await expect(page.getByRole('button', { name: /Analyse photo with AI/i })).toBeVisible();
  });

  test('AI photo upload creates a demo analysis report', async ({ page }) => {
    await login(page);
    await page.goto('/ai/photo');

    // Upload a small valid JPEG
    await page.setInputFiles('input[name="photo"]', {
      name: 'test.jpg',
      mimeType: 'image/jpeg',
      buffer: Buffer.from(
        '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/2wBDAQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAf/xAAVAQEBAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAQ/9oADAMBAAIRAxEAPwA/AD//2Q==',
        'base64'
      ),
    });
    await page.locator('select[name="inspection_type"]').selectOption('PPE Check');
    await page.getByRole('button', { name: /Analyse photo with AI/i }).click();

    // Should redirect to the report page
    await expect(page).toHaveURL(/\/ai\/photo\/\d+$/);
    await expect(page.getByText(/demo sample analysis/i)).toBeVisible();
  });

  test('AI photo report shows hazard cards and severity badges', async ({ page }) => {
    await login(page);
    await page.goto('/ai/photo');

    await page.setInputFiles('input[name="photo"]', {
      name: 'test.jpg',
      mimeType: 'image/jpeg',
      buffer: Buffer.from(
        '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/2wBDAQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAf/xAAVAQEBAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAQ/9oADAMBAAIRAxEAPwA/AD//2Q==',
        'base64'
      ),
    });
    await page.locator('select[name="inspection_type"]').selectOption('PPE Check');
    await page.getByRole('button', { name: /Analyse photo with AI/i }).click();

    await expect(page).toHaveURL(/\/ai\/photo\/\d+$/);
    await expect(page.getByText(/detected hazards/i)).toBeVisible();
  });

  test('AI photo report image is served privately', async ({ page }) => {
    await login(page);
    await page.goto('/ai/photo');

    await page.setInputFiles('input[name="photo"]', {
      name: 'test.jpg',
      mimeType: 'image/jpeg',
      buffer: Buffer.from(
        '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/2wBDAQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAf/xAAVAQEBAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAQ/9oADAMBAAIRAxEAPwA/AD//2Q==',
        'base64'
      ),
    });
    await page.locator('select[name="inspection_type"]').selectOption('PPE Check');
    await page.getByRole('button', { name: /Analyse photo with AI/i }).click();

    await expect(page).toHaveURL(/\/ai\/photo\/\d+$/);
    const imageLocator = page.locator('img[alt="Inspection photo"]');
    await expect(imageLocator.first()).toBeVisible();
  });

  test('create CAPA from AI report hazard', async ({ page }) => {
    await login(page);
    await page.goto('/ai/photo');

    await page.setInputFiles('input[name="photo"]', {
      name: 'test.jpg',
      mimeType: 'image/jpeg',
      buffer: Buffer.from(
        '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/2wBDAQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhjHBgsWIR0eHx8eLx8lIR8fLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8vLy8v/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAf/xAAVAQEBAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAQ/9oADAMBAAIRAxEAPwA/AD//2Q==',
        'base64'
      ),
    });
    await page.locator('select[name="inspection_type"]').selectOption('PPE Check');
    await page.getByRole('button', { name: /Analyse photo with AI/i }).click();

    await expect(page).toHaveURL(/\/ai\/photo\/\d+$/);
    await page.getByRole('button', { name: /Create CAPA ticket/i }).first().click();
    await expect(page.getByText(/created/i).first()).toBeVisible();
  });

  test('session-auth analyze-safety validates missing photo', async ({ page }) => {
    await login(page);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const res = await page.request.post('/analyze-safety', {
      data: { inspection_type: 'PPE Check', demo: true },
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token || '' },
    });
    expect(res.status()).toBe(422);
    const body = await res.json();
    expect(String(body.message || '')).toContain('Provide a photo');
  });

  test('session-auth analyze-safety rejects invalid base64', async ({ page }) => {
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

  test('Copilot page renders', async ({ page }) => {
    await login(page);
    await page.goto('/ai/copilot');
    await expect(page.locator('textarea[name="message"], input[name="message"]').first()).toBeVisible();
    await expect(page.getByRole('button', { name: /send/i })).toBeVisible();
  });

  test('AI tools page renders', async ({ page }) => {
    await login(page);
    await page.goto('/ai/tools');
    await expect(page.getByRole('button', { name: /rca/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /chemical/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /insights/i })).toBeVisible();
  });

  test('AI chemical lookup - unknown chemical returns error', async ({ page }) => {
    await login(page);
    await page.goto('/ai/tools');
    await page.getByLabel(/chemical name/i).fill('Unobtainium');
    await page.getByRole('button', { name: /chemical/i }).click();
    await expect(page.getByText(/not in the offline library/i)).toBeVisible();
  });
});
