import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    globalSetup: './tests/e2e/support/global-setup.js',
    globalTeardown: './tests/e2e/support/global-teardown.js',
    timeout: 30000,
    retries: 0,
    use: {
        baseURL: 'http://127.0.0.1:8000',
        headless: true,
        screenshot: 'only-on-failure',
        // Watch a run: SLOWMO=400 npx playwright test --headed
        launchOptions: { slowMo: Number(process.env.SLOWMO || 0) },
    },
    projects: [
        {
            name: 'chromium',
            use: { browserName: 'chromium' },
        },
    ],
    webServer: {
        // The course screens click-through answers only with its setting on
        // (docs/spec/course-screens.md). --no-reload lets the setting through:
        // without it, serve hands the server only the variables on its own list.
        command: 'php artisan serve --no-reload',
        env: { COURSE_SCREENS: 'true' },
        url: 'http://127.0.0.1:8000',
        reuseExistingServer: true,
        timeout: 10000,
    },
});
