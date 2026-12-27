import { expect, test } from '@playwright/test';

test('login page exposes labeled form controls and account help', async ({ page }) => {
  await page.goto('/login');

  await expect(page.locator('#loginForm')).toBeVisible();
  await expect(page.getByLabel('Nomor induk (NIP / NIS / NISN)')).toBeVisible();
  await expect(page.locator('#loginForm input[name="password"]')).toBeVisible();
  await expect(page.getByRole('link', { name: 'Lupa password?' })).toBeVisible();
});
