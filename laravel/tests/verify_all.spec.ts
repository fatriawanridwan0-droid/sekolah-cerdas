import { expect, test } from '@playwright/test';

test('login portal displays its accessible controls', async ({ page }) => {
  await page.goto('/login');

  await expect(page).toHaveTitle(/Sekolah Cerdas/);
  await expect(page.getByRole('heading', { name: 'Selamat datang kembali' })).toBeVisible();
  await expect(page.getByLabel('Nomor induk (NIP / NIS / NISN)')).toBeVisible();
  await expect(page.locator('input[name="password"]')).toBeVisible();
  await expect(page.getByRole('button', { name: /Masuk ke Portal/i })).toBeVisible();
});

for (const path of ['/admin', '/teacher', '/student']) {
  test(`guest access to ${path} redirects to login`, async ({ page }) => {
    await page.goto(path);

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('heading', { name: 'Selamat datang kembali' })).toBeVisible();
  });
}
