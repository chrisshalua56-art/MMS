-- MySQL 8.2+ compatible migration to reconcile existing mms_db instances
-- Run once against an existing mms_db database created from mms_db.sql

USE mms_db;

-- 1. Add missing NIDA and car collateral columns to clients
ALTER TABLE clients
    ADD COLUMN nida_number VARCHAR(20) DEFAULT NULL AFTER id_number,
    ADD COLUMN car_plate_number VARCHAR(20) DEFAULT NULL AFTER business_photo_path,
    ADD COLUMN car_model VARCHAR(100) DEFAULT NULL AFTER car_plate_number,
    ADD COLUMN car_chassis_number VARCHAR(50) DEFAULT NULL AFTER car_model,
    ADD COLUMN car_card_path VARCHAR(255) DEFAULT NULL AFTER car_chassis_number;

-- 2. Enforce unique client emails (ensure no duplicates exist first)
ALTER TABLE clients
    ADD UNIQUE KEY uniq_clients_email (email);

-- 3. Repair corrupted empty payment_method ENUM values from prior mobile-money rows
UPDATE payment_transactions
SET payment_method = 'Mobile Money'
WHERE payment_method = '';

-- 4. Disable stuck maintenance_mode toggle from old checkbox bug & standardize currency to TZS
UPDATE system_settings
SET setting_value = '0'
WHERE setting_key = 'maintenance_mode';

UPDATE system_settings
SET setting_value = 'TZS'
WHERE setting_key IN ('currency_code', 'currency_symbol');

-- 5. Invalidate previously stored unhashed remember_token / reset_token values
UPDATE users SET remember_token = NULL, reset_token = NULL, reset_expires = NULL;
UPDATE clients SET remember_token = NULL, reset_token = NULL, reset_expires = NULL;

-- 6. Prevent cascading deletion of financial ledger history
ALTER TABLE payment_transactions DROP FOREIGN KEY payment_transactions_ibfk_1;
ALTER TABLE payment_transactions
    ADD CONSTRAINT payment_transactions_ibfk_1 FOREIGN KEY (repayment_id) REFERENCES repayments(id) ON DELETE RESTRICT;

ALTER TABLE repayments DROP FOREIGN KEY repayments_ibfk_1;
ALTER TABLE repayments
    ADD CONSTRAINT repayments_ibfk_1 FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE RESTRICT;

ALTER TABLE loans DROP FOREIGN KEY loans_ibfk_1;
ALTER TABLE loans
    ADD CONSTRAINT loans_ibfk_1 FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT;

ALTER TABLE savings_accounts DROP FOREIGN KEY savings_accounts_ibfk_1;
ALTER TABLE savings_accounts
    ADD CONSTRAINT savings_accounts_ibfk_1 FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT;

ALTER TABLE savings_transactions DROP FOREIGN KEY savings_transactions_ibfk_1;
ALTER TABLE savings_transactions
    ADD CONSTRAINT savings_transactions_ibfk_1 FOREIGN KEY (account_id) REFERENCES savings_accounts(id) ON DELETE RESTRICT;

