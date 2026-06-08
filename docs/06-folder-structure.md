# 06 — Folder Structure

## Monorepo

```
mypos/
├── docs/                       # All architecture & design docs
├── backend/                    # Laravel 12 API
├── admin/                      # React.js Admin Panel (Vite + TS + Tailwind + shadcn)
├── mobile/                     # React Native (TS) app
├── infrastructure/
│   ├── terraform/              # AWS IaC
│   └── docker/                 # docker-compose for local dev
├── .github/workflows/          # CI/CD
└── README.md
```

## `backend/` (Laravel 12, modular DDD)

```
backend/
├── app/
│   ├── Console/Commands/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   │   ├── ResolveTenant.php
│   │   │   ├── EnforcePlanLimits.php
│   │   │   ├── IdempotencyKey.php
│   │   │   └── AuditRequest.php
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Modules/
│   │   ├── Identity/
│   │   │   ├── Models/        (User, Role, Permission, Device, Session)
│   │   │   ├── Http/Controllers/Api/V1/
│   │   │   ├── Http/Requests/
│   │   │   ├── Http/Resources/
│   │   │   ├── Services/
│   │   │   ├── Policies/
│   │   │   ├── Events/ Listeners/
│   │   │   └── routes.php
│   │   ├── Tenancy/
│   │   ├── Billing/
│   │   ├── Catalog/
│   │   ├── Inventory/
│   │   ├── Sales/
│   │   ├── Customers/
│   │   ├── Employees/
│   │   ├── Restaurant/
│   │   ├── Retail/
│   │   ├── Website/
│   │   ├── Marketing/
│   │   ├── Reporting/
│   │   ├── Notifications/
│   │   └── Admin/
│   ├── Providers/
│   ├── Support/                # cross-cutting helpers (Money, Cursor, Hashids…)
│   └── Tenancy/                # TenantManager, BelongsToTenant trait, scopes
├── bootstrap/
├── config/
│   ├── tenancy.php
│   ├── modules.php
│   └── …
├── database/
│   ├── migrations/             # Landlord + tenant migrations
│   │   ├── landlord/
│   │   └── tenant/
│   ├── seeders/
│   └── factories/
├── routes/
│   ├── api.php                 # mounts module route files
│   ├── web.php
│   └── channels.php
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── Pest.php
├── docs/openapi.json
├── composer.json
└── phpunit.xml
```

### Why a `Modules/` folder?

* Each module is **self-contained** (models, controllers, services, routes, policies, events).
* Module service providers auto-register their routes (`routes.php`), policies, and event
  listeners. The bootstrap reads `config/modules.php` to enable/disable modules per environment.
* When a module outgrows the monolith (e.g. Reporting → its own service), extraction is a
  rename, not a rewrite.

## `admin/` (React 18 + Vite + TypeScript)

```
admin/
├── src/
│   ├── app/
│   │   ├── router.tsx
│   │   ├── providers.tsx
│   │   └── store.ts            # zustand / TanStack Query client
│   ├── pages/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── pos/
│   │   ├── catalog/{products,categories,brands}/
│   │   ├── inventory/
│   │   ├── sales/
│   │   ├── customers/
│   │   ├── employees/
│   │   ├── restaurant/
│   │   ├── retail/
│   │   ├── website/
│   │   ├── marketing/
│   │   ├── reports/
│   │   ├── settings/
│   │   ├── billing/
│   │   └── admin/              # super-admin pages
│   ├── components/
│   │   ├── ui/                 # shadcn primitives
│   │   ├── layout/
│   │   ├── data/               # DataTable, Filters, ColumnPicker
│   │   ├── forms/
│   │   └── charts/
│   ├── features/               # feature slices: API hooks + types + selectors
│   │   ├── products/
│   │   ├── orders/
│   │   └── …
│   ├── lib/                    # api client, axios, auth, money, date
│   ├── hooks/
│   ├── i18n/
│   ├── styles/
│   └── main.tsx
├── public/
├── index.html
├── tailwind.config.ts
├── vite.config.ts
├── tsconfig.json
└── package.json
```

## `mobile/` (React Native + TypeScript)

```
mobile/
├── src/
│   ├── app/
│   │   ├── App.tsx
│   │   ├── navigation/
│   │   │   ├── RootNavigator.tsx
│   │   │   ├── AuthStack.tsx
│   │   │   └── AppTabs.tsx
│   │   └── providers/
│   ├── features/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── pos/
│   │   ├── orders/
│   │   ├── inventory/
│   │   ├── reports/
│   │   └── notifications/
│   ├── components/
│   ├── lib/                    # api, storage, sync engine (outbox), printer, scanner
│   ├── hooks/
│   ├── i18n/
│   └── styles/
├── android/
├── ios/
├── app.json
├── babel.config.js
├── metro.config.js
├── tsconfig.json
└── package.json
```

## `infrastructure/`

```
infrastructure/
├── terraform/
│   ├── envs/{dev,staging,prod}/
│   │   ├── main.tf
│   │   ├── variables.tf
│   │   └── terraform.tfvars.example
│   └── modules/
│       ├── network/            # VPC, subnets, NAT, SGs
│       ├── database/           # Aurora MySQL Serverless v2
│       ├── cache/              # ElastiCache Redis
│       ├── compute/            # ECS cluster, services, task defs, ALB
│       ├── storage/            # S3 buckets (uploads, exports, backups, logs)
│       ├── cdn/                # CloudFront + ACM + WAF
│       ├── dns/                # Route53 zones + records
│       ├── email/              # SES configuration set, identities
│       ├── observability/      # CloudWatch logs, alarms, X-Ray, OpenSearch
│       └── iam/                # OIDC for GitHub, app roles
└── docker/
    ├── docker-compose.yml
    ├── nginx/
    └── php/Dockerfile
```
