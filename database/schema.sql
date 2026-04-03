-- LOAN_MGMT core schema
-- MySQL / MariaDB compatible
--
-- IMPORTANT:
-- On shared hosting (like InfinityFree) you usually CANNOT create databases
-- from SQL (you get "Access denied for user ... to database 'loan_mgmt'").
-- The database must be created from the hosting control panel and selected
-- in phpMyAdmin before running this script.
--
-- So keep the database creation lines commented when importing on hosting:
--
-- CREATE DATABASE IF NOT EXISTS loan_mgmt
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_unicode_ci;
-- USE loan_mgmt;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(191) NOT NULL,
  mobile VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('CUSTOMER', 'ADMIN', 'LENDER') NOT NULL DEFAULT 'CUSTOMER',
  status ENUM('ACTIVE', 'BLOCKED') NOT NULL DEFAULT 'ACTIVE',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS customers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  pan VARCHAR(20) NULL,
  dob DATE NULL,
  gender VARCHAR(20) NULL,
  employment_type VARCHAR(50) NULL,
  company_name VARCHAR(200) NULL,
  monthly_income DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  other_income DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  years_in_job INT UNSIGNED NULL,
  father_name VARCHAR(100) NULL,
  father_mobile VARCHAR(15) NULL,
  mother_name VARCHAR(100) NULL,
  mother_mobile VARCHAR(15) NULL,
  alternate_email VARCHAR(100) NULL,
  marital_status VARCHAR(20) NULL,
  current_address TEXT NULL,
  current_city VARCHAR(100) NULL,
  current_state VARCHAR(100) NULL,
  current_pin VARCHAR(10) NULL,
  address_type VARCHAR(20) NULL,
  permanent_address TEXT NULL,
  permanent_city VARCHAR(100) NULL,
  permanent_state VARCHAR(100) NULL,
  permanent_pin VARCHAR(10) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_customers_user_id (user_id),
  CONSTRAINT fk_customers_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS loan_products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  type VARCHAR(50) NOT NULL,
  min_amount DECIMAL(15,2) NOT NULL,
  max_amount DECIMAL(15,2) NOT NULL,
  min_tenure INT UNSIGNED NOT NULL,
  max_tenure INT UNSIGNED NOT NULL,
  min_roi DECIMAL(5,2) NOT NULL,
  max_roi DECIMAL(5,2) NOT NULL,
  processing_fee_type ENUM('FLAT', 'PERCENT') NOT NULL DEFAULT 'FLAT',
  processing_fee_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  overdue_penalty_type ENUM('FLAT_PER_DAY', 'PERCENT_PER_DAY') NOT NULL DEFAULT 'FLAT_PER_DAY',
  overdue_penalty_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  default_overdue_days INT UNSIGNED NOT NULL DEFAULT 60,
  status ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS product_eligibility_rules (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id BIGINT UNSIGNED NOT NULL,
  min_cibil INT UNSIGNED NULL,
  max_foir DECIMAL(5,2) NULL,
  min_income DECIMAL(15,2) NULL,
  max_unsecured_exposure DECIMAL(15,2) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_product_eligibility_product_id (product_id),
  CONSTRAINT fk_product_eligibility_product
    FOREIGN KEY (product_id) REFERENCES loan_products (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS product_risk_requirements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id BIGINT UNSIGNED NOT NULL,
  requires_aa TINYINT(1) NOT NULL DEFAULT 0,
  requires_docs TINYINT(1) NOT NULL DEFAULT 1,
  max_dpd INT UNSIGNED NULL,
  max_enquiries_12m INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_product_risk_product_id (product_id),
  CONSTRAINT fk_product_risk_product
    FOREIGN KEY (product_id) REFERENCES loan_products (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS loan_applications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  requested_amount DECIMAL(15,2) NULL,
  requested_tenure INT UNSIGNED NULL,
  purpose VARCHAR(200) NULL,
  preferred_emi_date INT UNSIGNED NULL,
  status ENUM(
    'DRAFT',
    'IN_PROGRESS',
    'SUBMITTED',
    'IN_REVIEW',
    'ELIGIBLE',
    'REJECTED',
    'APPROVED',
    'DISBURSED'
  ) NOT NULL DEFAULT 'DRAFT',
  agreement_signed TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  eligible_amount DECIMAL(15,2) NULL,
  default_roi DECIMAL(5,2) NULL,
  default_tenure_months INT UNSIGNED NULL,
  -- Admin finalization fields
  admin_sanction_amount DECIMAL(15,2) NULL,
  admin_platform_fee DECIMAL(15,2) NULL DEFAULT 0,
  admin_processing_fee DECIMAL(15,2) NULL DEFAULT 0,
  admin_other_charges DECIMAL(15,2) NULL DEFAULT 0,
  admin_final_roi DECIMAL(5,2) NULL,
  admin_final_tenure INT UNSIGNED NULL,
  admin_notes TEXT NULL,
  admin_approved_at TIMESTAMP NULL DEFAULT NULL,
  admin_approved_by BIGINT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_loan_applications_user_id (user_id),
  KEY idx_loan_applications_product_id (product_id),
  KEY idx_loan_applications_admin_approved_by (admin_approved_by),
  CONSTRAINT fk_loan_applications_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_loan_applications_product
    FOREIGN KEY (product_id) REFERENCES loan_products (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_loan_applications_admin_approved_by
    FOREIGN KEY (admin_approved_by) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS loan_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loan_application_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  principal DECIMAL(15,2) NOT NULL,
  roi DECIMAL(5,2) NOT NULL,
  tenure_months INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('ACTIVE', 'CLOSED', 'DEFAULT') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (id),
  KEY idx_loan_accounts_application_id (loan_application_id),
  KEY idx_loan_accounts_user_id (user_id),
  CONSTRAINT fk_loan_accounts_application
    FOREIGN KEY (loan_application_id) REFERENCES loan_applications (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_loan_accounts_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS emi_schedule (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loan_account_id BIGINT UNSIGNED NOT NULL,
  installment_no INT UNSIGNED NOT NULL,
  due_date DATE NOT NULL,
  principal_component DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  interest_component DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  total_emi DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  status ENUM('PENDING', 'PAID', 'OVERDUE') NOT NULL DEFAULT 'PENDING',
  paid_date DATE NULL,
  penalty_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id),
  KEY idx_emi_schedule_loan_account_id (loan_account_id),
  KEY idx_emi_schedule_installment (loan_account_id, installment_no),
  CONSTRAINT fk_emi_schedule_account
    FOREIGN KEY (loan_account_id) REFERENCES loan_accounts (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS disbursements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loan_account_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  to_account VARCHAR(50) NOT NULL,
  to_ifsc VARCHAR(20) NOT NULL,
  utr VARCHAR(100) NOT NULL,
  disbursed_at DATETIME NOT NULL,
  status ENUM('PENDING', 'SUCCESS', 'FAILED') NOT NULL DEFAULT 'SUCCESS',
  PRIMARY KEY (id),
  KEY idx_disbursements_account_id (loan_account_id),
  CONSTRAINT fk_disbursements_account
    FOREIGN KEY (loan_account_id) REFERENCES loan_accounts (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loan_account_id BIGINT UNSIGNED NOT NULL,
  emi_id BIGINT UNSIGNED NULL,
  amount_paid DECIMAL(15,2) NOT NULL,
  channel VARCHAR(50) NOT NULL,
  reference_no VARCHAR(100) NOT NULL,
  paid_at DATETIME NOT NULL,
  status ENUM('PENDING', 'SUCCESS', 'FAILED', 'REVERSED') NOT NULL DEFAULT 'PENDING',
  PRIMARY KEY (id),
  KEY idx_payments_loan_account_id (loan_account_id),
  KEY idx_payments_emi_id (emi_id),
  CONSTRAINT fk_payments_account
    FOREIGN KEY (loan_account_id) REFERENCES loan_accounts (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_payments_emi
    FOREIGN KEY (emi_id) REFERENCES emi_schedule (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS kyc_basic (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  pan VARCHAR(20) NOT NULL,
  dob DATE NULL,
  name VARCHAR(150) NULL,
  email VARCHAR(191) NOT NULL,
  mobile VARCHAR(20) NOT NULL,
  cibil_score INT UNSIGNED NULL,
  status ENUM('PENDING', 'VERIFIED') NOT NULL DEFAULT 'PENDING',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kyc_basic_user_id (user_id),
  KEY idx_kyc_basic_pan (pan),
  CONSTRAINT fk_kyc_basic_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS cibil_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  bureau_name VARCHAR(50) NOT NULL DEFAULT 'MOCK_BUREAU',
  score INT UNSIGNED NOT NULL,
  total_unsecured_exposure DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  raw_json JSON NOT NULL,
  fetched_at DATETIME NOT NULL,
  active_loans INT UNSIGNED NOT NULL DEFAULT 0,
  existing_emi_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  total_overdue DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  max_dpd INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_cibil_reports_user_id (user_id),
  CONSTRAINT fk_cibil_reports_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS bureau_trade_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_id BIGINT UNSIGNED NOT NULL,
  lender_name VARCHAR(191) NOT NULL,
  product_type VARCHAR(100) NOT NULL,
  sanctioned_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  current_balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  emi_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  status VARCHAR(50) NOT NULL,
  dpd_bucket VARCHAR(20) NOT NULL,
  opened_on DATE NULL,
  closed_on DATE NULL,
  PRIMARY KEY (id),
  KEY idx_bureau_trade_lines_report_id (report_id),
  CONSTRAINT fk_bureau_trade_lines_report
    FOREIGN KEY (report_id) REFERENCES cibil_reports (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS otps (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  mobile VARCHAR(20) NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  verified TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_otps_user_id (user_id),
  KEY idx_otps_mobile (mobile),
  CONSTRAINT fk_otps_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS kyc_details (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  kyc_type ENUM('SBA', 'LOAN', 'IA') NOT NULL DEFAULT 'LOAN',
  pan VARCHAR(20) NOT NULL,
  aadhaar_last4 VARCHAR(4) NOT NULL,
  ckyc_id VARCHAR(64) DEFAULT NULL,
  kyc_status ENUM('PENDING', 'VERIFIED', 'FAILED') NOT NULL DEFAULT 'PENDING',
  completed_at DATETIME NULL,
  kyc_expires_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kyc_details_user_id (user_id),
  CONSTRAINT fk_kyc_details_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS biometric_kyc_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(100) NOT NULL,
  txn_id VARCHAR(100) NOT NULL,
  status VARCHAR(50) NOT NULL,
  response_json JSON NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_biometric_kyc_user_id (user_id),
  CONSTRAINT fk_biometric_kyc_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bank_aa_data (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  aa_session_id VARCHAR(100) NOT NULL,
  consent_id VARCHAR(100) NOT NULL,
  status ENUM('PENDING', 'SUCCESS', 'FAILED') NOT NULL DEFAULT 'PENDING',
  raw_json_encrypted LONGTEXT NOT NULL,
  fetched_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_bank_aa_data_user_id (user_id),
  CONSTRAINT fk_bank_aa_data_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aa_derived_metrics (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  avg_monthly_income DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  avg_balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  total_emi_debits DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  salary_detected TINYINT(1) NOT NULL DEFAULT 0,
  primary_bank VARCHAR(191) DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_aa_derived_metrics_user_id (user_id),
  CONSTRAINT fk_aa_derived_metrics_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS eligibility_evaluations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  loan_application_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  cibil_score INT UNSIGNED NOT NULL,
  aa_income DECIMAL(15,2) NOT NULL,
  aa_emi DECIMAL(15,2) NOT NULL,
  foir DECIMAL(6,4) NOT NULL,
  risk_band ENUM('LOW', 'MEDIUM', 'HIGH') NOT NULL,
  eligible_amount DECIMAL(15,2) NOT NULL,
  min_roi DECIMAL(5,2) NOT NULL,
  max_roi DECIMAL(5,2) NOT NULL,
  max_tenure INT UNSIGNED NOT NULL,
  evaluation_status ENUM('ELIGIBLE', 'REJECTED') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_eligibility_eval_user_id (user_id),
  KEY idx_eligibility_eval_application_id (loan_application_id),
  CONSTRAINT fk_eligibility_eval_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_eligibility_eval_application
    FOREIGN KEY (loan_application_id) REFERENCES loan_applications (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_eligibility_eval_product
    FOREIGN KEY (product_id) REFERENCES loan_products (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS lender_cases (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loan_application_id BIGINT UNSIGNED NOT NULL,
  lender_user_id BIGINT UNSIGNED NULL,
  internal_score VARCHAR(50) NULL,
  verification_status ENUM('PENDING', 'IN_PROGRESS', 'VERIFIED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
  sanction_amount DECIMAL(15,2) NULL,
  sanction_roi DECIMAL(5,2) NULL,
  sanction_tenure INT UNSIGNED NULL,
  sanction_notes TEXT NULL,
  sanction_letter_path VARCHAR(500) NULL,
  kyc_remarks TEXT NULL,
  credit_remarks TEXT NULL,
  decision ENUM('APPROVE', 'REJECT', 'NEED_MORE_DOCS') NULL,
  decision_at TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lender_cases_application_id (loan_application_id),
  KEY idx_lender_cases_lender_user_id (lender_user_id),
  KEY idx_lender_cases_verification_status (verification_status),
  CONSTRAINT fk_lender_cases_application
    FOREIGN KEY (loan_application_id) REFERENCES loan_applications (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_lender_cases_lender_user
    FOREIGN KEY (lender_user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS lender_audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lender_case_id BIGINT UNSIGNED NOT NULL,
  lender_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  field_name VARCHAR(100) NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lender_audit_case_id (lender_case_id),
  KEY idx_lender_audit_lender_user_id (lender_user_id),
  CONSTRAINT fk_lender_audit_case
    FOREIGN KEY (lender_case_id) REFERENCES lender_cases (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_lender_audit_lender_user
    FOREIGN KEY (lender_user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  loan_application_id BIGINT UNSIGNED NOT NULL,
  doc_type ENUM('BANK_STATEMENT', 'ADDRESS', 'INCOME') NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_name VARCHAR(255) NULL,
  mime_type VARCHAR(100) NULL,
  status ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
  remarks TEXT NULL,
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_by BIGINT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_documents_user_id (user_id),
  KEY idx_documents_application_id (loan_application_id),
  KEY idx_documents_doc_type (doc_type),
  CONSTRAINT fk_documents_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_documents_application
    FOREIGN KEY (loan_application_id) REFERENCES loan_applications (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_documents_verified_by
    FOREIGN KEY (verified_by) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS activity_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  role VARCHAR(50) NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(50) NULL,
  entity_id BIGINT UNSIGNED NULL,
  metadata_json TEXT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_activity_logs_user_id (user_id),
  KEY idx_activity_logs_role (role),
  KEY idx_activity_logs_entity (entity_type, entity_id),
  KEY idx_activity_logs_created_at (created_at),
  CONSTRAINT fk_activity_logs_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- MIGRATION SECTION FOR EXISTING DATABASES
-- ============================================================================
-- If you have an existing database, run the queries below to add missing fields
-- These queries check if columns exist before adding them (safe to run multiple times)
-- ============================================================================
-- NOTE: On hosting, make sure you have already selected the correct database
-- in phpMyAdmin before running this section. No explicit USE statement needed.

-- Add wizard fields to customers table (only if they don't exist)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'gender');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN gender VARCHAR(20) NULL AFTER dob', 
    'SELECT "Column gender already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'company_name');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN company_name VARCHAR(200) NULL AFTER employment_type', 
    'SELECT "Column company_name already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'other_income');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN other_income DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER monthly_income', 
    'SELECT "Column other_income already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'years_in_job');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN years_in_job INT UNSIGNED NULL AFTER other_income', 
    'SELECT "Column years_in_job already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'current_address');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN current_address TEXT NULL AFTER alternate_email', 
    'SELECT "Column current_address already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'current_city');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN current_city VARCHAR(100) NULL AFTER current_address', 
    'SELECT "Column current_city already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'current_state');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN current_state VARCHAR(100) NULL AFTER current_city', 
    'SELECT "Column current_state already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'current_pin');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN current_pin VARCHAR(10) NULL AFTER current_state', 
    'SELECT "Column current_pin already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'address_type');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN address_type VARCHAR(20) NULL AFTER current_pin', 
    'SELECT "Column address_type already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'permanent_address');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN permanent_address TEXT NULL AFTER address_type', 
    'SELECT "Column permanent_address already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'permanent_city');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN permanent_city VARCHAR(100) NULL AFTER permanent_address', 
    'SELECT "Column permanent_city already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'permanent_state');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN permanent_state VARCHAR(100) NULL AFTER permanent_city', 
    'SELECT "Column permanent_state already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'permanent_pin');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN permanent_pin VARCHAR(10) NULL AFTER permanent_state', 
    'SELECT "Column permanent_pin already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add fields to loan_applications table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'purpose');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE loan_applications ADD COLUMN purpose VARCHAR(200) NULL AFTER requested_tenure', 
    'SELECT "Column purpose already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'preferred_emi_date');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE loan_applications ADD COLUMN preferred_emi_date INT UNSIGNED NULL AFTER purpose', 
    'SELECT "Column preferred_emi_date already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add fields to kyc_basic table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'kyc_basic' 
    AND COLUMN_NAME = 'dob');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE kyc_basic ADD COLUMN dob DATE NULL AFTER pan', 
    'SELECT "Column dob already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'kyc_basic' 
    AND COLUMN_NAME = 'name');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE kyc_basic ADD COLUMN name VARCHAR(150) NULL AFTER dob', 
    'SELECT "Column name already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update loan_applications status enum to include IN_PROGRESS
SET @enum_has_in_progress = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'status'
    AND COLUMN_TYPE LIKE '%IN_PROGRESS%');
SET @sql = IF(@enum_has_in_progress = 0, 
    'ALTER TABLE loan_applications MODIFY COLUMN status ENUM(\'DRAFT\', \'IN_PROGRESS\', \'SUBMITTED\', \'IN_REVIEW\', \'ELIGIBLE\', \'REJECTED\', \'APPROVED\', \'DISBURSED\') NOT NULL DEFAULT \'DRAFT\'', 
    'SELECT "Status enum already includes IN_PROGRESS" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Make loan_applications fields nullable for DRAFT support (if not already)
SET @col_nullable = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'product_id');
SET @sql = IF(@col_nullable = 'NO', 
    'ALTER TABLE loan_applications MODIFY COLUMN product_id BIGINT UNSIGNED NULL', 
    'SELECT "Column product_id is already nullable" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_nullable = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'requested_amount');
SET @sql = IF(@col_nullable = 'NO', 
    'ALTER TABLE loan_applications MODIFY COLUMN requested_amount DECIMAL(15,2) NULL', 
    'SELECT "Column requested_amount is already nullable" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_nullable = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'requested_tenure');
SET @sql = IF(@col_nullable = 'NO', 
    'ALTER TABLE loan_applications MODIFY COLUMN requested_tenure INT UNSIGNED NULL', 
    'SELECT "Column requested_tenure is already nullable" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Make customers fields nullable for wizard flow (if not already)
SET @col_nullable = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'pan');
SET @sql = IF(@col_nullable = 'NO', 
    'ALTER TABLE customers MODIFY COLUMN pan VARCHAR(20) NULL', 
    'SELECT "Column pan is already nullable" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_nullable = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'dob');
SET @sql = IF(@col_nullable = 'NO', 
    'ALTER TABLE customers MODIFY COLUMN dob DATE NULL', 
    'SELECT "Column dob is already nullable" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_nullable = (SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'employment_type');
SET @sql = IF(@col_nullable = 'NO', 
    'ALTER TABLE customers MODIFY COLUMN employment_type VARCHAR(50) NULL', 
    'SELECT "Column employment_type is already nullable" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add admin decision fields to loan_applications (if not exist)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'admin_sanction_amount');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE loan_applications 
     ADD COLUMN admin_sanction_amount DECIMAL(15,2) NULL AFTER default_tenure_months,
     ADD COLUMN admin_platform_fee DECIMAL(15,2) NULL DEFAULT 0 AFTER admin_sanction_amount,
     ADD COLUMN admin_processing_fee DECIMAL(15,2) NULL DEFAULT 0 AFTER admin_platform_fee,
     ADD COLUMN admin_other_charges DECIMAL(15,2) NULL DEFAULT 0 AFTER admin_processing_fee,
     ADD COLUMN admin_final_roi DECIMAL(5,2) NULL AFTER admin_other_charges,
     ADD COLUMN admin_final_tenure INT UNSIGNED NULL AFTER admin_final_roi,
     ADD COLUMN admin_notes TEXT NULL AFTER admin_final_tenure,
     ADD COLUMN admin_approved_at TIMESTAMP NULL DEFAULT NULL AFTER admin_notes,
     ADD COLUMN admin_approved_by BIGINT UNSIGNED NULL AFTER admin_approved_at', 
    'SELECT "Admin decision columns already exist" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key for admin_approved_by if column exists but FK doesn't
SET @fk_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND CONSTRAINT_NAME = 'fk_loan_applications_admin_approved_by');
SET @col_exists_check = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'admin_approved_by');
SET @sql = IF(@fk_exists = 0 AND @col_exists_check > 0, 
    'ALTER TABLE loan_applications 
     ADD CONSTRAINT fk_loan_applications_admin_approved_by 
     FOREIGN KEY (admin_approved_by) REFERENCES users (id) 
     ON DELETE SET NULL ON UPDATE CASCADE', 
    'SELECT "Admin approved_by foreign key already exists or columns not present" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update loan_applications status enum to include admin statuses
SET @enum_has_approved_by_admin = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'status' 
    AND COLUMN_TYPE LIKE '%APPROVED_BY_ADMIN%');
SET @sql = IF(@enum_has_approved_by_admin = 0, 
    'ALTER TABLE loan_applications 
     MODIFY COLUMN status ENUM(
       "DRAFT",
       "IN_PROGRESS",
       "SUBMITTED",
       "IN_REVIEW",
       "ELIGIBLE",
       "REJECTED",
       "APPROVED",
       "APPROVED_BY_ADMIN",
       "REJECTED_BY_ADMIN",
       "DISBURSED"
     ) NOT NULL DEFAULT "DRAFT"', 
    'SELECT "Status enum already includes admin statuses" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add Aadhaar address fields (main address) to customers table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'main_address');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers 
     ADD COLUMN main_address TEXT NULL AFTER permanent_pin,
     ADD COLUMN main_city VARCHAR(100) NULL AFTER main_address,
     ADD COLUMN main_state VARCHAR(100) NULL AFTER main_city,
     ADD COLUMN main_pin VARCHAR(10) NULL AFTER main_state', 
    'SELECT "Aadhaar address columns already exist" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add income mode and salary fields to customers table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'income_mode');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers 
     ADD COLUMN income_mode ENUM("CASH", "ACCOUNT") NULL AFTER years_in_job,
     ADD COLUMN salary_bank_name VARCHAR(200) NULL AFTER income_mode,
     ADD COLUMN salary_account_type VARCHAR(50) NULL AFTER salary_bank_name,
     ADD COLUMN salary_avg_credit DECIMAL(15,2) NULL AFTER salary_account_type,
     ADD COLUMN salary_credit_day TINYINT UNSIGNED NULL AFTER salary_avg_credit', 
    'SELECT "Income mode columns already exist" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add repayment mode to loan_applications table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'repayment_mode');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE loan_applications 
     ADD COLUMN repayment_mode ENUM("AUTO_DEBIT", "CASH_DEPOSIT", "UPI_NETBANKING") NULL AFTER preferred_emi_date', 
    'SELECT "Repayment mode column already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add Aadhaar father name field to kyc_details (for linking to guardian)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'kyc_details' 
    AND COLUMN_NAME = 'aadhaar_father_name');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE kyc_details 
     ADD COLUMN aadhaar_father_name VARCHAR(150) NULL AFTER aadhaar_last4', 
    'SELECT "Aadhaar father name column already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Instant Loan Offers table
CREATE TABLE IF NOT EXISTS instant_loan_offers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  eligibility_id BIGINT UNSIGNED NULL,
  offered_amount DECIMAL(15,2) NOT NULL,
  offered_roi DECIMAL(5,2) NOT NULL,
  offered_tenure INT UNSIGNED NOT NULL,
  monthly_emi DECIMAL(15,2) NOT NULL,
  processing_fee DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  platform_fee DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  net_disbursal DECIMAL(15,2) NOT NULL,
  status ENUM('PENDING', 'ACCEPTED', 'REJECTED', 'EXPIRED') NOT NULL DEFAULT 'PENDING',
  expires_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  accepted_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_instant_offers_user_id (user_id),
  KEY idx_instant_offers_status (status),
  CONSTRAINT fk_instant_offers_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registration Audit Logs table
CREATE TABLE IF NOT EXISTS registration_audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  session_id VARCHAR(255) NULL,
  step_name VARCHAR(100) NOT NULL,
  step_data JSON NULL,
  ip_address VARCHAR(45) NULL,
  user_agent TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reg_audit_user_id (user_id),
  KEY idx_reg_audit_session (session_id),
  KEY idx_reg_audit_step (step_name),
  CONSTRAINT fk_reg_audit_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add origin field to loan_accounts to track instant vs manual
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_accounts' 
    AND COLUMN_NAME = 'origin');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE loan_accounts 
     ADD COLUMN origin ENUM("INSTANT", "MANUAL") NOT NULL DEFAULT "MANUAL" AFTER status', 
    'SELECT "Origin column already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- User Bank Accounts table (for PAN-linked bank details)
CREATE TABLE IF NOT EXISTS user_bank_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  bank_name VARCHAR(100) NOT NULL,
  account_number VARCHAR(50) NOT NULL,
  ifsc_code VARCHAR(20) NOT NULL,
  account_holder_name VARCHAR(150) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_bank_user_id (user_id),
  KEY idx_user_bank_user_id (user_id),
  CONSTRAINT fk_user_bank_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Video KYC table
CREATE TABLE IF NOT EXISTS video_kyc (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  loan_application_id BIGINT UNSIGNED NOT NULL,
  status ENUM('SUCCESS', 'FAILED', 'PENDING') NOT NULL DEFAULT 'PENDING',
  liveliness ENUM('PASS', 'FAIL') NULL,
  id_match ENUM('PASS', 'FAIL') NULL,
  remarks TEXT NULL,
  completed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_video_kyc_user_id (user_id),
  KEY idx_video_kyc_application_id (loan_application_id),
  CONSTRAINT fk_video_kyc_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_video_kyc_application
    FOREIGN KEY (loan_application_id) REFERENCES loan_applications (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add video_kyc_status to loan_applications
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'loan_applications' 
    AND COLUMN_NAME = 'video_kyc_status');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE loan_applications 
     ADD COLUMN video_kyc_status ENUM("SUCCESS", "FAILED", "PENDING") NULL AFTER status', 
    'SELECT "video_kyc_status column already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add guardian_type to customers table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'guardian_type');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers 
     ADD COLUMN guardian_type ENUM("FATHER", "MOTHER", "SPOUSE") NULL AFTER marital_status', 
    'SELECT "guardian_type column already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add secondary_guardian_type to customers table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'customers' 
    AND COLUMN_NAME = 'secondary_guardian_type');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE customers 
     ADD COLUMN secondary_guardian_type ENUM("FATHER", "MOTHER", "SPOUSE") NULL AFTER father_mobile', 
    'SELECT "secondary_guardian_type column already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- OTP table for mobile verification
CREATE TABLE IF NOT EXISTS otps (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  mobile VARCHAR(20) NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  purpose VARCHAR(50) NOT NULL DEFAULT 'MOBILE_VERIFY',
  expires_at DATETIME NOT NULL,
  verified_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_otps_user_id (user_id),
  KEY idx_otps_mobile (mobile),
  KEY idx_otps_purpose (purpose),
  CONSTRAINT fk_otps_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CKYC records table
CREATE TABLE IF NOT EXISTS ckyc_records (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  pan VARCHAR(10) NOT NULL,
  mobile VARCHAR(15) NOT NULL,
  ckyc_id VARCHAR(30) NULL,
  status ENUM('VERIFIED', 'NOT_FOUND', 'ERROR') NOT NULL DEFAULT 'NOT_FOUND',
  name VARCHAR(150) NULL,
  dob DATE NULL,
  address TEXT NULL,
  father_name VARCHAR(150) NULL,
  raw_json TEXT NULL,
  fetched_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ckyc_user_id (user_id),
  KEY idx_ckyc_pan (pan),
  KEY idx_ckyc_status (status),
  CONSTRAINT fk_ckyc_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add mobile_verified to users table
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'users' 
    AND COLUMN_NAME = 'mobile_verified');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE users 
     ADD COLUMN mobile_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER mobile', 
    'SELECT "mobile_verified column already exists" AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'All migrations completed successfully!' AS result;
