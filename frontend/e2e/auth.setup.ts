import { test as setup, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';

const authFile = path.join(__dirname, '../playwright/.auth/user.json');

setup('authenticate', async ({ page }) => {
  const userPath = path.join(__dirname, 'e2e_user.json');
  const testUser = JSON.parse(fs.readFileSync(userPath, 'utf8'));

  await page.goto('/');
  await page.locator('input[type="email"]').fill(testUser.email);
  await page.locator('input[type="password"]').fill(testUser.password);
  await page.getByRole('button', { name: /Sign In|تسجيل/i }).click();

  await expect(page.locator('body')).toContainText('Revenue', { timeout: 45000 });

  await page.context().storageState({ path: authFile });
});
