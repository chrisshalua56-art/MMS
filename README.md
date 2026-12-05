# MMS Data Science & Machine Learning Pipeline (`ml/`)

This directory contains the Python Data Science companion tooling for the Microfinance Management System (MMS).

## How Data Flows Between MMS & Python

1. **Feed Data in MMS (`/ai` — AI & Data Lab)**:
   - Click **Feed Live Database** to extract labeled features from MySQL (`clients`, `loans`, `repayments`, `savings_accounts`).
   - Upload historical CSV datasets (`monthly_income, loan_amount, savings_balance, term_months, kyc_verified, past_late_ratio, defaulted`).
   - Or seed the 200-row synthetic Tanzanian microfinance benchmark dataset for prototyping.
   - All fed records are stored in `storage/ml/training_data.json` and can be exported anytime via **Export ML Dataset (CSV)**.

2. **Train in MMS (Native PHP) OR in Python (`scikit-learn`)**:
   ```bash
   # Optional: install pandas & scikit-learn (also runs in pure Python if omitted)
   pip install pandas scikit-learn

   # Train directly on MMS's fed dataset and deploy weights live to MMS
   python ml/train_credit_model.py --input storage/ml/training_data.json --output storage/ml/credit_model.json

   # Or train on any external CSV file
   python ml/train_credit_model.py --input my_historical_loans.csv --output storage/ml/credit_model.json
   ```

3. **Live Inference & Smart Backups**:
   - MMS immediately loads `storage/ml/credit_model.json` for real-time loan underwriting (`loans/view`), batch client credit scoring (`clients.credit_score`), and risk ratings.
   - Schedule `cron/auto_backup.php` daily for automated SHA-256 verified backups + anomaly-triggered safety snapshots.

