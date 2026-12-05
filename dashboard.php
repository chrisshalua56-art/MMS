<?php
// ── Aggregate totals ──────────────────────────────────────────────────────
$totalLoans       = 0;
$totalLoanAmount  = 0;   // principal of active (disbursed) loans
$totalInterest    = 0;   // total interest charged across active loans
$totalSavings     = 0;
$totalInvestments = 0;
$totalRemaining   = 0;   // outstanding balance across all active loans
$nextDueDate      = null;
$nextDueAmount    = 0;

$loanRepayments = $loanRepayments ?? [];

if (isset($loans) && is_array($loans)) {
    $totalLoans = count($loans);
    foreach ($loans as $loan) {
        if (!is_array($loan) || !isset($loan['status'], $loan['amount'])) continue;
        if (!in_array($loan['status'], ['Disbursed', 'Active'])) continue;

        $totalLoanAmount += $loan['amount'];

        // Calculate total interest from repayment schedule (interest_due column)
        $reps = $loanRepayments[$loan['id']] ?? [];
        foreach ($reps as $r) {
            $totalInterest += ($r['interest_due'] ?? 0);

            if ($r['status'] !== 'Paid') {
                $outstanding     = ($r['amount_due'] - ($r['amount_paid'] ?? 0));
                $totalRemaining += $outstanding;

                if ($nextDueDate === null || strtotime($r['due_date']) < strtotime($nextDueDate)) {
                    $nextDueDate   = $r['due_date'];
                    $nextDueAmount = $outstanding;
                }
            }
        }
    }
}

if (isset($savings) && is_array($savings)) {
    $totalSavings = $savings['balance'] ?? 0;
}
if (isset($investments) && is_array($investments)) {
    foreach ($investments as $inv) {
        $totalInvestments += ($inv['current_value'] ?? 0);
    }
}

// Next-due countdown
$daysUntilDue  = null;
$hoursUntilDue = null;
$isDueToday    = false;
$isOverdue     = false;
if ($nextDueDate) {
    $nowTs      = time();
    $dueTs      = strtotime($nextDueDate . ' 23:59:59');
    $diffSecs   = $dueTs - $nowTs;
    $daysUntilDue  = (int) floor($diffSecs / 86400);
    $hoursUntilDue = (int) floor(($diffSecs % 86400) / 3600);
    $isOverdue     = $diffSecs < 0;
    $isDueToday    = !$isOverdue && $daysUntilDue === 0;
}
?>

