<style>
    .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    h1 { font-size: 2rem; color: var(--primary); }
    
    .table-container {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 6px rgba(0,0,0,0.02);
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
        font-weight: 600;
        color: var(--primary);
        text-transform: uppercase;
        font-size: 0.85rem;
    }
    tr:hover { background: rgba(20, 184, 166, 0.02); }
    tr:last-child td { border-bottom: none; }
    
    .empty {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--text-secondary);
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 12px;
    }
    
    .receipt-link {
        font-size: 0.8rem;
        color: var(--text-secondary);
        text-decoration: none;
        border: 1px solid var(--border);
        padding: 0.2rem 0.5rem;
        border-radius: 0.4rem;
        transition: all 0.2s;
    }
    .receipt-link:hover {
        background: var(--primary);
        color: #fff;
        border-color: var(--primary);
    }
</style>

<div class="container">
    <div class="header">
        <h1>💳 Payment History</h1>
    </div>

    <?php if (!empty($payments)): ?>
    <div class="table-container" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Loan Number</th>
                    <th>Installment</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th>Receipt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $payment): ?>
                <tr>
                    <td><?= date('M d, Y', strtotime($payment['created_at'])) ?></td>
                    <td><?= htmlspecialchars($payment['loan_number']) ?></td>
                    <td>#<?= $payment['installment_number'] ?></td>
                    <td style="color:var(--success);font-weight:600;">TZS <?= number_format($payment['amount'], 0) ?></td>
                    <td><?= htmlspecialchars($payment['payment_method']) ?></td>
                    <td><?= htmlspecialchars($payment['transaction_ref'] ?? 'N/A') ?></td>
                    <td>
                        <a href="<?= url('client/receipt?txn=' . $payment['id']) ?>" class="receipt-link">View Receipt</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty">
        <h2 style="margin-bottom:0.5rem;color:var(--text-primary);">No payment history</h2>
        <p>You haven't made any payments yet.</p>
    </div>
    <?php endif; ?>
</div>
