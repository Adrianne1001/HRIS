import { defineConfig, devices } from '@playwright/test';

/**
 * Playwright config for the FortiTech HRIS app.
 *
 * Per project Operating Rule 4, UI changes are verified in HEADED (non-headless)
 * mode by default — `headless: false` below. Override for CI with the
 * `test:e2e:ci` npm script or `CI=1`.
 *
 * baseURL matches APP_URL (http://localhost:8001). The webServer block boots
 * `php artisan serve` automatically and reuses an already-running server
 * (e.g. from `composer dev`).
 */
const PORT = 8001;
const BASE_URL = process.env.APP_URL || `http://localhost:${PORT}`;
const isCI = !!process.env.CI;

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: true,
    forbidOnly: isCI,
    retries: isCI ? 2 : 0,
    workers: isCI ? 1 : undefined,
    reporter: isCI ? [['html', { open: 'never' }], ['list']] : 'list',

    use: {
        baseURL: BASE_URL,
        headless: isCI, // headed locally (Rule 4), headless in CI
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
    },

    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],

    webServer: {
        command: `php artisan serve --port=${PORT}`,
        url: BASE_URL,
        reuseExistingServer: !isCI,
        timeout: 120_000,
    },
});
