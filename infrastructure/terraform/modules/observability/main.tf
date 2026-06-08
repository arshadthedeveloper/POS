# Module: observability
# Implementation TBD per docs/10-aws-deployment.md.
# This stub keeps the root module (envs/staging) valid for terraform fmt/validate
# while detailed module code is built in the Phase 0 infra workstream.

terraform {
  required_providers {
    aws = { source = "hashicorp/aws", version = "~> 5.60" }
  }
}
