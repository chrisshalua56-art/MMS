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
        --danger: var(--danger);
        --warning: var(--warning);
        --info: var(--info);
    }
    
    .container { max-width: 900px; margin: 0 auto; padding: 2rem; }
    
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--text-muted);
        text-decoration: none;
        margin-bottom: 1.5rem;
        font-weight: 500;
        transition: color 0.2s;
    }
    .back-link:hover { color: var(--text-main); }
    
    .card {
        background: var(--card-bg);
        backdrop-filter: blur(16px);
        border: 1px solid var(--border);
        border-radius: 1rem;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.03);
    }
    
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        border-bottom: 1px solid var(--border);
        padding-bottom: 1rem;
    }
    .card-header h2 { font-family: 'Outfit', sans-serif; font-size: 1.5rem; }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    .stat-box {
        background: var(--bg-color);
        border: 1px solid var(--border);
        border-radius: 0.75rem;
        padding: 1.25rem;
    }
    .stat-box .label {
        font-size: 0.8rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.5rem;
    }
    .stat-box .value {
        font-family: 'Outfit', sans-serif;
        font-size: 1.75rem;
        font-weight: 700;
    }
    
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border); }
    th { background: rgba(20, 184, 166, 0.03); font-size: 0.8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
    td { font-size: 0.9rem; }
    tr:last-child td { border-bottom: none; }
    
    .badge {
        padding: 0.2rem 0.6rem;
        border-radius: 2rem;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid transparent;
    }
    .badge-deposit { background: rgba(52, 211, 153, 0.1); color: var(--success); border-color: rgba(52, 211, 153, 0.2); }
    .badge-withdrawal { background: rgba(248, 113, 113, 0.1); color: var(--danger); border-color: rgba(248, 113, 113, 0.2); }
    .badge-interest { background: rgba(96, 165, 250, 0.1); color: var(--info); border-color: rgba(96, 165, 250, 0.2); }
    .badge-fee { background: rgba(251, 191, 36, 0.1); color: var(--warning); border-color: rgba(251, 191, 36, 0.2); }
    
    .amount-positive { color: var(--success); font-weight: 600; }
    .amount-negative { color: var(--danger); font-weight: 600; }
    
    .empty-state { text-align: center; padding: 3rem; color: var(--text-muted); }

    .btn-action {
        background: var(--primary);
        color: #fff;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-action:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(20, 184, 166, 0.2);
    }

    /* Modal Styles */
    .modal-overlay {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1100;
        animation: fadeIn 0.25s ease-out;
        padding: 1rem;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .modal-card {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 16px;
        width: 100%;
        max-width: 480px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        overflow: hidden;
        animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }
    
    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--border);
    }
    
    .modal-header h3 {
        font-family: 'Outfit', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--primary);
    }
    
    .close-modal-btn {
        background: none;
        border: none;
        font-size: 1.5rem;
        color: var(--text-muted);
        cursor: pointer;
        transition: color 0.2s;
        line-height: 1;
    }
    
    .close-modal-btn:hover {
        color: var(--danger);
    }
    
    .modal-body {
        padding: 1.5rem;
        text-align: left;
    }
    
    .payment-tabs {
        display: flex;
        gap: 0.5rem;
        background: var(--bg-color);
        padding: 0.3rem;
        border-radius: 10px;
        border: 1px solid var(--border);
        margin-bottom: 1.25rem;
    }
    
    .tab-btn {
        flex: 1;
        background: none;
        border: none;
        padding: 0.6rem;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        border-radius: 7px;
        transition: all 0.25s;
    }
    
    .tab-btn.active {
        background: var(--card-bg);
        color: var(--primary);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    
    .panel-desc {
        font-size: 0.8rem;
        color: var(--text-muted);
        margin-bottom: 1.25rem;
        line-height: 1.4;
    }
    
    .form-group {
        display: flex;
        flex-direction: column;
    }
    .form-group label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-muted);
        margin-bottom: 0.5rem;
    }

    .modal-select, .modal-input {
        width: 100%;
        padding: 0.75rem 1rem;
        background: var(--bg-color);
        border: 1px solid var(--border);
        color: var(--text-main);
        border-radius: 10px;
        font-family: inherit;
        font-size: 0.9rem;
        transition: all 0.2s;
        margin-top: 0.25rem;
    }
    
    .modal-select:focus, .modal-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.15);
    }
    
    .bank-details-box {
        background: rgba(20, 184, 166, 0.03);
        border: 1px solid rgba(20, 184, 166, 0.15);
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1.25rem;
    }
    
    .bank-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.82rem;
        padding: 0.25rem 0;
    }
    
    .b-lbl {
        color: var(--text-muted);
    }
    
    .b-val {
        font-weight: 600;
        color: var(--text-main);
    }
    
    .b-val.highlight-val {
        color: var(--primary);
        font-family: 'Outfit', sans-serif;
        font-size: 0.9rem;
    }
    
    .btn-submit {
        width: 100%;
        padding: 0.8rem;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        color: white;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        box-shadow: 0 4px 10px rgba(20, 184, 166, 0.2);
        transition: all 0.2s;
        margin-top: 0.75rem;
    }
    
    .btn-submit:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(20, 184, 166, 0.3);
    }
    
    .btn-submit:active {
        transform: translateY(0);
    }
    
    .btn-submit.accent-btn {
        background: linear-gradient(135deg, var(--accent), var(--primary));
    }
