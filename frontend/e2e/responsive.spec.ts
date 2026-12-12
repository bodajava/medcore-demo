import { test, expect, Page } from '@playwright/test';
import fs from 'fs';
import path from 'path';

const PAGES = [
  { name: 'Login', menuEn: null, action: null, expectedEn: 'Sign In', expectedAr: 'تسجيل الدخول' },
  { name: 'Dashboard', menuEn: 'Dashboard', action: null, expectedEn: 'Revenue', expectedAr: 'الإيرادات' },
  { name: 'HR', menuEn: 'Human Resources', action: null, expectedEn: 'Employees', expectedAr: 'الموظفين' },
  { name: 'CRM', menuEn: 'CRM', action: null, expectedEn: 'CRM & Marketing', expectedAr: 'إدارة العلاقات والتسويق' },
  { name: 'Patients', menuEn: 'Patients', action: async (page: Page) => {
      await page.getByRole('button', { name: /New Patient|مريض جديد/i }).click();
      const dialog = page.getByRole('dialog');
      await expect(dialog).toBeVisible({ timeout: 45000 });
      const box = await dialog.boundingBox();
      const viewport = page.viewportSize();
      if (box && viewport) {
         expect(box.x, 'Dialog left edge within viewport').toBeGreaterThanOrEqual(0);
         expect(box.y, 'Dialog top edge within viewport').toBeGreaterThanOrEqual(0);
         expect(box.x + box.width, 'Dialog right edge within viewport').toBeLessThanOrEqual(viewport.width);
         expect(box.y + box.height, 'Dialog bottom edge within viewport').toBeLessThanOrEqual(viewport.height);
      }
      await page.getByRole('button', { name: /Cancel|إلغاء/i }).click();
      await expect(dialog).toBeHidden({ timeout: 45000 });
  }, expectedEn: 'Patients', expectedAr: 'المرضى' },
  { name: 'Patient Detail', menuEn: 'Patients', action: async (page: Page) => {
      const e2eUser = JSON.parse(fs.readFileSync(path.join(__dirname, 'e2e_user.json'), 'utf8'));
      await page.waitForSelector('tbody tr', { state: 'visible', timeout: 45000 });
      await page.getByText(new RegExp(`${e2eUser.runId} Patient`, 'i')).first().click();
      await expect(page.getByRole('tab', { name: /Vitals|المؤشرات الحيوية/i })).toBeVisible({ timeout: 45000 });
  }, expectedEn: 'Vitals', expectedAr: 'المؤشرات الحيوية' },
  { name: 'EMR Timeline', menuEn: 'Patients', action: async (page: Page) => {
      const e2eUser = JSON.parse(fs.readFileSync(path.join(__dirname, 'e2e_user.json'), 'utf8'));
      await page.waitForSelector('tbody tr', { state: 'visible', timeout: 45000 });
      await page.getByText(new RegExp(`${e2eUser.runId} Patient`, 'i')).first().click();
      await page.getByRole('tab', { name: /EMR|Timeline|سجل|زمني/i }).click();
      await expect(page.getByRole('tab', { name: /EMR|Timeline|سجل|زمني/i })).toHaveAttribute('data-state', 'active');
  }, expectedEn: 'Timeline', expectedAr: 'الخط الزمني' },
  { name: 'Doctors', menuEn: 'Doctors', action: null, expectedEn: 'Doctors', expectedAr: 'الأطباء' },
  { name: 'Doctor Detail', menuEn: 'Doctors', action: async (page: Page) => {
      const e2eUser = JSON.parse(fs.readFileSync(path.join(__dirname, 'e2e_user.json'), 'utf8'));
      await page.getByText(new RegExp(`${e2eUser.runId} Doctor Profile`, 'i')).first().click();
      await expect(page.getByRole('tab', { name: /Schedule|الجدول/i })).toBeVisible({ timeout: 45000 });
  }, expectedEn: 'Schedule', expectedAr: 'الجدول' },
  { name: 'Appointments', menuEn: 'Appointments', action: async (page: Page) => {
      await page.getByRole('button', { name: /New Appointment|موعد جديد/i }).click();
      const dialog = page.getByRole('dialog');
      await expect(dialog).toBeVisible({ timeout: 45000 });
      const box = await dialog.boundingBox();
      const viewport = page.viewportSize();
      if (box && viewport) {
         expect(box.x, 'Dialog left edge within viewport').toBeGreaterThanOrEqual(0);
         expect(box.y, 'Dialog top edge within viewport').toBeGreaterThanOrEqual(0);
         expect(box.x + box.width, 'Dialog right edge within viewport').toBeLessThanOrEqual(viewport.width);
         expect(box.y + box.height, 'Dialog bottom edge within viewport').toBeLessThanOrEqual(viewport.height);
      }
      await page.getByRole('button', { name: /Cancel|إلغاء/i }).click();
      await expect(dialog).toBeHidden({ timeout: 45000 });
  }, expectedEn: 'Appointments', expectedAr: 'المواعيد' },
  { name: 'Billing', menuEn: 'Billing', action: async (page: Page) => {
      const btn = page.getByRole('button', { name: /Create Invoice|New Invoice|فاتورة جديدة/i }).first();
      if (await btn.isVisible()) {
        await btn.click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible({ timeout: 45000 });
        const box = await dialog.boundingBox();
        const viewport = page.viewportSize();
        if (box && viewport) {
           expect(box.x).toBeGreaterThanOrEqual(0);
           expect(box.y).toBeGreaterThanOrEqual(0);
           expect(box.x + box.width).toBeLessThanOrEqual(viewport.width);
           expect(box.y + box.height).toBeLessThanOrEqual(viewport.height);
        }
        await page.getByRole('button', { name: /Cancel|إلغاء/i }).first().click();
        await expect(dialog).toBeHidden({ timeout: 45000 });
      }
  }, expectedEn: 'Billing', expectedAr: 'الفواتير' },
  { name: 'Insurance', menuEn: 'Insurance', action: null, expectedEn: 'Insurance', expectedAr: 'التأمين' },
  { name: 'Accounting', menuEn: 'Accounting', action: null, expectedEn: 'Accounting', expectedAr: 'المحاسبة' },
  { name: 'Laboratory', menuEn: 'Laboratory', action: async (page: Page) => {
      const btn = page.getByRole('button', { name: /Order Test|طلب تحليل/i }).first();
      if (await btn.isVisible()) {
        await btn.click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible({ timeout: 45000 });
        const box = await dialog.boundingBox();
        const viewport = page.viewportSize();
        if (box && viewport) {
           expect(box.x).toBeGreaterThanOrEqual(0);
           expect(box.y).toBeGreaterThanOrEqual(0);
           expect(box.x + box.width).toBeLessThanOrEqual(viewport.width);
           expect(box.y + box.height).toBeLessThanOrEqual(viewport.height);
        }
        await page.getByRole('button', { name: /Cancel|إلغاء/i }).first().click();
        await expect(dialog).toBeHidden({ timeout: 45000 });
      }
  }, expectedEn: 'Laboratory', expectedAr: 'المعمل' },
  { name: 'Pharmacy', menuEn: 'Pharmacy', action: async (page: Page) => {
      const btn = page.getByRole('button', { name: /Reorder|إعادة طلب/i }).first();
      if (await btn.isVisible()) {
        await btn.click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible({ timeout: 45000 });
        const box = await dialog.boundingBox();
        const viewport = page.viewportSize();
        if (box && viewport) {
           expect(box.x).toBeGreaterThanOrEqual(0);
           expect(box.y).toBeGreaterThanOrEqual(0);
           expect(box.x + box.width).toBeLessThanOrEqual(viewport.width);
           expect(box.y + box.height).toBeLessThanOrEqual(viewport.height);
        }
        await page.getByRole('button', { name: /Cancel|إلغاء/i }).first().click();
        await expect(dialog).toBeHidden({ timeout: 45000 });
      }
  }, expectedEn: 'Pharmacy', expectedAr: 'الصيدلية' },
  { name: 'Procurement', menuEn: 'Procurement & Inventory', action: null, expectedEn: 'Procurement & Inventory', expectedAr: 'المشتريات والمخزون' },
  { name: 'Medication Catalog', menuEn: 'Pharmacy', action: async (page: Page) => {
      const tab = page.getByRole('tab', { name: /Catalog|الكتالوج/i }).first();
      if (await tab.isVisible()) {
        await tab.click();
        await expect(tab).toHaveAttribute('data-state', 'active');
      }
  }, expectedEn: 'Pharmacy', expectedAr: 'الصيدلية' },
  { name: 'Medication Import Wizard', menuEn: 'Pharmacy', action: async (page: Page) => {
      const tab = page.getByRole('tab', { name: /Import|استيراد/i }).first();
      if (await tab.isVisible()) {
        await tab.click();
        await expect(tab).toHaveAttribute('data-state', 'active');
      }
  }, expectedEn: 'Pharmacy', expectedAr: 'الصيدلية' },
  { name: 'Prescriptions', menuEn: 'Prescriptions', action: async (page: Page) => {
      const btn = page.getByRole('button', { name: /New Prescription|وصفة جديدة/i }).first();
      if (await btn.isVisible()) {
        await btn.click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible({ timeout: 45000 });
        const box = await dialog.boundingBox();
        const viewport = page.viewportSize();
        if (box && viewport) {
           expect(box.x).toBeGreaterThanOrEqual(0);
           expect(box.y).toBeGreaterThanOrEqual(0);
           expect(box.x + box.width).toBeLessThanOrEqual(viewport.width);
           expect(box.y + box.height).toBeLessThanOrEqual(viewport.height);
        }
        await page.getByRole('button', { name: /Cancel|إلغاء/i }).first().click();
        await expect(dialog).toBeHidden({ timeout: 45000 });
      }
  }, expectedEn: 'Prescriptions', expectedAr: 'الوصفات' },
  { name: 'Rooms', menuEn: 'Room Management', action: null, expectedEn: 'Room', expectedAr: 'الغرف' },
  { name: 'Nursing', menuEn: 'Nursing', action: null, expectedEn: 'Nursing', expectedAr: 'التمريض' },
  { name: 'Reports', menuEn: 'Reports', action: null, expectedEn: 'Reports', expectedAr: 'التقارير' },
  { name: 'Settings', menuEn: 'Settings', action: null, expectedEn: 'Settings', expectedAr: 'إعدادات النظام' },
  { name: 'Profile', menuEn: null, action: async (page: Page) => {
      await page.evaluate(() => {
        const store = (window as unknown as { useAppStore?: { getState: () => { setCurrentPage: (p: string) => void } } }).useAppStore;
        if (store) store.getState().setCurrentPage('profile');
      });
  }, expectedEn: 'Profile', expectedAr: 'المعلومات الشخصية' },
  { name: 'Notifications', menuEn: 'Notifications', action: null, expectedEn: 'Notifications', expectedAr: 'الإشعارات' },
  { name: 'Telemedicine', menuEn: 'Telemedicine', action: null, expectedEn: 'Telemedicine', expectedAr: 'الطب عن بعد' },
  { name: 'AI Assistant', menuEn: 'AI Assistant', action: null, expectedEn: 'AI Assistant', expectedAr: 'مساعد الذكاء' },
];

