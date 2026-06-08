CREATE DATABASE IF NOT EXISTS mypos_tenant
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

GRANT ALL ON mypos_tenant.* TO 'mypos'@'%';
GRANT ALL ON mypos_landlord.* TO 'mypos'@'%';
FLUSH PRIVILEGES;
