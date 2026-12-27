import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests',
  testMatch: 'verify_*.spec.ts',
  use: {
    baseURL: process.env.APP_URL ?? 'http://127.0.0.1:8010',
  },
});
