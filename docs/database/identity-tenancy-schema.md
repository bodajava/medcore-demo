# Identity & Tenancy Schema

## Purpose

This document describes the database schema for identity management, multi-tenancy, and RBAC in the MedCore platform.

## Tables

### companies

Stores tenant organizations (hospitals, clinics, medical centers).

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | auto-increment |
| uuid | uuid | UNIQUE |
| code | varchar(50) | UNIQUE |
| name | varchar(255) | NOT NULL |
| name_ar | varchar(255) | NULLABLE |
| legal_name | varchar(255) | NULLABLE |
| tax_number | varchar(100) | NULLABLE |
| registration_number | varchar(100) | NULLABLE |
| email | varchar(255) | NULLABLE |
| phone | varchar(50) | NULLABLE |
| country_code | varchar(10) | DEFAULT 'SA' |
| timezone | varchar(100) | DEFAULT 'Asia/Riyadh' |
| locale | varchar(10) | DEFAULT 'ar' |
| currency | varchar(10) | DEFAULT 'SAR' |
| status | varchar(20) | DEFAULT 'active' |
| settings | json | NULLABLE |
| created_at | timestamp | |
| updated_at | timestamp | |
| deleted_at | timestamp | soft delete |

### branches

Physical or logical branches within a company.

Foreign key: `company_id` → companies.id (CASCADE DELETE)

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | |
| uuid | uuid | UNIQUE |
| company_id | bigint FK | NOT NULL |
| code | varchar(50) | NOT NULL |
| name | varchar(255) | NOT NULL |
| name_ar | varchar(255) | NULLABLE |
| type | varchar(50) | NULLABLE |
| email | varchar(255) | NULLABLE |
| phone | varchar(50) | NULLABLE |
| address | json | NULLABLE |
| timezone | varchar(100) | NULLABLE |
| is_main | boolean | DEFAULT false |
| status | varchar(20) | DEFAULT 'active' |
| timestamps | | |
| deleted_at | timestamp | soft delete |

Unique: (company_id, code)

### users

Platform users (can belong to multiple companies).

Note: `company_id` is NOT on this table. Users are global; membership is through `company_user`.

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | |
| uuid | uuid | UNIQUE |
| name | varchar(255) | NOT NULL |
| name_ar | varchar(255) | NULLABLE |
| email | varchar(255) | UNIQUE |
| email_verified_at | timestamp | NULLABLE |
| phone | varchar(50) | NULLABLE |
| password | varchar(255) | NOT NULL (hashed) |
| status | varchar(20) | DEFAULT 'active' |
| locale | varchar(10) | DEFAULT 'ar' |
| timezone | varchar(100) | NULLABLE |
| last_login_at | timestamp | NULLABLE |
| last_login_ip | varchar(45) | NULLABLE |
| remember_token | varchar(100) | NULLABLE |
| timestamps | | |
| deleted_at | timestamp | soft delete |

### company_user (membership pivot)

Links users to companies with membership metadata.

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | |
| company_id | bigint FK | companies.id CASCADE |
| user_id | bigint FK | users.id CASCADE |
| status | varchar(20) | DEFAULT 'active' |
| is_owner | boolean | DEFAULT false |
| joined_at | timestamp | NULLABLE |
| timestamps | | |

Unique: (company_id, user_id)

### branch_user (branch access pivot)

Links users to branches they can access.

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | |
| branch_id | bigint FK | branches.id CASCADE |
| user_id | bigint FK | users.id CASCADE |
| is_default | boolean | DEFAULT false |
| timestamps | | |

Unique: (branch_id, user_id)

### roles

Tenant-scoped roles (per company).

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | |
| uuid | uuid | UNIQUE |
| company_id | bigint FK | companies.id CASCADE |
| name | varchar(255) | NOT NULL |
| name_ar | varchar(255) | NULLABLE |
| slug | varchar(100) | NOT NULL |
| description | text | NULLABLE |
| is_system | boolean | DEFAULT false |
| timestamps | | |
| deleted_at | timestamp | soft delete |

Unique: (company_id, slug)

### permissions

System-defined permission catalog (global, not tenant-scoped).

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | |
| code | varchar(100) | UNIQUE |
| name | varchar(255) | NOT NULL |
| name_ar | varchar(255) | NULLABLE |
| module | varchar(100) | NOT NULL |
| description | text | NULLABLE |
| timestamps | | |

### permission_role (pivot)

Links permissions to roles.

Primary key: (role_id, permission_id)

Foreign keys: role_id → roles.id CASCADE, permission_id → permissions.id CASCADE

### company_user_role (pivot)

Links roles to company memberships, scoping roles within a tenant.

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint PK | |
| company_user_id | bigint FK | company_user.id CASCADE |
| role_id | bigint FK | roles.id CASCADE |
| timestamps | | |

Unique: (company_user_id, role_id)

## Relationship Diagram

```
companies 1──* branches
companies 1──* company_user *──1 users
companies 1──* roles
users 1──* company_user
users 1──* branch_user *──1 branches
company_user 1──* company_user_role *──1 roles
roles 1──* permission_role *──1 permissions
```

## Isolation Rules

1. **Tenant isolation**: All company-scoped queries filter by `company_id` from the active context
2. **Membership verification**: Active company is verified against `company_user` with `status = 'active'`
3. **Branch verification**: Branch must belong to active company AND user must have `branch_user` record
4. **Role scoping**: Roles belong to a company; cross-company role assignment is rejected by `AssignRoleAction`
5. **No global scopes**: Explicit scoping prevents issues in CLI/queue contexts without tenant context
6. **Session context**: Active company/branch stored in Redis-backed session, not in user table

## Foreign Key Policy

| Action | Rule |
|--------|------|
| DELETE company | CASCADE to branches, roles, company_user |
| DELETE user | CASCADE to company_user, branch_user |
| DELETE role | CASCADE to permission_role, company_user_role |
| DELETE permission | CASCADE from permission_role |
| DELETE branch | CASCADE to branch_user |
| UPDATE PK | CASCADE (default InnoDB behavior) |

## Security Considerations

- Passwords hashed via Bcrypt (cost 12) — never plaintext
- UUIDs exposed publicly (not auto-increment IDs)
- Soft deletes preserve referential integrity
- System roles cannot be deleted
- Permission codes are unique and stable
