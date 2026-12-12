# MedCore Bootstrap Admin Command

## Usage

Run interactively:
```bash
php artisan medcore:bootstrap-admin
```

Run with options:
```bash
php artisan medcore:bootstrap-admin \
  --email=admin@example.com \
  --name="Admin User" \
  --company="MedCore Hospital" \
  --branch="Main Branch"
```

## Security

- Password is entered via hidden prompt (never echoed)
- No password stored in Git
- Uses `--force` for production (requires confirmation)
- All operations in a single DB transaction
- Idempotent: safe to re-run (uses firstOrCreate)
- Fails if any required field is empty
- Requires minimum 8-character password

## What It Creates

1. Company (CMP-001)
2. Main Branch (BR-001) tied to company
3. Admin User with hashed password
4. Owner membership for user in company
5. System Admin role with all permissions
6. Full permission assignment to admin role
7. Role assignment to user's membership

## Constraints

- Cannot run in production without `--force`
- Only runs from console (not web)
- Company code CMP-001 and branch code BR-001 (idempotent)
