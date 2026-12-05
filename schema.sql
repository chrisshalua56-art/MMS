-- MMS Database Schema (Unified & Hardened)

CREATE DATABASE IF NOT EXISTS mms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE mms_db;

-- Users table (Staff)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Loan Officer', 'Manager', 'Cashier', 'Recovery Officer') DEFAULT 'Loan Officer',
    remember_token VARCHAR(255) DEFAULT NULL,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loan Products table
CREATE TABLE IF NOT EXISTS loan_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    interest_rate DECIMAL(5, 2) NOT NULL COMMENT 'Annual interest rate %',
    term_months INT NOT NULL COMMENT 'Default loan term in months',
    min_amount DECIMAL(15, 2) NOT NULL,
    max_amount DECIMAL(15, 2) NOT NULL,
    repayment_frequency ENUM('Daily', 'Weekly', 'Biweekly', 'Monthly', 'Quarterly') DEFAULT 'Monthly',
    grace_period_days INT DEFAULT 0,
    penalty_rate DECIMAL(5, 2) DEFAULT 0.00 COMMENT 'Late payment penalty %',
    collateral_required TEXT,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO loan_products (name, description, interest_rate, term_months, min_amount, max_amount, repayment_frequency, grace_period_days, penalty_rate, collateral_required) VALUES
('Personal Loan', 'Quick personal loans for individual needs', 18.00, 12, 50000, 5000000, 'Monthly', 0, 2.00, 'National ID and two guarantors'),
('Business Loan', 'Loans for small and medium businesses', 15.00, 24, 100000, 20000000, 'Monthly', 7, 2.50, 'Business registration and collateral'),
('Emergency Loan', 'Fast emergency loans for urgent needs', 20.00, 6, 20000, 1000000, 'Weekly', 0, 3.00, 'National ID and one guarantor'),
('Agricultural Loan', 'Seasonal loans for farmers', 12.00, 18, 100000, 10000000, 'Quarterly', 30, 2.00, 'Land title or farm equipment'),
('Education Loan', 'Loans for school fees and education', 14.00, 12, 50000, 3000000, 'Monthly', 0, 1.50, 'Admission letter and guarantor');

-- Clients table (unified with NIDA, TIN, car collateral, and auth token columns)
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50) DEFAULT NULL,
    last_name VARCHAR(50) NOT NULL,
    id_number VARCHAR(20) UNIQUE NOT NULL,
    nida_number VARCHAR(20) DEFAULT NULL,
    tin_number VARCHAR(20) DEFAULT NULL,
    phone VARCHAR(20),
    email VARCHAR(100) UNIQUE DEFAULT NULL,
    address TEXT,
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other'),
    occupation VARCHAR(100),
    employer VARCHAR(100),
    monthly_income DECIMAL(15, 2),
    business_name VARCHAR(150) DEFAULT NULL,
    business_type VARCHAR(100) DEFAULT NULL,
    business_location VARCHAR(150) DEFAULT NULL,
    id_document_path VARCHAR(255) DEFAULT NULL,
    business_photo_path VARCHAR(255) DEFAULT NULL,
    car_plate_number VARCHAR(20) DEFAULT NULL,
    car_model VARCHAR(100) DEFAULT NULL,
    car_chassis_number VARCHAR(50) DEFAULT NULL,
    car_card_path VARCHAR(255) DEFAULT NULL,
    password VARCHAR(255) DEFAULT NULL,
    kyc_status ENUM('Pending', 'Verified', 'Rejected') DEFAULT 'Pending',
    credit_score INT DEFAULT 0,
    risk_rating ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    status ENUM('Active', 'Inactive', 'Blacklisted') DEFAULT 'Active',
    remember_token VARCHAR(255) DEFAULT NULL,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loans table (RESTRICT deletes to preserve financial ledger integrity)
