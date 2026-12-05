<?php require __DIR__ . '/../partials/header.php'; ?>

<header>
    <h1>Loan Details</h1>
    <div style="display: flex; gap: 1rem;">
        <a href="<?= url('loans') ?>" class="btn" style="background: var(--btn-neutral-bg); color: var(--text-main);">Back to List</a>
        
        <?php if (\Core\Auth::getRole() === 'Admin' || \Core\Auth::getRole() === 'Manager'): ?>
            <?php if (in_array($loan['status'], ['Disbursed', 'Defaulted'])): ?>
                <button type="button" class="btn" style="background: #fbbf24; color: #78350f; font-weight: 600;" onclick="document.getElementById('restructureModal').style.display='flex'">Restructure Loan</button>
                <button type="button" class="btn" style="background: #dc2626; color: #fff; font-weight: 600;" onclick="document.getElementById('writeOffModal').style.display='flex'">Write Off</button>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($loan['status'] === 'Requested' && in_array(\Core\Auth::getRole(), ['Admin', 'Manager', 'Loan Officer'])): ?>
            <form action="<?= url('loans/appraise') ?>" method="POST" style="display: inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $loan['id'] ?>">
                <button type="submit" class="btn btn-primary" style="background: #0ea5e9;">Appraise Loan</button>
            </form>
        <?php endif; ?>
        
        <?php if (in_array($loan['status'], ['Requested', 'Appraised']) && in_array(\Core\Auth::getRole(), ['Admin', 'Manager'])): ?>
            <form action="<?= url('loans/approve') ?>" method="POST" style="display: inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $loan['id'] ?>">
                <button type="submit" class="btn btn-primary" style="background: #10b981;">Approve Loan</button>
            </form>
            <button type="button" class="btn" style="background: #dc2626; color: white;" onclick="document.getElementById('rejectModal').style.display='flex'">Reject Loan</button>
        <?php elseif ($loan['status'] === 'Approved' && in_array(\Core\Auth::getRole(), ['Admin', 'Manager', 'Cashier'])): ?>
            <button type="button" class="btn btn-primary" style="background: #a855f7;" onclick="document.getElementById('disburseModal').style.display='flex'">Disburse Loan</button>
        <?php endif; ?>
    </div>
</header>

