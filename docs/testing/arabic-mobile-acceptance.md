# Arabic & Mobile Responsive UX Acceptance Specification

This document defines the formal Acceptance Criteria and Matrix for Bilingual Support (Arabic/English, RTL/LTR) and Mobile Responsiveness across MedCore ERP.

---

## 1. Scope & Matrix Architecture

Every user-facing feature or page added to MedCore ERP must be verified across 26 distinct page views and 5 target viewports.

### Target Viewports
1. **Mobile 360x800** (Android Standard Small)
2. **Mobile 390x844** (iPhone 14)
3. **Mobile 430x932** (iPhone 14 Pro Max)
4. **Tablet 768x1024** (iPad Portrait)
5. **Desktop 1440x900** (Standard Desktop)

### 26 Verified Views Matrix
1. `Login`
2. `Dashboard`
3. `HR`
4. `CRM`
5. `Patients`
6. `Patient Detail`
7. `EMR Timeline`
8. `Doctors`
9. `Doctor Detail`
10. `Appointments`
11. `Billing`
12. `Insurance`
13. `Accounting`
14. `Laboratory`
15. `Pharmacy`
16. `Medication Catalog`
17. `Medication Import Wizard`
18. `Prescriptions`
19. `Rooms`
20. `Nursing`
21. `Reports`
22. `Settings`
23. `Profile`
24. `Notifications`
25. `Telemedicine`
26. `AI Assistant`

---

## 2. Bilingual & RTL Rules

1. **Centralized i18n Dictionaries**:
   - All translatable UI text must reside in `src/lib/i18n/en.ts` and `src/lib/i18n/ar.ts`.
   - 100% key parity between English and Arabic dictionaries is enforced via unit tests.
2. **Direction & Attributes**:
   - Arabic: `<html lang="ar" dir="rtl">`
   - English: `<html lang="en" dir="ltr">`
   - All directional spacing must use CSS Logical Properties (`margin-inline-start`, `padding-inline-end`, `inset-inline`, `start`/`end`).
3. **Number & Date Formatting**:
   - Native `Intl` API formatting (`ar-EG` / `en-US`).
4. **Icons & Layout Mirroring**:
   - Navigation arrows, sidebars, and drawers mirror seamlessly in RTL mode.

---

## 3. Mobile & Responsive Layout Policy

1. **Zero Page Overflow**:
   - `document.documentElement.scrollWidth <= viewport.width` on all viewports.
   - Internal horizontal scrolling is allowed only for multi-column data tables within dedicated overflow wrappers.
2. **Sidebar & Navigation Drawer**:
   - On viewports < 1024px, the sidebar collapses into a slide-over sheet drawer.
3. **Dialogs & Sheet Bounding Boxes**:
   - All modal dialogs must fit inside the active viewport: `x >= 0`, `y >= 0`, `x + width <= viewport.width`, `y + height <= viewport.height`.
   - Max height capped at `90vh` with internal scrolling (`overflow-y-auto`).
4. **Touch Targets**:
   - All interactive controls have minimum touch targets of 44x44 CSS pixels.

---

## 4. E2E Verification & Cleanup Policy

1. **BFF Architecture**:
   - Browser client communicates strictly through Next.js BFF routes. Direct browser calls to Laravel (Port 8000/8080) are prohibited.
2. **Fixture Teardown & Zero Residue**:
   - `global-setup.ts` creates isolated test entities (`Company`, `Branch`, `User`, `Doctor`, `Patient`, `Appointment`).
   - `global-teardown.ts` performs force deletion on tear-down. Residual records fail the suite execution.
3. **Secrets & Credentials**:
   - Test user metadata (`e2e_user.json`) and auth state (`playwright/.auth/user.json`) are strictly excluded via `.gitignore` and `.eslintignore`.

---

## 5. How to Add a New Page to the Matrix

1. Add translation keys to both `src/lib/i18n/en.ts` and `src/lib/i18n/ar.ts`.
2. Register the route/key in `src/app/page.tsx` or navigation components.
3. Add the page definition entry to `PAGES` array in `e2e/responsive.spec.ts`:
   ```ts
   { name: 'NewFeature', menuEn: 'New Feature', action: null, expectedEn: 'English Title', expectedAr: 'العنوان العربي' }
   ```
4. Run `npx playwright test` to verify zero overflow and 100% translation parity.
