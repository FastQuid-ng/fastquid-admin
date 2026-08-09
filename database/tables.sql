-- fastquid-admin database schema
-- Tables are listed in FK-safe creation order.
-- Any new table created in the admin panel must be appended here.
-- Safe to run against an existing database — CREATE TABLE IF NOT EXISTS skips tables that already exist.
--
-- Usage: mysql -u root fastquid < database/tables.sql
-- Run fastquid-user/database/tables.sql FIRST — transactions and payment_proofs
-- below reference the users and loan_applications tables it creates.
-- Seed data afterwards with: php database/seed_admin.php / seed_email_templates.php
--
-- Scope: tables owned/written by fastquid-admin only (admins, transactions,
-- payment_proofs, email_templates), applied against the same shared
-- `fastquid` database that fastquid-user/database/tables.sql populates.

SET FOREIGN_KEY_CHECKS = 0;

-- ─── Admins & Auth ───────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS admins (
  id int(11) NOT NULL AUTO_INCREMENT,
  name varchar(150) NOT NULL,
  email varchar(150) NOT NULL,
  password varchar(255) NOT NULL,
  role enum('super_admin','admin','support') DEFAULT 'admin',
  status enum('active','inactive') DEFAULT 'active',
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS admin_password_resets (
  id int(11) NOT NULL AUTO_INCREMENT,
  admin_id int(11) NOT NULL,
  token varchar(255) NOT NULL,
  expires_at datetime NOT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY token (token),
  UNIQUE KEY admin_id (admin_id),
  CONSTRAINT fk_admin_password_resets_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ─── Loan Operations ─────────────────────────────────────────────────────────
-- Admin-side records that extend fastquid-user's users/loan_applications
-- tables; fastquid-user/database/tables.sql must be run before this section.

-- Mirrors the columns already read/written by fastquid-user/auth/transaction_auth.php
CREATE TABLE IF NOT EXISTS transactions (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  loan_application_id int(11) DEFAULT NULL,
  reference_number varchar(50) NOT NULL,
  transaction_type enum('disbursement','repayment','fee','refund') NOT NULL,
  amount decimal(12,2) NOT NULL,
  fee decimal(12,2) DEFAULT 0.00,
  percentage decimal(5,2) DEFAULT NULL,
  duration int(11) DEFAULT NULL,
  start_date date DEFAULT NULL,
  end_date date DEFAULT NULL,
  status enum('pending','successful','failed') DEFAULT 'pending',
  remarks varchar(255) DEFAULT NULL,
  -- Populated once Paystack confirms the payment (webhook, borrower redirect,
  -- or an admin's manual "Verify with Paystack") — null for bank-transfer /
  -- manually-marked-paid transactions, which never go through Paystack.
  gateway_channel varchar(50) DEFAULT NULL,
  gateway_response varchar(255) DEFAULT NULL,
  gateway_currency varchar(10) DEFAULT NULL,
  gateway_paid_at datetime DEFAULT NULL,
  gateway_data json DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY reference_number (reference_number),
  KEY idx_user_id (user_id),
  KEY idx_loan_application_id (loan_application_id),
  CONSTRAINT fk_transactions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_transactions_loan_application FOREIGN KEY (loan_application_id) REFERENCES loan_applications (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Mirrors the exact columns fastquid-user/auth/upload_proof_auth.php already
-- inserts (user_id, file_path, status, uploaded_at) — status kept capitalized
-- ('Pending' etc.) to match that file's literal INSERT value verbatim, so no
-- edit to fastquid-user is needed. Extra columns added here for admin review.
CREATE TABLE IF NOT EXISTS payment_proofs (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  loan_application_id int(11) DEFAULT NULL,
  amount decimal(12,2) NOT NULL DEFAULT 0.00,
  file_path varchar(255) NOT NULL,
  status enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  reviewed_by int(11) DEFAULT NULL,
  reviewed_at datetime DEFAULT NULL,
  remarks text DEFAULT NULL,
  uploaded_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_user_id (user_id),
  KEY idx_loan_application_id (loan_application_id),
  KEY idx_reviewed_by (reviewed_by),
  CONSTRAINT fk_payment_proofs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_payment_proofs_loan_application FOREIGN KEY (loan_application_id) REFERENCES loan_applications (id) ON DELETE SET NULL,
  CONSTRAINT fk_payment_proofs_reviewer FOREIGN KEY (reviewed_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ─── Email Templates ─────────────────────────────────────────────────────────
-- Stores every outbound email (admin + fastquid-user) as an editable
-- subject/body pair, so admins can customize copy from the "Email Templates"
-- settings page without a code deploy. Seed with: php database/seed_email_templates.php

CREATE TABLE IF NOT EXISTS email_templates (
  id int(11) NOT NULL AUTO_INCREMENT,
  template_key varchar(64) NOT NULL,
  category varchar(50) NOT NULL,
  name varchar(150) NOT NULL,
  description varchar(255) DEFAULT NULL,
  subject varchar(255) NOT NULL,
  body_html mediumtext NOT NULL,
  variables varchar(500) DEFAULT NULL,
  updated_by int(11) DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY template_key (template_key),
  KEY idx_updated_by (updated_by),
  CONSTRAINT fk_email_templates_admin FOREIGN KEY (updated_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
