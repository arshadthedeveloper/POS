# 02 — Multi-Tenant Architecture

## 1. Tenancy strategy

We use a **hybrid model**:

| Tier             | Strategy                       | Cost / tenant | Use for                                 |
| ---------------- | ------------------------------ | ------------- | --------------------------------------- |
| **Standard**     | Single DB, shared schema, `tenant_id` discriminator | Lowest | Starter / Growth plans (≥ 95% of base) |
| **Dedicated DB** | Per-tenant database, shared app | Medium       | Enterprise plan, regulated industries   |
| **Dedicated stack** (future) | Per-tenant ECS service + DB | Highest      | Whales (white-label, custom SLA)       |

The application is written so that **the call site is identical** in all three cases — only the
connection resolver changes.

## 2. Tenant resolution

Resolution order, executed in `ResolveTenant` middleware:

1. **Header**: `X-Tenant-Id: <uuid>` (used by mobile + 3rd-party integrations).
2. **JWT claim**: `tenant_id` baked into Sanctum personal access tokens.
3. **Custom domain**: lookup `tenants.custom_domain = Host`.
4. **Subdomain**: parse `Host`, match `tenants.subdomain` (e.g. `acme.mypos.com → acme`).
5. **Super-admin host** (`admin.mypos.com`): no tenant, super-admin context.

Resolved tenant is stored in a request-scoped singleton (`app(TenantManager::class)`) and as a
context object on the current authenticated user. **All queries** through Eloquent models that
use the `BelongsToTenant` trait are auto-scoped via a global scope.

```php
// Pseudo-code
public function handle(Request $r, Closure $next) {
    $tenant = $this->resolveFromHeader($r)
        ?? $this->resolveFromToken($r)
        ?? $this->resolveFromHost($r);

    abort_unless($tenant && $tenant->status === 'active', 404, 'Tenant not found');
    abort_if($tenant->isSuspended(), 423, 'Tenant suspended');

    app(TenantManager::class)->setCurrent($tenant);
    Config::set('database.connections.tenant', $tenant->connectionConfig());
    DB::purge('tenant');

    return $next($r);
}
```

## 3. Data isolation

### Standard (shared schema)

* Every business-data table has `tenant_id BIGINT UNSIGNED NOT NULL` with a composite index
  `(tenant_id, <natural keys>)`.
* `BelongsToTenant` trait adds:
  * A `creating` event that fills `tenant_id` from `TenantManager`.
  * A global scope `WHERE tenant_id = ?`.
  * A policy guard that refuses cross-tenant writes (`tenant_id` immutable).
* Database user has **no privilege** to disable scopes; tests that bypass scopes use a
  per-tenant connection alias.

### Dedicated DB

* `tenant_databases` table maps `tenant_id → connection (host, port, db, user, kms_key_arn)`.
* On request, we set `Config::set('database.connections.tenant', ...)` and switch the default
  connection for the request lifecycle.
* Migrations run against every tenant DB through `php artisan tenants:migrate`.

### Storage isolation

* S3 prefix per tenant: `s3://mypos-uploads/tenants/{tenant_uuid}/...`.
* IAM policies on signed-URL endpoints enforce prefix scoping.
* Backups: `mysqldump` per-tenant nightly → `s3://mypos-backups/{date}/{tenant}.sql.gz`,
  KMS-encrypted, lifecycle 30/90/365 days.

### Cache & queue isolation

* Cache keys are prefixed `tenant:{id}:...` and use Redis tags for bulk invalidation.
* Queue payloads carry `tenant_id`; the job middleware re-binds `TenantManager` before
  executing the job body. Heavy tenants get their own queue (`tenant:{id}:default`) and
  a dedicated Horizon supervisor.

## 4. Subdomain & custom domain

| Step                          | Implementation                                                          |
| ----------------------------- | ----------------------------------------------------------------------- |
| Wildcard DNS                  | `*.mypos.com` → CloudFront → ALB                                        |
| Wildcard cert                 | ACM `*.mypos.com` (DNS-validated, auto-renew)                           |
| Custom domain onboarding      | Tenant adds `shop.acme.com` → status `pending_dns` → CNAME instructions |
| Custom domain validation      | Background job polls DNS until CNAME points to `acme.mypos.com`         |
| Custom domain TLS             | ACM cert per custom domain (DNS or HTTP-01 via Route53), attached to    |
|                               | CloudFront via Lambda@Edge SNI mapper or per-tenant CloudFront alt name |
| Force HTTPS                   | CloudFront → redirect HTTP → HTTPS, HSTS preload                        |

## 5. Onboarding flow

```mermaid
flowchart LR
  A[Marketing site signup] --> B[Choose plan + trial]
  B --> C[Create user + tenant row]
  C --> D[Subdomain reservation<br/>e.g. acme.mypos.com]
  D --> E[Provision starter data:<br/>roles, default outlet,<br/>sample products]
  E --> F[Send welcome email + SMS]
  F --> G[Redirect to acme.mypos.com<br/>onboarding wizard]
  G --> H[Wizard: business info,<br/>outlet, tax, currency,<br/>payment provider]
  H --> I[Ready — POS unlocked]
```

* **Reserved subdomains**: `www`, `api`, `admin`, `app`, `status`, `mail`, `cdn`, `docs`,
  `help`, `blog`, `partners`, `dev`, `staging`, `internal`, etc. Stored in
  `config/tenancy.reserved_subdomains`.
* **Subdomain rules**: `[a-z0-9-]{3,32}`, must not start/end with hyphen.

## 6. Plan enforcement

A **Feature Gate** service evaluates per-tenant entitlements derived from the subscription's
plan + add-ons:

```php
Gate::allows('feature:outlets.create')
Gate::allows('feature:users.create')
Gate::allows('feature:reports.advanced')
Gate::allows('feature:website.builder')
```

Limits (outlets, users, products, monthly orders) are enforced at the controller layer **and**
re-checked in the FE before showing CTAs. Soft-limits trigger upgrade prompts; hard-limits block
the action and link to the billing page.

## 7. Suspension & deletion

| State          | Behaviour                                                                       |
| -------------- | ------------------------------------------------------------------------------- |
| `active`       | Normal                                                                          |
| `past_due`     | Banner + email; reads OK; writes OK for 7 days                                  |
| `suspended`    | Login blocked, API returns 423; data retained for 30 days                       |
| `deleting`     | Soft-deleted; cron purges PII fields after grace period                         |
| `deleted`      | Row hard-deleted from indexable tables; backups expire per retention policy     |

GDPR/CCPA "right to be forgotten": triggers `TenantPurgeJob` that walks every module and either
nulls PII or deletes the row, then writes a tamper-evident receipt to `audit_log`.

## 8. Testing tenancy

* `RefreshDatabase` + `WithTenant($subdomain)` Pest trait.
* Cross-tenant access tests (negative): seed two tenants, switch context, assert 404.
* Static analysis (PHPStan rule) flags any Eloquent query against a tenant-scoped model that
  bypasses the global scope (`->withoutGlobalScopes()`).
