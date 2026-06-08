# Terraform — AWS infrastructure

```
terraform/
├── envs/{dev,staging,prod}/   # Root modules per environment
└── modules/
    ├── network/               # VPC, subnets, NAT, SGs, VPC endpoints
    ├── database/              # Aurora MySQL Serverless v2 + RDS Proxy
    ├── cache/                 # ElastiCache Redis (Multi-AZ)
    ├── compute/               # ECS cluster, services, task defs, ALB
    ├── storage/               # S3 buckets (uploads, exports, backups, logs)
    ├── cdn/                   # CloudFront + ACM + WAF
    ├── dns/                   # Route53 hosted zones + records
    ├── email/                 # SES domain identities + config sets
    ├── observability/         # CloudWatch alarms, dashboards, OpenSearch, X-Ray
    └── iam/                   # OIDC for GitHub Actions, ECS task roles
```

## Conventions

* **Backend**: S3 + DynamoDB lock per env (`s3://mypos-tfstate-<env>/mypos.tfstate`).
* **Workspaces**: not used — environments are separate directories with their own state.
* **OIDC**: only GitHub Actions assumes IAM roles; no static keys anywhere.
* **Tagging**: every resource carries `App=mypos`, `Env=<env>`, `Owner=platform`, `CostCenter=<x>`.

## Apply

```bash
cd envs/staging
terraform init
terraform plan -out=tfplan
terraform apply tfplan
```

CI applies on merge to `main` (staging) and on tag (prod, with approval).
