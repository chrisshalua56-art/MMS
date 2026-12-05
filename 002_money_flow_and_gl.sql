-- Migration 002: End-to-End Microfinance Money Flow, Double-Entry GL, Pending Payment Queue & Teller EOD
-- Compatible with MySQL 8.0+ / 8.2+

USE mms_db;

-- 1. Extend loans with amortization schedule_type, origination fee, disbursement channel, and write-off metadata
ALTER TABLE loans
    ADD COLUMN schedule_type ENUM('flat','reducing') NOT NULL DEFAULT 'flat' AFTER term_months,
    ADD COLUMN origination_fee DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER amount,
    ADD COLUMN disbursement_channel ENUM('Cash','Bank Transfer','Mobile Money','Client Savings') DEFAULT 'Cash' AFTER disbursement_date,
    ADD COLUMN disbursement_reference VARCHAR(100) DEFAULT NULL AFTER disbursement_channel,
    ADD COLUMN written_off_by INT DEFAULT NULL AFTER disbursed_by,
    ADD COLUMN written_off_at DATETIME DEFAULT NULL AFTER written_off_by,
    ADD COLUMN write_off_reason TEXT DEFAULT NULL AFTER written_off_at;

-- 2. Extend savings_accounts with compulsory/collateral locked_balance
ALTER TABLE savings_accounts
    ADD COLUMN locked_balance DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER balance;

-- 3. Extend payment_transactions payment_method to include 'Client Savings' & reversal tracking
ALTER TABLE payment_transactions
    MODIFY COLUMN payment_method ENUM('Cash','Bank Transfer','Mobile Money','Cheque','Client Savings') NOT NULL,
    ADD COLUMN is_reversed TINYINT(1) NOT NULL DEFAULT 0 AFTER payment_date,
    ADD COLUMN reversed_by INT DEFAULT NULL AFTER is_reversed,
    ADD COLUMN reversal_reason VARCHAR(255) DEFAULT NULL AFTER reversed_by;

-- 4. Pending Payment Requests (Teller Reconciliation Queue for client portal submissions)
CREATE TABLE IF NOT EXISTS pending_payment_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    request_type ENUM('Loan Repayment','Savings Deposit') NOT NULL,
    loan_id INT DEFAULT NULL,
    repayment_id INT DEFAULT NULL,
    savings_account_id INT DEFAULT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    transaction_reference VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
    reviewed_by INT DEFAULT NULL,
    review_notes TEXT DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ppr_status (status),
    KEY idx_ppr_client (client_id),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Double-Entry General Ledger: Chart of Accounts
CREATE TABLE IF NOT EXISTS gl_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(120) NOT NULL,
    account_type ENUM('Asset','Liability','Equity','Income','Expense') NOT NULL,
    normal_balance ENUM('Debit','Credit') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO gl_accounts (code, name, account_type, normal_balance) VALUES
('1010', 'Cash in Vault / Teller Till',        'Asset',     'Debit'),
('1020', 'Bank Operating Account',             'Asset',     'Debit'),
('1030', 'Mobile Money Float',                 'Asset',     'Debit'),
('1100', 'Loan Portfolio Receivable',          'Asset',     'Debit'),
('2010', 'Client Savings Deposits Liability',  'Liability', 'Credit'),
('2020', 'Client Investments Liability',       'Liability', 'Credit'),
('3010', 'Institutional Capital & Reserves',   'Equity',    'Credit'),
('4010', 'Loan Interest Income',               'Income',    'Credit'),
('4020', 'Late Payment Penalty Income',        'Income',    'Credit'),
('4030', 'Loan Origination & Fee Income',      'Income',    'Credit'),
('5010', 'Savings & Investment Interest Exp.', 'Expense',   'Debit'),
('5020', 'Loan Loss Write-Off Expense',        'Expense',   'Debit');

-- 6. Double-Entry General Ledger: Journal Entries & Lines
CREATE TABLE IF NOT EXISTS journal_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entry_number VARCHAR(30) UNIQUE NOT NULL,
    entry_date DATE NOT NULL,
    reference_type VARCHAR(50) NOT NULL,
    reference_id INT DEFAULT NULL,
    description VARCHAR(255) NOT NULL,
    posted_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_je_date (entry_date),
    KEY idx_je_ref (reference_type, reference_id),
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS journal_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    journal_entry_id INT NOT NULL,
    gl_account_id INT NOT NULL,
    debit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    KEY idx_jl_entry (journal_entry_id),
    KEY idx_jl_account (gl_account_id),
    FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (gl_account_id) REFERENCES gl_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 7. Teller Cash Drawer / EOD Reconciliation Sessions
CREATE TABLE IF NOT EXISTS teller_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    opened_at DATETIME NOT NULL,
    closed_at DATETIME DEFAULT NULL,
    opening_float DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    expected_closing DECIMAL(15,2) DEFAULT NULL,
    physical_closing DECIMAL(15,2) DEFAULT NULL,
    variance DECIMAL(15,2) DEFAULT NULL,
    status ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
    notes TEXT DEFAULT NULL,
    KEY idx_ts_user_status (user_id, status),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

