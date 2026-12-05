<style>
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 2rem;
    }
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    h1 {
        font-size: 2rem;
        color: var(--primary);
    }
    .btn {
        display: inline-block;
        padding: 0.75rem 1.5rem;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 4px 6px rgba(20, 184, 166, 0.2);
    }
    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(20, 184, 166, 0.3);
    }
    .loan-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s;
    }
    .loan-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.05);
    }
    .loan-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }
    .loan-number {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--primary);
    }
    .status-badge {
        padding: 0.4rem 0.8rem;
        border-radius: 12px;
        font-size: 0.85rem;
        font-weight: 600;
        border: 1px solid transparent;
    }
    .status-active { background: rgba(16, 185, 129, 0.1); color: var(--success); border-color: rgba(16, 185, 129, 0.2); }
    .status-requested { background: rgba(251, 191, 36, 0.1); color: var(--warning); border-color: rgba(251, 191, 36, 0.2); }
    .status-disbursed { background: rgba(16, 185, 129, 0.1); color: var(--success); border-color: rgba(16, 185, 129, 0.2); }
    .status-approved { background: rgba(59, 130, 246, 0.1); color: var(--info); border-color: rgba(59, 130, 246, 0.2); }
    .status-paid { background: rgba(148, 163, 184, 0.1); color: var(--text-secondary); border-color: rgba(148, 163, 184, 0.2); }
    
    .loan-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    .detail-item label {
        display: block;
        font-size: 0.85rem;
        color: var(--text-secondary);
        margin-bottom: 0.25rem;
    }
    .detail-item value {
        font-weight: 600;
        color: var(--text-primary);
    }
    .empty {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--text-secondary);
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 12px;
    }
</style>

<div class="container">
    <div class="header">
        <h1>📋 My Loans</h1>
        <div>
            <a href="<?= url('client/loan/apply') ?>" class="btn">+ Apply for New Loan</a>
        </div>
    </div>

    <?php if (!empty($loans)): ?>
        <?php foreach ($loans as $loan): ?>
        <div class="loan-card">
            <div class="loan-header">
                <div class="loan-number"><?= htmlspecialchars($loan['loan_number']) ?></div>
                <span class="status-badge status-<?= strtolower($loan['status']) ?>">
                    <?= htmlspecialchars($loan['status']) ?>
                </span>
            </div>
            <div class="loan-details">
                <div class="detail-item">
                    <label>Loan Type</label>
                    <value><?= htmlspecialchars($loan['loan_type']) ?></value>
                </div>
                <div class="detail-item">
                    <label>Amount</label>
                    <value>TZS <?= number_format($loan['amount'], 0) ?></value>
                </div>
                <div class="detail-item">
                    <label>Interest Rate</label>
                    <value><?= number_format($loan['interest_rate'], 2) ?>%</value>
                </div>
                <div class="detail-item">
                    <label>Term</label>
                    <value><?= $loan['term_months'] ?> months</value>
                </div>
                <div class="detail-item">
                    <label>Application Date</label>
                    <value><?= date('M d, Y', strtotime($loan['created_at'])) ?></value>
                </div>
            </div>
            <?php if (in_array($loan['status'], ['Disbursed', 'Active'])): ?>
            <?php
            // Fetch the next unpaid installment for this loan
            $loanModelRef = new \App\Models\Loan();
            $loanReps     = $loanModelRef->getRepayments($loan['id']);
            $nextInst     = null;
            foreach ($loanReps as $r) {
                if ($r['status'] !== 'Paid') { $nextInst = $r; break; }
            }
            if ($nextInst) {
                $dLeft     = (int) floor((strtotime($nextInst['due_date']) - time()) / 86400);
                $isOvd     = $dLeft < 0;
                $isSoon    = !$isOvd && $dLeft <= 7;
                $chipBg    = $isOvd ? 'rgba(239,68,68,0.1)'  : ($isSoon ? 'rgba(245,158,11,0.1)'  : 'rgba(16,185,129,0.08)');
                $chipBdr   = $isOvd ? 'rgba(239,68,68,0.3)'  : ($isSoon ? 'rgba(245,158,11,0.3)'  : 'rgba(16,185,129,0.3)');
                $chipClr   = $isOvd ? '#dc2626' : ($isSoon ? '#d97706' : '#059669');
                $chipIcon  = $isOvd ? '🔴' : ($isSoon ? '🟡' : '🟢');
                $chipText  = $isOvd
                    ? 'Overdue by ' . abs($dLeft) . 'd'
                    : ($dLeft === 0 ? 'Due today' : 'Due ' . date('M d', strtotime($nextInst['due_date'])) . ' (' . $dLeft . 'd)');
            }
            ?>
            <?php if ($nextInst): ?>
            <div style="margin-top: 1rem; padding: 0.75rem 1rem; background: <?= $chipBg ?>; border: 1px solid <?= $chipBdr ?>; border-radius: 0.6rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span><?= $chipIcon ?></span>
                    <span style="font-size: 0.82rem; font-weight: 700; color: <?= $chipClr ?>;">Next Payment: <?= $chipText ?></span>
                </div>
                <div style="font-size: 0.82rem; font-weight: 700; color: var(--text-primary);">
                    TZS <?= number_format($nextInst['amount_due'] - ($nextInst['amount_paid'] ?? 0), 0) ?>
                    <span style="font-weight: 400; color: var(--text-secondary); font-size: 0.75rem;"> due</span>
                </div>
            </div>
            <?php endif; ?>
            <div style="margin-top:0.75rem; display:flex; align-items:center; gap:1rem;">
                <a href="<?= url('client/loan?id=' . $loan['id']) ?>" style="color:var(--primary);text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:0.25rem;">
                    View & Pay <span>→</span>
                </a>
            </div>
            <?php elseif ($loan['status'] === 'Requested'): ?>
            <div style="margin-top:1rem;">
                <a href="<?= url('client/loan/status?id=' . $loan['id']) ?>" style="color:var(--primary);text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:0.25rem;">
                    Check Status <span style="transition:transform 0.2s;">→</span>
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty">
            <h2 style="margin-bottom:0.5rem;color:var(--text-primary);">No loans found</h2>
            <p>You haven't applied for any loans yet.</p>
        </div>
    <?php endif; ?>
</div>
