import { defineConfig, devices } from '@playwright/test';

/**
 * The Quran portal against a running API with the demo data. The global setup
 * resets what the tests use up (the API's E2eResetSeeder, through artisan in
 * E2E_API_DIR) and keeps the ids it prints (e2e/.auth/fixtures.json).
 */
const base = process.env.WEB_URL ?? 'http://127.0.0.1:3000';

export default defineConfig({
  testDir: './e2e',
  globalSetup: './e2e/global-setup.ts',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  timeout: 45_000,
  use: {
    baseURL: base,
    locale: 'ar-EG',
    timezoneId: 'Africa/Cairo',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [{ name: 'quran', testMatch: /quran\.spec\.ts/, use: { ...devices['Pixel 7'] } }],
  webServer: process.env.E2E_SERVE
    ? { command: 'npm run start', url: `${base}/ar/sign-in`, reuseExistingServer: true, timeout: 120_000 }
    : undefined,
});
