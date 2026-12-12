# Procurement and Inventory API

All endpoints are below `/api/v1`, require Sanctum authentication, an active
company/branch context where applicable, and the matching permission. Every
response uses the standard API envelope and includes a request ID.

## Resources

- `/procurement/suppliers`
- `/inventory/warehouses` and `/inventory/items`
- `/procurement/requisitions`
- `/procurement/purchase-orders`
- `/procurement/goods-receipts`
- `/inventory/transfers`, `/inventory/stock-counts`, and `/inventory/reorder-rules`
- `/procurement/supplier-returns` and `/procurement/supplier-invoices`
- `/procurement/dashboard` and `/inventory/dashboard`

Lists are tenant scoped and return pagination metadata. References accepted at
the HTTP boundary are UUIDs; internal numeric IDs are never required from the
frontend. Cross-tenant references are rejected and not silently remapped.

## Requisition example

`POST /procurement/requisitions` accepts a warehouse UUID, priority, optional
needed date/notes, and one or more lines containing an inventory item UUID and
quantity. The created draft can be submitted, approved/rejected, converted to
a purchase order, or cancelled through explicit lifecycle endpoints.

The Next.js frontend proxies these calls through same-origin routes and parses
responses with `frontend/src/lib/contracts/procurement.ts`.
