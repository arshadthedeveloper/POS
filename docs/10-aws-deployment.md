# 10 — AWS Deployment Architecture

## 1. Network topology

* **One VPC per environment** (`dev`, `staging`, `prod`), `/16`.
* **3 AZs**, each with public + private + isolated (DB) subnets.
* **NAT Gateway** per AZ for HA; VPC endpoints (S3, ECR, Secrets Manager, SSM, CloudWatch
  Logs) to keep traffic off the public internet and save NAT spend.
* **Security groups**: ALB → API; API → DB (3306) + Redis (6379) + S3 (via endpoint).

## 2. Compute

* **ECS Fargate**, two services per env:
  * `api` — Laravel HTTP service, behind an internet-facing ALB.
  * `workers` — Horizon container running queue consumers (no ALB).
* **Task sizing (prod baseline)**: api 1 vCPU / 2 GB, workers 0.5 vCPU / 1 GB.
* **Auto-scaling**: target tracking on `RequestCountPerTarget` (api) and `QueueDepth`
  (workers via custom CloudWatch metric).
* **Deployment**: rolling, 50% min healthy, with **CodeDeploy blue/green** for production.

## 3. Data

* **RDS Aurora MySQL Serverless v2** (or Aurora MySQL provisioned).
  * Multi-AZ, automated backups (7 d), backtrack 24h.
  * Performance Insights enabled.
  * Reader endpoint used for read-heavy reports + analytics queries.
* **ElastiCache Redis** (cluster mode disabled at MVP), 2 nodes, Multi-AZ failover.

## 4. Storage & content

* **S3 buckets**:
  * `mypos-uploads-<env>` (private, KMS, lifecycle: standard → IA 30 d → Glacier 365 d).
  * `mypos-exports-<env>` (private, 30 d TTL).
  * `mypos-backups-<env>` (private, object lock, KMS, 7-year retention for tax data).
  * `mypos-logs-<env>` (CloudFront + ALB access logs).
* **CloudFront** distributions:
  * `admin.mypos.com` → S3 (admin SPA), SPA fallback rule.
  * `*.mypos.com` (storefronts) → ALB origin (Laravel renders public pages) + S3 for assets.
  * `cdn.mypos.com` → S3 (product images).
* **ACM**: wildcard cert + per-custom-domain certs.

## 5. Mail, messaging, notifications

* **SES**: outbound mail with configuration set, dedicated sending domain, DKIM/DMARC, bounce
  & complaint topics → SNS → Lambda → mark suppressed in `notification_log`.
* **SNS**: push notifications (FCM/APNS via cross-account), SMS to vendor (Twilio for
  international, SNS for US).
* **EventBridge**: scheduled jobs (daily aggregates, weekly digests, monthly invoices).

## 6. DNS

* **Route53** zones:
  * `mypos.com` — apex marketing site + `api`, `admin`, `cdn`, `status`, `docs`, `app`.
  * `*.mypos.com` — tenant subdomains pointed to CloudFront alias.
  * Custom domains: `tenant_custom_domains` table → per-distribution CNAMEs.

## 7. Observability

* **CloudWatch Logs** — JSON structured logs from ECS tasks; subscription filters → OpenSearch.
* **CloudWatch Metrics** — custom dashboard per service (latency, errors, queue depth, DB CPU,
  Redis hit rate, ALB target health).
* **AWS X-Ray** — distributed tracing across API + workers.
* **OpenSearch** — log search, SIEM use cases.
* **CloudWatch Alarms** → SNS → PagerDuty / Slack.
* **AWS CloudTrail** — org-wide; logs to a central account.

## 8. Security

* **AWS WAF** managed rules + bot control attached to CloudFront (admin + API).
* **AWS Shield Standard** (free); Shield Advanced post-revenue.
* **GuardDuty**, **Security Hub**, **Inspector** for runtime + image scanning.
* **AWS Config** rules for drift (e.g. public S3, unencrypted RDS).
* **KMS** CMKs per environment, key rotation, alias `alias/mypos-<env>-app`.
* **Secrets Manager** for DB creds + rotating Lambda; **SSM Parameter Store** for app config.
* **IAM** — least-privilege task roles, OIDC for GitHub Actions (no static keys).

## 9. Environments

| Env       | Account       | Purpose                                       |
| --------- | ------------- | --------------------------------------------- |
| `dev`     | mypos-dev     | Engineer self-service, ephemeral previews     |
| `staging` | mypos-stg     | Pre-prod, blue/green target, e2e tests        |
| `prod`    | mypos-prd     | Customer traffic                              |
| `audit`   | mypos-audit   | CloudTrail + Security Hub aggregation         |
| `shared`  | mypos-shared  | ECR, build artefacts, central DNS             |

## 10. Disaster recovery

* **Backups**: Aurora snapshots daily, 35-day retention, cross-region copy for prod.
* **PITR**: enabled (Aurora backtrack 24 h + binlog).
* **Game days**: quarterly DR rehearsal: restore to a parallel stack, point dev traffic at it,
  verify RTO ≤ 30 min, RPO ≤ 5 min.
* **Multi-region (post-MVP)**: warm-standby in a second region (read replica + ECS service
  scaled to 0), promoted via Route53 failover.

## Terraform layout

See [`infrastructure/terraform/`](../infrastructure/terraform/) for the module structure.

## Deployment flow

```
GitHub Actions ──OIDC──▶ AWS IAM Role
    │
    ├─ docker build & push → ECR
    ├─ vite build & sync → S3 (admin) + CF invalidation
    ├─ terraform plan/apply (envs/staging or envs/prod)
    └─ ecs-deploy update-service (api, workers) ─ blue/green via CodeDeploy
```
