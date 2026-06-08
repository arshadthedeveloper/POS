# 03 — Database Design

## 1. Conventions

* InnoDB, `utf8mb4_0900_ai_ci`, `BIGINT UNSIGNED` PKs, `id` as PK.
* Every business table has `tenant_id BIGINT UNSIGNED NOT NULL` with a composite index
  `(tenant_id, …)` matching the common query pattern.
* `created_at`, `updated_at`, `deleted_at` (soft deletes where appropriate).
* Monetary fields: `DECIMAL(15,4)` storing the **smallest unit ×10⁴** to avoid float drift.
* Foreign keys are enforced; cascade behaviour is **explicit** per relationship.
* JSON columns (`settings`, `meta`, `feature_flags`) use MySQL 8 JSON functions + generated
  columns for indexed paths.

## 2. ER overview

```mermaid
erDiagram
  TENANTS ||--o{ USERS              : "has"
  TENANTS ||--o{ OUTLETS            : "has"
  TENANTS ||--o{ SUBSCRIPTIONS      : "has"
  PLANS   ||--o{ SUBSCRIPTIONS      : "drives"
  SUBSCRIPTIONS ||--o{ INVOICES     : "bills"
  TENANTS ||--o{ ROLES              : "scopes"
  ROLES   ||--o{ ROLE_USER          : "assigned to"
  USERS   ||--o{ ROLE_USER          : "has"
  TENANTS ||--o{ PRODUCTS           : "owns"
  PRODUCTS ||--o{ PRODUCT_VARIANTS  : "has"
  CATEGORIES ||--o{ PRODUCTS        : "groups"
  BRANDS ||--o{ PRODUCTS            : "tags"
  WAREHOUSES ||--o{ STOCK_LEVELS    : "holds"
  PRODUCT_VARIANTS ||--o{ STOCK_LEVELS : "has"
  OUTLETS ||--o{ REGISTERS          : "houses"
  REGISTERS ||--o{ POS_SESSIONS     : "opens"
  POS_SESSIONS ||--o{ ORDERS        : "rings"
  ORDERS ||--o{ ORDER_ITEMS         : "contains"
  ORDERS ||--o{ PAYMENTS            : "settled by"
  ORDERS ||--o{ REFUNDS             : "may refund"
  CUSTOMERS ||--o{ ORDERS           : "places"
  CUSTOMERS ||--o{ LOYALTY_LEDGER   : "earns"
  CUSTOMERS ||--o{ WALLETS          : "owns"
  SUPPLIERS ||--o{ PURCHASE_ORDERS  : "fulfils"
  PURCHASE_ORDERS ||--o{ PO_ITEMS   : "lines"
  TABLES ||--o{ ORDERS              : "seated at"
  KDS_TICKETS ||--|| ORDERS         : "renders"
```

## 3. Core table specifications

### 3.1 Landlord (cross-tenant) tables

| Table                  | Purpose                                                            |
| ---------------------- | ------------------------------------------------------------------ |
| `tenants`              | Business account, subdomain, custom domain, status, feature flags  |
| `tenant_databases`     | (optional) per-tenant DB connection for dedicated-DB tenants        |
| `plans`                | Subscription plans (Starter, Growth, Enterprise)                   |
| `plan_features`        | Limits/flags per plan (outlets, users, monthly orders, modules)    |
| `subscriptions`        | Tenant → plan, status, trial_ends_at, current_period_end           |
| `invoices`             | Issued invoices (line items in `invoice_items`)                    |
| `coupons`              | Discount codes (percent/fixed, redemption limit, applies_to)       |
| `support_tickets`      | Super-admin support inbox per tenant                               |
| `audit_log`            | Append-only, both landlord + tenant events                          |
| `system_settings`      | Platform-wide flags                                                |

### 3.2 Tenant-scoped tables (every row has `tenant_id`)

#### Identity & access
* `users` (`tenant_id, email, password, phone, locale, status, 2fa_secret, last_login_at`)
* `roles`, `permissions`, `role_user`, `permission_role` (Spatie)
* `user_sessions` (device, user agent, ip, last_seen_at, revoked_at)
* `user_devices` (push token, platform, fingerprint)

#### Locations
* `outlets` (`name, address, currency, timezone, default_warehouse_id`)
* `warehouses` (`name, outlet_id?, type [main|outlet|transit]`)
* `registers` (`outlet_id, name, default_printer`)

#### Catalog
* `categories` (nested set: `lft`, `rgt`, `depth`, `parent_id`)
* `brands` (`name, slug, logo_path`)
* `products` (`category_id, brand_id, name, slug, description, type [simple|variant|service|composite], track_inventory, tax_class_id`)
* `product_variants` (`product_id, sku, barcode, attributes JSON, price, cost, weight`)
* `product_images` (`product_id, path, position, alt`)
* `product_attributes`, `product_attribute_values`
* `barcodes` (`variant_id, code, type [ean13|upc|code128|qr]`)
* `tax_classes`, `tax_rates` (jurisdiction → rate, compound, inclusive)

#### Inventory
* `stock_levels` (`variant_id, warehouse_id, on_hand, reserved`)
* `stock_movements` (`variant_id, warehouse_id, type [sale|purchase|adjustment|transfer], qty, ref_type, ref_id, cost, user_id`)
* `suppliers` (`name, email, phone, address, payment_terms`)
* `purchase_orders` (`supplier_id, warehouse_id, status, expected_at, totals`)
* `purchase_order_items` (`po_id, variant_id, qty_ordered, qty_received, unit_cost`)
* `stock_transfers`, `stock_transfer_items`
* `inventory_adjustments`, `inventory_adjustment_items`

