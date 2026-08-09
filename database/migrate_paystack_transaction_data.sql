-- One-time migration for existing databases that already have `transactions`
-- from before Paystack response data was persisted (tables.sql already has
-- this built in for fresh installs — this file is only for upgrading a live DB).
-- Safe to run once: mysql -u root fastquid < database/migrate_paystack_transaction_data.sql

ALTER TABLE transactions
  ADD COLUMN IF NOT EXISTS gateway_channel varchar(50) DEFAULT NULL AFTER remarks,
  ADD COLUMN IF NOT EXISTS gateway_response varchar(255) DEFAULT NULL AFTER gateway_channel,
  ADD COLUMN IF NOT EXISTS gateway_currency varchar(10) DEFAULT NULL AFTER gateway_response,
  ADD COLUMN IF NOT EXISTS gateway_paid_at datetime DEFAULT NULL AFTER gateway_currency,
  ADD COLUMN IF NOT EXISTS gateway_data json DEFAULT NULL AFTER gateway_paid_at;
