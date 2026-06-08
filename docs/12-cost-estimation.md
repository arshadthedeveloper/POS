# 12 — Cost Estimation (AWS, us-east-1)

> All prices are **list, USD/month**, rounded. Reserved instances / Savings Plans (1-yr, no
> upfront) can cut compute by ~30–40%. Actual prices will vary; use the AWS pricing calculator
> for procurement.

## 1. Cost per environment

### 1.1 Dev (single small stack)

| Component                                  | Estimate  |
| ------------------------------------------ | --------- |
| ECS Fargate (api 0.5 vCPU/1 GB, workers 0.25/0.5, ~50% util) | $35 |
| Aurora MySQL Serverless v2 (0.5–2 ACU, ~1 ACU avg)            | $90 |
| ElastiCache Redis (cache.t4g.small, 1 node)                   | $20 |
| ALB                                                            | $20 |
| NAT (1 AZ)                                                     | $35 |
| S3 + CloudFront + Route53 + SES (low usage)                   | $10 |
| CloudWatch + X-Ray                                             | $15 |
| **Total dev**                                                  | **~$225** |

### 1.2 Staging

Roughly **1.5×** dev: ~$340/mo.

### 1.3 Production (baseline: ~250 tenants, ~10k orders/day)

| Component                                                                            | Estimate    |
| ------------------------------------------------------------------------------------ | ----------- |
| ECS Fargate api: 4 tasks × (1 vCPU / 2 GB), 70% avg                                  | $260        |
| ECS Fargate workers (Horizon): 4 tasks × (0.5 vCPU / 1 GB)                           | $130        |
| Aurora MySQL Serverless v2: 2–16 ACU, ~6 ACU avg                                     | $700        |
| Aurora read replica (reader endpoint, ~3 ACU)                                        | $350        |
| ElastiCache Redis: 2 × cache.r7g.large (Multi-AZ, primary+replica)                   | $290        |
| ALB                                                                                  | $25         |
| NAT (3 AZ)                                                                           | $105        |
| S3 (uploads ~200 GB + exports + backups, plus requests)                              | $40         |
| CloudFront (~500 GB egress)                                                          | $50         |
| SES (~1M emails, mix of receipts + marketing-light)                                  | $100        |
| Route53 (zones + queries)                                                            | $15         |
| CloudWatch + Logs + X-Ray + OpenSearch (small cluster)                               | $250        |
| WAF + Shield Standard                                                                | $40         |
| Backups (snapshots + cross-region copy)                                              | $60         |
| Miscellaneous (Secrets Manager, KMS keys, EventBridge, SNS, GuardDuty…)              | $100        |
| **Total prod baseline**                                                              | **~$2,515** |

### 1.4 Production (scaled: ~1,000 tenants, ~50k orders/day)

| Component                                | Estimate    |
| ---------------------------------------- | ----------- |
| ECS Fargate api (16 tasks, autoscaling)  | $1,050      |
| ECS workers (10 tasks)                   | $320        |
| Aurora MySQL Serverless v2 (12 ACU avg)  | $1,420      |
| Aurora reader (8 ACU avg)                | $950        |
| ElastiCache cache.r7g.xlarge × 2         | $580        |
| ALB + NAT                                | $170        |
| S3 (~2 TB) + CloudFront (~5 TB egress)   | $620        |
| SES (~10M emails)                        | $1,000      |
| SNS / Twilio passthrough (SMS, push)     | $400        |
| Observability (CloudWatch/OpenSearch)    | $750        |
| WAF / Shield / GuardDuty                 | $200        |
| Misc                                     | $250        |
| **Total prod scaled**                    | **~$7,710** |

## 2. Per-tenant unit economics

| Plan                  | Price (mo) | Variable AWS cost | Stripe fee (typ.) | Gross margin     |
| --------------------- | ---------- | ----------------- | ----------------- | ---------------- |
| Starter ($19)         | $19        | ~$1.50            | $0.85 + 2.9% × txns* | ~85% (low-txn)  |
| Growth ($49)          | $49        | ~$4.50            | as above          | ~80%             |
| Enterprise ($149)     | $149       | ~$12              | as above          | ~85%             |

> \*Stripe is a passthrough — we don't take a cut of card fees in MVP.

## 3. Cost levers we will pull

1. **Savings Plans (Compute)** once usage stabilises → 30–40% off Fargate.
2. **Aurora reserved capacity** → 20–40% off ACU.
3. **CloudFront price class 100** (NA/EU only) for early markets.
4. **VPC endpoints** instead of NAT for AWS APIs.
5. **Gateway endpoints free** for S3, DynamoDB.
6. **Archival** of `audit_log`, `notification_log`, `webhook_deliveries` to S3/Glacier on a 30-day
   window (huge OLTP saving at scale).
7. **Tenant tiering** — Enterprise tenants on dedicated DBs are charged accordingly.

## 4. Build cost (one-time, optional ranges)

| Workstream                                | Engineer-months |
| ----------------------------------------- | --------------- |
| Phase 0 (foundations)                     | 4               |
| Phase 1 (MVP)                             | 14              |
| Phase 2 (restaurant)                      | 6               |
| Phase 3 (marketing + website)             | 8               |
| Phase 4 (operations depth)                | 8               |
| Phase 5 (enterprise + ecosystem)          | 12+             |

(Convert to dollars using your blended engineer-month rate.)
