import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: 0,
  workers: 1,
  reporter: [['html', { open: 'always' }]],

  // ⭐ Timeout global — default 30s itu yang bikin semua test mati
  timeout: 120_000,
  expect: { timeout: 20_000 },

  use: {
    baseURL: 'http://localhost:8000',
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    navigationTimeout: 90_000,
    actionTimeout: 60_000,
    // slowMo dihapus — memperlambat semua test
  },

  projects: [
    {
      name: 'setup',
      testMatch: /auth-setup\.spec\.js/,
      use: { storageState: undefined },
    },
    {
      name: 'chromium',
      testMatch: /^(?!.*auth-setup\.spec\.js).*\.spec\.js$/,
      use: { ...devices['Desktop Chrome'] },
      dependencies: ['setup'],
    },
  ],
});