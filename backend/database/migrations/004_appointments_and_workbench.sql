-- CliDen Core Migration 004: Agenda, Appointments, Contacts & Reference Lookups

CREATE TABLE IF NOT EXISTS app_appointment_books (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  name VARCHAR(120) NOT NULL,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  slot_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  CONSTRAINT fk_books_center FOREIGN KEY (center_id) REFERENCES app_centers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_appointments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  book_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  patient_id BIGINT UNSIGNED DEFAULT NULL,
  professional_id BIGINT UNSIGNED DEFAULT NULL,
  appointment_date DATE NOT NULL,
  start_time TIME NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  status VARCHAR(24) NOT NULL DEFAULT 'planned',
  reason VARCHAR(200) DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  arrived_utc CHAR(23) DEFAULT NULL,
  in_chair_utc CHAR(23) DEFAULT NULL,
  completed_utc CHAR(23) DEFAULT NULL,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL,
  KEY idx_appt_date_book (appointment_date, book_id, start_time),
  KEY idx_appt_patient (patient_id, appointment_date),
  CONSTRAINT fk_appt_center FOREIGN KEY (center_id) REFERENCES app_centers(id),
  CONSTRAINT fk_appt_book FOREIGN KEY (book_id) REFERENCES app_appointment_books(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_contacts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  center_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
  name VARCHAR(200) NOT NULL,
  category VARCHAR(64) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  mobile VARCHAR(40) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_utc CHAR(23) NOT NULL,
  updated_utc CHAR(23) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_reference_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(64) NOT NULL,
  code VARCHAR(40) NOT NULL,
  label VARCHAR(200) NOT NULL,
  metadata_json TEXT DEFAULT NULL,
  module_id VARCHAR(64) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_ref_cat_code (category, code),
  KEY idx_ref_cat_active (category, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO app_appointment_books (id, center_id, name, slot_minutes, active, created_utc)
VALUES (1, 1, 'General Agenda', 15, 1, '2026-01-01@00-00-00.000');
