# MyPOS — Multi-Tenant POS SaaS Platform

A modern, cloud-native **Multi-Tenant Point-of-Sale SaaS** designed to compete with Shopify POS,
Square POS, Lightspeed POS, and Toast POS. Built for restaurants, cafés, grocery stores, retail
shops, salons, pharmacies, and service businesses.

This monorepo contains the **architecture, design, scaffolding, infrastructure, and CI/CD** for
the platform. It is structured so engineering, product, design, and DevOps teams can pick it up
and ship the MVP without re-litigating foundational decisions.

---

## Repository layout

```
mypos/
├── docs/                       # Architecture, DB design, API spec, roadmap, costs, deployment
│   ├── 01-architecture.md
│   ├── 02-multi-tenancy.md
│   ├── 03-database-design.md
│   ├── 04-api-design.md
│   ├── 05-security.md
│   ├── 06-folder-structure.md
│   ├── 07-user-flows.md
│   ├── 08-ui-ux.md
│   ├── 09-roadmap-and-mvp.md
│   ├── 10-aws-deployment.md
│   ├── 11-cicd.md
│   ├── 12-cost-estimation.md
│   ├── 13-scaling-strategy.md
│   └── diagrams/               # Mermaid + ASCII diagrams
├── backend/                    # Laravel 12 API (multi-tenant, RBAC, Sanctum, Redis, queues)
├── admin/                      # React.js Admin Panel (super-admin + tenant dashboard + POS web)
├── mobile/                     # React Native app (Owner / Manager / Cashier)
├── infrastructure/
│   ├── terraform/              # AWS infra (VPC, RDS, ElastiCache, ECS/Fargate, S3, CF, R53, SES)
│   └── docker/                 # docker-compose for local dev
└── .github/workflows/          # CI/CD: lint, test, build, deploy (staging + prod)
```

## Quick start — local development

```bash
# 1. Boot the stack (MySQL, Redis, MailHog, MinIO, backend, admin)
cd infrastructure/docker
docker compose up -d

# 2. Backend (Laravel 12)
cd ../../backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# 3. Admin Panel (React)
cd ../admin
npm install
npm run dev

# 4. Mobile App (React Native)
cd ../mobile
npm install
npm run android   # or: npm run ios
```

Default URLs:

| Service           | URL                          |
| ----------------- | ---------------------------- |
| Super-admin       | `http://admin.mypos.test`    |
| Tenant subdomain  | `http://demo.mypos.test`     |
| API               | `http://api.mypos.test`      |
| MailHog (dev SMTP)| `http://localhost:8025`      |
| MinIO (dev S3)    | `http://localhost:9001`      |

---

## High-level architecture

```
                                  ┌────────────────────────────┐
                                  │    Route53 (mypos.com)     │
                                  └──────────────┬─────────────┘
                                                 │
                                  ┌──────────────▼─────────────┐
                                  │   CloudFront (CDN + WAF)   │
                                  └──┬──────────────┬──────────┘
                                     │              │
                            ┌────────▼───────┐  ┌───▼──────────┐
                            │ S3 (web assets)│  │ ALB          │
                            │ admin / sites  │  │ api.mypos.com│
                            └────────────────┘  └───┬──────────┘
                                                    │
                                          ┌─────────▼──────────┐
                                          │  ECS Fargate       │
                                          │  Laravel API tasks │
                                          │  Horizon workers   │
                                          └───┬───────────┬────┘
                                              │           │
                                ┌─────────────▼──┐    ┌───▼──────────────┐
                                │ RDS Aurora MySQL│   │ ElastiCache Redis│
                                │ (Multi-AZ)      │   │ (cache + queue)  │
                                └─────────────────┘   └──────────────────┘
                                              │
                                ┌─────────────▼──────────────────┐
                                │ S3 (uploads), SES (email),     │
                                │ SNS (SMS/push), Athena/QS (BI) │
                                └────────────────────────────────┘
```

See [`docs/01-architecture.md`](docs/01-architecture.md) for the full architecture and
[`docs/10-aws-deployment.md`](docs/10-aws-deployment.md) for the deployment topology.

## Multi-tenancy model

* **Strategy:** Single database, shared schema, **`tenant_id` discriminator** on every business
  table — combined with **subdomain-based tenant resolution** (`acme.mypos.com`).
* **Optional custom domains** with on-demand ACM cert provisioning.
* **Row-level isolation** is enforced by a Global Scope (`BelongsToTenant`) plus a middleware
  that pins the current tenant in a singleton + Redis cache.
* **Heavy/enterprise tenants** can be promoted to a dedicated database via a `tenant_databases`
  manifest — no code change required on the call site.

See [`docs/02-multi-tenancy.md`](docs/02-multi-tenancy.md).

## Subscription plans (default)

| Plan        | Outlets   | Users     | Price (monthly) | Price (yearly) | Trial |
| ----------- | --------- | --------- | --------------- | -------------- | ----- |
| Starter     | 1         | 3         | \$19            | \$190          | 14 d  |
| Growth      | 3         | 10        | \$49            | \$490          | 14 d  |
| Enterprise  | Unlimited | Unlimited | \$149           | \$1,490        | 14 d  |

All plans support coupon codes, prorated upgrades/downgrades, automated invoices and dunning.
See [`docs/09-roadmap-and-mvp.md`](docs/09-roadmap-and-mvp.md).

## Deliverables index

| # | Deliverable                              | Location                              |
|---|------------------------------------------|---------------------------------------|
| 1 | Complete Software Architecture           | `docs/01-architecture.md`             |
| 2 | Multi-Tenant Architecture Design         | `docs/02-multi-tenancy.md`            |
| 3 | Database Design (ERD + schema)           | `docs/03-database-design.md` + `backend/database/migrations/` |
| 4 | API Structure (REST + OpenAPI)           | `docs/04-api-design.md` + `backend/routes/` |
| 5 | Folder Structure                         | `docs/06-folder-structure.md`         |
| 6 | User Flow Diagrams                       | `docs/07-user-flows.md`               |
| 7 | UI/UX Screens                            | `docs/08-ui-ux.md`                    |
| 8 | Development Roadmap                      | `docs/09-roadmap-and-mvp.md`          |
| 9 | MVP Plan                                 | `docs/09-roadmap-and-mvp.md#mvp`      |
| 10| Phase-wise Implementation                | `docs/09-roadmap-and-mvp.md#phases`   |
| 11| AWS Deployment Architecture              | `docs/10-aws-deployment.md` + `infrastructure/terraform/` |
| 12| CI/CD Pipeline                           | `docs/11-cicd.md` + `.github/workflows/` |
| 13| Cost Estimation                          | `docs/12-cost-estimation.md`          |
| 14| Scaling Strategy for 1000+ businesses    | `docs/13-scaling-strategy.md`         |

## License

Proprietary — © MyPOS, Inc.
