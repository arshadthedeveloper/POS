# 07 — User Flow Diagrams

## 1. Tenant onboarding

```mermaid
flowchart TD
  A[Visit mypos.com] --> B[Click "Start free trial"]
  B --> C[Choose plan: Starter / Growth / Enterprise]
  C --> D[Form: business name, email, phone, country, subdomain]
  D --> E{Subdomain available?}
  E -- No --> D
  E -- Yes --> F[Create user + tenant + 14-day trial subscription]
  F --> G[Seed: roles, default outlet, register, tax class, sample products]
  G --> H[Send verification email + welcome SMS]
  H --> I[Redirect to acme.mypos.com/onboarding]
  I --> J[Wizard: business info → outlet → tax → currency → payment provider]
  J --> K[POS unlocked]
```

## 2. Cashier — Ring up a sale

```mermaid
flowchart TD
  A[Cashier opens POS] --> B{Session open?}
  B -- No --> C[Open session: enter opening float]
  B -- Yes --> D[Main POS screen]
  C --> D
  D --> E[Scan barcode / search / tap category tile]
  E --> F[Item added to cart]
  F --> G{More items?}
  G -- Yes --> E
  G -- No --> H[Apply discount / loyalty]
  H --> I[Choose payment method]
  I --> J{Method}
  J -- Cash --> K[Enter tendered → change calc]
  J -- Card --> L[Tap/insert card on terminal]
  J -- UPI --> M[Show dynamic QR]
  J -- Split --> N[Add multiple payments]
  K --> O[Persist order + payments]
  L --> O
  M --> O
  N --> O
  O --> P[Print/email receipt; loyalty accrual; KDS push if restaurant]
  P --> D
```

## 3. Restaurant — QR ordering

```mermaid
flowchart TD
  A[Guest scans QR at table T7] --> B[Open https://acme.mypos.com/qr/abcd]
  B --> C[Public menu loads (cached at CloudFront)]
  C --> D[Guest adds items, optional modifiers]
  D --> E[Place order — no auth required]
  E --> F[Order created with type=qr, table_id=T7]
  F --> G[KDS ticket fired by kitchen route]
  G --> H[Waiter app gets push notification]
  H --> I[Food prepared → KDS marks ready]
  I --> J[Waiter serves; table marked "served"]
  J --> K[Guest can pay via QR (Stripe Pay-by-Link) or at till]
```

## 4. Owner — Receive purchase order

```mermaid
flowchart TD
  A[Owner creates PO for supplier] --> B[Add line items + costs]
  B --> C[Send PO email to supplier (SES)]
  C --> D[Goods arrive at warehouse]
  D --> E[Open PO → "Receive"]
  E --> F[Scan barcodes or edit quantities]
  F --> G[Submit (Idempotency-Key)]
  G --> H[stock_levels.on_hand += qty; stock_movements logged; PO status updated]
  H --> I{Fully received?}
  I -- Yes --> J[PO status = closed]
  I -- No --> K[PO status = partial]
```

## 5. Super-admin — Suspend a tenant for non-payment

```mermaid
flowchart TD
  A[Stripe webhook: invoice.payment_failed] --> B[Mark subscription past_due]
  B --> C[Dunning emails: day 1, 3, 7]
  C --> D{Paid by day 14?}
  D -- Yes --> E[Mark active]
  D -- No --> F[Auto-suspend tenant; login blocked; data retained]
  F --> G[Super-admin can manually un-suspend or extend]
  G --> H{Resolved in 30 days?}
  H -- Yes --> E
  H -- No --> I[Schedule TenantPurgeJob (90-day grace)]
```

## 6. Mobile cashier — Offline sale + sync

```mermaid
flowchart TD
  A[Cashier opens mobile POS] --> B[Network OK?]
  B -- Yes --> C[Online mode: live sync]
  B -- No --> D[Offline mode: writes to local SQLite outbox]
  D --> E[Cashier completes sale → local order id]
  E --> F[Outbox row: action=create_order, payload, idempotency_key]
  F --> G[Connectivity returns]
  G --> H[Sync engine: POST each outbox row in order]
  H --> I{Server response}
  I -- 201 --> J[Map local id → server id; clear outbox]
  I -- 409 conflict --> K[Resolve via merge rules; user prompt if needed]
  I -- 5xx --> L[Exponential backoff retry]
```
