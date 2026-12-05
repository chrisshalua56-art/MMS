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
    }

    .container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 2rem;
    }
    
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

    .card-header h2 {
        font-family: 'Outfit', sans-serif;
        font-size: 1.5rem;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
    }
    
    .detail-item {
        margin-bottom: 0.5rem;
    }
    
    .detail-label {
        font-size: 0.875rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.25rem;
    }
    
    .detail-value {
        font-size: 1.1rem;
        font-weight: 600;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid var(--border);
    }

    th {
        background: rgba(20, 184, 166, 0.03);
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
    }
    
    .badge {
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid transparent;
    }

    .badge-active { background: rgba(52, 211, 153, 0.1); color: var(--success); border-color: rgba(52, 211, 153, 0.2); }
    .badge-pending { background: rgba(251, 191, 36, 0.1); color: var(--warning); border-color: rgba(251, 191, 36, 0.2); }
    .badge-default { background: rgba(248, 113, 113, 0.1); color: var(--danger); border-color: rgba(248, 113, 113, 0.2); }

    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem; }
    .form-group input, .form-group select {
        width: 100%;
        padding: 0.75rem;
        background: var(--bg-color);
        border: 1px solid var(--border);
        color: var(--text-main);
        border-radius: 0.5rem;
    }
    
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
    }
    
    .installment-info {
        display: flex;
        justify-content: space-between;
        background: var(--bg-color);
        padding: 1rem;
        border-radius: 10px;
        border: 1px solid var(--border);
        margin-bottom: 1.25rem;
    }
    
    .info-label {
        font-size: 0.75rem;
        color: var(--text-muted);
        text-transform: uppercase;
        display: block;
        font-weight: 600;
    }
    
    .info-val {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 700;
    }
    
    .info-val.highlight {
        color: var(--primary);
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
    <a href="<?= url('client/loans') ?>" class="back-link">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Back to My Loans
    </a>

    <?php if (isset($_GET['pending'])): ?>
        <div style="background: rgba(59, 130, 246, 0.1); color: #1d4ed8; padding: 1rem; border-radius: 0.5rem; border: 1px solid rgba(59, 130, 246, 0.25); margin-bottom: 1.5rem; text-align: center;">
            Payment request submitted<?= !empty($_GET['ref']) ? ' (Ref: ' . htmlspecialchars($_GET['ref']) . ')' : '' ?>. Your balance will update automatically once the payment is confirmed.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div style="background: rgba(239, 68, 68, 0.1); color: var(--danger); padding: 1rem; border-radius: 0.5rem; border: 1px solid rgba(239, 68, 68, 0.2); margin-bottom: 1.5rem; text-align: center;">
            There was a problem initiating your mobile money payment. Please try again.
        </div>
    <?php endif; ?>

    <div class="card">
        <?php
        $pendingReps    = array_filter($repayments, fn($r) => $r['status'] !== 'Paid');
        $nextRep        = !empty($pendingReps) ? reset($pendingReps) : null;
        $daysLeft = 0;
        if ($nextRep) {
            $daysLeft = (int) floor((strtotime($nextRep['due_date']) - time()) / 86400);
        }
        ?>
        <div class="card-header">
            <h2>Loan Details (<?= htmlspecialchars($loan['loan_number']) ?>)</h2>
            <span class="badge <?= $loan['status'] === 'Disbursed' || $loan['status'] === 'Active' ? 'badge-active' : 'badge-pending' ?>"><?= htmlspecialchars($loan['status']) ?></span>
        </div>
        
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Principal Amount</div>
                <div class="detail-value">TZS <?= number_format($loan['amount'], 2) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Interest Rate</div>
                <div class="detail-value"><?= number_format($loan['interest_rate'], 1) ?>%</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Term</div>
                <div class="detail-value"><?= $loan['term_months'] ?> Months</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Total Paid</div>
                <div class="detail-value" style="color: var(--success);">TZS <?= number_format($totalPaid, 2) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Amount Remaining</div>
                <div class="detail-value" style="color: var(--warning);">TZS <?= number_format($amountRemaining, 2) ?></div>
            </div>
            <?php if ($nextRep): ?>
            <div class="detail-item">
                <div class="detail-label">Repayment Date</div>
                <div class="detail-value" style="color: var(--primary);"><?= date('M d, Y', strtotime($nextRep['due_date'])) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Remaining Time</div>
                <div class="detail-value">
                    <?php if ($daysLeft < 0): ?>
                        <span style="color:#ef4444; font-weight:700;">Overdue (<?= abs($daysLeft) ?> days)</span>
                    <?php elseif ($daysLeft == 0): ?>
                        <span style="color:#f59e0b; font-weight:700;">Due TODAY</span>
                    <?php else: ?>
                        <span style="color:#10b981; font-weight:700;"><?= $daysLeft ?> days left</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Repayment Schedule</h2>
        </div>

        <?php
        // Build repayment summary for client view
        $pendingReps    = array_filter($repayments, fn($r) => $r['status'] !== 'Paid');
        $nextRep        = !empty($pendingReps) ? reset($pendingReps) : null;
        $totalDueAmt    = array_sum(array_column($repayments, 'amount_due'));
        $totalPaidSoFar = array_sum(array_column($repayments, 'amount_paid'));
        $balanceLeft    = $totalDueAmt - $totalPaidSoFar;
        $lastRep        = end($repayments);

        if ($nextRep) {
            $daysLeft   = (int) floor((strtotime($nextRep['due_date']) - time()) / 86400);
            $repOverdue = $daysLeft < 0;
            $repSoon    = !$repOverdue && $daysLeft <= 7;
            $repBg      = $repOverdue ? 'rgba(239,68,68,0.07)'  : ($repSoon ? 'rgba(245,158,11,0.07)'  : 'rgba(16,185,129,0.06)');
            $repBorder  = $repOverdue ? 'rgba(239,68,68,0.25)'  : ($repSoon ? 'rgba(245,158,11,0.25)'  : 'rgba(16,185,129,0.25)');
            $repColor   = $repOverdue ? '#dc2626' : ($repSoon ? '#d97706' : '#059669');
            $repIcon    = $repOverdue ? '🔴' : ($repSoon ? '🟡' : '🟢');
            $repLabel   = $repOverdue
                ? 'OVERDUE by ' . abs($daysLeft) . ' day' . (abs($daysLeft) !== 1 ? 's' : '')
                : ($daysLeft === 0 ? 'DUE TODAY' : 'Due in ' . $daysLeft . ' day' . ($daysLeft !== 1 ? 's' : ''));
        }
        ?>

        <?php if ($nextRep): ?>
        <div style="background: <?= $repBg ?>; border: 1px solid <?= $repBorder ?>; border-radius: 0.75rem; padding: 1.25rem; margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                <span style="font-weight: 700; font-family: 'Outfit', sans-serif; font-size: 0.95rem;">📅 Next Repayment</span>
                <span style="font-size: 0.78rem; font-weight: 700; color: <?= $repColor ?>; background: var(--card); border: 1px solid <?= $repBorder ?>; padding: 0.25rem 0.65rem; border-radius: 1rem;">
                    <?= $repIcon ?> <?= $repLabel ?>
                </span>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.75rem;">
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.75rem; border: 1px solid var(--border); text-align: center;">
                    <div style="font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.3rem;">Due Date</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1rem; font-weight: 800; color: <?= $repColor ?>;">
                        <?= date('M d, Y', strtotime($nextRep['due_date'])) ?>
                    </div>
                    <div style="font-size: 0.7rem; color: var(--text-muted);">Installment #<?= $nextRep['installment_number'] ?? '—' ?></div>
                </div>
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.75rem; border: 1px solid var(--border); text-align: center;">
                    <div style="font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.3rem;">Pay Now</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1rem; font-weight: 800; color: var(--text-main);">
                        TZS <?= number_format($nextRep['amount_due'] - ($nextRep['amount_paid'] ?? 0), 0) ?>
                    </div>
                    <div style="font-size: 0.7rem; color: var(--text-muted);">Amount outstanding</div>
                </div>
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.75rem; border: 1px solid var(--border); text-align: center;">
                    <div style="font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.3rem;">Balance Left</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1rem; font-weight: 800; color: #7c3aed;">
                        TZS <?= number_format($balanceLeft, 0) ?>
                    </div>
                    <div style="font-size: 0.7rem; color: var(--text-muted);">Total remaining</div>
                </div>
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.75rem; border: 1px solid var(--border); text-align: center;">
                    <div style="font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.3rem;">Loan Ends</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1rem; font-weight: 800; color: var(--text-main);">
                        <?= $lastRep ? date('M d, Y', strtotime($lastRep['due_date'])) : 'N/A' ?>
                    </div>
                    <div style="font-size: 0.7rem; color: var(--text-muted);">Final installment</div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div style="background: rgba(16,185,129,0.07); border: 1px solid rgba(16,185,129,0.2); border-radius: 0.75rem; padding: 1rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
            <span style="font-size: 1.5rem;">🎉</span>
            <div>
                <div style="font-weight: 700; color: #059669;">Loan Fully Repaid!</div>
                <div style="font-size: 0.82rem; color: var(--text-muted);">All installments have been settled. Thank you!</div>
            </div>
        </div>
        <?php endif; ?>

        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Due Date</th>
                        <th>Amount Due</th>
                        <th>Amount Paid</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($repayments as $rep): ?>
                        <tr>
                            <td><?= $rep['installment_number'] ?></td>
                            <td><?= date('M d, Y', strtotime($rep['due_date'])) ?></td>
                            <td>TZS <?= number_format($rep['amount_due'], 2) ?></td>
                            <td style="color: var(--success);">TZS <?= number_format($rep['amount_paid'] ?? 0, 2) ?></td>
                            <td>
                                <?php
                                    $bClass = 'badge-pending';
                                    if ($rep['status'] === 'Paid') $bClass = 'badge-active';
                                    if ($rep['status'] === 'Late') $bClass = 'badge-default';
                                ?>
                                <span class="badge <?= $bClass ?>"><?= htmlspecialchars($rep['status']) ?></span>
                            </td>
                            <td>
                                <?php if ($rep['status'] !== 'Paid'): ?>
                                    <button type="button" onclick="openPaymentModal(<?= $rep['id'] ?>, <?= $rep['amount_due'] - ($rep['amount_paid'] ?? 0) ?>, <?= $rep['installment_number'] ?>)" class="btn-action" style="display: inline-flex; align-items: center; gap: 0.3rem;">
                                        💳 Repay Now
                                    </button>
                                <?php else: ?>
                                    <?php
                                        // Find the latest payment transaction for this repayment
                                        $db = \Core\Database::getInstance();
                                        $txnStmt = $db->prepare("SELECT id FROM payment_transactions WHERE repayment_id = ? ORDER BY created_at DESC LIMIT 1");
                                        $txnStmt->execute([$rep['id']]);
                                        $txnRow = $txnStmt->fetch();
                                    ?>
                                    <span style="color: var(--success); font-weight: 500;">✓ Settled</span>
                                    <?php if ($txnRow): ?>
                                        <a href="<?= url('client/receipt') ?>?txn=<?= $txnRow['id'] ?>" style="margin-left: 0.5rem; font-size: 0.8rem; color: var(--text-muted); text-decoration: none; border: 1px solid var(--border); padding: 0.2rem 0.5rem; border-radius: 0.4rem; transition: all 0.2s;">Receipt</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="modal-overlay" style="display: none;">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Make Repayment</h3>
            <button class="close-modal-btn" onclick="closePaymentModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="installment-info">
                <div>
                    <span class="info-label">Installment</span>
                    <span class="info-val" id="modalInstallmentNum">#1</span>
                </div>
                <div>
                    <span class="info-label">Amount Due</span>
                    <span class="info-val highlight" id="modalAmountDue">TZS 0.00</span>
                </div>
            </div>

            <!-- Tabs -->
            <div class="payment-tabs">
                <button class="tab-btn active" id="tabMobileMoney" onclick="switchPaymentTab('mobile_money')">📱 Mobile Money</button>
                <button class="tab-btn" id="tabBank" onclick="switchPaymentTab('bank')">🏦 Bank Transfer</button>
            </div>

            <!-- Form -->
            <form action="<?= url('client/pay') ?>" method="POST" id="paymentForm">
            <?= csrf_field() ?>
                <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                <input type="hidden" name="repayment_id" id="modalRepaymentId" value="">
                <input type="hidden" name="amount" id="modalAmountVal" value="">
                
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
                        <input type="tel" name="phone" id="phone_number_mobile" class="modal-input" placeholder="e.g. 07XXXXXXXX" value="<?= htmlspecialchars($loan['phone'] ?? $clientInfo['phone'] ?? '') ?>">
                        <small style="color: var(--text-muted); font-size: 0.75rem; margin-top: 0.25rem; display: block;">Enter the number that will receive the payment prompt</small>
                    </div>

                    <button type="submit" class="btn-submit">🚀 Pay via STK Push</button>
                </div>

                <!-- Bank Panel -->
                <div class="tab-panel" id="panelBank" style="display: none;">
                    <p class="panel-desc">Transfer the repayment amount directly to our bank account, then submit your transaction reference below.</p>
                    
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

                    <button type="button" onclick="submitBankPayment()" class="btn-submit accent-btn">💾 Submit Bank Transfer Proof</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentTab = 'mobile_money';

function openPaymentModal(repaymentId, amountDue, installmentNum) {
    document.getElementById('modalRepaymentId').value = repaymentId;
    document.getElementById('modalAmountVal').value = amountDue;
    document.getElementById('modalInstallmentNum').innerText = '#' + installmentNum;
    document.getElementById('modalAmountDue').innerText = 'TZS ' + parseFloat(amountDue).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    
    // Reset state
    switchPaymentTab('mobile_money');
    document.getElementById('transaction_ref').value = '';
    
    document.getElementById('paymentModal').style.display = 'flex';
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

function switchPaymentTab(tab) {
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
            document.getElementById('paymentForm').appendChild(bankHidden);
        }
        bankHidden.disabled = false;
        document.getElementById('transaction_ref').setAttribute('required', 'required');
    }
}

function submitBankPayment() {
    const ref = document.getElementById('transaction_ref').value.trim();
    if (!ref) {
        alert('Please enter your Bank Transaction Reference / Receipt ID.');
        document.getElementById('transaction_ref').focus();
        return;
    }
    document.getElementById('paymentForm').submit();
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('paymentModal');
    if (event.target === modal) {
        closePaymentModal();
    }
}
</script>
