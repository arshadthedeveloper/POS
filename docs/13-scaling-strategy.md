# 13 — Scaling Strategy (1,000 → 50,000 tenants)

## 1. Scaling axes

| Axis              | MVP                             | 1k tenants                    | 10k+ tenants                          |
| ----------------- | ------------------------------- | ----------------------------- | ------------------------------------- |
| Web/API           | 2 Fargate tasks                 | 8–16 tasks (target-tracking)  | 32+ tasks, multi-region active-active |
| Workers           | 1 supervisor, 2 queues          | Horizon, 4 supervisors        | Per-tenant queues for whales          |
| Database          | Aurora Serverless v2 (single)   | Writer + 1 reader             | Writer + 3 readers + dedicated DBs for top 1% |
| Cache             | 1 Redis primary/replica         | Cluster mode (3 shards)       | Cluster mode (10+ shards), per-region |
| Search            | MySQL FULLTEXT                  | OpenSearch (3 nodes)          | OpenSearch (sharded by tenant_id mod N) |
| Storage           | Single S3 bucket / region       | S3 + Origin Shield            | Per-region buckets, CRR for DR        |
| Analytics         | Materialised tables in OLTP     | Nightly Parquet → Athena      | Streaming CDC → Iceberg + Redshift    |

## 2. Database scaling playbook

1. **Add reader replicas** — point reports + analytics + `GET` heavy reads at the reader
   endpoint. App config: `database.connections.tenant_read`.
2. **Vertical scale ACU** — set sane max (e.g. 32 ACU). Alarm at 70% sustained for 30 min.
3. **Shard cold data** — archive `orders`, `payments`, `audit_log`, `notification_log` >12 mo to
   S3/Parquet; OLTP keeps a thin window.
4. **Per-tenant DB promotion** — move the top 1% of tenants (by RPS, storage, or paid tier) to
   dedicated databases. The `tenant_databases` table makes this transparent to app code.
5. **Tenant sharding (last resort)** — when a single Aurora cluster maxes out, split landlord-
   level into 2+ clusters keyed by `tenant_id` hash; introduce a routing layer in the
   `TenantManager`.
6. **Connection pooling** — RDS Proxy in front of Aurora keeps Fargate task count from
   exhausting connections during deploys.

## 3. Hot-tenant defence

A single noisy tenant must not impact others.

* **Per-tenant rate limits** at the ALB (header-based) and again at the Sanctum middleware.
* **Per-tenant queue isolation** — heavy tenants get their own Horizon supervisor and queue
  (`tenant:{id}:default`).
* **Per-tenant DB query budget** — middleware tracks slow query count per tenant; over-budget
  triggers an alert + temporary throttling.
* **Bulk operations gating** — imports/exports are queued and rate-limited; large jobs run on
  the reader replica where possible.

## 4. Realtime scaling

* **Laravel Reverb** (or **Soketi**) on dedicated Fargate tasks behind NLB.
* WebSocket connections sharded by tenant subdomain (sticky sessions).
* Heartbeat metrics → autoscale.

## 5. Multi-region (Phase 5)

| Mode                  | Description                                              |
| --------------------- | -------------------------------------------------------- |
| Active-passive (warm) | Region B has read replica + standby ECS at scale 0       |
| Active-active (read)  | Both regions serve reads; writes still go to primary     |
| Active-active (write) | Per-tenant home-region routing; cross-region replication |

We will **not** ship active-active writes in the first 2 years. The complexity (conflict
resolution, schema sync, tenant residency rules) dramatically outweighs the win until we have
multi-continent enterprise customers.

## 6. Observability at scale

* **Service map** (X-Ray) refreshed weekly to spot N+1 trends.
* **Per-tenant dashboards** for top 50 tenants.
* **Cost per tenant** = AWS allocation tags + Stripe revenue → margin dashboard.
* **SLO tracking** per critical endpoint (`POST /orders`, `POST /payments`), error budget
  burn alarms.

## 7. People & process

* **On-call rotation** of two: primary + secondary, weekly handover.
* **Runbooks** in `docs/runbooks/` per playbook (DB failover, hot tenant, Stripe outage,
  SES bounce spike, KDS WebSocket flap, etc.).
* **Game days** quarterly: chaos-engineer one component, rehearse rollback.
* **Capacity reviews** monthly until 5k tenants, quarterly after.

## 8. North-star capacity plan

Targeting **50k tenants, 5M orders/day**:

| Layer       | Shape                                                                |
| ----------- | -------------------------------------------------------------------- |
| API         | 100–200 Fargate tasks across 2 regions                               |
| Workers     | 50+ Fargate tasks, partitioned queues, batch sizes tuned per job     |
| OLTP        | 4 Aurora clusters (shared) + 200 dedicated DBs (enterprise tenants)  |
| Cache       | 3 Redis clusters per region, 10 shards each                          |
| Search      | OpenSearch cluster, 20+ data nodes, hot/warm tiering                 |
| Storage     | Multi-region S3 with CRR, intelligent-tiering                        |
| Analytics   | Streaming CDC (DMS or Debezium) → Iceberg on S3 → Redshift/Athena    |

This is achievable **without a re-architecture** because every scaling decision above is just
"more of the same primitive" — the modular monolith, tenant abstraction, and queue/cache
layering accommodate them.
