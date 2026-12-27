CREATE DATABASE IF NOT EXISTS riad_atlas
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER IF NOT EXISTS 'riad_api'@'127.0.0.1' IDENTIFIED BY 'change-this-local-password';
CREATE USER IF NOT EXISTS 'riad_api'@'localhost' IDENTIFIED BY 'change-this-local-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
  ON riad_atlas.* TO 'riad_api'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
  ON riad_atlas.* TO 'riad_api'@'localhost';
FLUSH PRIVILEGES;
