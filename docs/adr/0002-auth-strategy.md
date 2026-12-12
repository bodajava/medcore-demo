# ADR 0002: Authentication and Authorization Strategy

## Status

Accepted (2026-07-30)

## Context

MedCore requires enterprise-grade authentication and authorization for a multi-tenant medical platform.

## Decision

### Authentication
- **Mechanism**: Laravel Sanctum SPA (Stateful) Authentication
- **Session Storage**: Redis (HTTP-only secure session cookies)
- **Cookie Name**: `medcore_session`
- **CSRF**: Sanctum's built-in CSRF protection via `/sanctum/csrf-cookie`
- **Same-Origin**: API accessed via Nginx same-origin gateway (no CORS for SPA)
- **Password Hashing**: Bcrypt (cost 12) — Argon2id checked but not supported by MariaDB/Redis session driver compatibility constraints at this time
- **No JWT**: No access tokens in JavaScript/localStorage
- **No Bearer Tokens for SPA**: Authentication via session cookies only

### Authorization
- **RBAC**: Native Laravel implementation (no external package)
- **Roles**: Tenant-scoped (per company)
- **Permissions**: System-defined permission catalog
- **Gates/Policies**: Laravel native authorization
- **Tenant Context**: Resolved via session-backed active company/branch

### Multi-Tenancy
- **Data Isolation**: Shared database with tenant-scoped queries (company_id foreign keys)
- **Context Resolution**: Session-based active company/branch (not user-global column)
- **Verification**: All tenant context is verified against user membership
- **No Global Scopes**: Explicit tenant scoping in queries to avoid CLI/queue issues

## Rationale

- Sanctum SPA provides secure cookie-based auth without JWT complexity
- HTTP-only cookies prevent XSS token theft
- Same-origin via Nginx avoids CORS credential issues
- Redis sessions enable fast, centralized session management
- Native RBAC avoids external dependency overhead
- Tenant-scoped roles prevent cross-tenant privilege escalation
- Session-backed context avoids user-global state mutation

## Consequences

- No access tokens available for mobile/native clients (future: separate API tokens via Sanctum)
- Frontend must use Sanctum's CSRF protection flow
- All tenant-scoped queries require explicit company_id filtering
- Background jobs without tenant context must be explicitly handled
