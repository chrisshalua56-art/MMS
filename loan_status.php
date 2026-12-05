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
    
    .container { max-width: 800px; margin: 0 auto; padding: 2rem; }
    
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
    
    .badge {
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid transparent;
    }
    .badge-active { background: rgba(52, 211, 153, 0.1); color: var(--success); border-color: rgba(52, 211, 153, 0.2); }
    .badge-pending { background: rgba(251, 191, 36, 0.1); color: var(--warning); border-color: rgba(251, 191, 36, 0.2); }
    .badge-danger { background: rgba(248, 113, 113, 0.1); color: var(--danger); border-color: rgba(248, 113, 113, 0.2); }
    .badge-info { background: rgba(96, 165, 250, 0.1); color: var(--info); border-color: rgba(96, 165, 250, 0.2); }
    
    .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; }
    .detail-label { font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem; }
    .detail-value { font-size: 1.05rem; font-weight: 600; }

    /* Progress tracker */
    .progress-track { display: flex; align-items: flex-start; gap: 0; margin: 2rem 0; }
    .step { flex: 1; display: flex; flex-direction: column; align-items: center; position: relative; }
    .step:not(:last-child)::after {
        content: '';
        position: absolute;
        top: 18px;
        left: 50%;
        width: 100%;
        height: 2px;
        background: var(--border);
        z-index: 0;
    }
    .step.done:not(:last-child)::after { background: var(--primary); }
    .step-circle {
        width: 36px; height: 36px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.8rem; font-weight: 700;
        border: 2px solid var(--border);
        background: var(--bg-color);
        position: relative; z-index: 1;
        color: var(--text-muted);
    }
    .step.done .step-circle { background: var(--primary); border-color: var(--primary); color: #fff; }
    .step.current .step-circle { border-color: var(--warning); color: var(--warning); background: rgba(251, 191, 36, 0.05); }
    .step.rejected .step-circle { border-color: var(--danger); color: var(--danger); background: rgba(248, 113, 113, 0.05); }
    .step-label { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem; text-align: center; }
    .step.done .step-label { color: var(--success); }
    .step.current .step-label { color: var(--warning); font-weight: 600; }
    .step.rejected .step-label { color: var(--danger); font-weight: 600; }

    .feedback-box {
        background: rgba(248, 113, 113, 0.08);
        border: 1px solid rgba(248, 113, 113, 0.25);
        border-radius: 0.75rem;
        padding: 1.25rem;
        margin-top: 1.5rem;
    }
    .feedback-box h4 { color: var(--danger); font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem; }
    .feedback-box p { color: var(--text-main); font-size: 0.95rem; }
</style>

<div class="container">
    <a href="<?= url('client/loans') ?>" class="back-link">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Back to My Loans
    </a>

    <div class="card">
        <div class="card-header">
            <h2>Loan Application Status</h2>
            <?php
                $statusMap = [
                    'Requested' => ['label' => 'Submitted', 'class' => 'badge-pending'],
                    'Appraised' => ['label' => 'Under Review', 'class' => 'badge-info'],
                    'Approved'  => ['label' => 'Approved', 'class' => 'badge-active'],
                    'Rejected'  => ['label' => 'Rejected', 'class' => 'badge-danger'],
                    'Disbursed' => ['label' => 'Disbursed', 'class' => 'badge-active'],
                ];
                $s = $statusMap[$loan['status']] ?? ['label' => $loan['status'], 'class' => 'badge-pending'];
            ?>
            <span class="badge <?= $s['class'] ?>"><?= $s['label'] ?></span>
        </div>

        <!-- Application Progress Tracker -->
        <?php
            $steps = ['Requested', 'Appraised', 'Approved', 'Disbursed'];
            $currentStatus = $loan['status'];
            $isRejected = ($currentStatus === 'Rejected');
            $currentIndex = array_search($currentStatus, $steps);
            if ($currentIndex === false) $currentIndex = 0;
        ?>
        <div class="progress-track">
            <?php foreach ($steps as $i => $step): ?>
                <?php
                    if ($isRejected && $step === 'Approved') {
                        $cls = 'rejected';
                        $label = 'Rejected';
                    } elseif ($i < $currentIndex || ($currentStatus === 'Disbursed')) {
                        $cls = 'done';
                        $label = $step;
                    } elseif ($i === $currentIndex && !$isRejected) {
                        $cls = 'current';
                        $label = $step;
                    } else {
                        $cls = '';
                        $label = $step;
                    }
                ?>
                <div class="step <?= $cls ?>">
                    <div class="step-circle">
                        <?php if ($cls === 'done'): ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                        <?php elseif ($cls === 'rejected'): ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        <?php else: ?>
                            <?= $i + 1 ?>
                        <?php endif; ?>
                    </div>
                    <div class="step-label"><?= $label ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="detail-grid">
            <div>
                <div class="detail-label">Loan Number</div>
                <div class="detail-value"><?= htmlspecialchars($loan['loan_number']) ?></div>
            </div>
            <div>
                <div class="detail-label">Loan Type</div>
                <div class="detail-value"><?= htmlspecialchars($loan['loan_type']) ?></div>
            </div>
            <div>
                <div class="detail-label">Requested Amount</div>
                <div class="detail-value">TZS <?= number_format($loan['amount'], 2) ?></div>
            </div>
            <div>
                <div class="detail-label">Interest Rate</div>
                <div class="detail-value"><?= number_format($loan['interest_rate'], 1) ?>% p.a.</div>
            </div>
            <div>
                <div class="detail-label">Term</div>
                <div class="detail-value"><?= $loan['term_months'] ?> Months</div>
            </div>
            <div>
                <div class="detail-label">Date Applied</div>
                <div class="detail-value"><?= date('M d, Y', strtotime($loan['created_at'])) ?></div>
            </div>
        </div>

        <?php if (!empty($loan['purpose'])): ?>
            <div style="margin-top: 1.5rem;">
                <div class="detail-label">Purpose</div>
                <div style="margin-top: 0.4rem; color: var(--text-muted); font-size: 0.95rem; line-height: 1.6;"><?= htmlspecialchars($loan['purpose']) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($isRejected && !empty($loan['officer_feedback'])): ?>
            <div class="feedback-box">
                <h4>Officer Feedback</h4>
                <p><?= htmlspecialchars($loan['officer_feedback']) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($currentStatus === 'Approved'): ?>
            <div style="margin-top: 1.5rem; background: rgba(52, 211, 153, 0.08); border: 1px solid rgba(52, 211, 153, 0.2); border-radius: 0.75rem; padding: 1.25rem;">
                <p style="color: var(--success); font-weight: 600;">Your loan has been approved. Disbursement is being processed. You will receive an SMS notification once funds are released.</p>
            </div>
        <?php elseif ($currentStatus === 'Appraised'): ?>
            <div style="margin-top: 1.5rem; background: rgba(96, 165, 250, 0.08); border: 1px solid rgba(96, 165, 250, 0.2); border-radius: 0.75rem; padding: 1.25rem;">
                <p style="color: var(--info);">Your application is currently under review by a Loan Officer. You will be notified of the decision via SMS and email.</p>
            </div>
        <?php elseif ($currentStatus === 'Requested'): ?>
            <div style="margin-top: 1.5rem; background: rgba(251, 191, 36, 0.08); border: 1px solid rgba(251, 191, 36, 0.2); border-radius: 0.75rem; padding: 1.25rem;">
                <p style="color: var(--warning);">Your application has been submitted and is awaiting initial review. This usually takes 1–2 business days.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
