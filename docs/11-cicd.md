# 11 — CI / CD

## 1. Goals

* Trunk-based, every PR runs the full test matrix in < 10 min.
* Main is always green and always deployable.
* Production deploys are **boring**: same artefact promoted from staging.
* Zero static AWS keys in GitHub; OIDC only.

## 2. Branching & environments

| Branch         | Triggers                                         | Deploys to |
| -------------- | ------------------------------------------------ | ---------- |
| `feature/*`    | Lint + tests on PR; preview env per PR (optional)| ephemeral  |
| `main`         | Lint + tests + build + deploy                    | `staging`  |
| `release/*`    | Release-candidate, runs full e2e + smoke tests   | `staging`  |
| tag `v*.*.*`   | Promote staging artefact to prod (manual approve)| `prod`     |

## 3. Pipelines

### `ci-backend.yml` (PRs touching `backend/**`)

```
1. setup PHP 8.3, composer cache
2. composer install --no-interaction --prefer-dist
3. cp .env.ci .env, php artisan key:gen, migrate (sqlite or MySQL service)
4. composer lint (Pint), composer analyse (PHPStan level 8), composer test (Pest)
5. composer openapi:generate; diff against committed spec (fail on drift)
6. upload coverage to Codecov
```

### `ci-admin.yml` (PRs touching `admin/**`)

```
1. setup Node 20, pnpm cache
2. pnpm install --frozen-lockfile
3. pnpm typecheck, pnpm lint, pnpm test --ci
4. pnpm build (vite)
5. (preview) sync to s3://mypos-previews/<sha>/, post URL to PR
```

### `ci-mobile.yml` (PRs touching `mobile/**`)

```
1. setup Node 20, JDK 17, Ruby (for fastlane), Android SDK
2. pnpm install --frozen-lockfile
3. pnpm typecheck, pnpm lint, pnpm test
4. android: ./gradlew assembleRelease (smoke build)
5. ios: xcodebuild -scheme MyPOS -configuration Release (smoke build, macOS runner)
```

### `infra.yml` (PRs touching `infrastructure/**`)

```
1. fmt, validate, tflint, tfsec/checkov
2. terraform plan against env from PR label (staging by default)
3. comment plan on PR
4. on merge → apply (staging only) via OIDC role
```

### `deploy-staging.yml` (push to main)

```
1. build docker image: backend → ECR
2. build admin SPA → upload to s3 staging + CF invalidation
3. terraform apply (staging) if infra changed
4. ECS update-service api, workers (rolling); wait for steady state
5. run db migrations as one-off ECS task with --force
6. run smoke tests against https://staging.mypos.com
7. notify Slack #deploys
```

### `deploy-prod.yml` (tag `v*`)

```
1. require approval (env protection)
2. promote ECR image (same digest as staging)
3. terraform apply (prod) if infra changed
4. db migrations as one-off ECS task (--step --pretend gate)
5. CodeDeploy blue/green ECS deployment (api), rolling for workers
6. smoke tests + synthetic monitors
7. on failure → automatic rollback to previous task set
```

## 4. Quality gates

| Gate                            | Tool                     |
| ------------------------------- | ------------------------ |
| PHP lint                        | Laravel Pint             |
| PHP static analysis             | PHPStan level 8 + Larastan |
| PHP tests                       | Pest (unit + feature)     |
| API contract                    | Spectator (OpenAPI diff) |
| JS/TS lint                      | ESLint + Prettier        |
| JS/TS type                      | tsc --noEmit             |
| JS/TS tests                     | Vitest + RTL             |
| E2E web                         | Playwright (smoke + critical) |
| Mobile tests                    | Jest + Detox             |
| Infra lint                      | tflint                   |
| Infra security                  | tfsec, checkov           |
| Container scan                  | Trivy on ECR push        |
| Secret scan                     | Gitleaks (pre-commit + CI) |
| Dependency vuln                 | Dependabot + npm audit + composer audit |

## 5. Release management

* Conventional Commits → `release-please` PR cuts versioned changelog and tag.
* Tag triggers `deploy-prod.yml`.
* Hotfix flow: branch from latest tag → `hotfix/x.y.z` → PR → tag.

## 6. Observability of CI itself

* GHA workflow run metrics → CloudWatch (custom action) for trend analysis.
* Slack alerts on flaky tests (≥ 3 failures in 24 h on `main`).
