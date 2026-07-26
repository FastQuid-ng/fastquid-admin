-- One-time migration for existing databases that already have payment_proofs
-- from before partial-payment support was added (tables.sql already has this
-- built in for fresh installs — this file is only for upgrading a live DB).
-- Safe to run once: mysql -u root fastquid < database/migrate_partial_payments.sql

ALTER TABLE payment_proofs
  ADD COLUMN IF NOT EXISTS amount decimal(12,2) NOT NULL DEFAULT 0.00 AFTER loan_application_id;