test.describe('Global Arabic & Mobile Remediation', () => {
  let consoleErrors: string[] = [];
  let pageErrors: string[] = [];
  let requestFailures: string[] = [];
  let serverErrors: string[] = [];
  let directBackendRequests: string[] = [];

  test.beforeEach(async ({ page, context }) => {
    consoleErrors = [];
    pageErrors = [];
    requestFailures = [];
    serverErrors = [];
    directBackendRequests = [];

    page.on('pageerror', (err) => {
      pageErrors.push(err.message);
    });

    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        const text = msg.text();
        if (text.includes('Hydration') || text.includes('Minified React error')) {
           consoleErrors.push(text);
        }
      }
    });

    page.on('requestfailed', (request) => {
      const url = request.url();
      if (!url.includes('favicon.ico')) {
        requestFailures.push(url + ' ' + (request.failure()?.errorText || ''));
      }
    });

    page.on('response', (response) => {
      if (response.status() >= 500) {
        serverErrors.push(response.url() + ' ' + response.status());
      }
    });

    await page.route('**/*', async (route) => {
      const url = route.request().url();
      const host = new URL(url).host;
      if (url.includes('localhost:8000') || host === 'laravel' || url.includes('api.medcore.local') || url.includes('NEXT_PUBLIC_LARAVEL_API_URL')) {
        directBackendRequests.push(url);
        route.abort('failed');
        return;
      }
      if (url.includes('/api/api/')) {
        directBackendRequests.push(url);
        route.abort('failed');
        return;
      }
      route.fallback();
    });
  });

  test.afterEach(async () => {
    expect(directBackendRequests, 'No direct backend requests allowed').toEqual([]);
    expect(serverErrors, 'No server errors allowed (>= 500)').toEqual([]);
    expect(requestFailures, 'No unexpected request failures allowed').toEqual([]);
    expect(pageErrors, 'No page errors allowed').toEqual([]);
    expect(consoleErrors, 'No hydration errors allowed').toEqual([]);
  });

  for (const p of PAGES) {
    test(`Verify ${p.name} translates and has zero horizontal overflow`, async ({ page, context }) => {
      const innerWidth = await page.evaluate(() => window.innerWidth);
      const isMobile = innerWidth < 1024;

      if (p.name === 'Login') {
        await context.clearCookies();
        await page.goto('/');
        await page.evaluate(() => localStorage.clear());
      } else {
        await page.goto('/');

        await expect(page.locator('body')).toContainText(/Revenue|الإيرادات/i, { timeout: 45000 });

        if (p.menuEn && p.menuEn !== 'Dashboard') {
          if (isMobile) {
            await page.getByRole('button', { name: /Toggle menu/i }).click(); await page.waitForTimeout(600);
            await page.getByRole('button', { name: p.menuEn }).first().click();
            // confirm drawer closes
            await expect(page.getByRole('navigation').locator('nav')).toBeHidden({ timeout: 45000 });
          } else {
            await page.getByRole('button', { name: p.menuEn }).first().click();
          }
        }

        if (p.action) {
          await p.action(page);
        }
      }

      await expect(page.locator('body')).toContainText(new RegExp(`${p.expectedEn}|${p.expectedAr}`, 'i'), { timeout: 45000 });

      let scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
      expect(scrollWidth, `LTR/RTL overflow: ${scrollWidth} > ${innerWidth}`).toBeLessThanOrEqual(innerWidth);

      if (p.name !== 'Login') {
          await page.getByRole('button', { name: /العربية|English/i }).click();

          await expect(page.locator('body')).toContainText(p.expectedAr, { timeout: 45000 });

          const dir = await page.evaluate(() => document.documentElement.dir);
          expect(dir).toBe('rtl');

          const lang = await page.evaluate(() => document.documentElement.lang);
          expect(lang).toContain('ar');

          scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
          expect(scrollWidth, `RTL overflow: ${scrollWidth} > ${innerWidth}`).toBeLessThanOrEqual(innerWidth);

          const hasRawKeys = await page.evaluate(() => document.body.innerText.includes('.key') || document.body.innerText.includes('common.') || document.body.innerText.includes('patients.'));
          expect(hasRawKeys, 'Found raw translation keys').toBe(false);

          await expect(page.locator('body')).toContainText(p.expectedAr, { timeout: 45000 });
          const dirAfter = await page.evaluate(() => document.documentElement.dir);
          expect(dirAfter).toBe('rtl');
      }
    });
  }
});
