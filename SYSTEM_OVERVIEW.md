# MMS Technical & Database Reference Manual

This document provides a comprehensive technical reference for the Microfinance Management System (MMS), detailing its software architecture, database schema, business formulas, and API integrations.

---

## 🏗️ Software Architecture

MMS is built on a lightweight, custom **Model-View-Controller (MVC)** framework written in object-oriented PHP. It enforces clean separation of concerns and runs without heavy external framework dependencies.

```
MMS Project Structure
├── app/
│   ├── controllers/      # Route dispatch controllers (handles logic)
│   ├── models/           # Data gateways (handles DB queries)
│   └── services/         # Calculation services & core business logic
├── config/
│   ├── database.php      # Connection credentials
│   └── schema.sql        # Database initialization schema
├── core/
│   ├── Auth.php          # Session validation & role management
│   ├── Database.php      # PDO database connection manager
│   └── Router.php        # URL routing mechanism
├── cron/
│   ├── calculate_interest.php       # Savings interest calculator
│   └── send_repayment_reminders.php  # Repayment notification engine
├── public/
│   ├── index.php         # Request router & bootstrap entry point
│   └── uploads/          # User-uploaded documents folder
└── backups/              # Encrypted SQL dumps (outside public root)
```

### Core Architecture Components
1. **Bootstrap & Routing (`public/index.php` & `core/Router.php`)**:
   * Registers a PSR-4 compliant fallback autoloader mapping class namespaces to file paths.
   * Hardens session cookies and starts session handling.
   * Parses the requested URL path (e.g. `client/dashboard`) and dispatches it to the corresponding controller class and action.
2. **Database Gateway (`core/Database.php`)**:
   * Implements the **Singleton pattern** to ensure only a single PDO connection is shared per request.
   * Configures PDO in Exception Mode and enforces `utf8mb4` character mapping.
3. **Authentication Layer (`core/Auth.php`)**:
   * Restricts client-portal access and staff operations using role verification (`Admin`, `Manager`, `Loan Officer`).
   * Handles session ID regeneration to secure logins against Session Fixation.

---

## 🗄️ Database Schema & Table Structures

MMS utilizes a normalized database consisting of **14 tables** linked together via foreign keys.

```mermaid
erDiagram
    users ||--o{ audit_logs : generates
    users ||--o{ client_documents : uploads
    users ||--o{ loans : appraises
    users ||--o{ loans : approves
    users ||--o{ loans : disburses
    clients ||--o{ loans : borrows
    clients ||--o{ savings_accounts : holds
    clients ||--o{ client_investments : invests
    loan_products ||--o{ loans : categorizes
    loans ||--o{ repayments : schedules
    loans ||--o{ loan_collateral : secures
    loans ||--o{ loan_guarantors : backed-by
    repayments ||--o{ payment_transactions : records
    savings_accounts ||--o{ savings_transactions : tracks
    investment_products ||--o{ client_investments : classifies
    client_investments ||--o{ investment_transactions : chronicles
```

### Table Dictionary

#### 1. `users` (Staff Accounts)
Holds staff records with role classifications.
* `id` (INT, Primary Key, Auto-Increment)
* `name` (VARCHAR(100))
* `email` (VARCHAR(100), UNIQUE)
* `password` (VARCHAR(255), bcrypt)
* `role` (ENUM('Admin', 'Loan Officer', 'Manager'))
* `created_at` (TIMESTAMP)

#### 2. `clients` (Client Registry)
Stores client personal and financial detail variables.
* `id` (INT, Primary Key)
* `first_name`, `middle_name`, `last_name` (VARCHAR(50))
* `id_number` (VARCHAR(20), UNIQUE) - National ID
* `phone` (VARCHAR(20)), `email` (VARCHAR(100)), `address` (TEXT)
* `kyc_status` (ENUM('Pending', 'Verified', 'Rejected'))
* `credit_score` (INT)
* `risk_rating` (ENUM('Low', 'Medium', 'High'))
* `status` (ENUM('Active', 'Inactive', 'Blacklisted'))

