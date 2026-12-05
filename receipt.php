<style>
    :root {
        --primary: var(--primary);
        --primary-dark: var(--primary-hover);
        --bg-color: var(--bg-primary);
        --card-bg: var(--bg-secondary);
        --text-main: var(--text-primary);
        --text-muted: var(--text-secondary);
        --border: var(--border);
        --success: var(--success);
    }
    
    .container { max-width: 600px; margin: 0 auto; padding: 2rem; }
    .back-link { display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-muted); text-decoration: none; margin-bottom: 1.5rem; font-weight: 500; }
    .back-link:hover { color: var(--text-main); }
    
    .receipt-card {
        background: var(--card-bg);
        backdrop-filter: blur(16px);
        border: 1px solid var(--border);
        border-radius: 1.25rem;
        overflow: hidden;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.03);
    }
    .receipt-header {
        background: linear-gradient(135deg, var(--primary), var(--accent));
        padding: 2rem;
        text-align: center;
    }
    .receipt-header .check-icon {
        width: 64px; height: 64px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 1rem;
    }
    .receipt-header h2 { font-family: 'Outfit', sans-serif; font-size: 1.75rem; color: #fff; margin-bottom: 0.25rem; }
    .receipt-header p { color: rgba(255,255,255,0.8); font-size: 0.9rem; }
    
    .receipt-body { padding: 2rem; }
    .amount-display {
        text-align: center;
        padding: 1.5rem 0;
        border-bottom: 1px dashed var(--border);
        margin-bottom: 1.5rem;
    }
    .amount-display .label { font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem; }
    .amount-display .amount { font-family: 'Outfit', sans-serif; font-size: 3rem; font-weight: 700; color: var(--success); }
    
    .row { display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 0; border-bottom: 1px solid var(--border); }
    .row:last-child { border-bottom: none; }
    .row .key { font-size: 0.875rem; color: var(--text-muted); }
    .row .val { font-size: 0.9rem; font-weight: 600; text-align: right; }
    
    .receipt-footer {
        padding: 1.5rem 2rem;
        border-top: 1px solid var(--border);
        display: flex;
        gap: 1rem;
    }
    .btn { flex: 1; padding: 0.875rem; border-radius: 0.75rem; font-size: 0.9rem; font-weight: 600; cursor: pointer; text-align: center; text-decoration: none; display: block; transition: all 0.2s; }
    .btn-primary { background: var(--primary); color: #fff; border: none; }
    .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
    .btn-outline { background: transparent; color: var(--text-muted); border: 1px solid var(--border); }
    .btn-outline:hover { background: var(--bg-color); color: var(--text-main); }
    
    .ref-box {
        background: rgba(20, 184, 166, 0.05);
        border: 1px solid rgba(20, 184, 166, 0.15);
        border-radius: 0.75rem;
        padding: 1rem;
        text-align: center;
        margin-bottom: 1.5rem;
    }
    .ref-box .ref-label { font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem; }
    .ref-box .ref-value { font-family: monospace; font-size: 1rem; color: var(--primary); font-weight: 700; letter-spacing: 0.1em; }

    @media print {
        .back-link, .receipt-footer { display: none !important; }
        body { background: #fff !important; color: #000 !important; }
        .receipt-card { border: 1px solid #ccc !important; box-shadow: none !important; }
        .receipt-header { background: #14b8a6 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .amount-display .amount { color: #10b981 !important; }
        .row .key { color: #666 !important; }
    }
</style>

<div class="container">
    <a href="<?= url('client/loan?id=' . $transaction['loan_id']) ?>" class="back-link">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Back to Loan
    </a>

    <div class="receipt-card">
        <div class="receipt-header">
            <div class="check-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h2>Payment Successful</h2>
            <p><?= date('F j, Y \a\t g:i A', strtotime($transaction['created_at'])) ?></p>
        </div>

        <div class="receipt-body">
            <div class="amount-display">
                <div class="label">Amount Paid</div>
                <div class="amount">TZS <?= number_format($transaction['amount'], 2) ?></div>
            </div>

            <div class="ref-box">
                <div class="ref-label">Transaction Reference</div>
                <div class="ref-value"><?= htmlspecialchars($transaction['transaction_reference'] ?: 'MMS-TXN-' . str_pad($transaction['id'], 8, '0', STR_PAD_LEFT)) ?></div>
            </div>

            <div class="row">
                <span class="key">Client Name</span>
                <span class="val"><?= htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']) ?></span>
            </div>
            <div class="row">
                <span class="key">National ID</span>
                <span class="val"><?= htmlspecialchars($transaction['id_number']) ?></span>
            </div>
            <div class="row">
                <span class="key">Loan Number</span>
                <span class="val"><?= htmlspecialchars($transaction['loan_number']) ?></span>
            </div>
            <div class="row">
                <span class="key">Loan Type</span>
                <span class="val"><?= htmlspecialchars($transaction['loan_type']) ?></span>
            </div>
            <div class="row">
                <span class="key">Installment #</span>
                <span class="val"><?= $transaction['installment_number'] ?></span>
            </div>
            <div class="row">
                <span class="key">Payment Method</span>
                <span class="val"><?= htmlspecialchars($transaction['payment_method']) ?></span>
            </div>
            <div class="row">
                <span class="key">Principal Portion</span>
                <span class="val">TZS <?= number_format($transaction['principal_portion'], 2) ?></span>
            </div>
            <div class="row">
                <span class="key">Interest Portion</span>
                <span class="val">TZS <?= number_format($transaction['interest_portion'], 2) ?></span>
            </div>
            <div class="row">
                <span class="key">Payment Date</span>
                <span class="val"><?= date('M d, Y', strtotime($transaction['payment_date'])) ?></span>
            </div>
            <div class="row">
                <span class="key">Due Date</span>
                <span class="val"><?= date('M d, Y', strtotime($transaction['due_date'])) ?></span>
            </div>
        </div>

        <div class="receipt-footer">
            <button onclick="window.print()" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle;margin-right:0.4rem;"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Print Receipt
            </button>
            <a href="<?= url('client/loan?id=' . $transaction['loan_id']) ?>" class="btn btn-primary">View Loan</a>
        </div>
    </div>
</div>
