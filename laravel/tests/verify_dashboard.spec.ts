import { expect, test } from '@playwright/test';

for (const path of ['/admin', '/teacher', '/student']) {
  test(`unauthenticated ${path} requests do not expose a dashboard`, async ({ page }) => {
    await page.goto(path);

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('heading', { name: 'Selamat datang kembali' })).toBeVisible();
  });
}
