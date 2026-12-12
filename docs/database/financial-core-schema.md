# Phase 2-E Financial Core Schema Documentation

## Billing Architecture
- **Invoices**: Header table linked to `company_id`, `branch_id` (nullable), `patient_id`, `appointment_id`.
  - Totals (`subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `paid_amount`, `balance_amount`) stored as `decimal(14,2)` and strictly calculated on backend.
- **Invoice Items**: Line items with `unit_price`, `quantity`, and calculated totals.
- **Payments**: Linked to `invoices` with `amount`, `payment_method`, and refund capabilities up to original amount.
- **Insurance Claims**: Linked to invoices, tracking submission, approval, and rejection.

## Accounting Architecture
- **Accounts**: Chart of accounts scoped to `company_id`.
- **Journal Entries & Lines**: General ledger entries with strict balancing rule (`SUM(debit) == SUM(credit)`).
- **Accounting Periods**: Closed and locked period protection preventing historical modifications.
- **Automated Posting**: Event-driven auto-posting on invoice issuance and payment completion.
