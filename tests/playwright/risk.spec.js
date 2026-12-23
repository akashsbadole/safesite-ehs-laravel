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

test.describe('Risk Assessment', () => {
  test('risk index renders with heatmap', async ({ page }) => {
    await login(page);
    await page.goto('/risk');
    await expect(page.getByRole('heading', { name: /risk assessments/i })).toBeVisible();
    await expect(page.getByRole('heading', { name: /residual risk heat-map/i })).toBeVisible();
  });

  test('create risk assessment form renders', async ({ page }) => {
    await login(page);
    await page.goto('/risk/create');
    await expect(page.getByLabel(/task \/ activity/i)).toBeVisible();
    await expect(page.getByLabel(/task description/i)).toBeVisible();
    await expect(page.getByLabel(/review date/i)).toBeVisible();
  });

  test('create manual risk assessment', async ({ page }) => {
    await login(page);
    await page.goto('/risk/create');
    await page.locator('input[name="title"]').fill('Test Risk Assessment');
    await page.locator('textarea[name="task_description"]').fill('Test task.');
    await page.locator('input[name="review_date"]').fill('2027-12-22');
    await page.locator('input[name="steps[0][step]"]').fill('Step 1');
    await page.locator('input[name="steps[0][hazard]"]').fill('Hazard 1');
    await page.locator('select[name="steps[0][likelihood]"]').selectOption('3');
    await page.locator('select[name="steps[0][severity]"]').selectOption('3');
    await page.locator('select[name="steps[0][residual_likelihood]"]').selectOption('2');
    await page.locator('select[name="steps[0][residual_severity]"]').selectOption('2');
    await page.getByRole('button', { name: /save assessment/i }).click();
    await expect(page.getByText(/saved as draft/i)).toBeVisible();
  });

  test('view risk assessment show page', async ({ page }) => {
    await login(page);
    await page.goto('/risk');
    const firstRow = page.locator('tbody tr').first();
    if ((await firstRow.count()) > 0) {
      await firstRow.getByRole('link').first().click();
      await expect(page.getByText(/reference/i)).toBeVisible();
    }
  });

  test('approve risk assessment (segregation: assessor cannot approve own)', async ({ page }) => {
    await login(page, WORKER);
    await page.goto('/risk/create');
    await page.locator('input[name="title"]').fill('Self Approve Risk');
    await page.locator('textarea[name="task_description"]').fill('Test.');
    await page.locator('input[name="review_date"]').fill('2027-12-22');
    await page.locator('input[name="steps[0][step]"]').fill('Step 1');
    await page.locator('input[name="steps[0][hazard]"]').fill('Hazard 1');
    await page.locator('select[name="steps[0][likelihood]"]').selectOption('3');
    await page.locator('select[name="steps[0][severity]"]').selectOption('3');
    await page.locator('select[name="steps[0][residual_likelihood]"]').selectOption('2');
    await page.locator('select[name="steps[0][residual_severity]"]').selectOption('2');
    await page.getByRole('button', { name: /save assessment/i }).click();
    await expect(page.getByText(/saved as draft/i)).toBeVisible();
    await page.getByRole('button', { name: /approve/i }).click();
    await expect(page.getByText(/segregation of duties/i)).toBeVisible();
  });

  test('AI generate JSA creates draft', async ({ page }) => {
    await login(page);
    await page.goto('/risk/generate');
    await page.locator('input[name="task"]').fill('Working at height on scaffolding');
    await page.getByRole('button', { name: /generate/i }).click();
    await expect(page.getByText(/draft created/i)).toBeVisible();
  });
});