#### 3. `loan_products` (Loan Catalog)
Defines default settings for loan packages.
* `id` (INT, Primary Key)
* `name` (VARCHAR(150)), `description` (TEXT)
* `interest_rate` (DECIMAL(5,2)) - Annual interest %
* `term_months` (INT), `min_amount`, `max_amount` (DECIMAL(15,2))
* `repayment_frequency` (ENUM('Daily', 'Weekly', 'Biweekly', 'Monthly', 'Quarterly'))
* `penalty_rate` (DECIMAL(5,2)) - Late payment penalty rate %

#### 4. `loans` (Loan Accounts)
Tracks loan contracts and workflow stages.
* `id` (INT, Primary Key)
* `client_id` (INT, Foreign Key -> `clients`)
* `product_id` (INT, Foreign Key -> `loan_products`)
* `loan_number` (VARCHAR(30), UNIQUE)
* `amount` (DECIMAL(15,2)), `interest_rate` (DECIMAL(5,2)), `term_months` (INT)
* `status` (ENUM('Requested', 'Appraised', 'Approved', 'Disbursed', 'Paid', 'Defaulted', 'Rejected', 'Written Off'))
* `disbursement_date` (DATE)
* `appraised_by`, `approved_by`, `disbursed_by` (INT, Foreign Keys -> `users`)

#### 5. `repayments` (Repayment Schedules)
Schedules repayment installments per loan.
* `id` (INT, Primary Key)
* `loan_id` (INT, Foreign Key -> `loans`)
* `installment_number` (INT)
* `principal_due`, `interest_due`, `amount_due` (DECIMAL(15,2))
* `principal_paid`, `interest_paid`, `penalty_amount`, `amount_paid` (DECIMAL(15,2))
* `due_date` (DATE), `payment_date` (DATE)
* `days_overdue` (INT)
* `status` (ENUM('Pending', 'Paid', 'Partial', 'Late', 'Defaulted'))

#### 6. `payment_transactions` (Repayment Log)
Detailed payments registry.
* `id` (INT, Primary Key)
* `repayment_id` (INT, Foreign Key -> `repayments`)
* `payment_method` (ENUM('Cash', 'Bank Transfer', 'Mobile Money', 'Cheque'))
* `transaction_reference` (VARCHAR(100))
* `amount`, `principal_portion`, `interest_portion`, `penalty_portion` (DECIMAL(15,2))
* `received_by` (INT, Foreign Key -> `users`)
* `payment_date` (DATE)

#### 7. `savings_accounts` (Savings Balances)
* `id` (INT, Primary Key)
* `client_id` (INT, Foreign Key -> `clients`)
* `account_number` (VARCHAR(20), UNIQUE)
* `balance` (DECIMAL(15,2))
* `status` (ENUM('Active', 'Dormant', 'Closed'))

#### 8. `savings_transactions` (Savings Ledger)
* `id` (INT, Primary Key)
* `account_id` (INT, Foreign Key -> `savings_accounts`)
* `transaction_type` (ENUM('Deposit', 'Withdrawal', 'Interest', 'Fee'))
* `amount`, `balance_after` (DECIMAL(15,2))

#### 9. `investment_products` (Investment Catalogue)
* `id` (INT, Primary Key)
* `product_name` (VARCHAR(100)), `product_type` (ENUM('Fixed Deposit', 'Recurring Deposit', 'Insurance', 'Investment Plan'))
* `interest_rate` (DECIMAL(5,2)), `min_amount`, `max_amount` (DECIMAL(15,2)), `term_months` (INT)

#### 10. `client_investments` (Subscribed Investments)
* `id` (INT, Primary Key)
* `client_id` (INT, Foreign Key -> `clients`), `product_id` (INT, Foreign Key -> `investment_products`)
* `investment_number` (VARCHAR(30), UNIQUE), `principal_amount` (DECIMAL(15,2)), `interest_rate` (DECIMAL(5,2)), `term_months` (INT)
* `maturity_date` (DATE), `current_value` (DECIMAL(15,2))
* `status` (ENUM('Active', 'Matured', 'Withdrawn', 'Cancelled'))

#### 11. `investment_transactions` (Investment Ledger)
* `id` (INT, Primary Key)
* `investment_id` (INT, Foreign Key -> `client_investments`)
* `transaction_type` (ENUM('Investment', 'Interest Credit', 'Partial Withdrawal', 'Maturity Payout', 'Penalty'))
* `amount`, `balance_after` (DECIMAL(15,2))

