# 04 — API Design

## 1. Principles

* **REST** + JSON, resource-oriented, plural nouns: `/v1/products`, `/v1/orders`.
* **Versioned** in the URL: `/v1`, `/v2`. Breaking changes bump the major.
* **Tenant scope** is implicit (subdomain or token), never in the URL. Cross-tenant admin
  endpoints live under `/v1/admin/...` and require super-admin role.
* **Auth**: `Authorization: Bearer <token>` (Sanctum PAT) for mobile + integrations;
  cookie-based session for the admin SPA on same root domain.
* **Idempotency**: `Idempotency-Key` header required on `POST /orders`, `/payments`, `/refunds`,
  `/purchase-orders/{id}/receive`.
* **Pagination**: cursor by default (`?cursor=...&per_page=50`); page-based opt-in
  (`?page=1&per_page=50`). Max `per_page=200`.
* **Filtering**: `filter[status]=completed&filter[created_at][gte]=2026-01-01`.
* **Sparse fieldsets**: `?fields[products]=id,name,price`.
* **Includes**: `?include=variants,brand,category`.
* **Sorting**: `?sort=-created_at,name`.
* **Errors**: RFC 7807 problem+json.
* **Rate limit**: 600 req/min/user, 60 req/min for anonymous; headers
  `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `Retry-After`.

## 2. Standard error envelope

```http
HTTP/1.1 422 Unprocessable Entity
Content-Type: application/problem+json

{
  "type": "https://docs.mypos.com/errors/validation",
  "title": "Validation failed",
  "status": 422,
  "code": "validation_failed",
  "errors": {
    "name": ["The name field is required."],
    "variants.0.sku": ["SKU already exists for this tenant."]
  },
  "request_id": "01J7ZXKQX7T0M2H4S2J7B1F4G7"
}
```

## 3. Resource map (selected)

| Resource                | Methods                                      |
| ----------------------- | -------------------------------------------- |
| `/v1/auth/login`        | POST                                         |
| `/v1/auth/2fa/verify`   | POST                                         |
| `/v1/auth/logout`       | POST                                         |
| `/v1/auth/me`           | GET                                          |
| `/v1/tenants/current`   | GET, PATCH                                   |
| `/v1/outlets`           | GET, POST, GET/{id}, PATCH/{id}, DELETE/{id} |
| `/v1/registers`         | GET, POST, …                                 |
| `/v1/categories`        | GET, POST, …                                 |
| `/v1/brands`            | GET, POST, …                                 |
| `/v1/products`          | GET, POST, …                                 |
| `/v1/products/{id}/variants` | GET, POST, …                            |
| `/v1/products/import`   | POST (CSV upload → job)                      |
| `/v1/products/export`   | POST (returns job id; pull from `/v1/exports/{id}`) |
| `/v1/inventory/stock`   | GET                                          |
| `/v1/inventory/adjustments` | GET, POST                                |
| `/v1/inventory/transfers`   | GET, POST, …                             |
| `/v1/suppliers`         | GET, POST, …                                 |
| `/v1/purchase-orders`   | GET, POST, …                                 |
| `/v1/customers`         | GET, POST, …                                 |
| `/v1/customers/{id}/loyalty` | GET                                     |
| `/v1/sessions`          | GET, POST (open), POST/{id}/close            |
| `/v1/orders`            | GET, POST, GET/{id}, POST/{id}/void          |
| `/v1/orders/{id}/payments`  | POST                                     |
| `/v1/orders/{id}/refunds`   | POST                                     |
| `/v1/orders/{id}/receipt`   | GET (PDF/HTML/email)                     |
| `/v1/employees`         | GET, POST, …                                 |
| `/v1/attendance`        | GET, POST                                    |
| `/v1/shifts`            | GET, POST, …                                 |
| `/v1/tables`            | GET, POST, …                                 |
| `/v1/qr/order/{token}`  | GET (public, no auth)                        |
| `/v1/kds/tickets`       | GET, PATCH                                   |
| `/v1/reports/sales`     | GET                                          |
| `/v1/reports/inventory` | GET                                          |
| `/v1/reports/pnl`       | GET                                          |
| `/v1/reports/tax`       | GET                                          |
| `/v1/website/pages`     | GET, POST, …                                 |
| `/v1/campaigns`         | GET, POST, …                                 |
| `/v1/webhooks/endpoints`| GET, POST, …                                 |
| `/v1/billing/subscriptions` | GET, POST, PATCH                         |
| `/v1/billing/invoices`  | GET                                          |
| `/v1/billing/coupons/apply` | POST                                     |

### Super-admin
| Resource                       | Methods            |
| ------------------------------ | ------------------ |
| `/v1/admin/tenants`            | GET, POST, …       |
| `/v1/admin/tenants/{id}/suspend` | POST             |
| `/v1/admin/plans`              | GET, POST, …       |
| `/v1/admin/coupons`            | GET, POST, …       |
| `/v1/admin/revenue`            | GET                |
| `/v1/admin/support/tickets`    | GET, POST, …       |

## 4. Example — Create an order

```http
POST /v1/orders HTTP/1.1
Host: api.mypos.com
Authorization: Bearer eyJ...
Idempotency-Key: 01J7ZXKQX7T0M2H4S2J7B1F4G7
Content-Type: application/json

{
  "outlet_id": 12,
  "register_id": 3,
  "session_id": 88,
  "customer_id": 4521,
  "type": "pos",
  "items": [
    { "variant_id": 901, "qty": 2, "unit_price": 4.50, "modifiers": [] },
    { "variant_id": 902, "qty": 1, "unit_price": 12.00, "discount": 1.00 }
  ],
  "discounts": [{ "type": "percent", "value": 5, "reason": "Loyalty" }],
  "tip": 1.50,
  "payments": [
    { "method": "card", "amount": 21.50, "gateway": "stripe", "token": "tok_..." }
  ]
}
```

Response `201 Created`:

```json
{
  "data": {
    "id": 100001,
    "number": "ACME-000123",
    "status": "completed",
    "totals": { "subtotal": 21.00, "discount": 1.05, "tax": 1.55, "tip": 1.50, "total": 23.00 },
    "items": [...],
    "payments": [...],
    "receipt_url": "https://api.mypos.com/v1/orders/100001/receipt"
  }
}
```

## 5. Webhooks (outbound)

Events: `order.created`, `order.completed`, `order.refunded`, `inventory.low_stock`,
`customer.created`, `subscription.updated`, `invoice.paid`.

Delivery: HTTPS POST, headers:
```
X-MyPOS-Event: order.completed
X-MyPOS-Delivery: 01J7ZXKQX7T0M2H4S2J7B1F4G7
X-MyPOS-Signature: t=1717850000,v1=hex(hmac_sha256(secret, t + "." + body))
```
Retries: 1m, 5m, 30m, 2h, 12h, 24h (max 6 attempts). Manual replay via dashboard.

## 6. OpenAPI

The spec is published at `/v1/openapi.json` (generated by `darkaonline/l5-swagger`) and rendered
at `/v1/docs`. CI fails the build if the generated spec doesn't match the committed copy in
`backend/docs/openapi.json`.

## 7. Versioning policy

* Additive changes (new fields, new endpoints) → same major.
* Breaking changes → `/v2`, both versions run side-by-side for **≥ 12 months**.
* Each version has its own `Api/V{n}` controller namespace, requests, and resources.
