# API Documentation - Billing

## Endpoints

### 1. List Invoices
- **URL**: `GET /api/v1/billing/invoices`
- **Headers**: `X-Company-ID` (required), `X-Branch-ID` (optional)
- **Response**: `200 OK` with `ApiResponse<Invoice[]>`

### 2. Create Invoice
- **URL**: `POST /api/v1/billing/invoices`
- **Payload**:
  ```json
  {
    "patient_uuid": "string (uuid)",
    "appointment_uuid": "string (uuid, optional)",
    "currency": "USD",
    "items": [
      {
        "item_type": "service",
        "description": "Consultation",
        "quantity": 1,
        "unit_price": 100.00
      }
    ]
  }
  ```

### 3. Record Payment
- **URL**: `POST /api/v1/billing/invoices/{uuid}/payments`
- **Payload**:
  ```json
  {
    "amount": 50.00,
    "payment_method": "cash"
  }
  ```