#### 12. `loan_collateral` (Collateral Security)
* `id` (INT, Primary Key)
* `loan_id` (INT, Foreign Key -> `loans`)
* `collateral_type` (VARCHAR(100)), `description` (TEXT), `estimated_value` (DECIMAL(15,2)), `document_path` (VARCHAR(255))

#### 13. `loan_guarantors` (Loan Guarantors)
* `id` (INT, Primary Key)
* `loan_id` (INT, Foreign Key -> `loans`)
* `guarantor_name` (VARCHAR(100)), `guarantor_id_number` (VARCHAR(20)), `guarantor_phone` (VARCHAR(20)), `relationship` (VARCHAR(50))

#### 14. `client_documents` (Documents Registry)
* `id` (INT, Primary Key)
* `client_id` (INT, Foreign Key -> `clients`)
* `document_type` (VARCHAR(50)), `document_name` (VARCHAR(255)), `file_path` (VARCHAR(255))
* `uploaded_by` (INT, Foreign Key -> `users`)

---

## 🔢 Financial Calculations & Business Logic

The financial accuracy of the system is managed inside the service layer (`app/services/LoanService.php`).

### 1. Flat Rate Interest Amortization
In flat-rate interest, the total interest is computed upfront based on the starting principal.
* **Upfront Interest Calculation**:
  $$\text{Total Interest} = \text{Principal} \times \left( \frac{\text{Annual Rate}}{100} \right)$$
* **Monthly Installment**:
  $$\text{Monthly Installment} = \frac{\text{Principal} + \text{Total Interest}}{\text{Term (Months)}}$$

### 2. Reducing Balance Amortization
In reducing balance, the interest is calculated based on the outstanding principal at the start of each month.
* **Monthly Interest Rate ($r$)**:
  $$r = \frac{\text{Annual Interest Rate} / 100}{12}$$
* **Monthly Repayment Amount ($P$)**:
  $$P = \text{Principal} \times \frac{r(1 + r)^n}{(1 + r)^n - 1}$$
  *(where $n$ is the Term in Months).*
* **Interest portion of installment**:
  $$\text{Interest Due} = \text{Remaining Balance} \times r$$
* **Principal portion of installment**:
  $$\text{Principal Due} = P - \text{Interest Due}$$

### 3. Maximum Loan Affordability Check
To verify client loan eligibility and prevent defaults, the system calculates the maximum payment they can afford:
$$\text{Max Affordable Monthly Payment} = (\text{Monthly Income} - \text{Existing Debt Obligations}) \times 0.40$$

Based on this affordable payment, the maximum possible loan amount is computed:
$$\text{Max Loan Amount} = \frac{\text{Max Affordable Payment} \times ((1 + r)^n - 1)}{r(1 + r)^n}$$

### 4. Portfolio At Risk (PAR)
PAR represents the proportion of the loan portfolio that has outstanding payments overdue.
$$\text{PAR \%} = \left( \frac{\text{Late Installment Balances}}{\text{Total Outstanding Portfolio Balance}} \right) \times 100$$
* **PAR < 5%**: Excellent (Healthy portfolio)
* **PAR 5-10%**: Moderate risk
* **PAR > 10%**: Critical risk (Requires aggressive collection measures)

---

## 🔌 API & Webhook Integrations

MMS supports automated payment callbacks on `/api/callback` using two payload formats:

### 1. Africa's Talking API Webhook Payload
Fires when clients pay via Africa's Talking mobile payment APIs.
* **Request Route**: `/api/callback?provider=AfricasTalking`
* **HTTP Method**: `POST`
* **JSON Payload Schema**:
  ```json
  {
    "status": "Success",
    "value": "TZS 50000.00",
    "clientAccount": "REP-143",
    "transactionId": "AT_TXN_982734"
  }
  ```

### 2. Generic Mobile Money Webhook Payload
Supported for local direct operator integrations (M-Pesa, Halopesa, Airtel Money).
* **Request Route**: `/api/callback?provider=M-Pesa`
* **HTTP Method**: `POST`
* **JSON Payload Schema**:
  ```json
  {
    "status": "SUCCESS",
    "amount": 25000.00,
    "reference": "REP-143",
    "receipt": "MPESA_RCPT_A12B34"
  }
  ```
