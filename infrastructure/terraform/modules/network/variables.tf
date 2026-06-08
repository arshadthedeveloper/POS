variable "name"       { type = string }
variable "cidr"       { type = string }
variable "azs"        { type = list(string) }
variable "enable_nat" { type = bool, default = true }
variable "nat_per_az" { type = bool, default = true }
