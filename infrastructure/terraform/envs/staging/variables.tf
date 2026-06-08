variable "region"          { type = string; default = "us-east-1" }
variable "image_uri"       { type = string }
variable "acm_arn"         { type = string }
variable "alarm_sns_topic" { type = string; default = "" }