<?php if (!empty($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars(match($_GET['msg']) {
            'restructured'     => '✓ Loan restructured successfully with preserved payment history.',
            'push_sent'        => '⏳ Mobile money STK push initiated. The schedule will update automatically once payment is confirmed.',
            'disbursed'        => '✓ Loan disbursed and posted to General Ledger successfully.',
            'paid_savings'     => '✓ Loan payment debited from client savings and posted to General Ledger.',
            'payment_reversed' => '✓ Payment reversed via audited contra-entry and General Ledger updated.',
            'written_off'      => '✓ Loan written off and recorded in Loan Loss Expense (GL 5020).',
            default            => '✓ Action completed successfully.',
        }) ?>
    </div>
<?php endif; ?>
<?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-danger">
        ⚠ <?= htmlspecialchars(match($_GET['error']) {
            'kyc_unverified'         => 'Cannot approve or disburse: Client KYC status must be Verified first.',
            'InvalidRepayment'       => 'Invalid repayment installment selected.',
            'PaymentGatewayError'    => 'Payment gateway request failed. Please verify the phone number and try again.',
            'restructure_failed'     => 'Could not restructure loan. Ensure it is Disbursed/Defaulted with valid terms.',
            'disburse_failed'        => 'Disbursement failed (ensure Approved status and Active savings account if disbursing to savings).',
            'savings_payment_failed' => 'Could not pay from savings: insufficient unlocked savings balance or inactive account.',
            'reverse_failed'         => 'Could not reverse payment (may already be reversed).',
            'writeoff_failed'        => 'Could not write off loan. Provide a valid reason.',
            default                  => 'Action could not be completed.',
        }) ?>
        <?php if ($_GET['error'] === 'kyc_unverified'): ?>
            <a href="<?= url('clients/view?id=' . (int)$loan['client_id']) ?>" style="margin-left:0.5rem;font-weight:700;text-decoration:underline;">Verify Client KYC →</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="grid-sidebar">
    <!-- Client & Loan Info -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem; min-width: 0;">
        <div class="card">
            <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1rem; color: var(--primary);">Client Information</h3>
            <div style="display: grid; gap: 0.75rem;">
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Full Name</label>
                    <div style="font-weight: 500;"><?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']) ?></div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">ID Number</label>
                    <div><?= htmlspecialchars($loan['id_number']) ?></div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Phone</label>
                    <div><?= htmlspecialchars($loan['phone'] ?? 'N/A') ?></div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Email</label>
                    <div><?= htmlspecialchars($loan['client_email'] ?? 'N/A') ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1rem; color: var(--primary);">Loan Terms</h3>
            <div style="display: grid; gap: 0.75rem;">
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Principal Amount</label>
                    <div style="font-size: 1.25rem; font-weight: 700; color: var(--text-main);">TZS <?= number_format($loan['amount'], 2) ?></div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Interest Rate</label>
                    <div><?= htmlspecialchars($loan['interest_rate']) ?>%</div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Term</label>
                    <div><?= htmlspecialchars($loan['term_months']) ?> Months</div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Current Status</label>
                    <span class="status-badge status-<?= strtolower($loan['status']) ?>">
                        <?= htmlspecialchars($loan['status']) ?>
                    </span>
                    <?php if (!empty($loan['applied_online'])): ?>
                        <span style="display: inline-block; margin-left: 0.5rem; background: rgba(96,165,250,0.1); color: #60a5fa; border: 1px solid rgba(96,165,250,0.3); padding: 0.15rem 0.5rem; border-radius: 1rem; font-size: 0.7rem; font-weight: 600;">Online Application</span>
                    <?php endif; ?>
                    <?php if ($loan['status'] === 'Rejected' && !empty($loan['officer_feedback'])): ?>
                        <div style="margin-top: 1rem; background: var(--danger-bg); border-left: 4px solid #dc2626; padding: 0.75rem; border-radius: 6px; color: var(--danger-text); font-size: 0.85rem; line-height: 1.4;">
                            <strong style="display: block; margin-bottom: 0.25rem; font-weight: 700;">Rejection Feedback:</strong>
                            <?= htmlspecialchars($loan['officer_feedback']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($aiRisk)): ?>
        <?php
            $riskColor = $aiRisk['risk_rating'] === 'Low' ? '#10b981' : ($aiRisk['risk_rating'] === 'Medium' ? '#f59e0b' : '#ef4444');
        ?>
        <div class="card" style="border-left: 4px solid <?= $riskColor ?>;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
                <h3 style="font-family:'Outfit',sans-serif;color:var(--primary);margin:0;">AI Risk Underwriting</h3>
                <span style="font-size:0.7rem;font-weight:700;padding:0.2rem 0.55rem;border-radius:1rem;background:<?= $riskColor ?>20;color:<?= $riskColor ?>;">
                    <?= htmlspecialchars($aiRisk['risk_rating']) ?> Risk
                </span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:0.75rem;margin-bottom:0.85rem;">
                <div style="background:var(--bg);padding:0.65rem;border-radius:0.5rem;">
                    <div style="font-size:0.7rem;color:var(--text-muted);font-weight:600;">Default Probability</div>
                    <div style="font-size:1.2rem;font-weight:800;color:<?= $riskColor ?>;"><?= number_format((float)$aiRisk['default_probability'], 1) ?>%</div>
                </div>
                <div style="background:var(--bg);padding:0.65rem;border-radius:0.5rem;">
                    <div style="font-size:0.7rem;color:var(--text-muted);font-weight:600;">AI Credit Score</div>
                    <div style="font-size:1.2rem;font-weight:800;color:var(--text-main);"><?= (int)$aiRisk['credit_score'] ?> <span style="font-size:0.7rem;color:var(--text-muted);">/ 850</span></div>
                </div>
            </div>
            <div style="font-size:0.8rem;font-weight:600;margin-bottom:0.5rem;">
                Recommendation: <span style="color:<?= $riskColor ?>;"><?= htmlspecialchars($aiRisk['decision']) ?></span>
            </div>
            <?php if (!empty($aiRisk['recommended_max_loan'])): ?>
            <div style="font-size:0.75rem;color:var(--text-muted);margin-bottom:0.65rem;">
                Affordable Max Loan: <strong>TZS <?= number_format((float)$aiRisk['recommended_max_loan'], 0) ?></strong>
            </div>
            <?php endif; ?>
            <div style="font-size:0.72rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:0.35rem;">Top Risk Factors</div>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:0.3rem;font-size:0.78rem;">
                <?php foreach ($aiRisk['drivers'] as $drv): ?>
                    <li style="display:flex;justify-content:space-between;">
                        <span><?= htmlspecialchars($drv['feature']) ?></span>
                        <span style="font-weight:600;color:<?= $drv['impact'] === 'Increases Risk' ? '#dc2626' : '#059669' ?>;">
                            <?= htmlspecialchars($drv['impact']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div style="margin-top:0.75rem;padding-top:0.5rem;border-top:1px solid var(--border);font-size:0.68rem;color:var(--text-muted);display:flex;justify-content:space-between;align-items:center;">
                <span>Engine: <?= htmlspecialchars($aiRisk['model_source']) ?></span>
                <a href="<?= url('ai') ?>" style="color:var(--primary);text-decoration:none;font-weight:600;">AI Lab →</a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Repayment Schedule & Notes -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <?php
        // ── Repayment summary banner (shown once loan is disbursed) ────────────
        if (in_array($loan['status'], ['Disbursed', 'Defaulted'])) {
            $pendingRepayments  = array_filter($repayments, fn($r) => $r['status'] !== 'Paid');
            $nextRepayment      = !empty($pendingRepayments) ? reset($pendingRepayments) : null;
            $totalDue           = array_sum(array_column($repayments, 'amount_due'));
            $totalPaidAmt       = array_sum(array_column($repayments, 'amount_paid'));
            $remainingBalance   = $totalDue - $totalPaidAmt;
            $overdueCount       = count(array_filter($repayments, fn($r) => $r['status'] === 'Late' || ($r['status'] !== 'Paid' && strtotime($r['due_date']) < time())));

            if ($nextRepayment) {
                $daysUntilDue   = (int) floor((strtotime($nextRepayment['due_date']) - time()) / 86400);
                $isOverdue      = $daysUntilDue < 0;
                $isDueToday     = $daysUntilDue === 0;
                $isDueSoon      = $daysUntilDue > 0 && $daysUntilDue <= 7;
                $bannerBg       = $isOverdue ? 'rgba(239,68,68,0.07)' : ($isDueSoon || $isDueToday ? 'rgba(245,158,11,0.07)' : 'rgba(16,185,129,0.07)');
                $bannerBorder   = $isOverdue ? 'rgba(239,68,68,0.25)' : ($isDueSoon || $isDueToday ? 'rgba(245,158,11,0.25)' : 'rgba(16,185,129,0.25)');
                $dueLabelColor  = $isOverdue ? '#dc2626' : ($isDueSoon || $isDueToday ? '#d97706' : '#059669');
                $dueIcon        = $isOverdue ? '🔴' : ($isDueSoon || $isDueToday ? '🟡' : '🟢');
                $dueLabel       = $isOverdue
                    ? 'OVERDUE by ' . abs($daysUntilDue) . ' day' . (abs($daysUntilDue) !== 1 ? 's' : '')
                    : ($isDueToday ? 'DUE TODAY' : 'Due in ' . $daysUntilDue . ' day' . ($daysUntilDue !== 1 ? 's' : ''));
            }
        }
        ?>
        <?php if (in_array($loan['status'], ['Disbursed', 'Defaulted']) && isset($nextRepayment) && $nextRepayment): ?>
        <div style="background: <?= $bannerBg ?>; border: 1px solid <?= $bannerBorder ?>; border-radius: 0.75rem; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                <h4 style="margin: 0; font-family: 'Outfit', sans-serif; font-size: 0.9rem; font-weight: 700; color: var(--text-main);">
                    📅 Repayment Overview
                </h4>
                <span style="font-size: 0.75rem; font-weight: 700; color: <?= $dueLabelColor ?>; background: <?= $bannerBg ?>; border: 1px solid <?= $bannerBorder ?>; padding: 0.25rem 0.75rem; border-radius: 1rem;">
                    <?= $dueIcon ?> <?= $dueLabel ?>
                </span>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem;">
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.85rem 1rem; border: 1px solid var(--border);">
                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem;">Next Due Date</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 700; color: <?= $dueLabelColor ?>;">
                        <?= date('M d, Y', strtotime($nextRepayment['due_date'])) ?>
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">Installment #<?= $nextRepayment['installment_number'] ?? '—' ?></div>
                </div>
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.85rem 1rem; border: 1px solid var(--border);">
                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem;">Next Amount Due</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 700; color: var(--text-main);">
                        TZS <?= number_format($nextRepayment['amount_due'] - ($nextRepayment['amount_paid'] ?? 0), 2) ?>
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">Of TZS <?= number_format($nextRepayment['amount_due'], 2) ?> total</div>
                </div>
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.85rem 1rem; border: 1px solid var(--border);">
                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem;">Remaining Balance</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 700; color: #7c3aed;">
                        TZS <?= number_format($remainingBalance, 2) ?>
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">TZS <?= number_format($totalPaidAmt, 2) ?> paid so far</div>
                </div>
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.85rem 1rem; border: 1px solid var(--border);">
                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem;">Disbursement Date</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 700; color: var(--text-main);">
                        <?= !empty($loan['disbursement_date']) ? date('M d, Y', strtotime($loan['disbursement_date'])) : 'N/A' ?>
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">Loan start date</div>
                </div>
                <div style="background: var(--card); border-radius: 0.5rem; padding: 0.85rem 1rem; border: 1px solid var(--border);">
                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem;">Expected Completion</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 700; color: var(--text-main);">
                        <?= !empty($loan['expected_completion_date']) ? date('M d, Y', strtotime($loan['expected_completion_date'])) : date('M d, Y', strtotime(end($repayments)['due_date'])) ?>
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">Final installment date</div>
                </div>
                <?php if ($overdueCount > 0): ?>
                <div style="background: rgba(239,68,68,0.06); border-radius: 0.5rem; padding: 0.85rem 1rem; border: 1px solid rgba(239,68,68,0.2);">
                    <div style="font-size: 0.7rem; font-weight: 700; color: #dc2626; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem;">Overdue Installments</div>
                    <div style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 700; color: #dc2626;"><?= $overdueCount ?></div>
                    <div style="font-size: 0.72rem; color: #b91c1c; margin-top: 0.2rem;">Require immediate attention</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                <span>Repayment Schedule</span>
                <?php
                $unlockedSavings = !empty($clientSavings)
                    ? max(0.0, (float)$clientSavings['balance'] - (float)($clientSavings['locked_balance'] ?? 0))
                    : 0.0;
                $firstUnpaid = null;
                foreach ($repayments as $rr) { if ($rr['status'] !== 'Paid') { $firstUnpaid = $rr; break; } }
                ?>
                <?php if ($firstUnpaid && $unlockedSavings > 0 && in_array($loan['status'], ['Disbursed', 'Defaulted'], true) && in_array(\Core\Auth::getRole(), ['Admin', 'Manager', 'Cashier'], true)): ?>
                    <form method="POST" action="<?= url('loans/pay-savings') ?>" style="display:inline-flex;gap:0.4rem;align-items:center;margin:0;" onsubmit="return confirm('Debit client savings to pay this loan?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
                        <input type="hidden" name="repayment_id" value="<?= (int)$firstUnpaid['id'] ?>">
                        <input type="number" name="amount" min="1" max="<?= min($unlockedSavings, (float)($payoffQuote['total'] ?? $unlockedSavings)) ?>" step="0.01" value="<?= min($unlockedSavings, round(((float)$firstUnpaid['amount_due'] + (float)($firstUnpaid['penalty_amount'] ?? 0)) - (float)$firstUnpaid['amount_paid'], 2)) ?>" style="width:110px;padding:0.3rem;font-size:0.75rem;border:1px solid var(--border);border-radius:4px;">
                        <button type="submit" class="btn" style="background:#0ea5e9;color:#fff;padding:0.3rem 0.7rem;font-size:0.75rem;">Pay from Savings (Avail: TZS <?= number_format($unlockedSavings, 0) ?>)</button>
                    </form>
                <?php endif; ?>
            </h3>
            <div class="table-responsive">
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
                    <?php foreach ($repayments as $index => $payment): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= date('M d, Y', strtotime($payment['due_date'])) ?></td>
                            <td>TZS <?= number_format($payment['amount_due'], 2) ?></td>
                            <td>TZS <?= number_format($payment['amount_paid'], 2) ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($payment['status']) ?>">
                                    <?= htmlspecialchars($payment['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($payment['status'] !== 'Paid' && in_array($loan['status'], ['Disbursed', 'Defaulted'], true) && in_array(\Core\Auth::getRole(), ['Admin', 'Manager', 'Cashier'], true)): ?>
                                    <?php $remDue = round(((float)$payment['amount_due'] + (float)($payment['penalty_amount'] ?? 0)) - (float)$payment['amount_paid'], 2); ?>
                                    <form action="<?= url('loans/pay') ?>" method="POST" style="display: flex; gap: 0.4rem; align-items: center; flex-wrap: wrap;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="repayment_id" value="<?= (int)$payment['id'] ?>">
                                        <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
                                        <input type="number" name="amount" value="<?= max(0, $remDue) ?>" min="0.01" step="0.01" required style="width: 90px; padding: 0.25rem; font-size: 0.75rem; border-radius: 4px; border: 1px solid var(--border);">
                                        <select name="payment_method" style="padding: 0.25rem; font-size: 0.75rem; border-radius: 4px; border: 1px solid var(--border);">
                                            <option value="Cash">Cash</option>
                                            <option value="Bank Transfer">Bank Transfer</option>
                                            <option value="Cheque">Cheque</option>
                                            <option value="M-Pesa">M-Pesa</option>
                                            <option value="Halopesa">Halopesa</option>
                                            <option value="Airtel Money">Airtel Money</option>
                                            <option value="T-Pesa">T-Pesa</option>
                                            <option value="Mixx by Yass">Mixx by Yass</option>
                                        </select>
                                        <input type="text" name="transaction_ref" placeholder="Receipt # (optional)" style="width: 110px; padding: 0.25rem; font-size: 0.75rem; border-radius: 4px; border: 1px solid var(--border);">
                                        <button type="submit" class="btn" style="padding: 0.25rem 0.75rem; font-size: 0.75rem; background: #10b981; color: white; white-space: nowrap;">Process</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>

        <?php if (!empty($payments)): ?>
        <div class="card">
            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:1rem;color:var(--primary);">Posted Payment Transactions &amp; Reversals</h3>
            <div style="overflow-x:auto;">
                <table>
                    <thead><tr><th>Date</th><th>Inst #</th><th>Method</th><th>Reference</th><th>Amount</th><th>Split (P/I/Pen)</th><th>Status / Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($payments as $pt): ?>
                        <?php $isRev = !empty($pt['is_reversed']); ?>
                        <tr style="<?= $isRev ? 'opacity:0.6;text-decoration:line-through;' : '' ?>">
                            <td><?= htmlspecialchars($pt['payment_date']) ?></td>
                            <td>#<?= (int)$pt['installment_number'] ?></td>
                            <td><?= htmlspecialchars($pt['payment_method']) ?></td>
                            <td><code><?= htmlspecialchars($pt['transaction_reference'] ?? '—') ?></code></td>
                            <td style="font-weight:700;">TZS <?= number_format((float)$pt['amount'], 2) ?></td>
                            <td><small><?= number_format((float)$pt['principal_portion'], 0) ?> / <?= number_format((float)$pt['interest_portion'], 0) ?> / <?= number_format((float)$pt['penalty_portion'], 0) ?></small></td>
                            <td>
                                <?php if ($isRev): ?>
                                    <span class="status-badge status-rejected">Reversed</span>
                                <?php elseif (in_array(\Core\Auth::getRole(), ['Admin', 'Manager'], true)): ?>
                                    <form method="POST" action="<?= url('loans/reverse-payment') ?>" style="margin:0;display:inline;" onsubmit="return confirm('Reverse payment #<?= (int)$pt['id'] ?> via audited contra-entry?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="transaction_id" value="<?= (int)$pt['id'] ?>">
                                        <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
                                        <input type="hidden" name="reason" value="Staff reversal">
                                        <button type="submit" class="btn" style="padding:0.2rem 0.55rem;font-size:0.7rem;background:var(--danger-bg);color:var(--danger-text);">Reverse</button>
                                    </form>
                                <?php else: ?>
                                    <span class="status-badge status-paid">Posted</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:1rem;color:var(--primary);display:flex;justify-content:space-between;align-items:center;">
                <span>Guarantors / Wadhamini</span>
                <?php if (in_array(\Core\Auth::getRole(), ['Admin', 'Manager', 'Loan Officer'], true)): ?>
                    <button type="button" class="btn" style="background: var(--primary-light); color: var(--primary); padding: 0.25rem 0.75rem; font-size: 0.75rem;" onclick="document.getElementById('guarantorModal').style.display='flex'">+ Add Guarantor</button>
                <?php endif; ?>
            </h3>
            <?php if (empty($guarantors)): ?>
                <div style="text-align: center; padding: 1.5rem; color: var(--text-muted); font-style: italic;">
                    No guarantors registered for this loan yet.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                <table>
                    <thead><tr><th>Name</th><th>ID Number</th><th>Phone</th><th>Relationship</th><th>Address</th></tr></thead>
                    <tbody>
                        <?php foreach($guarantors as $g): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($g['guarantor_name']) ?></td>
                            <td><?= htmlspecialchars($g['guarantor_id_number']) ?></td>
                            <td><?= htmlspecialchars($g['guarantor_phone'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($g['relationship'] ?? '—') ?></td>
                            <td style="color:var(--text-muted);font-size:0.82rem;"><?= htmlspecialchars($g['guarantor_address'] ?? '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1.5rem; color: var(--primary); display: flex; justify-content: space-between; align-items: center;">
                <span>Collateral Security / Dhamana</span>
                <?php if (in_array(\Core\Auth::getRole(), ['Admin', 'Manager', 'Loan Officer'])): ?>
                    <button type="button" class="btn" style="background: var(--primary-light); color: var(--primary); padding: 0.25rem 0.75rem; font-size: 0.75rem;" onclick="document.getElementById('collateralModal').style.display='flex'">+ Add Collateral</button>
                <?php endif; ?>
            </h3>
            <?php if (empty($collateral)): ?>
                <div style="text-align: center; padding: 2rem; color: var(--text-muted); font-style: italic;">
                    No collateral security registered for this loan.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Estimated Value</th>
                            <th>Document</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($collateral as $c): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($c['collateral_type']) ?></td>
                            <td><?= htmlspecialchars($c['description'] ?? '—') ?></td>
                            <td style="font-weight:600;">TZS <?= number_format($c['estimated_value'], 2) ?></td>
                            <td>
                                <?php if (!empty($c['document_path'])): ?>
                                    <a href="<?= url(htmlspecialchars($c['document_path'])) ?>" target="_blank" class="btn" style="background: rgba(16, 185, 129, 0.1); color: var(--success); padding: 0.2rem 0.5rem; font-size: 0.7rem;">View Document</a>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:0.8rem;">No file uploaded</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1.5rem; color: var(--primary); display: flex; justify-content: space-between; align-items: center;">
                <span>Field Notes & Recovery Logs</span>
                <span style="font-size: 0.85rem; font-weight: normal; color: var(--text-muted); background: var(--surface-subtle); padding: 0.25rem 0.5rem; border-radius: 4px; border: 1px solid var(--border);">
                    <?= count($notes) ?> Notes
                </span>
            </h3>

            <!-- Add Note Form -->
            <form action="<?= url('loans/addNote') ?>" method="POST" style="margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border);">
            <?= csrf_field() ?>
                <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                <div class="grid-sidebar" style="gap: 1rem; margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600; margin-bottom: 0.25rem;">Note Type</label>
                        <select name="note_type" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--border); border-radius: 6px; background: var(--card); font-family: inherit;">
                            <option value="General">General Note</option>
                            <option value="Field Verification">Field Verification</option>
                            <option value="Recovery Call">Recovery Call</option>
                            <option value="Collection Visit">Collection Visit</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600; margin-bottom: 0.25rem;">Note Content</label>
                        <textarea name="note" required placeholder="Enter notes from field visit or recovery call details..." style="width: 100%; padding: 0.5rem; border: 1px solid var(--border); border-radius: 6px; height: 38px; resize: vertical; font-family: inherit;"></textarea>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary" style="background: var(--primary); padding: 0.5rem 1.5rem; border-radius: 6px; border: none; color: white; font-weight: 600; cursor: pointer;">Add Log Entry</button>
                </div>
            </form>

            <!-- Notes List -->
            <div style="display: flex; flex-direction: column; gap: 1rem; max-height: 400px; overflow-y: auto; padding-right: 0.5rem;">
                <?php if (empty($notes)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--text-muted); font-style: italic;">
                        No logs or field notes have been recorded for this loan yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($notes as $note): ?>
                        <div style="padding: 1rem; border: 1px solid var(--border); border-radius: 8px; background: var(--surface-subtle); display: flex; flex-direction: column; gap: 0.5rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <strong style="font-size: 0.9rem; color: var(--text-main);"><?= htmlspecialchars($note['author_name'] ?? 'System') ?></strong>
                                    <span style="font-size: 0.75rem; color: var(--text-muted); background: var(--btn-neutral-bg); padding: 0.1rem 0.4rem; border-radius: 4px;">
                                        <?= htmlspecialchars($note['author_role'] ?? 'Staff') ?>
                                    </span>
                                </div>
                                <span style="font-size: 0.75rem; color: var(--text-muted);">
                                    <?= date('M d, Y g:i A', strtotime($note['created_at'])) ?>
                                </span>
                            </div>
                            
                            <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                                <?php
                                $badgeColor = '#64748b'; // default grey
                                $badgeBg = '#f1f5f9';
                                if ($note['note_type'] === 'Field Verification') {
                                    $badgeColor = '#0284c7'; // blue
                                    $badgeBg = '#e0f2fe';
                                } elseif ($note['note_type'] === 'Recovery Call') {
                                    $badgeColor = '#d97706'; // orange/amber
                                    $badgeBg = '#fef3c7';
                                } elseif ($note['note_type'] === 'Collection Visit') {
                                    $badgeColor = '#dc2626'; // red
                                    $badgeBg = '#fee2e2';
                                }
                                ?>
                                <span style="font-size: 0.7rem; font-weight: 600; text-transform: uppercase; color: <?= $badgeColor ?>; background: <?= $badgeBg ?>; padding: 0.2rem 0.5rem; border-radius: 4px; display: inline-block; white-space: nowrap; margin-top: 2px;">
                                    <?= htmlspecialchars($note['note_type']) ?>
                                </span>
                                <div style="font-size: 0.875rem; color: var(--text); line-height: 1.5; white-space: pre-line; flex-grow: 1;">
                                    <?= htmlspecialchars($note['note']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Disburse Modal -->
<div id="disburseModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 440px; padding: 2rem;">
        <h3 style="margin-bottom: 1.25rem; color: var(--primary); font-family: 'Outfit', sans-serif;">Disburse Approved Loan</h3>
        <form action="<?= url('loans/disburse') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$loan['id'] ?>">
            <div class="form-group" style="margin-bottom: 0.85rem;">
                <label>Disbursement Channel *</label>
                <select name="disbursement_channel" required>
                    <option value="Cash">Cash (Teller Till / Vault)</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Mobile Money">Mobile Money (B2C Float)</option>
                    <option value="Client Savings">Credit Directly to Client Savings Account</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0.85rem;">
                <label>Origination / Processing Fee (TZS)</label>
                <input type="number" name="origination_fee" min="0" step="0.01" value="<?= htmlspecialchars((string)($loan['origination_fee'] ?? 0)) ?>">
            </div>
            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label>Disbursement Voucher / Transaction Reference</label>
                <input type="text" name="disbursement_reference" placeholder="e.g. VCH-2026-001 or M-Pesa Ref">
            </div>
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('disburseModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background: #a855f7;">Confirm Disbursement</button>
            </div>
        </form>
    </div>
</div>

<!-- Write-Off Modal -->
<div id="writeOffModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 440px; padding: 2rem;">
        <h3 style="margin-bottom: 1rem; color: var(--danger); font-family: 'Outfit', sans-serif;">Write Off Loan</h3>
        <p style="font-size:0.82rem;color:var(--muted);margin-bottom:1rem;">Writes off remaining unpaid principal to Loan Loss Expense (GL 5020). This action is permanent and audited.</p>
        <form action="<?= url('loans/write-off') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label>Write-Off Justification *</label>
                <textarea name="reason" required rows="3" placeholder="e.g. Uncollectible after 180+ days, borrower unreachable, credit committee approved"></textarea>
            </div>
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('writeOffModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn" style="background:#dc2626;color:#fff;">Confirm Write-Off</button>
            </div>
        </form>
    </div>
</div>

<!-- Guarantor Modal -->
<div id="guarantorModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 440px; padding: 2rem;">
        <h3 style="margin-bottom: 1.25rem; color: var(--primary); font-family: 'Outfit', sans-serif;">Add Loan Guarantor</h3>
        <form action="<?= url('loans/addGuarantor') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
            <div class="form-group" style="margin-bottom: 0.85rem;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Full Name *</label>
                <input type="text" name="guarantor_name" required style="width: 100%; padding: 0.6rem; border: 1px solid var(--border); border-radius: 6px;">
            </div>
            <div class="form-group" style="margin-bottom: 0.85rem;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">National ID / NIDA *</label>
                <input type="text" name="guarantor_id_number" required style="width: 100%; padding: 0.6rem; border: 1px solid var(--border); border-radius: 6px;">
            </div>
            <div class="form-group" style="margin-bottom: 0.85rem;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Phone Number</label>
                <input type="text" name="guarantor_phone" style="width: 100%; padding: 0.6rem; border: 1px solid var(--border); border-radius: 6px;">
            </div>
            <div class="form-group" style="margin-bottom: 0.85rem;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Relationship</label>
                <input type="text" name="relationship" placeholder="e.g. Spouse, Sibling, Colleague" style="width: 100%; padding: 0.6rem; border: 1px solid var(--border); border-radius: 6px;">
            </div>
            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Address</label>
                <input type="text" name="guarantor_address" style="width: 100%; padding: 0.6rem; border: 1px solid var(--border); border-radius: 6px;">
            </div>
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                <button type="button" class="btn" style="background: var(--btn-neutral-bg); color: var(--btn-neutral-text);" onclick="document.getElementById('guarantorModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Guarantor</button>
            </div>
        </form>
    </div>
</div>

<!-- Restructure Modal -->
<div id="restructureModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 400px; padding: 2rem;">
        <h3 style="margin-bottom: 1.5rem;">Restructure Loan</h3>
        <form action="<?= url('loans/restructure') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem;">New Interest Rate (%)</label>
                <input type="number" name="new_interest_rate" step="0.01" value="<?= htmlspecialchars($loan['interest_rate']) ?>" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 4px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem;">New Term (Months)</label>
                <input type="number" name="new_term_months" value="<?= htmlspecialchars($loan['term_months']) ?>" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 4px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem;">Schedule Type</label>
                <select name="schedule_type" style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 4px;">
                    <option value="flat">Flat Rate</option>
                    <option value="reducing">Reducing Balance</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button type="button" class="btn" style="background: var(--btn-neutral-bg); color: var(--btn-neutral-text);" onclick="document.getElementById('restructureModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn" style="background: #10b981; color: white;">Apply Restructure</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 400px; padding: 2rem; background: var(--card); border-radius: 8px;">
        <h3 style="margin-bottom: 1.5rem; color: #dc2626; font-family: 'Outfit', sans-serif;">Reject Loan Application</h3>
        <form action="<?= url('loans/reject') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $loan['id'] ?>">
            
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 600;">Rejection Feedback / Reason</label>
                <textarea name="feedback" required placeholder="Type the reason for rejection (e.g. debt ratio too high, insufficient documentation)..." style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 6px; height: 100px; resize: none; font-family: inherit; color: var(--btn-neutral-text);"></textarea>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button type="button" class="btn" style="background: var(--btn-neutral-bg); color: var(--btn-neutral-text); border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.5rem 1rem; cursor: pointer; font-weight: 600;" onclick="document.getElementById('rejectModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn" style="background: #dc2626; color: white; border: none; border-radius: 6px; padding: 0.5rem 1rem; cursor: pointer; font-weight: 600;">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

<!-- Collateral Modal -->
<div id="collateralModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 450px; padding: 2rem; background: var(--card); border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        <h3 style="margin-bottom: 1.5rem; font-family: 'Outfit', sans-serif; color: var(--primary);">Add Collateral Security</h3>
        <form action="<?= url('loans/addCollateral') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 600;">Collateral Type *</label>
                <select name="collateral_type" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 6px; background: var(--card); font-family: inherit;">
                    <option value="">-- Choose Collateral --</option>
                    <option value="Car Card / Kadi ya Gari">Car Card / Kadi ya Gari</option>
                    <option value="Land Title / Hati ya Kiwanja">Land Title / Hati ya Kiwanja</option>
                    <option value="Business Equipment">Business Equipment</option>
                    <option value="Household Items">Household Items</option>
                    <option value="Other">Other / Nyingine</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 600;">Estimated Value (TZS) *</label>
                <input type="number" name="estimated_value" required min="0" placeholder="e.g. 5000000" style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 6px; font-family: inherit;">
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 600;">Description *</label>
                <input type="text" name="description" required placeholder="e.g. Toyota IST Registration T123 ABC" style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 6px; font-family: inherit;">
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 600;">Upload Document / Proof</label>
                <input type="file" name="collateral_document" accept=".jpg,.jpeg,.png,.pdf" style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 6px; background: var(--card); font-family: inherit;">
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button type="button" class="btn" style="background: var(--btn-neutral-bg); color: var(--btn-neutral-text); border-radius: 6px;" onclick="document.getElementById('collateralModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary" style="border-radius: 6px;">Save Collateral</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
