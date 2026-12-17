import { expect, test } from '@playwright/test';

test('home page renders the Inertia welcome page', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1, name: 'Lintasan' })).toBeVisible();
    await expect(page).toHaveTitle('Beranda · Lintasan');
});