CREATE TABLE IF NOT EXISTS loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    loan_number VARCHAR(30) UNIQUE NOT NULL,
    loan_type ENUM('Personal', 'Business', 'Emergency', 'Agricultural', 'Education') DEFAULT 'Personal',
    amount DECIMAL(15, 2) NOT NULL,
    origination_fee DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    interest_rate DECIMAL(5, 2) NOT NULL,
    term_months INT NOT NULL,
    schedule_type ENUM('flat', 'reducing') NOT NULL DEFAULT 'flat',
    purpose TEXT,
    status ENUM('Requested', 'Appraised', 'Approved', 'Disbursed', 'Paid', 'Defaulted', 'Rejected', 'Written Off') DEFAULT 'Requested',
    applied_online TINYINT(1) DEFAULT 0,
    officer_feedback TEXT DEFAULT NULL,
    disbursement_date DATE,
    disbursement_channel ENUM('Cash', 'Bank Transfer', 'Mobile Money', 'Client Savings') DEFAULT 'Cash',
    disbursement_reference VARCHAR(100) DEFAULT NULL,
    expected_completion_date DATE,
    appraised_by INT,
    approved_by INT,
    disbursed_by INT,
    written_off_by INT DEFAULT NULL,
    written_off_at DATETIME DEFAULT NULL,
    write_off_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (product_id) REFERENCES loan_products(id) ON DELETE SET NULL,
    FOREIGN KEY (appraised_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (disbursed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Repayments table
CREATE TABLE IF NOT EXISTS repayments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    installment_number INT NOT NULL,
    principal_due DECIMAL(15, 2) NOT NULL,
    interest_due DECIMAL(15, 2) NOT NULL,
    amount_due DECIMAL(15, 2) NOT NULL,
    principal_paid DECIMAL(15, 2) DEFAULT 0.00,
    interest_paid DECIMAL(15, 2) DEFAULT 0.00,
    penalty_amount DECIMAL(15, 2) DEFAULT 0.00,
    amount_paid DECIMAL(15, 2) DEFAULT 0.00,
    due_date DATE NOT NULL,
    payment_date DATE,
    days_overdue INT DEFAULT 0,
    status ENUM('Pending', 'Paid', 'Partial', 'Late', 'Defaulted') DEFAULT 'Pending',
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Initial Admin User (password: secret — CHANGE IMMEDIATELY AFTER FIRST LOGIN)
INSERT INTO users (name, email, password, role) VALUES
('System Admin', 'admin@mms.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIXmkRwBO1qdFMW', 'Admin');

-- Savings Accounts table
CREATE TABLE IF NOT EXISTS savings_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    account_number VARCHAR(20) UNIQUE NOT NULL,
    balance DECIMAL(15, 2) DEFAULT 0.00,
    locked_balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    status ENUM('Active', 'Dormant', 'Closed') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Savings Transactions table
CREATE TABLE IF NOT EXISTS savings_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NOT NULL,
    transaction_type ENUM('Deposit', 'Withdrawal', 'Interest', 'Fee') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    balance_after DECIMAL(15, 2) NOT NULL,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES savings_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Audit Logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Investment/Assurance Products table
CREATE TABLE IF NOT EXISTS investment_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    product_type ENUM('Fixed Deposit', 'Recurring Deposit', 'Insurance', 'Investment Plan') NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    min_amount DECIMAL(15, 2) NOT NULL,
    max_amount DECIMAL(15, 2),
    term_months INT NOT NULL,
    description TEXT,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Client Investments table
CREATE TABLE IF NOT EXISTS client_investments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    product_id INT NOT NULL,
    investment_number VARCHAR(30) UNIQUE NOT NULL,
    principal_amount DECIMAL(15, 2) NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    term_months INT NOT NULL,
    maturity_date DATE NOT NULL,
    current_value DECIMAL(15, 2) NOT NULL,
    status ENUM('Active', 'Matured', 'Withdrawn', 'Cancelled') DEFAULT 'Active',
    start_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (product_id) REFERENCES investment_products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Investment Transactions table
CREATE TABLE IF NOT EXISTS investment_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investment_id INT NOT NULL,
    transaction_type ENUM('Investment', 'Interest Credit', 'Partial Withdrawal', 'Maturity Payout', 'Penalty') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    balance_after DECIMAL(15, 2) NOT NULL,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (investment_id) REFERENCES client_investments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loan Collateral table
CREATE TABLE IF NOT EXISTS loan_collateral (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    collateral_type VARCHAR(100) NOT NULL,
    description TEXT,
    estimated_value DECIMAL(15, 2) NOT NULL,
    document_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Payment Transactions table
CREATE TABLE IF NOT EXISTS payment_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    repayment_id INT NOT NULL,
    payment_method ENUM('Cash', 'Bank Transfer', 'Mobile Money', 'Cheque', 'Client Savings') NOT NULL,
    transaction_reference VARCHAR(100) UNIQUE DEFAULT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    principal_portion DECIMAL(15, 2) NOT NULL,
    interest_portion DECIMAL(15, 2) NOT NULL,
    penalty_portion DECIMAL(15, 2) DEFAULT 0.00,
    received_by INT,
    payment_date DATE NOT NULL,
    is_reversed TINYINT(1) NOT NULL DEFAULT 0,
    reversed_by INT DEFAULT NULL,
    reversal_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (repayment_id) REFERENCES repayments(id) ON DELETE RESTRICT,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Client Documents table
CREATE TABLE IF NOT EXISTS client_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    uploaded_by INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loan Guarantors table
CREATE TABLE IF NOT EXISTS loan_guarantors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    guarantor_name VARCHAR(100) NOT NULL,
    guarantor_id_number VARCHAR(20) NOT NULL,
    guarantor_phone VARCHAR(20),
    guarantor_address TEXT,
    relationship VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loan Notes table
CREATE TABLE IF NOT EXISTS loan_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    user_id INT,
    note_type VARCHAR(50) DEFAULT 'General',
    note TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255) DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- System Settings table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    setting_type VARCHAR(50) DEFAULT 'text',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('institution_name', 'MicroFinance Management System', 'text', 'Institution name'),
('institution_email', 'info@mms.com', 'email', 'Official email address'),
('institution_phone', '+255 700 000 000', 'text', 'Official phone number'),
('institution_address', 'Dar es Salaam, Tanzania', 'text', 'Physical address'),
('currency_code', 'TZS', 'text', 'Currency code'),
('currency_symbol', 'TZS', 'text', 'Currency symbol'),
('default_interest_rate', '15.00', 'number', 'Default annual interest rate (%)'),
('penalty_rate', '2.00', 'number', 'Late payment penalty rate (%)'),
('min_loan_amount', '10000', 'number', 'Minimum loan amount'),
('max_loan_amount', '10000000', 'number', 'Maximum loan amount'),
('sms_enabled', '0', 'boolean', 'Enable SMS notifications'),
('email_enabled', '1', 'boolean', 'Enable email notifications'),
('backup_enabled', '1', 'boolean', 'Enable automatic backups'),
('maintenance_mode', '0', 'boolean', 'System maintenance mode');

INSERT INTO investment_products (product_name, product_type, interest_rate, min_amount, max_amount, term_months, description) VALUES
('6-Month Fixed Deposit', 'Fixed Deposit', 8.50, 10000.00, 1000000.00, 6, 'Fixed deposit with 8.5% annual interest for 6 months'),
('1-Year Fixed Deposit', 'Fixed Deposit', 10.00, 10000.00, 5000000.00, 12, 'Fixed deposit with 10% annual interest for 1 year'),
('Monthly Savings Plan', 'Recurring Deposit', 7.00, 1000.00, 50000.00, 12, 'Monthly recurring deposit with 7% annual interest'),
('Life Assurance Cover', 'Insurance', 5.00, 5000.00, 100000.00, 60, 'Life insurance coverage with investment component');

-- Pending Payment Requests (Teller Reconciliation Queue)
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
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Double-Entry General Ledger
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

CREATE TABLE IF NOT EXISTS journal_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entry_number VARCHAR(30) UNIQUE NOT NULL,
    entry_date DATE NOT NULL,
    reference_type VARCHAR(50) NOT NULL,
    reference_id INT DEFAULT NULL,
    description VARCHAR(255) NOT NULL,
    posted_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS journal_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    journal_entry_id INT NOT NULL,
    gl_account_id INT NOT NULL,
    debit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (gl_account_id) REFERENCES gl_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