</style>

<div class="container">
    <a href="<?= url('client/dashboard') ?>" class="back-link">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Back to Dashboard
    </a>

    <?php if (isset($_GET['pending'])): ?>
        <div style="background: rgba(59, 130, 246, 0.1); color: #1d4ed8; padding: 1rem; border-radius: 0.5rem; border: 1px solid rgba(59, 130, 246, 0.25); margin-bottom: 1.5rem; text-align: center; font-weight: 550;">
            ⏳ Deposit request submitted<?= !empty($_GET['ref']) ? ' (Ref: ' . htmlspecialchars($_GET['ref']) . ')' : '' ?>. Your balance will update once payment is confirmed.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div style="background: rgba(16, 185, 129, 0.08); color: var(--success); padding: 1rem; border-radius: 0.5rem; border: 1px solid rgba(16, 185, 129, 0.2); margin-bottom: 1.5rem; text-align: center; font-weight: 550;">
            ✅ Deposit recorded successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div style="background: rgba(239, 68, 68, 0.08); color: var(--danger); padding: 1rem; border-radius: 0.5rem; border: 1px solid rgba(239, 68, 68, 0.2); margin-bottom: 1.5rem; text-align: center; font-weight: 550;">
            ⚠️ There was a problem processing your deposit. Please try again.
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2>My Savings Account</h2>
                <span style="font-size: 0.875rem; color: var(--text-muted); font-family: monospace;"><?= htmlspecialchars($account['account_number']) ?></span>
            </div>
            <button onclick="openDepositModal()" class="btn-action" style="display:inline-flex; align-items:center; gap:0.4rem; padding: 0.6rem 1.2rem; border-radius: 8px;">
                ➕ Make Deposit
            </button>
        </div>

        <div class="stats-row">
            <div class="stat-box">
                <div class="label">Current Balance</div>
                <div class="value" style="color: var(--success);">TZS <?= number_format($account['balance'], 2) ?></div>
            </div>
            <div class="stat-box">
                <div class="label">Total Interest Earned</div>
                <div class="value" style="color: var(--info);">TZS <?= number_format($totalInterest, 2) ?></div>
            </div>
            <div class="stat-box">
                <div class="label">Account Status</div>
                <div class="value" style="font-size: 1.1rem; margin-top: 0.25rem;">
                    <span style="color: <?= $account['status'] === 'Active' ? 'var(--success)' : 'var(--warning)' ?>; font-weight: 700;">
                        <?= htmlspecialchars($account['status']) ?>
                    </span>
                </div>
            </div>
            <div class="stat-box">
                <div class="label">Account Opened</div>
                <div class="value" style="font-size: 1rem; margin-top: 0.25rem; color: var(--text-muted);"><?= date('M d, Y', strtotime($account['created_at'])) ?></div>
            </div>
        </div>

        <div style="background: rgba(20, 184, 166, 0.05); border: 1px solid rgba(20, 184, 166, 0.15); border-radius: 0.75rem; padding: 1rem; font-size: 0.875rem; color: var(--text-muted);">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle;margin-right:0.4rem;color:var(--primary);"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            Interest is calculated daily at 5% per annum and credited automatically to your account. To make deposits or withdrawals, please visit any of our branches or contact your account officer.
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Transaction History</h2>
            <span style="font-size: 0.875rem; color: var(--text-muted);">Last 50 transactions</span>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="empty-state">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:1rem;opacity:0.4;"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                <p>No transactions yet.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Balance After</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $txn): ?>
                            <?php
                                $isCredit = in_array($txn['transaction_type'], ['Deposit', 'Interest']);
                                $badgeClass = match($txn['transaction_type']) {
                                    'Deposit'    => 'badge-deposit',
                                    'Withdrawal' => 'badge-withdrawal',
                                    'Interest'   => 'badge-interest',
                                    'Fee'        => 'badge-fee',
                                    default      => 'badge-deposit'
                                };
                            ?>
                            <tr>
                                <td><?= date('M d, Y', strtotime($txn['created_at'])) ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($txn['transaction_type']) ?></span></td>
                                <td class="<?= $isCredit ? 'amount-positive' : 'amount-negative' ?>">
                                    <?= $isCredit ? '+' : '-' ?>TZS <?= number_format($txn['amount'], 2) ?>
                                </td>
                                <td>TZS <?= number_format($txn['balance_after'], 2) ?></td>
                                <td style="color: var(--text-muted); font-size: 0.85rem;"><?= htmlspecialchars($txn['remarks'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Deposit Modal -->
<div id="depositModal" class="modal-overlay" style="display: none;">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Make Savings Deposit</h3>
            <button class="close-modal-btn" onclick="closeDepositModal()">&times;</button>
        </div>
        <div class="modal-body">
            <!-- Tabs -->
            <div class="payment-tabs">
                <button class="tab-btn active" id="tabMobileMoney" onclick="switchDepositTab('mobile_money')">📱 Mobile Money</button>
                <button class="tab-btn" id="tabBank" onclick="switchDepositTab('bank')">🏦 Bank Transfer</button>
            </div>

            <!-- Form -->
            <form action="<?= url('client/savings/deposit') ?>" method="POST" id="depositForm">
            <?= csrf_field() ?>
                
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="deposit_amount">Deposit Amount (TZS) *</label>
                    <input type="number" name="amount" id="deposit_amount" class="modal-input" placeholder="e.g. 50000" min="500" required>
                </div>

                <!-- Mobile Money Panel -->
                <div class="tab-panel active" id="panelMobileMoney">
                    <p class="panel-desc">Receive an STK Push prompt on your mobile phone to complete payment securely.</p>
                    
                    <div class="form-group">
                        <label for="payment_method_mobile">Mobile Money Provider</label>
                        <select name="payment_method" id="payment_method_mobile" class="modal-select">
                            <option value="M-Pesa">M-Pesa</option>
                            <option value="Halopesa">Halopesa</option>
                            <option value="Airtel Money">Airtel Money</option>
                            <option value="T-Pesa">T-Pesa</option>
                            <option value="Mixx by Yass">Mixx by Yass</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-top: 1rem;">
                        <label for="phone_number_mobile">Phone Number for Push *</label>
                        <input type="tel" name="phone" id="phone_number_mobile" class="modal-input" placeholder="e.g. 07XXXXXXXX" value="<?= htmlspecialchars($clientInfo['phone'] ?? '') ?>">
                        <small style="color: var(--text-muted); font-size: 0.75rem; margin-top: 0.25rem; display: block;">Enter the number that will receive the payment prompt</small>
                    </div>

                    <button type="submit" class="btn-submit">🚀 Request STK Push</button>
                </div>

                <!-- Bank Panel -->
                <div class="tab-panel" id="panelBank" style="display: none;">
                    <p class="panel-desc">Transfer the deposit amount directly to our bank account, then submit your transaction reference below.</p>
                    
                    <div class="bank-details-box">
                        <div class="bank-row">
                            <span class="b-lbl">Bank Name:</span>
                            <span class="b-val">CRDB Bank PLC</span>
                        </div>
                        <div class="bank-row">
                            <span class="b-lbl">Account Number:</span>
                            <span class="b-val highlight-val">0152 4893 2345</span>
                        </div>
                        <div class="bank-row">
                            <span class="b-lbl">Account Name:</span>
                            <span class="b-val">MMS Microfinance Co. Ltd</span>
                        </div>
                        <div class="bank-row">
                            <span class="b-lbl">Branch:</span>
                            <span class="b-val">Corporate Branch</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="transaction_ref">Transaction Reference / Receipt ID *</label>
                        <input type="text" name="transaction_ref" id="transaction_ref" class="modal-input" placeholder="e.g. CRDB-987452145">
                        <small style="color: var(--text-muted); font-size: 0.75rem; margin-top: 0.25rem; display: block;">Enter the bank transfer reference or transaction reference number</small>
                    </div>

                    <button type="button" onclick="submitBankDeposit()" class="btn-submit accent-btn">💾 Submit Deposit Proof</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentTab = 'mobile_money';

function openDepositModal() {
    // Reset state
    switchDepositTab('mobile_money');
    document.getElementById('deposit_amount').value = '';
    document.getElementById('transaction_ref').value = '';
    
    document.getElementById('depositModal').style.display = 'flex';
}

function closeDepositModal() {
    document.getElementById('depositModal').style.display = 'none';
}

function switchDepositTab(tab) {
    currentTab = tab;
    const tabMM = document.getElementById('tabMobileMoney');
    const tabBank = document.getElementById('tabBank');
    const panelMM = document.getElementById('panelMobileMoney');
    const panelBank = document.getElementById('panelBank');
    
    if (tab === 'mobile_money') {
        tabMM.classList.add('active');
        tabBank.classList.remove('active');
        panelMM.style.display = 'block';
        panelBank.style.display = 'none';
        
        // Enable mobile select and disable bank inputs
        document.getElementById('payment_method_mobile').disabled = false;
        if (document.getElementById('payment_method_bank_hidden')) {
            document.getElementById('payment_method_bank_hidden').disabled = true;
        }
        document.getElementById('transaction_ref').removeAttribute('required');
    } else {
        tabMM.classList.remove('active');
        tabBank.classList.add('active');
        panelMM.style.display = 'none';
        panelBank.style.display = 'block';
        
        // Disable mobile select and enable bank hidden input
        document.getElementById('payment_method_mobile').disabled = true;
        
        let bankHidden = document.getElementById('payment_method_bank_hidden');
        if (!bankHidden) {
            bankHidden = document.createElement('input');
            bankHidden.type = 'hidden';
            bankHidden.name = 'payment_method';
            bankHidden.id = 'payment_method_bank_hidden';
            bankHidden.value = 'Bank Transfer';
            document.getElementById('depositForm').appendChild(bankHidden);
        }
        bankHidden.disabled = false;
        document.getElementById('transaction_ref').setAttribute('required', 'required');
    }
}

function submitBankDeposit() {
    const amount = parseFloat(document.getElementById('deposit_amount').value);
    if (isNaN(amount) || amount <= 0) {
        alert('Please enter a valid deposit amount.');
        document.getElementById('deposit_amount').focus();
        return;
    }
    const ref = document.getElementById('transaction_ref').value.trim();
    if (!ref) {
        alert('Please enter your Bank Transaction Reference / Receipt ID.');
        document.getElementById('transaction_ref').focus();
        return;
    }
    document.getElementById('depositForm').submit();
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('depositModal');
    if (event.target === modal) {
        closeDepositModal();
    }
}
</script>
