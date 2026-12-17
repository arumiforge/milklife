import { defineConfig, devices } from '@playwright/test';

const port = Number(process.env.E2E_PORT ?? 8010);

export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
    reporter: process.env.CI ? 'github' : 'list',
    use: {
        baseURL: `http://127.0.0.1:${String(port)}`,
        trace: 'off',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${String(port)}`,
        url: `http://127.0.0.1:${String(port)}/up`,
        reuseExistingServer: !process.env.CI,
        timeout: 60_000,
    },
});
