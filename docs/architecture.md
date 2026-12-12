# Architecture Overview

## System Topology

```
Browser
  ↓
Nginx Same-Origin Gateway (:8080)
  ├── /api/v1/* → Laravel 12 / PHP 8.4 FPM
  ├── /ws/*     → Laravel Reverb
  ├── /api/*    → Next.js Legacy APIs
  └── /*         → Next.js Frontend
```

## Backend Services

### Laravel 12 (PHP 8.4)
- REST API with Service Layer pattern
- Stateful Sanctum Auth & Multi-tenant RBAC engine

### MariaDB
- Primary database
- Named volume: `mariadb_data`

### Redis
- Cache and Queue
- Named volume: `redis_data`

### MinIO
- S3-compatible storage
- Bucket: `medcore`
- Named volume: `minio_data`

### Laravel Reverb
- WebSocket server
- Port: 8080 (internal)

### Mailpit
- SMTP and email preview

### Queue Worker
- Processes Redis queue jobs
- Two workers: `queue-worker` consumes the `default` queue; the dedicated
  `medication-import-worker` consumes only `medication-imports` (import jobs
  never share a worker with general jobs).

### Scheduler
- Runs scheduled tasks via `php artisan schedule:work`

## Frontend

### Next.js (Node 22)
- Port 3000 (internal)
- Accessed primarily through Nginx gateway

## Network

- Single Docker network: `medcore_network`
- Internal DNS resolution by service name

## Ports

| Service | External | Internal |
|---------|----------|----------|
| Nginx | 8080 | 80 |
| Frontend | 3000 | 3000 |
| MinIO API | 9000 | 9000 |
| MinIO Console | 9001 | 9001 |
| Mailpit SMTP | 1025 | 1025 |
| Mailpit UI | 8025 | 8025 |

## Volumes

- `mariadb_data` - MariaDB data
- `redis_data` - Redis persistence
- `minio_data` - MinIO storage
- `frontend_node_modules` - Frontend dependencies

## Authentication & Authorization

### Authentication (Laravel Sanctum SPA)
- Stateful, cookie-based authentication
- Redis session storage
- CSRF protection via Sanctum
- Rate limited login (5 attempts/IP/minute)

### Authorization (Native RBAC)
- Tenant-scoped roles (per company)
- System-defined permission catalog
- Permission middleware: `permission:<code>`
- Gates/Policies for resource-level authorization
- `AssignRoleAction` and `SyncRolePermissionsAction` for role management

### Multi-Tenancy
- Session-backed active company/branch context
- Membership-verified context switching
- No global scopes (explicit query scoping)
- Cross-tenant isolation enforced at application layer
- EMR domain (encounters, allergies, chronic conditions): every query filtered
  by the tenant-context `company_id`; cross-tenant lookups 404, action-level
  ownership re-checks raise 403/422. Amendment chains reuse the encounter
  number with a `version` column (`unique(company_id, encounter_number,
  version)`). Clinical events (`emr.*`) are recorded in `audit_logs` with
  metadata limited to non-clinical identifiers — SOAP narrative is never
  logged (see `docs/security/clinical-data-logging.md`).

### Insurance & Revenue Cycle (Phase 2-I)
- Domain lives under `api/v1/insurance/*` with its own permission set
  (`insurance-claims.*`, `insurance-payers.*`, `insurance-plans.*`,
  `insurance-remittances.*`, `insurance.*`, `patient-policies.*`,
  `eligibility-checks.*`, `pre-authorizations.*`). All insurance tables carry
  `company_id` and are scoped explicitly per tenant query.
- State machines drive claim and pre-authorization transitions
  (`InsuranceClaimStateMachine`, `PreAuthorizationStateMachine`); invalid
  transitions raise `INSURANCE_INVALID_CLAIM_TRANSITION` /
  `INSURANCE_INVALID_PREAUTH_TRANSITION` (409). Adjudication, remittance
  application, and remittance reversal all run inside `DB::transaction` with
  pessimistic row locks.
