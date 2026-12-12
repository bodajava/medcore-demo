import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.PLAYWRIGHT_BASE_URL ?? 'http://localhost:3000';
const port = new URL(baseURL).port || '3000';

export default defineConfig({
  timeout: 120000,
  testDir: './e2e',
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  /* Opt out of parallel tests on CI. */
  workers: 1,
  reporter: 'html',
  globalSetup: require.resolve('./e2e/global-setup'),
  globalTeardown: require.resolve('./e2e/global-teardown'),
  webServer: {
    command: `npx next dev -p ${port}`,
    url: baseURL,
    reuseExistingServer: !process.env.CI,
    env: {
      LARAVEL_API_URL: 'http://localhost:8080/api/v1',
      NEXT_PUBLIC_APP_URL: baseURL
    }
  },
  use: {
    baseURL,
    trace: 'on',
  },
  projects: [
    { name: 'setup', testMatch: /.*\.setup\.ts/ },
    {
      name: 'Mobile 360x800',
      use: { viewport: { width: 360, height: 800 }, storageState: 'playwright/.auth/user.json' },
      dependencies: ['setup'],
    },
    {
      name: 'Mobile 390x844',
      use: { viewport: { width: 390, height: 844 }, storageState: 'playwright/.auth/user.json' },
      dependencies: ['setup'],
    },
    {
      name: 'Mobile 430x932',
      use: { viewport: { width: 430, height: 932 }, storageState: 'playwright/.auth/user.json' },
      dependencies: ['setup'],
    },
    {
      name: 'Tablet 768x1024',
      use: { viewport: { width: 768, height: 1024 }, storageState: 'playwright/.auth/user.json' },
      dependencies: ['setup'],
    },
    {
      name: 'Desktop 1440x900',
      use: { viewport: { width: 1440, height: 900 }, storageState: 'playwright/.auth/user.json' },
      dependencies: ['setup'],
    },
  ],
});
