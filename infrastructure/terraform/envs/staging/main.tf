terraform {
  required_version = ">= 1.7.0"

  required_providers {
    aws = { source = "hashicorp/aws", version = "~> 5.60" }
  }

  backend "s3" {
    bucket         = "mypos-tfstate-staging"
    key            = "mypos.tfstate"
    region         = "us-east-1"
    dynamodb_table = "mypos-tfstate-locks"
    encrypt        = true
  }
}

provider "aws" {
  region = var.region

  default_tags {
    tags = {
      App        = "mypos"
      Env        = "staging"
      Owner      = "platform"
      CostCenter = "engineering"
    }
  }
}

locals {
  name = "mypos-staging"
}

module "network" {
  source = "../../modules/network"

  name        = local.name
  cidr        = "10.20.0.0/16"
  azs         = ["us-east-1a", "us-east-1b", "us-east-1c"]
  enable_nat  = true
  nat_per_az  = true
}

module "database" {
  source = "../../modules/database"

  name           = local.name
  vpc_id         = module.network.vpc_id
  subnet_ids     = module.network.isolated_subnet_ids
  allowed_sg_ids = [module.compute.app_sg_id]

  engine_version  = "8.0.mysql_aurora.3.07.0"
  min_capacity    = 0.5
  max_capacity    = 8
  multi_az        = true
  backup_retention_days = 7
  deletion_protection   = true
}

module "cache" {
  source = "../../modules/cache"

  name             = local.name
  vpc_id           = module.network.vpc_id
  subnet_ids       = module.network.private_subnet_ids
  allowed_sg_ids   = [module.compute.app_sg_id]
  node_type        = "cache.t4g.small"
  num_cache_nodes  = 2
  multi_az         = true
}

module "storage" {
  source = "../../modules/storage"

  name = local.name
}

module "compute" {
  source = "../../modules/compute"

  name                = local.name
  vpc_id              = module.network.vpc_id
  public_subnet_ids   = module.network.public_subnet_ids
  private_subnet_ids  = module.network.private_subnet_ids

  image_uri           = var.image_uri
  api_cpu             = 1024
  api_memory          = 2048
  worker_cpu          = 512
  worker_memory       = 1024
  api_desired_count   = 2
  worker_desired_count = 2

  env = {
    APP_ENV     = "staging"
    APP_URL     = "https://api.staging.mypos.com"
    DB_HOST     = module.database.writer_endpoint
    DB_READ_HOST= module.database.reader_endpoint
    REDIS_HOST  = module.cache.primary_endpoint
    S3_BUCKET   = module.storage.uploads_bucket
  }
}

module "cdn" {
  source = "../../modules/cdn"

  name      = local.name
  alb_dns   = module.compute.alb_dns
  domain    = "staging.mypos.com"
  acm_arn   = var.acm_arn
}

module "dns" {
  source = "../../modules/dns"

  zone_name = "mypos.com"
  records = [
    { name = "api.staging",  type = "A", alias = { name = module.compute.alb_dns, zone_id = module.compute.alb_zone_id } },
    { name = "*.staging",    type = "A", alias = { name = module.cdn.distribution_domain, zone_id = module.cdn.distribution_zone_id } },
    { name = "admin.staging",type = "A", alias = { name = module.cdn.distribution_domain, zone_id = module.cdn.distribution_zone_id } },
  ]
}

module "observability" {
  source = "../../modules/observability"

  name        = local.name
  alarm_topic = var.alarm_sns_topic
  log_groups  = ["/ecs/${local.name}/api", "/ecs/${local.name}/workers"]
}
