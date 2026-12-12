# Procure-to-Stock Workflow

1. A pharmacy or department creates a purchase requisition for a real tenant
   inventory item and target warehouse.
2. The requisition is submitted and approved (or rejected) using its guarded
   state transition.
3. Approved lines are converted into a supplier purchase order.
4. The order is issued/acknowledged; receipts record accepted/rejected
   quantities and create inventory lots/movements transactionally.
5. Inventory can subsequently be transferred, counted, returned, or governed
   by reorder rules. Supplier invoices follow their own approval/posting state.

Every stock mutation is server-authoritative, tenant/branch scoped, audited,
and protected by transaction/locking rules. Failed validations return an API
error; the UI does not mutate its cache as if the operation succeeded.

The mobile pharmacy reorder dialog is an entry point to step 1. Its E2E test
creates the requisition against Laravel/MariaDB, confirms HTTP 201, and verifies
the persisted requisition from the Procurement screen.
