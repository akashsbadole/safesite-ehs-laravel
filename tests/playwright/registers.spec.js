import { test, expect } from '@playwright/test';

const ADMIN = { email: 'admin@safesite.test', password: 'Password123!' };

async function login(page, user = ADMIN) {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(user.email);
  await page.locator('input[name="password"]').fill(user.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/dashboard');
}

test.describe('Registers', () => {
  const REGISTERS = [
    { key: 'chemicals', heading: 'Chemical & SDS Register', createBtn: 'Create chemical' },
    { key: 'equipment', heading: 'Safety Equipment & PPE', createBtn: 'Create equipment' },
    { key: 'compliance', heading: 'Statutory Compliance Register', createBtn: 'Create compliance item' },
    { key: 'contractors', heading: 'Contractor Management', createBtn: 'Create contractor' },
    { key: 'drills', heading: 'Emergency Drills', createBtn: 'Create drill' },
    { key: 'contacts', heading: 'Emergency Contacts & Muster Points', createBtn: 'Create contact' },
    { key: 'courses', heading: 'Training Courses', createBtn: 'Create course' },
    { key: 'zones', heading: 'Plant Zones', createBtn: 'Create zone' },
    { key: 'sites', heading: 'Sites', createBtn: 'Create site' },
    { key: 'work-hours', heading: 'Hours Worked', createBtn: 'Create monthly hours' },
  ];

  for (const reg of REGISTERS) {
    test(`${reg.key} register index renders`, async ({ page }) => {
      await login(page);
      await page.goto(`/r/${reg.key}`);
      await expect(page.getByRole('heading', { name: new RegExp(reg.heading, 'i') })).toBeVisible();
    });

    test(`${reg.key} CSV export works`, async ({ page }) => {
      await login(page);
      const res = await page.request.get(`/r/${reg.key}?export=csv`);
      expect(res.status()).toBe(200);
    });
  }

  test('create chemical in register', async ({ page }) => {
    await login(page);
    await page.goto('/r/chemicals/create');
    await page.locator('input[name="name"]').fill('Test Chemical');
    await page.getByRole('button', { name: /create chemical/i }).click();
    await expect(page.getByText('Chemical created.')).toBeVisible();
  });

  test('duplicate course name is rejected', async ({ page }) => {
    await login(page);
    await page.goto('/r/courses/create');
    await page.locator('input[name="name"]').fill('Duplicate Course');
    await page.locator('input[name="valid_months"]').fill('12');
    await page.getByRole('button', { name: /create course/i }).click();
    await expect(page.getByText('Course created.')).toBeVisible();
    await page.goto('/r/courses/create');
    await page.locator('input[name="name"]').fill('Duplicate Course');
    await page.locator('input[name="valid_months"]').fill('12');
    await page.getByRole('button', { name: /create course/i }).click();
    await expect(page.getByText(/already exists|unique/i)).toBeVisible();
  });

  test('equipment register shows expiry badges', async ({ page }) => {
    await login(page);
    await page.goto('/r/equipment');
    await expect(page.getByText(/overdue|valid/i).first()).toBeVisible();
  });
});
