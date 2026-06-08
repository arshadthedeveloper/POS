# 05 — Security

## 1. Threat model (STRIDE summary)

| Threat                          | Mitigation                                                     |
| ------------------------------- | -------------------------------------------------------------- |
| Cross-tenant data access        | Global scope on all models + PHPStan rule + integration tests  |
| Account takeover                | 2FA (TOTP), session binding to IP class + UA, brute-force lock |
| Card data theft                 | We never store PAN — Stripe/Adyen Elements/Terminal only       |
| Webhook spoofing                | HMAC-signed payloads, timestamp window 5 min, replay cache     |
| Subdomain takeover              | Reserved subdomains, DNS records owned by us, CNAME validation |
| XSS / CSRF                      | CSP, SameSite cookies, CSRF tokens (web), output escaping      |
| SQL injection                   | Eloquent / parameterised queries; PHPStan rule against raw SQL |
| File upload abuse               | MIME sniff, AV scan via Lambda, signed URLs, S3 bucket policy  |
| DoS / scraping                  | WAF (managed rules), per-token + per-IP rate limit, captcha    |
| Insider abuse                   | Audit log with tamper-evident hashes; least-privilege IAM       |

## 2. Authentication

* **Password storage**: Argon2id, `time_cost=4, memory_cost=65536, threads=2`.
* **Password policy**: 12+ chars, breached-password check (HIBP k-anonymity), no reuse of last 5.
* **2FA**: TOTP (RFC 6238) with 6-digit codes, 30 s window. Recovery codes (10), hashed.
* **Login throttling**: 5 attempts / 15 min / (email+IP) → lockout 30 min + email alert.
* **Session**: 8h sliding window for web admin; 30-day refresh for mobile (rotating).
* **Device management**: every login creates a `user_devices` row; user can revoke devices.
* **SSO (post-MVP)**: SAML 2.0 / OIDC for Enterprise plan.

## 3. Authorisation (RBAC + ABAC)

Roles ship default:

| Role            | Default scope                                            |
| --------------- | -------------------------------------------------------- |
| `super_admin`   | Landlord-wide (manage tenants, plans, support)           |
| `owner`         | Full tenant                                              |
| `manager`       | Operational tenant (no billing, no employee salaries)    |
| `cashier`       | Sales-only + own attendance                              |
| `waiter`        | Tables, KDS, sales for assigned tables                   |
| `kitchen`       | KDS only                                                 |
| `accountant`    | Reports + invoices                                       |

Permissions follow `module.action[.scope]`, e.g. `orders.create`, `orders.refund`,
`products.delete`, `reports.advanced.view`. Policies enforce on the model layer; Vue/React
hides actions the user lacks permission for.

## 4. Audit log

`audit_log` is append-only (no UPDATE/DELETE granted on the table to the app user).
Each row stores a `prev_hash` and `hash = sha256(prev_hash || canonical_json(row))`.
A nightly `audit:verify` job rehashes the chain and alerts on mismatch.

Captured events: auth (login, logout, 2FA, failed), tenant lifecycle (create, suspend, delete),
billing (subscribe, upgrade, cancel, refund), data-sensitive (employee salary change, refund
issued, manual stock adjustment, role/permission change, webhook secret rotation).

## 5. Secrets management

* All app secrets via **AWS SSM Parameter Store** (or Secrets Manager for rotating creds).
* CI/CD uses **OIDC** to assume IAM roles — **no static AWS keys** in GitHub.
* Stripe/Adyen webhooks verified by signature, secret rotated every 90 days.
* Database credentials rotated by Secrets Manager every 30 days.

## 6. Transport & data-at-rest

* TLS 1.2+ everywhere; HSTS preload; secure + httpOnly + SameSite=Lax cookies.
* RDS encryption at rest (KMS CMK per environment).
* S3 default encryption SSE-KMS; bucket policies deny non-TLS access.
* Backups encrypted; KMS keys with key rotation enabled.

## 7. PCI scope minimisation

* We integrate Stripe Terminal (in-person) and Stripe Elements (online). PAN never reaches our
  servers. SAQ-A for online + SAQ-P2PE for in-person.
* Card-present devices (Stripe BBPOS WisePOS E, Verifone P400) are managed via Stripe Connect
  Terminal API.

## 8. Compliance roadmap

| Standard    | Target       | Notes                                            |
| ----------- | ------------ | ------------------------------------------------ |
| GDPR        | Day 1        | DPA, RoPA, DSR endpoints (`/v1/account/dsr`)     |
| CCPA        | Day 1        | "Do not sell" toggle in tenant settings          |
| SOC 2 Type I| Month 6      | Audit-ready controls in place                    |
| SOC 2 Type II| Month 18    | 12-month evidence period                         |
| PCI-DSS     | Day 1 (SAQ)  | Continuous via Stripe                            |
| HIPAA       | Roadmap      | Only for pharmacy module + BAA                   |
