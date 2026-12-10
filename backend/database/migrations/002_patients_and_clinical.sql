-- CliDen Core Migration 002: Professionals, Patients, Clinical History, Odontogram, Periodontal, Orthodontics & Recalls

CREATE TABLE IF NOT EXISTS app_professionals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  code VARCHAR(32) DEFAULT NULL,
  first_name VARCHAR(120) NOT NULL,
  last_name VARCHAR(160) NOT NULL,
  alias VARCHAR(80) DEFAULT NULL,
  specialty VARCHAR(120) DEFAULT NULL,
  license_number VARCHAR(64) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_prof_center_active (center_id, active),
  CONSTRAINT fk_prof_center FOREIGN KEY (center_id) REFERENCES app_centers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_patients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  record_number VARCHAR(40) NOT NULL,
  first_name VARCHAR(120) NOT NULL,
  last_name VARCHAR(160) NOT NULL,
  document_type VARCHAR(32) DEFAULT NULL,
  identity_document VARCHAR(40) DEFAULT NULL,
  birth_date DATE DEFAULT NULL,
  sex VARCHAR(16) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  phone_alt VARCHAR(40) DEFAULT NULL,
  mobile VARCHAR(40) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  postal_code VARCHAR(20) DEFAULT NULL,
  city VARCHAR(120) DEFAULT NULL,
  province VARCHAR(120) DEFAULT NULL,
  country_code CHAR(2) DEFAULT NULL,
  consent_privacy TINYINT(1) NOT NULL DEFAULT 0,
  consent_clinical_comms TINYINT(1) NOT NULL DEFAULT 0,
  consent_marketing TINYINT(1) NOT NULL DEFAULT 0,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  row_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  UNIQUE KEY uq_patient_center_record (center_id, record_number),
  KEY idx_patient_name (last_name, first_name),
  KEY idx_patient_doc (identity_document),
  CONSTRAINT fk_patient_center FOREIGN KEY (center_id) REFERENCES app_centers(id),
  CONSTRAINT fk_patient_prof FOREIGN KEY (professional_id) REFERENCES app_professionals(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_payers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  legal_name VARCHAR(200) NOT NULL,
  tax_id VARCHAR(40) DEFAULT NULL,
  is_company TINYINT(1) NOT NULL DEFAULT 0,
  address VARCHAR(255) DEFAULT NULL,
  postal_code VARCHAR(20) DEFAULT NULL,
  city VARCHAR(120) DEFAULT NULL,
  province VARCHAR(120) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_payer_name (legal_name),
  CONSTRAINT fk_payer_center FOREIGN KEY (center_id) REFERENCES app_centers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_patient_payers (
  patient_id BIGINT UNSIGNED NOT NULL,
  payer_id BIGINT UNSIGNED NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  PRIMARY KEY (patient_id, payer_id),
  CONSTRAINT fk_pp_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_payer FOREIGN KEY (payer_id) REFERENCES app_payers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_patient_alerts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  severity VARCHAR(16) NOT NULL DEFAULT 'important',
  body TEXT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_alerts_patient_active (patient_id, active),
  CONSTRAINT fk_alerts_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_clinical_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  entry_number INT UNSIGNED NOT NULL DEFAULT 1,
  entry_kind VARCHAR(32) NOT NULL DEFAULT 'treatment',
  status VARCHAR(32) NOT NULL DEFAULT 'planned',
  treatment_code VARCHAR(40) DEFAULT NULL,
  description VARCHAR(255) NOT NULL,
  tooth_fdi VARCHAR(16) DEFAULT NULL,
  surfaces VARCHAR(32) DEFAULT NULL,
  acts INT NOT NULL DEFAULT 1,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  clinical_date DATE DEFAULT NULL,
  completed_date DATE DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_entries_patient_date (patient_id, clinical_date, id),
  KEY idx_entries_status (status, active),
  CONSTRAINT fk_entries_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_entries_center FOREIGN KEY (center_id) REFERENCES app_centers(id),
  CONSTRAINT fk_entries_prof FOREIGN KEY (professional_id) REFERENCES app_professionals(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_clinical_notes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  clinical_date DATE NOT NULL,
  body TEXT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_notes_patient_date (patient_id, clinical_date),
  CONSTRAINT fk_notes_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_odontogram_teeth (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  tooth_fdi VARCHAR(8) NOT NULL,
  condition_code VARCHAR(32) NOT NULL DEFAULT 'healthy',
  surfaces VARCHAR(32) DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  updated_utc CHAR(23) NOT NULL,
  UNIQUE KEY uq_odg_patient_tooth (patient_id, tooth_fdi),
  CONSTRAINT fk_odg_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_periodontal_charts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  exam_date DATE NOT NULL,
  measurements_json LONGTEXT NOT NULL,
  notes TEXT DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_perio_patient (patient_id, exam_date),
  CONSTRAINT fk_perio_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_orthodontics (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL UNIQUE,
  start_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  retention_start_date DATE DEFAULT NULL,
  retention_end_date DATE DEFAULT NULL,
  appliance VARCHAR(180) DEFAULT NULL,
  diagnosis TEXT DEFAULT NULL,
  treatment_plan TEXT DEFAULT NULL,
  observations TEXT DEFAULT NULL,
  updated_utc CHAR(23) NOT NULL,
  CONSTRAINT fk_ortho_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_implants (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  tooth_fdi VARCHAR(16) DEFAULT NULL,
  placement_date DATE NOT NULL,
  manufacturer VARCHAR(160) DEFAULT NULL,
  model VARCHAR(160) DEFAULT NULL,
  lot_number VARCHAR(80) DEFAULT NULL,
  diameter_mm VARCHAR(24) DEFAULT NULL,
  length_mm VARCHAR(24) DEFAULT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'placed',
  notes TEXT DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_implants_patient (patient_id),
  CONSTRAINT fk_implants_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_recalls (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  recall_type VARCHAR(120) NOT NULL,
  scheduled_date DATE NOT NULL,
  channel_phone TINYINT(1) NOT NULL DEFAULT 0,
  channel_sms TINYINT(1) NOT NULL DEFAULT 0,
  channel_email TINYINT(1) NOT NULL DEFAULT 0,
  channel_letter TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  comment TEXT DEFAULT NULL,
  completed_utc CHAR(23) DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_recalls_patient_status (patient_id, status, scheduled_date),
  CONSTRAINT fk_recalls_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_patient_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  doc_kind VARCHAR(40) NOT NULL DEFAULT 'letter',
  title VARCHAR(255) NOT NULL,
  body LONGTEXT DEFAULT NULL,
  storage_rel VARCHAR(255) DEFAULT NULL,
  sha256 CHAR(64) DEFAULT NULL,
  created_by VARCHAR(80) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  KEY idx_pdocs_patient (patient_id, active),
  CONSTRAINT fk_pdocs_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_prescriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  prescription_date DATE NOT NULL,
  medication VARCHAR(255) NOT NULL,
  dosage VARCHAR(255) DEFAULT NULL,
  units VARCHAR(64) DEFAULT NULL,
  instructions TEXT DEFAULT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'active',
  created_utc CHAR(23) NOT NULL,
  KEY idx_rx_patient (patient_id, prescription_date),
  CONSTRAINT fk_rx_patient FOREIGN KEY (patient_id) REFERENCES app_patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
