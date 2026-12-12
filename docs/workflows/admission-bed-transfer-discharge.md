# Admission, Bed Assignment, Transfer & Discharge Workflow

## Overview
This document details the multi-tenant inpatient lifecycle in MedCore ERP, covering patient admissions, bed management, transfers, vitals tracking, and discharge procedures.

## State Transitions
1. **Admit**: Creates an active `Admission` record (status: `admitted`). If a bed is selected, locks the bed and sets status to `occupied`.
2. **Assign Bed**: Assigns an available bed to an active admission. Rejects cross-tenant or occupied beds (409 Conflict).
3. **Transfer**: Releases current bed (sets back to `available`), assigns new target bed transactionally (sets to `occupied`), updates admission status to `transferred`. Rejects transfer to same bed.
4. **Discharge**: Releases bed back to `available`, sets admission status to `discharged`, records discharge timestamp and notes. Blocked for inactive admissions.

## Safety & Multi-tenancy
- DB Transactions + pessimistic locks (`lockForUpdate`) prevent concurrent bed assignment race conditions.
- Strict tenant and branch scoping applied to all operations.
- Patient health records and nursing notes exclude PHI from system logs.
