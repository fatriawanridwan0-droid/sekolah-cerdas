import { expect, test } from '@playwright/test';

test('login form provides the expected role and credential controls', async ({ page }) => {
  const response = await page.goto('/login');

  expect(response?.status()).toBe(200);
  await expect(page.getByRole('tablist', { name: 'Pilih peran masuk' })).toBeVisible();
  await expect(page.getByLabel('Nomor induk (NIP / NIS / NISN)')).toBeVisible();
  await expect(page.locator('input[name="password"]')).toBeVisible();
  await expect(page.getByRole('button', { name: /Masuk ke Portal/i })).toBeVisible();
});
