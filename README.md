# MedCore ERP — Clinic & Hospital Management Platform (HIS / EMR / ERP)

**Live demo:** (link to be added)

MedCore ERP is a multi-branch Hospital Information System (HIS), Electronic Medical Record (EMR), Laboratory Information System (LIS), Pharmacy, Telemedicine, Revenue Cycle, and Enterprise Resource Planning platform for clinics and hospitals.

## Core Capabilities

- **Executive Home Dashboard:** Real-time KPI cards, 12-month revenue vs. expenses trends, live bed occupancy grid, critical patient alerts, active staff roster, and pending clinical/operational task counters.
- **Patients & EMR:** Full patient registry, demographics, allergies, chronic conditions, structured clinical encounters, vitals, ICD-10 diagnoses, CPT procedures, and longitudinal patient timeline.
- **Scheduling & Doctors:** Appointment list and calendar views, physician directory, specialty schedules, and multi-branch clinic routing.
- **Telemedicine:** Virtual waiting room for scheduled, active, and completed video consultations with clinical chat and EMR SOAP notes (live WebRTC video streaming is disabled in public demo mode).
- **Patient Portal:** Direct patient view of upcoming telemedicine visits, prescriptions, lab orders, and billing balances (`/patient-portal`).
- **Laboratory & Pharmacy:** Lab test catalog, STAT/routine lab orders with result flags, prescription management, medication formulary catalog across pharmacy/clinic/hospital sectors, and bulk formulary import history.
- **Billing, Insurance & Accounting:** USD patient invoicing, payment recording, insurance payers/plans/policies, pre-authorizations, EDI claim tracking, ERA remittances, chart of accounts, and journal entries.
- **Inpatient Rooms, Beds & Nursing:** Ward/room/bed occupancy map, inpatient admissions, transfers/discharges, nursing vitals, shift notes, care plans, and facility maintenance requests.
- **Procurement, HR, CRM, Reports & Settings:** Warehouse inventory, purchase requisitions and orders, supplier directory, HR schedules/certifications, patient outreach pipeline, clinical/financial reports, role-based access control, audit activity logs, and English/Arabic (RTL) localization.

## Technology Stack

- **Frontend (`frontend/`):** Next.js 16 (App Router, Turbopack), React 19, TypeScript, Tailwind CSS v4, shadcn/ui, TanStack Query, Zustand, Zod API contracts, Recharts, Framer Motion.
- **Backend (`backend/`):** Laravel 12 (PHP), Sanctum authentication, multi-company & multi-branch architecture, MariaDB/PostgreSQL, Redis.
- **Auxiliary Services (`mini-services/`):** Real-time notification WebSocket gateway.

## Screenshots

Screenshots captured from the live frontend demo mode (`Riverside Health Clinics`, Chicago, IL, USD):

- `docs/screenshots/01-dashboard.png` — Executive Home Dashboard
- `docs/screenshots/02-patients.png` — Patient Registry
- `docs/screenshots/03-patient-emr.png` — Patient EMR & Clinical Record
- `docs/screenshots/04-appointments.png` — Appointments & Scheduling
- `docs/screenshots/05-doctors.png` — Doctors Directory
- `docs/screenshots/06-prescriptions.png` — Prescriptions
- `docs/screenshots/07-telemedicine.png` — Telemedicine Waiting Room, Chat & Demo Call State
- `docs/screenshots/08-laboratory.png` — Laboratory Orders & Results
- `docs/screenshots/09-pharmacy.png` — Pharmacy & Medication Formulary
- `docs/screenshots/10-procurement.png` — Procurement & Inventory
- `docs/screenshots/11-billing.png` — Billing & Invoicing (USD)
- `docs/screenshots/12-insurance.png` — Insurance Claims & Revenue Cycle
- `docs/screenshots/13-rooms-beds.png` — Rooms & Bed Management
- `docs/screenshots/14-nursing.png` — Nursing Station & Care Plans
- `docs/screenshots/15-hr.png` — Human Resources & Shift Schedules
- `docs/screenshots/16-accounting.png` — Accounting & General Ledger
- `docs/screenshots/17-reports.png` — Clinical & Financial Reports
- `docs/screenshots/18-settings.png` — Clinic Settings, Users & Roles
- `docs/screenshots/19-patient-portal.png` — Patient Portal (No-Login Demo View)

## Running Locally

### Frontend-Only Demo Mode (No Backend Required)

```bash
cd frontend
npm install
NEXT_PUBLIC_DEMO_MODE=true npm run dev
```

Or build and start the production bundle:

```bash
cd frontend
NEXT_PUBLIC_DEMO_MODE=true npm run build
NEXT_PUBLIC_DEMO_MODE=true npm run start
```

Open `http://localhost:3000` for the Admin ERP or `http://localhost:3000/patient-portal` for the Patient Portal. All mutations update in-memory state and reset on page reload.

### Full-Stack Mode (With Laravel Backend)

1. Configure environment files from `.env.example` and `frontend/.env.example` with `NEXT_PUBLIC_DEMO_MODE=false` and `LARAVEL_API_URL=http://localhost:8080/api/v1`.
2. Start the Laravel backend stack (`docker compose up -d` or local PHP/MariaDB/Redis).
3. Run the frontend:

```bash
cd frontend
npm install
NEXT_PUBLIC_DEMO_MODE=false npm run dev
```
