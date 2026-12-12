# ADR 0002: Authentication Strategy (Pending)

## Status

Pending

## Context

MedCore requires enterprise-grade authentication for medical platform.

## Proposed Strategy

- **Mechanism**: JWT with refresh token rotation
- **Storage**: HTTP-only cookies for access tokens
- **Features**:
  - Multi-factor authentication (2FA)
  - Token revocation
  - Session management per tenant/branch/user
- **Password**: Argon2id hashing

## Not Yet Implemented

- No Sanctum or Passport dependency
- Auth implementation deferred until core infrastructure is stable
- RBAC, tenancy, and audit logging will be layered on after auth

## Out of Scope (for this ADR)

- OAuth provider integration
- Social login
- API key authentication for services
