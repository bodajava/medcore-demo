# API Documentation - Accounting

## Endpoints

### 1. Chart of Accounts
- **URL**: `GET /api/v1/accounting/accounts`
- **Response**: `200 OK` with `ApiResponse<Account[]>`

### 2. Post Journal Entry
- **URL**: `PUT /api/v1/accounting/journal-entries/{uuid}/post`
- **Response**: `200 OK` updating status to `posted`