<style>
    /* Container */
    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem;
        animation: fadeInUp 0.8s ease;
    }
    
    .welcome {
        margin-bottom: 2rem;
        animation: fadeInUp 0.6s ease 0.2s both;
    }
    .welcome h1 {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
        background: linear-gradient(135deg, var(--text-primary), var(--primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .welcome p {
        color: var(--text-secondary);
        font-size: 0.9rem;
    }
    
    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
        animation: fadeInUp 0.8s ease 0.3s both;
    }
    
    .stat-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        transition: all 0.3s;
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.08);
    }
    
    .stat-label {
        font-size: 0.85rem;
        color: var(--text-secondary);
        margin-bottom: 0.75rem;
        font-weight: 600;
    }
    .stat-value {
        font-size: 1.8rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        font-family: 'Outfit', sans-serif;
    }
    
    .stat-note {
        font-size: 0.8rem;
        color: var(--text-secondary);
    }
    
    /* Main Layout */
    .main-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 320px;
        gap: 2rem;
        margin-bottom: 2rem;
        align-items: start;
    }
    .main-layout > * {
        min-width: 0;
    }
    
    /* Sidebar */
    .sidebar {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    .sidebar-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        transition: all 0.3s;
        animation: fadeInLeft 0.8s ease;
    }
    
    .sidebar-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.08);
    }
    
    .sidebar-card h3 {
        font-size: 0.95rem;
        font-weight: 700;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--primary);
    }
    
    /* Content comes first, sidebar second */
    .main-layout > .sidebar {
        order: 2;
    }
    
    .main-layout > .content-grid {
        order: 1;
    }
    
    /* Quick Actions */
    .quick-actions {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .action-btn {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.875rem;
        background: linear-gradient(135deg, rgba(20, 184, 166, 0.05), rgba(6, 182, 212, 0.05));
        border: 1px solid rgba(20, 184, 166, 0.2);
        border-radius: 10px;
        text-decoration: none;
        color: var(--text-primary);
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s;
        position: relative;
        overflow: hidden;
    }
    
    .action-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(20, 184, 166, 0.15), transparent);
        transition: left 0.5s;
    }
    
    .action-btn:hover::before {
        left: 100%;
    }
    
    .action-btn:hover {
        background: linear-gradient(135deg, rgba(20, 184, 166, 0.1), rgba(6, 182, 212, 0.1));
        border-color: var(--primary);
        transform: translateX(5px);
        box-shadow: 0 4px 12px rgba(20, 184, 166, 0.15);
    }
    
    /* Financial Score */
    .score-display {
        text-align: center;
        margin-top: 0.5rem;
    }
    
    .score-number {
        font-size: 2.5rem;
        font-weight: 800;
        font-family: 'Outfit', sans-serif;
        color: var(--primary);
    }
    
    .score-label {
        color: var(--text-secondary);
        font-size: 0.85rem;
        margin-top: 0.25rem;
    }
    
    .score-stars {
        font-size: 1.5rem;
        margin-top: 0.5rem;
        animation: starPulse 2s ease-in-out infinite;
    }
    
    @keyframes starPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }
    
    /* Important Dates */
    .dates-list {
        list-style: none;
    }
    .dates-list li {
        padding: 0.5rem 0;
        border-bottom: 1px solid var(--border);
        font-size: 0.85rem;
    }
    
    .dates-list li:last-child {
        border-bottom: none;
    }
    
    /* Content Grid (2x2) */
    .content-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }
    
    .content-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        transition: all 0.3s;
        animation: fadeInUp 0.8s ease;
    }
    
    .content-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.08);
    }
    
    .content-card h3 {
        font-size: 0.95rem;
        font-weight: 700;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--primary);
    }
    
    /* Upcoming Payments */
    .payment-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.875rem;
        background: var(--bg-tertiary);
        border: 1px solid var(--border);
        border-radius: 8px;
        margin-bottom: 0.75rem;
        font-size: 0.85rem;
        transition: all 0.3s;
    }
    
    .payment-item:hover {
        transform: translateX(5px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .payment-item:last-child {
        margin-bottom: 0;
    }
    
    .payment-status {
        font-size: 1.2rem;
        animation: pulse 2s ease-in-out infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }
    
    /* Recent Transactions */
    .transaction-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid var(--border);
        font-size: 0.85rem;
    }
    
    .transaction-item:last-child {
        border-bottom: none;
    }
    
    .transaction-amount.positive {
        color: var(--success);
        font-weight: 600;
    }
    
    .transaction-amount.negative {
        color: var(--danger);
        font-weight: 600;
    }
    
    /* Savings Goals */
    .goal-item {
        margin-bottom: 1rem;
    }
    
    .goal-item:last-child {
        margin-bottom: 0;
    }
    
    .goal-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.85rem;
    }
    
    .goal-progress {
        width: 100%;
        height: 8px;
        background: var(--bg-tertiary);
        border-radius: 4px;
        overflow: hidden;
    }
    
    .goal-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), var(--accent));
        transition: width 0.3s;
    }
    
    /* Financial Tips */
    .tip-box {
        background: linear-gradient(135deg, rgba(20, 184, 166, 0.08), rgba(6, 182, 212, 0.08));
        padding: 1rem;
        border-radius: 10px;
        border-left: 3px solid var(--primary);
        font-size: 0.85rem;
        line-height: 1.6;
        box-shadow: 0 2px 8px rgba(20, 184, 166, 0.1);
        animation: fadeIn 1s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeInLeft {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes fadeInRight {
        from {
            opacity: 0;
            transform: translateX(20px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    .stat-link {
        color: var(--primary);
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        margin-top: 0.5rem;
        transition: all 0.3s;
    }
    
    .stat-link:hover {
        gap: 0.5rem;
        text-shadow: 0 0 10px rgba(20, 184, 166, 0.3);
    }
    
    /* Loans Section */
    .loans-section {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        animation: fadeInUp 1s ease;
    }
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    .section-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--primary);
    }
    .btn {
        display: inline-block;
        padding: 0.65rem 1.25rem;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        color: white;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s;
        box-shadow: 0 4px 6px rgba(20, 184, 166, 0.2);
        position: relative;
        overflow: hidden;
    }
    
    .btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .btn:hover::before {
        left: 100%;
    }
    
    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(20, 184, 166, 0.3);
    }
    
    .loan-item {
        background: var(--bg-tertiary);
        padding: 1.25rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        border: 1px solid var(--border);
        transition: all 0.3s;
    }
    
    .loan-item:hover {
        transform: translateX(5px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .loan-number {
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 0.5rem;
    }
    .loan-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin-top: 0.75rem;
    }
    .loan-detail-item {
        font-size: 0.85rem;
    }
    .loan-detail-label {
        color: var(--text-secondary);
        font-size: 0.75rem;
        margin-bottom: 0.25rem;
    }
    .loan-detail-value {
        font-weight: 600;
    }
    
    .status-badge {
        display: inline-block;
        padding: 0.3rem 0.75rem;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
        margin-top: 0.5rem;
    }
    .status-disbursed { background: rgba(16, 185, 129, 0.1); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); }
    .status-requested { background: rgba(251, 191, 36, 0.1); color: var(--warning); border: 1px solid rgba(251, 191, 36, 0.2); }
    .status-approved { background: rgba(59, 130, 246, 0.1); color: var(--info); border: 1px solid rgba(59, 130, 246, 0.2); }
    .status-paid { background: rgba(148, 163, 184, 0.1); color: var(--text-secondary); border: 1px solid rgba(148, 163, 184, 0.2); }
    .status-active { background: rgba(16, 185, 129, 0.1); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); }
    
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--text-secondary);
    }
    .empty-state svg {
        width: 64px;
        height: 64px;
        margin-bottom: 1rem;
        opacity: 0.3;
    }
    
    @media (max-width: 1024px) {
        .main-layout {
            grid-template-columns: 1fr;
        }
        .content-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container">
    <!-- Welcome -->
    <div class="welcome">
        <h1>Welcome back, <?= htmlspecialchars(strtolower($clientInfo['first_name'] ?? 'client')) ?>!</h1>
        <p><?= date('F d, Y') ?></p>
    </div>
    
    <!-- Stats Grid at Top -->
    <div class="stats-grid">

        <!-- Total Active Loans -->
        <div class="stat-card">
            <div class="stat-label">💼 Total Active Loans</div>
            <?php
            $totalLoansCount  = count($loans ?? []);
            $activeLoansCount = count(array_filter($loans ?? [], fn($l) => is_array($l) && in_array($l['status'] ?? '', ['Disbursed', 'Active'])));
            $totalRepayable   = $totalLoanAmount + $totalInterest;
            ?>
            <div class="stat-value" style="color:var(--primary);font-size:1.8rem;font-weight:800;font-family:'Outfit',sans-serif;">
                TZS <?= number_format($totalLoanAmount, 2) ?>
            </div>
            <div class="stat-note">
                <?= $totalLoansCount ?> total loan record<?= $totalLoansCount !== 1 ? 's' : '' ?>
            </div>
            <?php if ($activeLoansCount > 0): ?>
            <div style="margin-top:0.5rem;padding-top:0.4rem;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:0.25rem;">
                <div style="display:flex;justify-content:space-between;font-size:0.75rem;">
                    <span style="color:var(--text-secondary);">Total Repayable</span>
                    <strong style="color:#7c3aed;">TZS <?= number_format($totalRepayable, 2) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:0.75rem;">
                    <span style="color:var(--text-secondary);">Outstanding</span>
                    <strong style="color:#dc2626;">TZS <?= number_format($totalRemaining, 2) ?></strong>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Savings Balance -->
        <div class="stat-card">
            <div class="stat-label">🏦 Savings Balance</div>
            <div class="stat-value" style="color:#0ea5e9;font-size:1.8rem;font-weight:800;font-family:'Outfit',sans-serif;">
                TZS <?= number_format($totalSavings, 2) ?>
            </div>
            <div class="stat-note">Available to withdraw</div>
        </div>

        <!-- Investment Portfolio -->
        <div class="stat-card">
            <div class="stat-label">📈 Investment Portfolio</div>
            <div class="stat-value" style="color:#10b981;font-size:1.8rem;font-weight:800;font-family:'Outfit',sans-serif;">
                TZS <?= number_format($totalInvestments, 2) ?>
            </div>
            <div class="stat-note">Earning interest</div>
        </div>

    </div>
    
    <!-- Main Layout: Content Grid (Left) + Sidebar (Right) -->
    <div class="main-layout">
        
        <!-- Left Content Grid (2x2) -->
        <div class="content-grid">
            
            <!-- Upcoming Payments -->
            <div class="content-card">
                <h3>📅 Upcoming Payments</h3>
                <?php
                // Get upcoming payments from active loans
                $upcomingPayments = [];
                if (isset($loans) && is_array($loans) && !empty($loans)) {
                    $loanModel = new \App\Models\Loan();
                    foreach ($loans as $loan) {
                        if (is_array($loan) && isset($loan['status'], $loan['id'])) {
                            if (in_array($loan['status'], ['Disbursed', 'Active'])) {
                                $repayments = $loanModel->getRepayments($loan['id']);
                                if (is_array($repayments)) {
                                    foreach ($repayments as $rep) {
                                        if (is_array($rep) && isset($rep['status'], $rep['due_date'], $rep['amount_due'])) {
                                            if ($rep['status'] !== 'Paid') {
                                                $daysUntil = floor((strtotime($rep['due_date']) - time()) / 86400);
                                                $statusIcon = $daysUntil < 0 ? '🔴' : ($daysUntil <= 7 ? '🟡' : '🟢');
                                                $upcomingPayments[] = [
                                                    'date' => $rep['due_date'],
                                                    'amount' => $rep['amount_due'],
                                                    'status' => $statusIcon,
                                                    'days' => $daysUntil
                                                ];
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    
                    // Sort by date
                    usort($upcomingPayments, function($a, $b) {
                        return strtotime($a['date']) - strtotime($b['date']);
                    });
                    
                    // Display up to 3 payments
                    $displayPayments = array_slice($upcomingPayments, 0, 3);
                }
                ?>
                <?php if (!empty($displayPayments)): ?>
                    <?php foreach ($displayPayments as $payment): ?>
                        <div class="payment-item">
                            <div>
                                <div style="font-weight:600;margin-bottom:0.25rem;">TZS <?= number_format($payment['amount'], 0) ?></div>
                                <div style="color:var(--text-secondary);font-size:0.75rem;">Due: <?= date('M d, Y', strtotime($payment['date'])) ?></div>
                            </div>
                            <div style="display:flex;align-items:center;gap:0.5rem;">
                                <span style="font-size:0.8rem;font-weight:600;color:var(--text-secondary);">
                                    <?php if ($payment['days'] < 0): ?>
                                        Overdue (<?= abs($payment['days']) ?>d)
                                    <?php elseif ($payment['days'] == 0): ?>
                                        Due today
                                    <?php else: ?>
                                        In <?= $payment['days'] ?> days
                                    <?php endif; ?>
                                </span>
                                <span class="payment-status"><?= $payment['status'] ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align:center;padding:2rem 0;color:var(--text-secondary);font-size:0.85rem;">
                        No upcoming payments due.
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Recent Transactions -->
            <div class="content-card">
                <h3>🔄 Recent Transactions</h3>
                <?php
                // Fetch recent transactions (savings + loan payments)
                $recentTxns = [];
                $db = \Core\Database::getInstance();
                
                // 1. Savings txns
                $stmt = $db->prepare("SELECT st.amount, st.transaction_type, st.created_at, 'Savings' as cat 
                                      FROM savings_transactions st 
                                      JOIN savings_accounts sa ON st.account_id = sa.id 
                                      WHERE sa.client_id = ?");
                $stmt->execute([$clientInfo['id']]);
                $savTxns = $stmt->fetchAll();
                foreach ($savTxns as $t) {
                    $recentTxns[] = [
                        'amount' => $t['amount'],
                        'type' => $t['transaction_type'],
                        'date' => $t['created_at'],
                        'desc' => 'Savings ' . $t['transaction_type']
                    ];
                }
                
                // 2. Loan payment txns
                $stmt = $db->prepare("SELECT pt.amount, pt.payment_method, pt.created_at, l.loan_number 
                                      FROM payment_transactions pt
                                      JOIN repayments r ON pt.repayment_id = r.id
                                      JOIN loans l ON r.loan_id = l.id
                                      WHERE l.client_id = ?");
                $stmt->execute([$clientInfo['id']]);
                $loanTxns = $stmt->fetchAll();
                foreach ($loanTxns as $t) {
                    $recentTxns[] = [
                        'amount' => $t['amount'],
                        'type' => 'Payment',
                        'date' => $t['created_at'],
                        'desc' => 'Loan Payment (' . htmlspecialchars($t['loan_number']) . ')'
                    ];
                }
                
                // Sort combined
                usort($recentTxns, function($a, $b) {
                    return strtotime($b['date']) - strtotime($a['date']);
                });
                
                $displayTxns = array_slice($recentTxns, 0, 4);
                ?>
                <?php if (!empty($displayTxns)): ?>
                    <?php foreach ($displayTxns as $t): ?>
                        <div class="transaction-item">
                            <div>
                                <div style="font-weight:600;margin-bottom:0.25rem;"><?= htmlspecialchars($t['desc']) ?></div>
                                <div style="color:var(--text-secondary);font-size:0.75rem;"><?= date('M d, Y h:i A', strtotime($t['date'])) ?></div>
                            </div>
                            <?php
                            $isNegative = ($t['type'] === 'Withdrawal' || $t['type'] === 'Fee' || $t['type'] === 'Payment');
                            $class = $isNegative ? 'negative' : 'positive';
                            $prefix = $isNegative ? '-' : '+';
                            ?>
                            <div class="transaction-amount <?= $class ?>">
                                <?= $prefix ?> TZS <?= number_format($t['amount'], 0) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align:center;padding:2.5rem 0;color:var(--text-secondary);font-size:0.85rem;">
                        No transaction history found.
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Savings Goal Progress -->
            <div class="content-card">
                <h3>🎯 Savings Goal</h3>
                <?php
                // Just display dynamic status based on balance
                $target = 1000000; // default goal
                $progressPercent = min(100, round(($totalSavings / $target) * 100));
                ?>
                <div class="goal-item">
                    <div class="goal-header">
                        <span style="font-weight:600;">Personal Emergency Savings Goal</span>
                        <span style="color:var(--primary);font-weight:700;"><?= $progressPercent ?>%</span>
                    </div>
                    <div class="goal-progress" style="margin-bottom:0.75rem;">
                        <div class="goal-progress-bar" style="width: <?= $progressPercent ?>%"></div>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:0.75rem;color:var(--text-secondary);">
                        <span>Saved: TZS <?= number_format($totalSavings, 0) ?></span>
                        <span>Target: TZS <?= number_format($target, 0) ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Smart Financial Tips -->
            <div class="content-card">
                <h3>💡 Smart Financial Tip</h3>
                <div class="tip-box">
                    <?php
                    $tips = [
                        "Keep your savings active by depositing even small amounts regularly to earn higher compound interest.",
                        "Paying your loan installments 1-2 days before the due date boosts your Credit Rating instantly.",
                        "Limit requests for new loans if your current debt-to-savings ratio is above 50% to maintain financial health.",
                        "Set up an automatic monthly transfer to your savings account to build a solid emergency buffer risk-free."
                    ];
                    // seed with client ID to keep tip stable per session
                    srand($clientInfo['id'] ?? 1);
                    $tip = $tips[array_rand($tips)];
                    ?>
                    <strong>Did you know?</strong> <?= $tip ?>
                </div>
            </div>
            
        </div><!-- End content-grid -->
        
        <!-- Right Sidebar -->
        <div class="sidebar">
            
            <!-- Quick Actions -->
            <div class="sidebar-card">
                <h3>⚡ Quick Actions</h3>
                <div class="quick-actions">
                    <a href="<?= url('client/loan/apply') ?>" class="action-btn">
                        <span>📝</span> Apply for New Loan
                    </a>
                    <a href="<?= url('client/savings') ?>" class="action-btn">
                        <span>💰</span> Save Money
                    </a>
                    <a href="<?= url('client/payments') ?>" class="action-btn">
                        <span>📊</span> View Payment History
                    </a>
                </div>
            </div>
            
            <!-- Credit score visualizer -->
            <div class="sidebar-card">
                <h3>📈 Financial Rating</h3>
                <?php
                $score = intval($clientInfo['credit_score'] ?? 300);
                if ($score === 0) $score = 550; // fallback default
                
                $rating = 'Fair';
                $ratingColor = '#fbbf24'; // Warning Yellow
                if ($score > 700) {
                    $rating = 'Excellent';
                    $ratingColor = '#10b981'; // Success Green
                } elseif ($score > 620) {
                    $rating = 'Good';
                    $ratingColor = '#06b6d4'; // Cyan Accent
                } elseif ($score < 500) {
                    $rating = 'Risk';
                    $ratingColor = '#ef4444'; // Danger Red
                }
                
                // Stars count
                $stars = 3;
                if ($rating === 'Excellent') $stars = 5;
                elseif ($rating === 'Good') $stars = 4;
                elseif ($rating === 'Risk') $stars = 2;
                ?>
                <div class="score-display">
                    <div class="score-number"><?= $score ?></div>
                    <div class="score-label" style="font-weight:600;color: <?= $ratingColor ?>"><?= $rating ?> Profile</div>
                    <div class="score-stars"><?= str_repeat('⭐', $stars) ?></div>
                </div>
            </div>
            
            <!-- Important dates -->
            <div class="sidebar-card">
                <h3>📆 Important Calendar</h3>
                <ul class="dates-list">
                    <li>
                        <div style="font-weight:600;margin-bottom:0.25rem;">Next Interest Payout</div>
                        <div style="color:var(--text-secondary);font-size:0.75rem;">End of current calendar month</div>
                    </li>
                    <li>
                        <div style="font-weight:600;margin-bottom:0.25rem;">KYC Audit Renewal</div>
                        <div style="color:var(--text-secondary);font-size:0.75rem;">October 15, 2026</div>
                    </li>
                </ul>
            </div>
            
        </div><!-- End sidebar -->
        
    </div><!-- End main-layout -->
    
    <!-- Active Loans Table -->
    <div class="loans-section">
        <div class="section-header">
            <h2 class="section-title">💼 Active Loan Applications</h2>
            <a href="<?= url('client/loans') ?>" class="btn">View All My Loans</a>
        </div>
        
        <?php if (!empty($loans)): ?>
            <?php foreach ($loans as $loan): ?>
                <?php if (is_array($loan) && isset($loan['status'])): ?>
            <div class="loan-item">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                    <div>
                        <div class="loan-number"><?= htmlspecialchars($loan['loan_number'] ?? 'L-NEW') ?></div>
                        <div style="font-size:0.85rem;color:var(--text-secondary);"><?= htmlspecialchars($loan['loan_type'] ?? 'Micro Loan') ?></div>
                    </div>
                    <span class="status-badge status-<?= strtolower($loan['status']) ?>">
                        <?= htmlspecialchars($loan['status']) ?>
                    </span>
                </div>
                
                <?php
                $nextRep = null;
                $daysLeft = 0;
                $reps = $loanRepayments[$loan['id']] ?? [];
                foreach ($reps as $r) {
                    if ($r['status'] !== 'Paid') {
                        if ($nextRep === null || strtotime($r['due_date']) < strtotime($nextRep['due_date'])) {
                            $nextRep = $r;
                        }
                    }
                }
                if ($nextRep) {
                    $nowTs = time();
                    $dueTs = strtotime($nextRep['due_date'] . ' 23:59:59');
                    $diffSecs = $dueTs - $nowTs;
                    $daysLeft = (int) floor($diffSecs / 86400);
                }
                ?>
                <div class="loan-details">
                    <div class="loan-detail-item">
                        <div class="loan-detail-label">Principal Amount</div>
                        <div class="loan-detail-value">TZS <?= number_format($loan['amount'] ?? 0, 0) ?></div>
                    </div>
                    <div class="loan-detail-item">
                        <div class="loan-detail-label">Term</div>
                        <div class="loan-detail-value"><?= ($loan['term_months'] ?? 0) ?> months</div>
                    </div>
                    <div class="loan-detail-item">
                        <div class="loan-detail-label">Interest Rate</div>
                        <div class="loan-detail-value"><?= number_format($loan['interest_rate'] ?? 0, 2) ?>%</div>
                    </div>
                    <?php if ($nextRep): ?>
                    <div class="loan-detail-item">
                        <div class="loan-detail-label">Repayment Date</div>
                        <div class="loan-detail-value" style="color: var(--primary);"><?= date('M d, Y', strtotime($nextRep['due_date'])) ?></div>
                    </div>
                    <div class="loan-detail-item">
                        <div class="loan-detail-label">Remaining Time</div>
                        <div class="loan-detail-value">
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
                
                <?php if (isset($loan['id']) && in_array($loan['status'], ['Disbursed', 'Active'])): ?>
                    <div style="margin-top:1rem;">
                        <a href="<?= url('client/loan?id=' . $loan['id']) ?>" class="stat-link">View Details →</a>
                    </div>
                <?php elseif (isset($loan['id']) && $loan['status'] === 'Requested'): ?>
                    <div style="margin-top:1rem;">
                        <a href="<?= url('client/loan/status?id=' . $loan['id']) ?>" class="stat-link">Check Status →</a>
                    </div>
                <?php endif; ?>
            </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
                </svg>
                <div style="font-size:1rem;font-weight:600;margin-bottom:0.5rem;">You do not have any active loans right now.</div>
            </div>
        <?php endif; ?>
    </div>
</div>
