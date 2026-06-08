# 09 — Roadmap & MVP Plan

> All sizing below is expressed as **scope**, **dependencies**, and **risk**, not calendar weeks.

## MVP <a id="mvp"></a>

The MVP is the smallest slice that lets a real café, salon, or small retail shop **replace their
existing POS** and pay us for the privilege.

### MVP scope (must-have)

| Area              | Included                                                                  |
| ----------------- | ------------------------------------------------------------------------- |
| Tenancy           | Signup, subdomain, trial, suspend, basic settings                         |
| Auth              | Email/password, 2FA optional, password reset, sessions, devices            |
| RBAC              | Owner / Manager / Cashier roles + policies                                 |
| Catalog           | Categories, brands, products, variants, barcodes, images, bulk import/export |
| Inventory         | Stock per warehouse, adjustments, low-stock alerts, suppliers, basic POs   |
| Sales/POS         | Web POS, cart, discounts, tax, cash + card (Stripe), receipts (PDF/email)  |
| Customers         | DB, basic loyalty (points), purchase history                              |
| Employees         | Profiles, clock-in/out, basic shifts                                       |
| Reports           | Sales, inventory, tax (PDF/Excel)                                          |
| Notifications     | Email (SES), in-app                                                        |
| Mobile (cashier)  | iOS + Android: login, POS, orders, basic offline                            |
| Billing           | Plans, Stripe Checkout, invoices, coupon codes, upgrade/downgrade          |
| Super-admin       | Tenants list, suspend, plans, revenue                                       |

### MVP non-scope (deferred)

* QR ordering, KDS, table management, waiter app (Phase 2)
* Website builder, blog, SEO (Phase 3)
* WhatsApp/SMS marketing, campaigns, segments (Phase 3)
* Payroll integration, biometric attendance (Phase 4)
* Gift cards, advanced returns (Phase 2)
* Custom domains with auto-TLS (Phase 2)
* Multi-currency at checkout / FX (Phase 4)
* SSO / SCIM (Phase 5)

### MVP exit criteria

* 25 paying tenants on Starter / Growth.
* ≥ 95% uptime over last 30 days.
* p95 `POST /orders` ≤ 400 ms warm.
* < 0.5% of orders need manual reconciliation.
* NPS ≥ 30 from first 25 customers.

## Phases <a id="phases"></a>

### Phase 0 — Foundations

* Monorepo, CI/CD, Terraform skeleton, dev/staging/prod environments.
* Tenancy primitives (resolver, scopes, signup).
* Identity (auth, RBAC, 2FA, audit log).
* Billing (plans, Stripe Checkout, webhooks, invoices, dunning).
* Observability baseline (logs, metrics, alerts).

**Risks:** custom domain + per-tenant TLS at scale; idempotency design.

### Phase 1 — MVP (commerce core)

* Catalog, Inventory, Sales/POS (web), Customers (basic loyalty), Employees (basic),
  Reports v1, Mobile app v1 (cashier flow), Super-admin v1.

### Phase 2 — Restaurant vertical

* Table management, QR ordering (public), KDS, menu modifiers, waiter app, kitchen routes,
  pay-by-link, course pacing.

### Phase 3 — Marketing + Website

* Website builder (themes, pages, blog, SEO), email marketing, SMS (Twilio/SNS), WhatsApp
  (Cloud API), campaigns, segments, automation triggers.

### Phase 4 — Operations depth

* Payroll integration (export + Gusto/Razorpay), biometric attendance, leave workflows,
  multi-currency, FX, advanced reports (cohorts, LTV), advanced returns + gift cards.

### Phase 5 — Enterprise + ecosystem

* SSO (SAML/OIDC), SCIM, audit-log streaming, dedicated DB tier, multi-region read replicas,
  white-label, partner portal, public API marketplace.

## Risks register

| Risk                                   | Severity | Mitigation                                                |
| -------------------------------------- | -------- | --------------------------------------------------------- |
| Cross-tenant data leak                 | High     | Global scopes, PHPStan rule, automated negative tests     |
| Payment-flow regression                | High     | Idempotency, contract tests against Stripe + Adyen mocks   |
| Hardware integration (printers, scanners, terminals) | Med  | Abstraction layer + per-vendor adapters + matrix testing  |
| Migrating heavy tenant to dedicated DB | Med      | Online schema-aware copy + read-through cutover           |
| Cost spike from Aurora ACU misconfig   | Med      | Budgets, alarms, capacity reviews monthly                  |
| Compliance (PCI / SOC 2 audit)         | Med      | Stripe-managed PCI scope, SOC 2 controls from day 1       |

## Team shape (suggested)

* 1 Product Lead, 1 Designer
* 2 Backend (Laravel), 2 Frontend (React), 1 Mobile (RN), 1 DevOps/SRE, 1 QA
* Part-time: BI/data, security, finance/RevOps
