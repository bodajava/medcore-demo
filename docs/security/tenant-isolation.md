# Tenant Isolation

## Architecture

Tenant isolation is implemented at the application layer using a session-backed active tenant context. All services share the same database; isolation is enforced by:

1. **Context Resolution**: Active company is determined by user session, not request parameters
2. **Membership Verification**: Every company-scoped action verifies the user's membership
3. **Explicit Scoping**: All tenant-scoped queries include `company_id` filters

## Context Flow

```
Request → Auth Middleware → Tenant Context Middleware → Controller
                                  ↓
                     Session: active_company_uuid
                     Session: active_branch_uuid
```

## Context Resolution

1. User authenticates → session created
2. On first login, first active company is auto-selected as context
3. User can change context via `PUT /api/v1/auth/context`
4. Context change verifies membership and branch access
5. All subsequent API calls use the session-stored context

## Security Rules

- Company UUID from client is never trusted alone — always verified against membership
- No default tenant fallback (returns 409 TENANT_CONTEXT_REQUIRED)
- Inactive memberships cannot set context
- Cross-company branch selection is rejected
- No `company_id` on `users` table (many-to-many via `company_user`)

## Error Responses

| Condition | Status | Code |
|-----------|--------|------|
| No context set | 409 | TENANT_CONTEXT_REQUIRED |
| No membership | 403 | TENANT_ACCESS_DENIED |
| Branch not in company | 500 | BRANCH_NOT_IN_COMPANY |
| Branch access denied | 500 | BRANCH_ACCESS_DENIED |