- Sensitive insurance identifiers (member/policy/group numbers,
  authorization numbers) are masked at the resource layer and stored as
  ciphertext columns via `SensitiveData`; they are never logged.
- The manual gateway (`ManualInsuranceGateway` bound to
  `InsuranceGatewayContract`) records submissions as immutable attempts with
  payload checksums and exposes explicit acknowledge/adjudicate steps;
  eligibility checks are cached per policy with a configurable TTL
  (`config/insurance.php: eligibility_ttl_days`). It is a real local
  provider, not a mock fallback. **EDI/X12 and clearinghouse integrations
  are explicitly deferred** — no external transport exists; external
  adapters must throw `InsuranceGatewayNotConfiguredException` (503)
  instead of faking success.
- Claim resubmission creates a versioned child claim
  (`parent_claim_id`, `version`), carrying only the denied/partially accepted
  line amounts forward. Remittance application records insurance payments
  (`PaymentMethod::insurance`) tagged with the remittance reference so a
  reversal refunds them and restores the claim to its pre-payment status.
- All amounts are stored as DECIMAL strings; the claim resource exposes
  `total_claimed/total_approved/total_denied/total_paid`,
  `patient_responsibility`, line-level adjudication decisions, and submission
  history (attempts, channels, payload checksums).
- Claim immutability: `insurance_claim_submissions` is append-only, each
  attempt carries a SHA-256 `payload_checksum`, and the state machine allows
  no backward transitions — claims at `submitted` or later cannot be
  mutated (`INSURANCE_CLAIM_IMMUTABLE`, 409).
- Documentation: `docs/database/insurance-revenue-cycle-schema.md`,
  `docs/api/insurance.md`, `docs/api/insurance-claims.md`,
  `docs/api/remittances.md`, `docs/workflows/preauthorization-lifecycle.md`,
  `docs/workflows/insurance-claim-lifecycle.md`,
  `docs/workflows/remittance-application.md`,
  `docs/security/insurance-data-protection.md`.
- The frontend consumes the domain through BFF routes under
  `frontend/src/app/api/insurance/*` with Zod contracts in
  `financial-clinical.ts`; claim lifecycle actions
  (validate/submit/acknowledge/adjudicate/resubmit/close/cancel) and
  remittance actions (apply/reverse) are proxied to the Laravel endpoints.

### Procurement & Enterprise Inventory (Phase 2-J)
- Tenant- and branch-scoped suppliers, warehouses, inventory items, purchase
  requisitions, purchase orders, goods receipts, transfers, returns, stock
  counts, reorder rules, and supplier invoices live under `api/v1`.
- Stock-changing actions use database transactions and row locks. On-hand,
  reserved, and available quantities are recorded as decimal strings; no UI
  mutation fabricates success or falls back to static stock data.
- The browser uses same-origin Next.js BFF routes under `/api/procurement/*`
  and `/api/inventory/*`. Zod validates every envelope before TanStack Query
  exposes it to the bilingual responsive UI.
- Pharmacy reorder creates a real purchase requisition referencing an actual
  tenant inventory item and warehouse. See `docs/api/procurement-inventory.md`
  and `docs/workflows/procure-to-stock.md`.

## Testing Isolation

- Tests run exclusively against in-memory SQLite
  (`APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`).
- A fail-fast guard (`Tests\Support\TestIsolationGuard`) aborts the suite in
  `TestCase::createApplication()` before `RefreshDatabase` can act if the
  resolved configuration is not the isolated context. Cached application
  configuration (`bootstrap/cache/config.php`) is deleted at test startup so it
  cannot redirect the suite to the development MariaDB.
- `composer test` uses `tests/run-isolated-tests.php`, which spawns PHPUnit in
  a dedicated child process with the isolation environment. **Never run
  `php artisan test` directly against a container with cached configuration** —
  `RefreshDatabase` is destructive to whichever database Laravel actually
  resolved. See `docs/testing.md`.

## Session Configuration

| Setting | Value |
|---------|-------|
| Driver | Redis |
| Cookie name | medcore_session |
| HttpOnly | true |
| SameSite | lax |
