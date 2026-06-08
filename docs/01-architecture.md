# 01 — Software Architecture

## 1. Goals & non-functional requirements

| Concern              | Target                                                                 |
| -------------------- | ---------------------------------------------------------------------- |
| Availability         | 99.95% (multi-AZ, ALB + ECS auto-recover)                              |
| Latency (API p95)    | ≤ 250 ms in-region; ≤ 600 ms cross-region                              |
| RPO / RTO            | RPO ≤ 5 min (Aurora backtrack), RTO ≤ 30 min                           |
| Tenant isolation     | Logical (default) + Physical (enterprise opt-in)                       |
| Scale target         | 1,000 tenants → 50,000 tenants without re-architecture                 |
| Security             | SOC 2 Type II ready, PCI-DSS via Stripe/Adyen tokenisation             |
| Observability        | Centralised logs (CloudWatch + OpenSearch), traces (X-Ray), RUM        |

## 2. Architectural style

Modular **majestic monolith** for the backend (Laravel 12) + **independent SPAs** for admin and
storefront + **React Native** mobile. The monolith is split into bounded **modules** (Domain-Driven
Design) so we can extract microservices later without rewriting the model.

```
┌──────────────────────────────────────────────────────────────────────────────┐
│                              CLIENTS                                         │
│  React Admin SPA   │   React Native App   │  Public storefront  │  3rd-party │
└─────────┬──────────────────┬──────────────────────┬──────────────┬──────────┘
          │ JWT/Sanctum      │ JWT                  │  REST        │  REST + Webhooks
┌─────────▼──────────────────▼──────────────────────▼──────────────▼──────────┐
│                    API GATEWAY (ALB + Laravel /api)                          │
│  ┌───────────────────────────────────────────────────────────────────────┐   │
│  │ HTTP middleware: TenantResolver → Auth → RateLimit → Audit → CORS     │   │
│  └───────────────────────────────────────────────────────────────────────┘   │
│                                                                              │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐             │
│  │ Identity    │ │ Catalog     │ │ Sales/POS   │ │ Inventory   │             │
│  └─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘             │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐             │
│  │ Customers   │ │ Restaurant  │ │ Marketing   │ │ Reporting   │             │
│  └─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘             │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐             │
│  │ Billing/Subs│ │ Website     │ │ Notifications│ │ Admin/Tenants│            │
│  └─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘             │
└──────────────┬──────────────────────────────────────────────┬───────────────┘
               │                                              │
       ┌───────▼────────┐                          ┌──────────▼─────────┐
       │ Redis          │                          │ MySQL/Aurora       │
       │ - cache        │                          │ - landlord DB      │
       │ - queue        │                          │ - tenant rows      │
       │ - session      │                          │ - read replica     │
       │ - rate limit   │                          └────────────────────┘
       └────────────────┘
               │
       ┌───────▼────────────────────────────────────────────────────────┐
       │ Async workers (Horizon): mail, sms, push, webhooks, exports,   │
       │ subscription billing, low-stock alerts, daily KPIs.            │
       └────────────────────────────────────────────────────────────────┘
               │
       ┌───────▼────────────────────────────────────────────────────────┐
       │ S3 (uploads, exports, backups)   SES (email)                   │
       │ SNS (push, SMS to vendor)        EventBridge (scheduled jobs)  │
       │ CloudFront (admin & storefront)  Athena/QuickSight (BI)        │
       └────────────────────────────────────────────────────────────────┘
```

## 3. Bounded modules (Laravel namespaces)

Each module lives in `backend/app/Modules/<Module>` with its own
`Models / Services / Controllers / Requests / Resources / Events / Listeners / Policies`.

| Module           | Owns                                                                          |
| ---------------- | ----------------------------------------------------------------------------- |
| `Identity`       | Users, roles, permissions, 2FA, sessions, devices, audit log                  |
| `Tenancy`        | Tenants, subdomains, custom domains, feature flags, tenant settings           |
| `Billing`        | Plans, subscriptions, invoices, coupons, payment methods, dunning             |
| `Catalog`        | Categories, brands, products, variants, attributes, images, barcodes          |
| `Inventory`      | Stock, warehouses, transfers, adjustments, suppliers, purchase orders         |
| `Sales`          | POS sessions, carts, orders, payments, refunds, returns, registers, receipts  |
| `Customers`      | Customer DB, loyalty points, membership, wallet, segments                     |
| `Employees`      | Profiles, attendance, leave, shifts, payroll export                           |
| `Restaurant`     | Tables, QR ordering, KDS tickets, courses, modifiers                          |
| `Retail`         | Gift cards, barcode workflows, returns                                        |
| `Website`        | Themes, pages, blog, SEO, forms                                               |
| `Marketing`      | Campaigns, email/SMS/WhatsApp, segments, coupons                              |
| `Reporting`      | Aggregations, exports, dashboards                                             |
| `Notifications`  | Channels (mail, SMS, WhatsApp, push), templates, delivery log                 |
| `Admin`          | Super-admin functions: tenants, plans, revenue, tickets, suspensions          |

