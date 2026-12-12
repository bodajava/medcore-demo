# Laravel Migration Plan

## Current State

- Frontend: Next.js with Prisma/SQLite
- Backend: Laravel 12 skeleton (PHP 8.4)
- Database: SQLite (frontend) → MariaDB (target)

## Cutover Strategy

### Phase 1: Foundation ✅
- Docker infrastructure
- PHP 8.4 runtime
- MariaDB/Redis/MinIO setup
- Health APIs

### Phase 2: Core Domain Implementation
- Phase 2-A: Auth, Companies, Branches & RBAC ✅
- Phase 2-B: Patients, Medical Records & Appointments ✅
- Phase 2-C: Pharmacy & Inventory ✅
- Phase 2-D: Billing, Invoicing & Financial Core ✅
- Phase 2-E: CRM, Telemedicine & Call Center ✅
- Phase 2-F: Admissions, Rooms, Beds & Nursing Core ✅
- Phase 2-G: Pharmacy & Laboratory Enhancements ✅
- Phase 2-H: EMR Encounters & Patient Timeline ✅
- Phase 2-I: Insurance & Revenue Cycle ✅
- Phase 2-J: Procurement & Enterprise Inventory ✅

### Phase 3: API Migration
- Move end-user APIs from Next.js to Laravel
- Keep /api/* legacy routes during transition
- Migrate one module at a time

### Phase 4: Legacy Removal
- Remove SQLite dependency
- Remove Next.js API routes
- Finalize cutover

## Routing

```
Development:
  /api/v1/* → Laravel (new APIs)
  /api/*    → Next.js (legacy) until migrated

Production:
  /api/*    → Laravel only
```

## No Production Mock Fallback

Do not mock production services in development. All services run via Docker.