#### Sales
* `pos_sessions` (`register_id, user_id, opened_at, closed_at, opening_float, closing_float, expected_cash, cash_variance, status`)
* `orders` (`number, outlet_id, register_id, session_id, customer_id, status [open|completed|void|refunded], type [pos|qr|online|table], subtotal, discount, tax, tip, total, notes, channel`)
* `order_items` (`order_id, variant_id, name_snapshot, qty, unit_price, discount, tax, total, modifiers JSON, cost_snapshot`)
* `order_item_modifiers` (`order_item_id, modifier_id, name, price`)
* `payments` (`order_id, method [cash|card|upi|wallet|giftcard|split], amount, currency, gateway, gateway_ref, status, captured_at`)
* `refunds` (`order_id, amount, reason, method, gateway_ref, processed_by, processed_at`)
* `returns`, `return_items`
* `gift_cards` (`code, balance, currency, status`)

#### Customers
* `customers` (`name, email, phone, dob, address JSON, tags JSON, segment_id, default_outlet_id`)
* `loyalty_programs` (`name, rules JSON, points_per_currency, redemption_value`)
* `loyalty_ledger` (`customer_id, type [earn|redeem|adjust|expire], points, order_id?, expires_at`)
* `memberships` (`customer_id, plan_id, status, started_at, ends_at`)
* `customer_wallets` (`customer_id, currency, balance`)
* `wallet_transactions` (`wallet_id, type, amount, ref_type, ref_id`)

#### Employees
* `employees` (`user_id, code, designation, joined_at, base_salary, hourly_rate, outlet_id`)
* `attendance` (`employee_id, date, clock_in, clock_out, source [pos|mobile|biometric]`)
* `leaves` (`employee_id, type, from, to, status, approver_id`)
* `shifts` (`employee_id, outlet_id, start, end, role`)
* `payroll_runs`, `payroll_items`

#### Restaurant
* `tables` (`outlet_id, name, seats, area, status, qr_token`)
* `menu_modifiers`, `modifier_options`
* `kds_stations` (`outlet_id, name, prints_categories JSON`)
* `kds_tickets` (`order_id, station_id, status [new|firing|ready|served], fired_at, ready_at`)
* `kitchen_routes` (`category_id → station_id`)

#### Website / CMS
* `websites` (`tenant_id, theme_id, domain, status`)
* `website_pages` (`website_id, slug, title, blocks JSON, seo JSON, status`)
* `website_blogs`, `website_posts`
* `website_forms`, `website_form_submissions`

#### Marketing
* `campaigns` (`type [email|sms|whatsapp], audience_id, subject, body, schedule_at, status`)
* `audiences` (`name, filter JSON, count_cached`)
* `notification_log` (`channel, template, recipient, status, provider_ref, error`)

#### Reporting (materialised views / nightly aggregates)
* `daily_sales_aggregates` (`date, outlet_id, gross, discount, tax, net, orders, units`)
* `daily_product_aggregates`
* `daily_kpi_snapshots`

#### Webhooks / integrations
* `webhook_endpoints` (`url, events JSON, secret, status`)
* `webhook_deliveries` (`endpoint_id, event, payload, response_status, attempts, next_attempt_at`)

## 4. Indexing strategy

* Every `tenant_id` is the **first column** of every composite index.
* High-cardinality lookups: `(tenant_id, sku)`, `(tenant_id, barcode)`, `(tenant_id, customer_id, created_at DESC)`.
* Hot reporting paths: `orders (tenant_id, completed_at)`, `payments (tenant_id, captured_at)`,
  `stock_levels (tenant_id, variant_id, warehouse_id)` UNIQUE.
* Full-text indexes on `products(name, description)` and `customers(name, email, phone)` for MVP.
* Partitioning (post-MVP) on `orders`, `payments`, `audit_log`, `notification_log` by
  `RANGE (YEAR(created_at))`.

## 5. Concurrency & consistency

* **Stock decrement** uses `SELECT ... FOR UPDATE` inside the order transaction, or an atomic
  `UPDATE stock_levels SET on_hand = on_hand - :qty WHERE on_hand >= :qty AND id = :id`.
* Order numbers per-outlet use `SELECT FOR UPDATE` on `outlets.next_order_number` (or a
  Redis `INCR` for hot tenants).
* Optimistic concurrency on `products` and `customers` via a `version` column.

## 6. Retention & archival

| Data                        | Hot (DB)    | Warm (S3/Athena)   | Cold / Purge          |
| --------------------------- | ----------- | ------------------ | --------------------- |
| Orders / payments           | 24 months   | 7 years (Glacier)  | Per local tax law     |
| Stock movements             | 24 months   | 7 years            | Per accounting law    |
| Audit log                   | 12 months   | 5 years            | Per SOC 2             |
| Notification log            | 90 days     | 1 year             | Hard-delete           |
| Webhook deliveries          | 30 days     | 90 days            | Hard-delete           |

A nightly `database:archive` Artisan command exports rows older than the hot window to
Parquet on S3, then deletes from the OLTP DB.
