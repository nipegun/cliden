-- CliDen Core Migration 003: Catalog, Budgets, Billing, Documents, Laboratories, Suppliers & Stock

CREATE TABLE IF NOT EXISTS app_tariffs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  code VARCHAR(32) NOT NULL,
  name VARCHAR(160) NOT NULL,
  is_insurer TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  UNIQUE KEY uq_tariff_center_code (center_id, code),
  CONSTRAINT fk_tariff_center FOREIGN KEY (center_id) REFERENCES app_centers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_medical_groups (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_treatments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED DEFAULT NULL,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  default_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  duration_minutes INT UNSIGNED NOT NULL DEFAULT 30,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  CONSTRAINT fk_treat_group FOREIGN KEY (group_id) REFERENCES app_medical_groups(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_tariff_prices (
  tariff_id BIGINT UNSIGNED NOT NULL,
  treatment_id BIGINT UNSIGNED NOT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  updated_utc CHAR(23) NOT NULL,
  PRIMARY KEY (tariff_id, treatment_id),
  CONSTRAINT fk_tp_tariff FOREIGN KEY (tariff_id) REFERENCES app_tariffs(id) ON DELETE CASCADE,
  CONSTRAINT fk_tp_treat FOREIGN KEY (treatment_id) REFERENCES app_treatments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_budgets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  tariff_id BIGINT UNSIGNED DEFAULT NULL,
  budget_number INT UNSIGNED NOT NULL DEFAULT 1,
  title VARCHAR(200) NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  budget_date DATE NOT NULL,
  valid_until DATE DEFAULT NULL,
  accepted_date DATE DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_budgets_patient (patient_id, status),
  CONSTRAINT fk_budgets_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_budget_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  budget_id BIGINT UNSIGNED NOT NULL,
  treatment_id BIGINT UNSIGNED DEFAULT NULL,
  line_role VARCHAR(24) NOT NULL DEFAULT 'proposal',
  treatment_code VARCHAR(40) DEFAULT NULL,
  description VARCHAR(255) NOT NULL,
  tooth_fdi VARCHAR(16) DEFAULT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  created_utc CHAR(23) NOT NULL,
  KEY idx_blines_budget_role (budget_id, line_role),
  CONSTRAINT fk_blines_budget FOREIGN KEY (budget_id) REFERENCES app_budgets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_payment_methods (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_charges (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  payer_id BIGINT UNSIGNED DEFAULT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  entry_id BIGINT UNSIGNED DEFAULT NULL,
  charge_date DATE NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  written_off_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_charges_patient (patient_id, charge_date),
  CONSTRAINT fk_charges_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  payer_id BIGINT UNSIGNED DEFAULT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  payment_method_id BIGINT UNSIGNED DEFAULT NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  unavailable_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  collection_kind VARCHAR(32) NOT NULL DEFAULT 'collection',
  annulled_utc CHAR(23) DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_payments_patient_date (patient_id, payment_date),
  CONSTRAINT fk_payments_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_payment_allocations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  charge_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  KEY idx_alloc_charge (charge_id, active),
  KEY idx_alloc_payment (payment_id, active),
  CONSTRAINT fk_alloc_payment FOREIGN KEY (payment_id) REFERENCES app_payments(id) ON DELETE CASCADE,
  CONSTRAINT fk_alloc_charge FOREIGN KEY (charge_id) REFERENCES app_charges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED DEFAULT NULL,
  payer_id BIGINT UNSIGNED DEFAULT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  doc_type VARCHAR(24) NOT NULL DEFAULT 'invoice',
  series VARCHAR(16) NOT NULL DEFAULT 'F',
  doc_number INT UNSIGNED NOT NULL,
  doc_year SMALLINT UNSIGNED NOT NULL,
  issue_date DATE NOT NULL,
  issuer_name VARCHAR(200) NOT NULL,
  issuer_tax_id VARCHAR(40) DEFAULT NULL,
  recipient_name VARCHAR(200) NOT NULL,
  recipient_tax_id VARCHAR(40) DEFAULT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status VARCHAR(24) NOT NULL DEFAULT 'issued',
  chain_hash CHAR(64) DEFAULT NULL,
  prev_chain_hash CHAR(64) DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  created_by VARCHAR(80) DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  UNIQUE KEY uq_doc_series_num (center_id, doc_type, series, doc_year, doc_number),
  KEY idx_docs_patient_date (patient_id, issue_date),
  KEY idx_docs_date (issue_date, doc_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_document_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  document_id BIGINT UNSIGNED NOT NULL,
  line_no INT UNSIGNED NOT NULL DEFAULT 1,
  charge_id BIGINT UNSIGNED DEFAULT NULL,
  concept VARCHAR(255) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  KEY idx_doclines_doc (document_id),
  CONSTRAINT fk_doclines_doc FOREIGN KEY (document_id) REFERENCES app_documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_suppliers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  name VARCHAR(200) NOT NULL,
  tax_id VARCHAR(40) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_laboratories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  name VARCHAR(200) NOT NULL,
  tax_id VARCHAR(40) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_lab_shipments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  laboratory_id BIGINT UNSIGNED DEFAULT NULL,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  work_description VARCHAR(255) NOT NULL,
  serial_number VARCHAR(80) DEFAULT NULL,
  requested_date DATE NOT NULL,
  expected_date DATE DEFAULT NULL,
  delivered_date DATE DEFAULT NULL,
  placed_date DATE DEFAULT NULL,
  planned_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  final_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  notes TEXT DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_labship_patient (patient_id, requested_date),
  CONSTRAINT fk_labship_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(200) NOT NULL,
  stock_qty DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  min_stock DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_expenses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  supplier_id BIGINT UNSIGNED DEFAULT NULL,
  expense_date DATE NOT NULL,
  invoice_ref VARCHAR(80) DEFAULT NULL,
  concept VARCHAR(255) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO app_tariffs (id, center_id, code, name, is_insurer, active, created_utc, updated_utc)
VALUES (1, 1, 'PRIVATE', 'Private Tariff', 0, 1, '2026-01-01@00-00-00.000', '2026-01-01@00-00-00.000');

INSERT IGNORE INTO app_payment_methods (id, code, name, active) VALUES
  (1, 'CASH', 'Cash', 1),
  (2, 'CARD', 'Card', 1),
  (3, 'TRANSFER', 'Bank Transfer', 1),
  (4, 'DIRECT_DEBIT', 'Direct Debit', 1);
