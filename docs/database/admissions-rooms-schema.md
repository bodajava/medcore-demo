# Admissions & Rooms Database Schema & Multi-Tenancy Design

## Overview
This document specifies the database tables, relationships, indexes, constraints, and multi-tenant scoping mechanisms for the Admissions, Rooms, Beds, Nursing, and Room Maintenance modules.

---

## 1. Table Architecture & Relationships

### `wards`
- `id` (BigInt Primary Key, Auto Increment)
- `company_id` (BigInt Foreign Key -> `companies.id`, Indexed)
- `branch_id` (BigInt Nullable Foreign Key -> `branches.id`, Indexed)
- `code` (VarChar 50, Unique per Company)
- `name` (VarChar 150)
- `type` (VarChar 50, e.g., `general`, `icu`, `pediatric`, `maternity`, `surgical`)
- `floor` (Integer)
- `gender_restriction` (VarChar 20, e.g., `none`, `male`, `female`)
- `capacity` (Integer)
- `status` (VarChar 20, default `'active'`)
- `timestamps`

### `rooms`
- `id` (BigInt Primary Key, Auto Increment)
- `uuid` (UUID Unique)
- `company_id` (BigInt Foreign Key -> `companies.id`, Indexed)
- `branch_id` (BigInt Nullable Foreign Key -> `branches.id`, Indexed)
- `ward_id` (BigInt Foreign Key -> `wards.id`, Indexed)
- `code` (VarChar 50, Unique per Company)
- `name` (VarChar 150)
- `room_type` (VarChar 50, e.g., `ipd`, `icu`, `operation`, `recovery`, `emergency`)
- `floor` (Integer)
- `capacity` (Integer)
- `status` (VarChar 20, default `'available'`)
- `daily_rate` (Decimal 10,2)
- `timestamps`

### `beds`
- `id` (BigInt Primary Key, Auto Increment)
- `uuid` (UUID Unique)
- `company_id` (BigInt Foreign Key -> `companies.id`, Indexed)
- `branch_id` (BigInt Nullable Foreign Key -> `branches.id`, Indexed)
- `ward_id` (BigInt Foreign Key -> `wards.id`, Indexed)
- `room_id` (BigInt Foreign Key -> `rooms.id`, Indexed)
- `code` (VarChar 50, Unique per Room)
- `label` (VarChar 100)
- `bed_type` (VarChar 50, e.g., `standard`, `electric`, `icu`, `bariatric`)
- `status` (VarChar 20, default `'available'`) — Enum: `available`, `occupied`, `maintenance`, `cleaning`, `blocked`
- `current_admission_id` (BigInt Nullable Foreign Key -> `admissions.id`)
- `timestamps`

### `admissions`
- `id` (BigInt Primary Key, Auto Increment)
- `uuid` (UUID Unique)
- `company_id` (BigInt Foreign Key -> `companies.id`, Indexed)
- `branch_id` (BigInt Nullable Foreign Key -> `branches.id`, Indexed)
- `admission_number` (VarChar 50, Unique per Company)
- `patient_id` (BigInt Foreign Key -> `patients.id`, Indexed)
- `attending_doctor_id` (BigInt Nullable Foreign Key -> `users.id`)
- `source` (VarChar 50, e.g., `emergency`, `opd`, `referral`, `direct`)
- `admission_type` (VarChar 50, e.g., `inpatient`, `daycase`, `observation`)
- `priority` (VarChar 20, default `'routine'`)
- `status` (VarChar 20, default `'admitted'`) — Enum: `admitted`, `transferred`, `discharged`, `cancelled`
- `admitted_at` (Timestamp)
- `expected_discharge_at` (Timestamp Nullable)
- `discharged_at` (Timestamp Nullable)
- `discharged_by` (BigInt Nullable Foreign Key -> `users.id`)
- `reason` (Text)
- `diagnosis` (Text Nullable)
- `notes` (Text Nullable)
- `created_by` (BigInt Foreign Key -> `users.id`)
- `timestamps`

### `bed_assignments`
- `id` (BigInt Primary Key, Auto Increment)
- `uuid` (UUID Unique)
- `company_id` (BigInt Foreign Key -> `companies.id`, Indexed)
- `branch_id` (BigInt Nullable Foreign Key -> `branches.id`, Indexed)
- `admission_id` (BigInt Foreign Key -> `admissions.id`, Indexed)
- `bed_id` (BigInt Foreign Key -> `beds.id`, Indexed)
- `assigned_at` (Timestamp)
- `released_at` (Timestamp Nullable)
- `assignment_type` (VarChar 50, e.g., `admission`, `transfer`)
- `reason` (Text Nullable)
- `assigned_by` (BigInt Foreign Key -> `users.id`)
- `timestamps`

---

## 2. Multi-Tenant & Security Constraints

1. **Company & Branch Isolation**:
   - Every read and write query enforces `WHERE company_id = {activeCompanyId}`.
   - If an active branch is present, queries enforce `WHERE (branch_id IS NULL OR branch_id = {activeBranchId})`.

2. **Concurrency & Pessimistic Locking**:
   - Bed status transitions (`available` -> `occupied` -> `maintenance`) use `DB::transaction()` and `$query->lockForUpdate()` on the targeted `beds` and `admissions` rows to prevent race conditions during double-booking.

3. **PHI Logging Exclusions**:
   - Patient diagnosis and reasons are excluded from application log outputs. Audit logs store reference IDs and metadata only.