## 4. Cross-cutting concerns

| Concern         | Component                                                                  |
| --------------- | -------------------------------------------------------------------------- |
| AuthN           | Laravel Sanctum (web/SPA), Personal Access Tokens (mobile + 3rd-party)     |
| AuthZ           | Spatie `laravel-permission` w/ tenant scoping + Policies                   |
| Tenancy         | Custom `TenantResolver` middleware + `BelongsToTenant` trait & global scope|
| Cache           | Redis tagged caches per-tenant (`tenant:{id}:*`)                           |
| Queue           | Redis-driven Horizon, isolated queues per priority (`high`, `default`, `low`) |
| Search          | MySQL FULLTEXT (MVP) → OpenSearch (post-MVP for catalog & customer search) |
| Files           | S3 via `league/flysystem-aws-s3-v3`, signed URLs, image variants via Lambda|
| Realtime        | Laravel Reverb (WebSockets) for KDS, POS sync, dashboards                  |
| Background sync | Mobile uses an outbox pattern → REST sync endpoint on reconnect            |
| Idempotency     | `Idempotency-Key` header on POST `/orders`, `/payments`, `/refunds`        |
| Observability   | OpenTelemetry → X-Ray, structured JSON logs → CloudWatch → OpenSearch       |
| Feature flags   | `tenants.feature_flags` JSON column + Laravel Pennant                      |
| Webhooks (out)  | `tenants → webhook_endpoints` with HMAC signing + delivery log + retries   |

## 5. Sequence — "Cashier completes a sale"

```mermaid
sequenceDiagram
  participant POS as POS UI
  participant API as Laravel API
  participant DB as MySQL
  participant Q as Redis (queue)
  participant W as Worker
  participant SES as SES
  participant Stripe as Stripe

  POS->>API: POST /orders (Idempotency-Key)
  API->>DB: BEGIN; insert order, items, decrement stock
  API->>Stripe: charge token (card) [optional]
  Stripe-->>API: payment_intent succeeded
  API->>DB: insert payment, COMMIT
  API->>Q: dispatch ReceiptEmailJob, LoyaltyAccrualJob, KDSPushJob
  API-->>POS: 201 OrderResource (with receipt URL)
  W->>SES: send receipt
  W->>POS: WebSocket "order.created" (KDS, dashboard)
```

## 6. Technology choices & rationale

| Choice            | Why                                                                         |
| ----------------- | --------------------------------------------------------------------------- |
| Laravel 12        | Mature, batteries-included, fastest path to a real product                  |
| Sanctum + PAT     | One auth lib for cookie-SPA (admin) and token (mobile, integrations)        |
| Aurora MySQL      | Serverless v2 scales to thousands of small tenants; backtrack = RPO insurance |
| Redis (ElastiCache)| Single primitive for cache, queue, session, locks, rate limit              |
| ECS Fargate       | No node ops; per-tenant cost predictable; easy blue/green                   |
| React + Vite      | Fast DX, fits a TS design system; SSR not required for admin               |
| React Native      | One codebase, Android first (SMB market), iOS parity                       |
| Tailwind + shadcn | Consistent design system without a long custom-component build              |
| Terraform         | Cloud-agnostic-ish, declarative, modules per environment                   |
| GitHub Actions    | Native to where the code lives; OIDC into AWS, no static creds              |

## 7. Acceptance criteria for the MVP architecture

* A tenant can be onboarded end-to-end (signup → subdomain → first sale) in < 5 minutes.
* Adding a new tenant requires **zero infra changes**.
* Promoting a tenant to a dedicated DB requires **one CLI command** and no code changes.
* Cold-start of a queue worker on a new region is < 60 s.
* p95 read latency of `GET /products?per_page=50` is < 200 ms with a warm cache.
* All write endpoints accept `Idempotency-Key`; retries never double-charge or double-decrement.
