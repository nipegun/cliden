-- CliDen Core Migration 001: Auth, Centers, Settings, Audit Log & Module System
-- Pure native app_* schema (Strategy A: zero legacy_* coupling)

CREATE TABLE IF NOT EXISTS app_schema_versions (
  version VARCHAR(64) NOT NULL PRIMARY KEY,
  checksum VARCHAR(64) NOT NULL,
  applied_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(120) NOT NULL PRIMARY KEY,
  setting_value TEXT NOT NULL,
  module_id VARCHAR(64) DEFAULT NULL,
  updated_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_centers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  legal_name VARCHAR(200) DEFAULT NULL,
  tax_id VARCHAR(40) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  postal_code VARCHAR(20) DEFAULT NULL,
  city VARCHAR(120) DEFAULT NULL,
  province VARCHAR(120) DEFAULT NULL,
  country_code CHAR(2) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  display_name VARCHAR(160) NOT NULL,
  email VARCHAR(160) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(32) NOT NULL DEFAULT 'user',
  default_center_id BIGINT UNSIGNED DEFAULT NULL,
  locale VARCHAR(16) NOT NULL DEFAULT 'en-US',
  theme VARCHAR(16) NOT NULL DEFAULT 'light',
  active TINYINT(1) NOT NULL DEFAULT 1,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  last_login_utc CHAR(23) DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_users_role_active (role, active),
  CONSTRAINT fk_users_center FOREIGN KEY (default_center_id) REFERENCES app_centers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_modules (
  module_id VARCHAR(64) NOT NULL PRIMARY KEY,
  module_type VARCHAR(32) NOT NULL,
  name VARCHAR(160) NOT NULL,
  version VARCHAR(32) NOT NULL,
  country_code CHAR(2) DEFAULT NULL,
  source_url VARCHAR(255) DEFAULT NULL,
  manifest_json LONGTEXT NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  installed_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_modules_type_enabled (module_type, enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_module_migrations (
  module_id VARCHAR(64) NOT NULL,
  version VARCHAR(96) NOT NULL,
  checksum VARCHAR(64) NOT NULL,
  applied_utc CHAR(23) NOT NULL,
  PRIMARY KEY (module_id, version),
  CONSTRAINT fk_modmig_module FOREIGN KEY (module_id) REFERENCES app_modules(module_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_user_id BIGINT UNSIGNED DEFAULT NULL,
  actor_username VARCHAR(80) DEFAULT NULL,
  action VARCHAR(96) NOT NULL,
  entity_type VARCHAR(64) DEFAULT NULL,
  entity_id VARCHAR(64) DEFAULT NULL,
  details_json TEXT DEFAULT NULL,
  ip_address VARCHAR(64) DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  KEY idx_audit_created (created_utc),
  KEY idx_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO app_centers (id, code, name, active, created_utc, updated_utc)
VALUES (1, 'MAIN', 'Main Clinic', 1, '2026-01-01@00-00-00.000', '2026-01-01@00-00-00.000');

INSERT IGNORE INTO app_settings (setting_key, setting_value, module_id, updated_utc) VALUES
  ('clinic.name', 'CliDen Dental Clinic', NULL, '2026-01-01@00-00-00.000'),
  ('clinic.currency', 'EUR', NULL, '2026-01-01@00-00-00.000'),
  ('clinic.timezone', 'UTC', NULL, '2026-01-01@00-00-00.000'),
  ('clinic.default_locale', 'en-US', NULL, '2026-01-01@00-00-00.000'),
  ('modules.registry_url', 'https://raw.githubusercontent.com/nipegun/cliden-modules/main/registry.json', NULL, '2026-01-01@00-00-00.000'),
  ('modules.repo_base_url', 'https://github.com/nipegun/cliden-modules', NULL, '2026-01-01@00-00-00.000');
